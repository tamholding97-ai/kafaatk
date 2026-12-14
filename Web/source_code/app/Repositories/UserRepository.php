<?php

namespace App\Repositories;

use App\Models\Attendance\Attendance;
use App\Models\Attendance\DutySchedule;
use App\Models\Attendance\Weekend;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\PaySlip;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPersonalDocument;
use App\Services\FileUploadService;
use App\Traits\LogEmployeeLifecycle;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\IpBasedAttendance\Models\UserIpBind;

class UserRepository
{
    use LogEmployeeLifecycle;

    public function __construct(protected User $model) {}

    public function getPaginateData($request)
    {
        $query = $this->model->query()
            ->with([
                'manager:id,name',
                'personalInfo:id,user_id,address,birth_date,blood_group,marital_status,profile_percentage',
                'dutySchedules:id,shift,start_time,end_time',
                'salaryConfig:id,user_id,joining_date,payslip_type',
            ])
            ->isActive()
            ->companyBranchFilter();

        $where = [];
        if ($request->search) {
            $query->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('employee_id', 'like', '%'.$request->search.'%');
        }
        if (@$request->designation_id) {
            $query->where('designation_id', $request->designation_id);
        }
        if (@$request->department_id) {
            $query->where('department_id', $request->department_id);
        }
        if (@$request->status) { // active status filter
            $query->where('status', $request->status);
        }

        return $query
            ->latest()
            ->paginate($request->limit ?? 10);
    }

    public function storeEmployeeSetup($payload)
    {
        return DB::transaction(function () use ($payload) {
            $user = new $this->model;

            $user->fill([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'phone' => $payload['phone'],
                'employee_id' => $payload['employee_id'],
                'job_type' => $payload['job_type'],
                'department_id' => $payload['department_id'],
                'designation_id' => $payload['designation_id'],
                'role_id' => $payload['role_id'],
                'status' => $payload['status'],
                'company_id' => getCompanyId(),
                'branch_id' => getBranchId(),
                'password' => '12345678',
                'lang' => 'en',
            ])->save();

            $this->logLifecycle(
                'Joined as Employee',
                [
                    'Job Type' => formatTitleCase($user->job_type),
                    'Department' => $user->department->title,
                    'Designation' => $user->designation->title,
                    'Role' => $user->role->name,
                    'Joined On' => $payload['joining_date'],
                ],
                $user->id
            );

            $rolePermissions = Role::where('id', $payload['role_id'])->first()->permissions->permissions;

            // Prepare salary config data
            $salaryConfigData = [
                'joining_date' => rollbackDate($payload['joining_date'], 'Y-m-d'),
            ];

            // Set next_reminder_date based on status
            $status = strtolower($payload['status']);
            if (in_array($status, ['probition', 'probation'])) {
                $probationDays = (int) globalSetting('probation_duration_days', 'base_settings') ?: 90;
                $joiningDate = Carbon::parse($salaryConfigData['joining_date']);
                $salaryConfigData['next_reminder_date'] = $joiningDate->addDays($probationDays)->format('Y-m-d');
            } elseif ($status === 'contract') {
                $salaryConfigData['next_reminder_date'] = null;
            }

            $user->salaryConfig()->create($salaryConfigData);

            $user->attendanceConfig()->create([
                'attendance_method' => $payload['attendance_method'],
            ]);

            $user->dutySchedules()->sync([$payload['duty_schedule_id']]);

            $user->permissions()->create([
                'permissions' => $rolePermissions,
            ]);
            $user->personalInfo()->create([
                'profile_percentage' => $payload['profile_percentage'],
            ]);

            // Notification & email (only if mail config is set)
            try {
                notification()->send([
                    'receiver' => $user,
                    'title' => 'Password Change Required',
                    'message' => '<b>'.$user->name.'</b> please change your temporary password!',
                    'web_redirect_url' => route('user.profile', ['process_id' => $user->id]),
                    'mobile_redirect_url' => 'account',
                ]);
            } catch (Exception $e) {
                Log::error('Password email failed: '.$e->getMessage());
            }

            return $user;
        });
    }

    public function dutySchedules()
    {
        return DutySchedule::select('id', 'shift', 'start_time', 'end_time')->get()->map(function ($item) {
            $item->shift = @$item->shift.' ['.formatTime($item->start_time).' - '.formatTime($item->end_time).']';

            return $item;
        });
    }

    public function storePersonalInfo($id, $payload)
    {
        $user = $this->model->findOrfail($id);

        return DB::transaction(function () use ($payload, $user) {
            $user->gender = $payload['gender'];
            // Avatar handling
            $image = [];
            if (isset($payload['avatar']) && $payload['avatar']->isValid()) {
                $image = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::image($payload['avatar'], 'user', 400, 400, $user->image ?? []),
                ];
            } elseif (! $user->image) {
                $image = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::generateAvatar($user->name, $user->gender),
                ];
            }

            $user->image = empty($image) ? $user->image : $image;
            $user->save();

            // Update or create personal info (via relationship method)
            $user->personalInfo()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'country_id' => $payload['country_id'],
                    'address' => $payload['address'],
                    'religion' => $payload['religion'],
                    'marital_status' => $payload['marital_status'],
                    'blood_group' => $payload['blood_group'],
                    'birth_date' => rollbackDate($payload['birth_date'], 'Y-m-d'),
                    'speak_language' => $payload['speak_language'],
                    'profile_percentage' => $payload['profile_percentage'],
                ]
            );

            return $user;
        });
    }

    public function updateOfficialSetup($id, $payload)
    {
        return DB::transaction(function () use ($id, $payload) {
            $user = $this->model->findOrFail($id);
            $user->manager_id = ! blank($payload['manager_id']) ? $payload['manager_id'] : null;
            $user->save();

            $user->attendanceConfig->updateOrCreate(
                [
                    'user_id' => $user->id,
                ],
                [
                    'time_zone' => @$payload['time_zone'],
                    'is_free_ip' => @$payload['is_free_ip'] ?? false,
                    'is_free_location' => @$payload['is_free_location'] ?? false,
                    'is_live_tracking' => @$payload['is_live_tracking'] ?? false,
                    'weekends' => @$payload['weekends'] ?? [],
                ]
            );

            if (isModuleActive('IpBasedAttendance') && ! empty($payload['ip_addresses'])) {
                $ipAddresses = array_map('trim', explode(',', $payload['ip_addresses']));

                UserIpBind::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'company_id' => getCompanyId(),
                        'branch_id' => getBranchId(),
                    ],
                    [
                        'ip_addresses' => $ipAddresses,
                    ]
                );
            }

            if (isModuleActive('AreaBasedAttendance') && ! empty($payload['locations']) && is_array($payload['locations'])) {
                $user->locationBinds()->delete();

                $user->locationBinds()->createMany(
                    array_map(fn ($location) => [
                        'user_id' => $user->id,
                        'latitude' => $location['latitude'] ?? null,
                        'longitude' => $location['longitude'] ?? null,
                        'address' => $location['address'] ?? null,
                        'distance' => $location['distance'] ?? null,
                    ], $payload['locations'])
                );
            }

            $user->personalInfo()->update(['profile_percentage' => $payload['profile_percentage']]);

            Cache::forget("user_{$user->id}_time_zone");

            $tempPassword = '12345678';

            try {
                sendMail()->send(
                    'Account Created Successfully',
                    $user->email,
                    [
                        'title' => 'Welcome to Our Platform!',
                        'description' => '
                        Dear '.$user->name.',<br><br>
                        We are pleased to inform you that your account has been created successfully.<br><br>
                        <strong>Account Details:</strong><br>
                        Email: <strong>'.$user->email.'</strong><br>
                        Password: <strong>'.$tempPassword.'</strong> <span style="color:red;">(This password is temporary, please change it after your first login)</span><br><br>
                        Please use the button below to log in to your account.<br><br>
                        If you did not request this account, please ignore this email or contact our support team immediately.
                    ',
                        'button_link' => route('login.form'),
                        'button_text' => 'Login to Your Account',
                        'footer_text' => 'Thank you for choosing our services. We look forward to serving you!',
                    ]
                );
            } catch (Exception $e) {
                Log::error($e->getMessage());
            }

            return $user;
        });
    }

    public function delete($user)
    {
        /*
         * Close the day BEFORE the employee stops existing.
         *
         * User uses SoftDeletes, so after this method their attendance rows
         * survive but User::find() returns null - and every attendance code
         * path dereferences that user. An employee deleted while checked in, or
         * worse while on a break, leaves a row nothing can ever close: the
         * mobile app locks itself behind a full-screen break overlay for as
         * long as the status says 'break', and the deleted account can no
         * longer authenticate to end it. That happened to a real employee.
         */
        $this->closeOpenAttendance($user);

        $user->update(['status' => 'terminated']);
        $user->save();
        $user->delete();

        return true;
    }

    /**
     * End any open break and check the employee out, at the scheduled end time.
     *
     * Deliberately tolerant: deleting an employee must not fail because their
     * attendance row was odd. Anything unexpected is logged and the deletion
     * proceeds - the hourly `app:close-stale-attendance` sweep is the backstop.
     */
    protected function closeOpenAttendance($user): void
    {
        try {
            $open = \App\Models\Attendance\Attendance::where('user_id', $user->id)
                ->whereNull('check_out')
                ->whereIn('status', ['check_in', 'break'])
                ->get();

            foreach ($open as $attendance) {
                $info = $attendance->check_in_info ?? [];
                $closeAt = \Carbon\Carbon::parse(
                    $info['schedule_end_time'] ?? $info['auto_check_out_time'] ?? now()
                );

                $logs = collect($attendance->attendance_log ?? []);
                $openBreak = $logs->keys()->last(fn ($key) => empty($logs[$key]['end_time']));

                if (! is_null($openBreak)) {
                    $break = $logs[$openBreak];
                    $start = \Carbon\Carbon::parse($break['start_time']);
                    $breakEnd = $closeAt->lt($start) ? $start : $closeAt;

                    $break['end_time'] = $breakEnd->format('Y-m-d H:i:s');
                    $break['difference'] = $start->diffInMinutes($breakEnd);
                    $break['reason'] = 'Auto closed - employee record removed';

                    $logs->put($openBreak, $break);
                }

                $attendance->attendance_log = $logs->toArray();
                $attendance->check_out = $closeAt;
                $attendance->status = 'check_out';
                $attendance->checkout_status = 'auto_check_out';
                $attendance->save();
            }
        } catch (Exception $e) {
            Log::error("Could not close open attendance for user {$user->id}: ".$e->getMessage());
        }
    }

    public function updatePersonalDocument($id, $payload)
    {
        $user = $this->show($id);
        $document = $user->personalDocument ?? new UserPersonalDocument;
        $document->user_id = $id;

        // Passport
        $document->passport_number = $payload['passport_number'] ?? null;
        if (isset($payload['passport_file'])) {
            $document->passport_file = $this->uploadPersonalFile($payload['passport_file'], $document->passport_file);
        }
        $document->passport_expire_date = $payload['passport_expire_date'] ?: null;

        // Labour Identification
        $document->labour_identification_number = $payload['labour_identification_number'] ?? null;
        if (isset($payload['labour_identification_file'])) {
            $document->labour_identification_file = $this->uploadPersonalFile($payload['labour_identification_file'], $document->labour_identification_file);
        }
        $document->labour_identification_expire_date = $payload['labour_identification_expire_date'] ?: null;

        // Social Security
        $document->social_security_number = $payload['social_security_number'] ?? null;
        if (isset($payload['social_security_file'])) {
            $document->social_security_file = $this->uploadPersonalFile($payload['social_security_file'], $document->social_security_file);
        }

        // NID Card
        $document->nid_card_number = $payload['nid_card_number'] ?? null;
        if (isset($payload['nid_card_file'])) {
            $document->nid_card_file = $this->uploadPersonalFile($payload['nid_card_file'], $document->nid_card_file);
        }

        // TIN
        $document->tin_number = $payload['tin_number'] ?? null;
        if (isset($payload['tin_file'])) {
            $document->tin_file = $this->uploadPersonalFile($payload['tin_file'], $document->tin_file);
        }

        $document->save();

        $user->personalInfo()->update(['profile_percentage' => $payload['profile_percentage']]);

        return $document;
    }

    public function show($id, $with = [])
    {
        return $this->model->with($with)->findOrFail($id);
    }

    private function uploadPersonalFile($file, $oldFile = null, $path = 'user/personal-document')
    {
        if (isset($file) && $file->isValid()) {
            $file = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($file, $path, $oldFile),
            ];

            return empty($file) ? $oldFile : $file;
        }
    }

    public function updateSalaryConfiguration($id, $request)
    {
        DB::transaction(function () use ($id, $request) {
            $user = $this->model->findOrFail($id);

            // Handle Allowances
            if (! empty($request->allowances)) {
                $allowanceData = collect($request->allowances)
                    ->where('enabled', 1)
                    ->mapWithKeys(function ($item) {
                        return [
                            $item['id'] => ['amount' => $item['amount']],
                        ];
                    })
                    ->toArray();

                if (! empty($allowanceData)) {
                    $user->allowances()->sync($allowanceData);
                } else {
                    $user->allowances()->detach();
                }
            }

            // Handle Deductions
            if (! empty($request->deductions)) {
                $deductionData = collect($request->deductions)
                    ->where('enabled', 1)
                    ->mapWithKeys(function ($item) {
                        return [
                            $item['id'] => ['amount' => $item['amount']],
                        ];
                    })
                    ->toArray();

                if (! empty($deductionData)) {
                    $user->deductions()->sync($deductionData);
                } else {
                    $user->deductions()->detach();
                }
            }

            // Handle tax rebate
            if (! empty($request->tax_rebates)) {
                $taxRebateData = collect($request->tax_rebates)
                    ->where('enabled', 1)
                    ->mapWithKeys(function ($item) {
                        return [
                            $item['id'] => ['amount' => $item['amount']],
                        ];
                    })
                    ->toArray();

                if (! empty($taxRebateData)) {
                    $user->taxRebates()->sync($taxRebateData);
                } else {
                    $user->taxRebates()->detach();
                }
            }

            // Update Salary Configuration
            $salaryData = [
                'next_reminder_date' => $request->next_reminder_date,
                'contract_start_date' => $request->contract_start_date !== '' ? $request->contract_start_date : null,
                'contract_end_date' => $request->contract_end_date !== '' ? $request->contract_end_date : null,
                'payslip_type' => $request->payslip_type,
                'basic_salary' => $request->basic_salary,
                'gross_salary' => $request->gross_salary,
                'payment_method' => $request->payment_method,
                'bank_name' => $request->bank_name,
                'bank_account' => $request->bank_account,
            ];

            $user->salaryConfig()->updateOrCreate(
                ['user_id' => $user->id],
                $salaryData
            );

            return $user;
        });
    }

    public function updateEmployeeSetup($id, $payload)
    {
        // Create a new instance of the User model
        $user = $this->model->findOrFail($id);

        return DB::transaction(function () use ($user, $payload) {
            $backupUser = clone $user;

            // Update user fields
            $user->update([
                'name' => $payload['name'],
                'email' => $payload['email'],
                'phone' => $payload['phone'],
                'employee_id' => $payload['employee_id'],
                'department_id' => $payload['department_id'],
                'designation_id' => $payload['designation_id'],
                'role_id' => $payload['role_id'],
                'status' => $payload['status'],
            ]);

            // Employee Lifecycle Log Start
            if ($backupUser->department_id != $user->department_id) {
                $this->logLifecycle('Department Changed', ['Previous Department' => $backupUser->department?->title ?? 'N/A', 'Changed To' => $user->department->title], $user->id);
            }

            if ($backupUser->designation_id != $user->designation_id) {
                $this->logLifecycle('Designation Changed', ['Previous Designation' => $backupUser->designation?->title ?? 'N/A', 'Changed To' => $user->designation->title], $user->id);
            }
            // Employee Lifecycle Log End

            // Get updated permissions from role
            $rolePermissions = Role::where('id', $payload['role_id'])->first()->permissions()->value('permissions');

            // Update or create salary config
            $user->salaryConfig()->updateOrCreate(
                ['user_id' => $user->id],
                ['joining_date' => $payload['joining_date']]
            );

            // Update or create attendance config
            $user->attendanceConfig()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'duty_schedule_id' => $payload['duty_schedule_id'],
                    'attendance_method' => $payload['attendance_method'],
                ]
            );

            // Update or create duty schedule
            $user->dutySchedules()->sync([$payload['duty_schedule_id']]);

            if ($backupUser->role_id != $user->role_id) {
                // Update or create user permissions
                $user->permissions()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['permissions' => $rolePermissions]
                );
            }

            $user->personalInfo()->update(['profile_percentage' => $payload['profile_percentage']]);

            if (in_array($user->status, ['suspended', 'terminated', 'retired', 'layoff', 'resigned']) && config('session.driver') == 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            return $user;
        });
    }

    public function employees()
    {
        return $this->model->isActive()
            ->where('id', '!=', Auth::id())
            ->with(['designation:id,title'])
            ->companyBranchFilter()
            ->select('id', 'name', 'employee_id', 'designation_id', 'image')
            ->get();
    }

    public function departments()
    {
        return Department::select('id', 'title')->where('status', 'active')->orderBy('title')->get() ?? [];
    }

    public function designations()
    {
        return Designation::select('id', 'title')->where('status', 'active')->orderBy('title')->get();
    }

    public function roles()
    {
        return Role::select('id', 'name', 'slug')->where('status', 'active')->get();
    }

    public function countries()
    {
        return Country::pluck('name', 'id');
    }

    public function managers()
    {
        return $this->model->query()
            ->isActive()
            ->with('designation:id,title')
            ->companyBranchFilter()
            ->get(['id', 'name', 'designation_id']);
    }

    public function weekends()
    {
        return Weekend::pluck('name');
    }

    public function defaultWeekends()
    {
        return Weekend::where('is_weekend', true)->pluck('name')->toArray();
    }

    public function getAll()
    {
        return $this->model->query()->get();
    }

    public function getActiveAll($fields = ['*'])
    {
        return $this->model
            ->select($fields)
            ->isActive()
            ->companyBranchFilter()
            ->get();
    }

    public function getById($id)
    {
        return $this->model->find($id);
    }

    public function trashedData($request)
    {
        $query = $this->model->query()
            ->onlyTrashed()
            ->companyBranchFilter()
            ->with(['manager:id,name', 'personalInfo:id,user_id,birth_date,blood_group,marital_status', 'salaryConfig:id,user_id,joining_date,payslip_type']);

        $where = [];
        if ($request->search) {
            $where[] = ['name', 'like', '%'.$request->search.'%'];
        }
        if (@$request->designation_id) {
            $where[] = ['designation_id', $request->designation_id];
        }
        if (@$request->status) { // active status filter
            $where[] = ['status', $request->status];
        }

        return $query->where($where)
            ->orderBy('created_at', 'asc')
            ->paginate($request->limit ?? 10);
    }

    public function permissionUpdate($request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $user = $this->model->findOrFail($id);

            $user->permissions()->updateOrCreate(
                ['user_id' => $user->id],
                ['permissions' => $request->permissions]
            );

            // Clear cache after update
            Cache::forget("user_permissions_{$user->id}");

            return $user;
        });
    }

    public function deletePermanently($id)
    {
        $user = $this->model->onlyTrashed()->findOrFail($id);

        // Check if user status allows permanent deletion
        $allowedStatuses = ['suspended', 'terminated', 'retired', 'layoff', 'resigned'];
        if (! in_array($user->status, $allowedStatuses)) {
            return [
                'status' => false,
                'message' => _trans('common.Cannot_permanently_delete_user_with_active_status'),
            ];
        }

        // Now permanently delete the user
        return $user->forceDelete();
    }

    public function employeeLocationHistory($request, $id = null)
    {
        $logs = DB::table('location_logs')
            ->select('latitude', 'longitude', 'address as start_location', 'id', 'created_at')
            ->where('user_id', $request->user)
            ->where('date', 'LIKE', $request->date.'%')
            ->get();

        $data = [];
        $total = $logs->count();
        foreach ($logs as $key => $value) {
            if ($total > 25 ? ($key % ceil($total / 25)) == 0 || $key == 0 || $key == $total - 1 : true) {
                $formattedCreatedAt = date('j F Y, h:i a', strtotime($value->created_at));
                $value->created_at = $formattedCreatedAt;

                array_push($data, $value);
            }
        }

        return $data;
    }

    public function sendResetMail($id)
    {
        $user = $this->model->find($id);

        if (! $user) {
            throw new Exception(_trans('common.User not found.'));
        }

        $password = str_pad(mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        $user->password = $password;
        $user->save();

        try {
            sendMail()->send(
                'Password Reset Successfully',
                $user->email,
                [
                    'title' => 'Your Password Has Been Reset',
                    'description' => '
                        Dear '.$user->name.',<br><br>
                        This is to confirm that your account password has been reset successfully.<br><br>
                        You can now log in to your account using your new password.<br><br>
                        <strong>Your new password is: '.$password.'</strong><br><br>
                        If you did not perform this action, please contact our support team immediately to secure your account.<br><br>
                        For your security, never share your password with anyone.
                    ',
                    'button_link' => route('login.form'),
                    'button_text' => 'Login to Your Account',
                    'footer_text' => 'Thank you for staying with us. Stay secure!',
                ]
            );
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }

    public function resetDevice($user_id, $device)
    {
        try {
            $user = $this->model->query()->find($user_id);
            if ($device == 'mobile') {
                $user->app_token = null;
                $user->device_id = null;
                $user->device_info = null;
            } else {
                $user->device_uuid = null;
            }
            $user->last_login_device = null;

            $user->save();

            return true;
        } catch (\Throwable $th) {
            return $th->getMessage();

            return false;
        }
    }

    public function restore($id)
    {
        $user = $this->model->withTrashed()->find($id);

        return $user->restore();
    }

    public function employeeSummary()
    {
        return [
            [
                'title' => _trans('common.Total Employee'),
                'value' => User::companyBranchFilter()->count(),
                'class' => 'text-primary',
            ],
            [
                'title' => _trans('common.Active Employee'),
                'value' => User::isActive()->companyBranchFilter()->count(),
                'class' => 'text-success',
            ],
            [
                'title' => _trans('common.Today Absent'),
                'value' => $this->todayAbsent()->count(),
                'class' => 'text-danger',
            ],
            [
                'title' => _trans('common.Today Present'),
                'value' => $this->todayPresent()->count(),
                'class' => 'text-primary',
            ],
            [
                'title' => _trans('common.Total Department'),
                'value' => Department::count(),
                'class' => 'text-warning',
            ],
            [
                'title' => _trans('common.Total Role'),
                'value' => Role::count(),
                'class' => 'text-primary',
            ],
        ];
    }

    protected function todayAbsent()
    {
        $today = Carbon::now()->toDateString();

        return User::with([
            'approvedLeaves',
            'attendances' => function ($query) use ($today) {
                $query->whereDate('date', $today);
            },
        ])
            ->select('id', 'name', 'image')
            ->companyBranchFilter()
            ->whereDoesntHave('attendances', function ($query) use ($today) {
                $query->whereDate('date', $today);
            })
            ->whereDoesntHave('approvedLeaves', function ($query) use ($today) {
                $query->whereDate('leave_from', '<=', $today)
                    ->whereDate('leave_to', '>=', $today);
            })
            ->get();
    }

    protected function todayPresent()
    {
        $today = Carbon::now()->toDateString();

        return Attendance::with([
            'user:id,name',
            'user.approvedLeaves',
        ])
            ->whereDate('date', $today)
            ->whereDoesntHave('user.approvedLeaves', function ($query) use ($today) {
                $query->whereDate('leave_from', '<=', $today)
                    ->whereDate('leave_to', '>=', $today);
            })
            ->get();
    }

    public function getUserPayslipData($request)
    {
        return PaySlip::with([
            'user:id,name,employee_id',
            'salaryGenerate',
        ])
            ->where('user_id', $request->id ?? Auth::id())
            ->when($request->search, fn ($query) => $query->where('type', $request->search))
            ->when($request->status, fn ($query) => $query->where('status', $request->status))
            ->latest()
            ->paginate($request->limit ?? 10);
    }

    public function findPayslip($id)
    {
        $relations = [
            'salaryGenerate',
            'user:id,name,department_id,designation_id',
            'user.department',
            'user.designation',
            'user.salaryConfig',
        ];

        if (isModuleActive('Payroll')) {
            $relations[] = 'taxSlip';
        }

        return PaySlip::with($relations)->findOrFail($id);
    }
}
