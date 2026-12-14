<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\DepartmentRequest;
use App\Http\Requests\DesignationRequest;
use App\Http\Requests\User\EmployeeSetupRequest;
use App\Http\Requests\User\OfficialSetupRequest;
use App\Http\Requests\User\PersonalDocumentRequest;
use App\Http\Requests\User\PersonalInfoRequest;
use App\Http\Requests\User\SalaryConfigurationRequest;
use App\Models\Attendance\Attendance;
use App\Models\EmployeeLifecycle;
use App\Models\User;
use App\Permissions\PermissionManager;
use App\Repositories\DepartmentRepository;
use App\Repositories\DesignationRepository;
use App\Repositories\DutyCalendarRepository;
use App\Repositories\DutyScheduleRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\TerminationRepository;
use App\Repositories\UserRepository;
use Carbon\Carbon;
use DateTimeZone;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Modules\AssetManagement\Repositories\AssetRepository;
use Throwable;

class UserController extends Controller
{
    public function __construct(
        protected UserRepository $repository,
        protected ProfileRepository $profile,
        protected DesignationRepository $designation,
        protected DepartmentRepository $department,
        protected DutyScheduleRepository $dutyScheduleRepository,
        protected DutyCalendarRepository $calendarRepository,
        protected EmployeeLifecycle $lifecycleModel,
        protected TerminationRepository $terminationRepository,
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Employee List');
        $data['designations'] = $this->repository->designations();
        $data['statuses'] = EmployeeStatus::labels();
        $data['departments'] = $this->repository->departments();
        $data['employeeSummary'] = $this->repository->employeeSummary();
        $data['collection'] = $this->repository->getPaginateData($request);

        return view('user.index')->with($data);
    }

    public function create()
    {
        $data = $this->employeeCreateEditData();
        $data['title'] = _trans('common.Add Employee');

        if (request()->has('step') && ! request()->has('process_id')) {
            return redirect()->route('user.form');
        }

        if (request()->has('process_id')) {
            $user_id = decrypt(request('process_id'));
            $data['user'] = $this->repository->show($user_id, ['attendanceConfig', 'personalDocument', 'dutySchedules', 'salaryConfig']);
            $data['processId'] = encrypt($user_id);
        }

        return view('user.create')->with($data);
    }

    private function employeeCreateEditData()
    {
        $data['designations'] = $this->repository->designations();
        $data['departments'] = $this->repository->departments();
        $data['roles'] = $this->repository->roles();
        $data['countries'] = $this->repository->countries();
        $data['attendance_methods'] = $this->getAttendanceMethod();
        $data['managers'] = $this->repository->managers();
        $data['timezones'] = DateTimeZone::listIdentifiers();
        $data['weekends'] = $this->repository->weekends();
        $data['defaultWeekends'] = $this->repository->defaultWeekends();
        $data['dutySchedules'] = $this->repository->dutySchedules();
        $data['statuses'] = EmployeeStatus::labels();

        return $data;
    }

    private function getAttendanceMethod()
    {
        $attendanceData = [
            'Normal Attendance' => 'normal_attendance',
        ];

        $optionalMethods = [
            'QrBasedAttendance' => ['Qr Based Attendance' => 'qr_based_attendance'],
            'SelfieBasedAttendance' => ['Selfie Based Attendance' => 'selfie_based_attendance'],
        ];

        foreach ($optionalMethods as $module => $method) {
            if (isModuleActive($module)) {
                $attendanceData += $method;
            }
        }

        return $attendanceData;
    }

    public function storeEmployeeSetup(EmployeeSetupRequest $request)
    {
        try {
            $user = $this->repository->storeEmployeeSetup($request->validated());
            if ($request->filled('next_step')) {

                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($user->id)])->with('success', _trans('common.Employee Setup Successfully'));
            }

            return redirect()->route('user.index')->with('success', _trans('common.Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function storePersonalInfo(PersonalInfoRequest $request)
    {
        try {
            $user = $this->repository->storePersonalInfo($request->user_id, $request->validated());

            if ($request->filled('next_step')) {
                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($user->id)])->with('success', _trans('common.Personal Info Successfully Updated'));
            }

            return redirect()->route('user.index')->with('success', _trans('common.Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function storeOfficialSetup(OfficialSetupRequest $request)
    {
        try {
            $user = $this->repository->updateOfficialSetup($request->user_id, $request->validated());
            if ($request->filled('next_step')) {
                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($user->id)])->with('success', _trans('common.Official Setup Successfully'));
            }

            return redirect()->route('user.index')->with('success', _trans('common.Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function storeSalaryConfiguration(SalaryConfigurationRequest $request)
    {
        try {
            $this->repository->updateSalaryConfiguration($request->user_id, $request);

            if ($request->filled('next_step')) {
                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($request->user_id)])->with('success', _trans('common.Salary Configuration Saved Successfully'));
            }

            return redirect()->route('user.index')->with('success', _trans('common.Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function storePersonalDocument(PersonalDocumentRequest $request)
    {
        try {
            $this->repository->updatePersonalDocument($request->user_id, $request->validated());
            if ($request->filled('next_step')) {
                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($request->user_id)])->with('success', _trans('common.Personal Document Successfully'));
            }

            return redirect()->route('user.index')->with('success', _trans('common.Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function updateEmployeeSetup(EmployeeSetupRequest $request, $id)
    {
        try {
            $user = $this->repository->updateEmployeeSetup($id, $request->validated());
            if ($request->filled('next_step')) {
                return redirect()->route('user.form', ['step' => $request->next_step, 'process_id' => encrypt($user->id)]);
            }

            return redirect()->route('user.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function createDepartment(DepartmentRequest $request)
    {
        try {
            $department = $this->department->store($request->validated());

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $department->id,
                    'title' => $department->title,
                ],
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'data' => [],
            ]);
        }
    }

    public function createDesignation(DesignationRequest $request)
    {
        try {
            $designation = $this->designation->store($request->validated());

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $designation->id,
                    'title' => $designation->title,
                ],
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'data' => [],
            ]);
        }
    }

    public function createDutySchedule(Request $request)
    {
        $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after_or_equal:start_time',
            'consider_time' => 'nullable|numeric',
            'status' => 'required',
        ]);

        try {
            $schedule = $this->dutyScheduleRepository->store($request->all());

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $schedule->id,
                    'shift' => @$schedule->shift.' ['.formatTime($schedule->start_time, 'h:i: A').' - '.formatTime($schedule->end_time, 'h:i: A').']',
                ],
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'data' => [],
            ]);
        }
    }

    public function permissionEdit(PermissionManager $permissions, $id)
    {
        $data['title'] = _trans('common.Permission Edit');
        $data['user'] = $this->repository->show($id, 'permissions');
        $data['permissions'] = $permissions->all();

        return view('user.permission')->with($data);
    }

    public function permissionUpdate(Request $request, $id)
    {
        try {
            $this->repository->permissionUpdate($request, $id);

            return redirect()->back()->with('success', _trans('common.Permission updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $user = Auth::user();

            if (! $user) {
                throw new Exception('User not found');
            }

            $payload = $request->validated();

            if (! Hash::check($payload['current_password'], $user->password)) {
                return redirect()->back()->withErrors([
                    'current_password' => _trans('common.Current password is incorrect'),
                ]);
            }

            $user->update([
                'password' => $payload['password'],
            ]);

            Auth::logout();

            return redirect()->route('login.form')->with('success', _trans('common.Password updated successfully'));
        } catch (Throwable $e) {
            return catchHandler($e);
        }
    }

    public function delete(User $user)
    {
        try {
            $this->repository->delete($user);

            return redirect()->back()->with('success', _trans('common.User Deleted Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function trashed(Request $request)
    {
        $data['title'] = _trans('common.Employee Trash List');
        $data['statuses'] = array_column(EmployeeStatus::cases(), 'value');
        $data['designations'] = $this->designation->getActiveAll();
        $data['collection'] = $this->repository->trashedData($request);

        return view('user.trashed')->with($data);
    }

    public function restore($id)
    {
        try {
            $this->repository->restore($id);

            return redirect()->back()->with('success', _trans('common.User restore successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function deletePermanently($id)
    {
        try {
            $this->repository->deletePermanently($id);

            return redirect()->back()->with('success', _trans('common.User Permanently Deleted'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function sendResetMail($id)
    {
        try {
            $this->repository->sendResetMail($id);

            return redirect()->route('user.index')->with('success', _trans('common.Mail sent successfully.'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function profile(Request $request)
    {
        $slug = $request->slug;
        if ($request->filled('id')) {
            if (hasPermission('profile_read')) {
                $user = $this->repository->show($request->id, ['attendanceConfig', 'personalDocument', 'dutySchedules', 'salaryConfig', 'designation', 'manager', 'department']);
            } else {
                return abort(403);
            }
        } else {
            $user = Auth::user();
        }

        $data['title'] = _trans('common.Employee Details');
        $data['slug'] = $slug;
        $data['user'] = $user;
        $data['awards'] = $user->awards ?? [];
        $data['attendance'] = Attendance::where('user_id', $user->id)->first();

        $data['leaveSummary']['types'] = $user->leaveSummary();
        $data['leaveSummary']['annual_leave'] = $user->leaveSummary()->where('is_paid', 1)->sum('assigns_days') ?? 0;
        $data['leaveSummary']['total_taken'] = $user->leaveSummary()->where('is_paid', 1)->sum('approved_days') ?? 0;
        $data['leaveSummary']['pending_leave'] = $user->leaveSummary()->where('is_paid', 1)->sum('remaining_days') ?? 0;

        if ($slug == 'notice') {
            $data['notices'] = $this->profile->getNoticeList($request);
        } elseif ($slug == 'appointment') {
            $data['appointments'] = $this->profile->getAppointmentList($request);
        } elseif ($slug == 'time-log') {
            $attendances = $this->profile->attendance($user->id, 7);
            $data['time_log_reports'] = [
                'time_logs' => $attendances,
                'total_worked_time' => $this->sumTimeColumn($attendances, 'worked_time'),
                'total_break_time' => $this->sumTimeColumn($attendances, 'break_time'),
                'total_overtime' => $this->sumTimeColumn($attendances, 'over_time'),
                'average_late_time' => $this->avgTimeColumn($attendances, 'late_duration'),
                'late_in_days' => $attendances->where('checkin_status', 'late')->count(),
                'left_early_days' => $attendances->where('checkout_status', 'left_early')->count(),
            ];
        } elseif ($slug == 'employee-lifecycle') {
            $data['employeeLifecycle'] = $this->lifecycleModel->where('user_id', $user->id)->latest()->get();
        } elseif ($slug == 'monthly-report') {
            $daysInCurrentMonth = Carbon::now()->daysInMonth;
            $attendances = $this->profile->attendance($user->id, $daysInCurrentMonth);
            $totalWorkedTime = $this->sumTimeColumn($attendances, 'worked_time');
            $breakTime = $this->sumTimeColumn($attendances, 'break_time');
            $overtime = $this->sumTimeColumn($attendances, 'over_time');
            $totalStayTime = $this->sumTimeColumn($attendances, 'stay_time');

            $workingDays = $this->calendarRepository->getDutyCalendar($user->id);
            $totalSeconds = $this->secondsFromTime($totalWorkedTime) + $this->secondsFromTime($breakTime) + $this->secondsFromTime($overtime);
            $workedPercent = $totalSeconds > 0 ? ($this->secondsFromTime($totalWorkedTime) / $totalSeconds) * 100 : 0;
            $breakPercent = $totalSeconds > 0 ? ($this->secondsFromTime($breakTime) / $totalSeconds) * 100 : 0;
            $overtimePercent = $totalSeconds > 0 ? ($this->secondsFromTime($overtime) / $totalSeconds) * 100 : 0;

            $data['monthly_reports'] = [
                'total_working_days' => count($workingDays),
                'total_worked_time' => $totalWorkedTime,
                'total_break_time' => $breakTime,
                'total_overtime' => $overtime,
                'late_in_days' => $attendances->where('checkin_status', 'late')->count(),
                'worked_percent' => $workedPercent,
                'break_percent' => $breakPercent,
                'overtime_percent' => $overtimePercent,
                'total_stay_time' => $totalStayTime,
            ];
        } elseif ($slug == 'asset') {
            $assetRepository = app(AssetRepository::class);

            $data['collection'] = $assetRepository->getUserLogData();
        } elseif ($slug == 'payslip') {
            $data['collection'] = $this->repository->getUserPayslipData($request);
        }

        return view('user.profile.details')->with($data);
    }

    public function payslip($id)
    {
        $data['title'] = _trans('common.Payslip');

        $data['payslip'] = $this->repository->findPayslip($id);

        return view('payroll::salaryGenerate.payslip-details')->with($data);
    }

    private function sumTimeColumn($collection, $column): string
    {
        $totalSeconds = $collection->sum(function ($row) use ($column) {
            $time = '00:00:00';
            if (! empty($row[$column])) {
                // Already "HH:MM:SS". Carbon::parse() throws on 24h or more,
                // which a forgotten check-out produces.
                $time = (string) $row[$column];
            }
            // Ensure we have hours, minutes, seconds
            $parts = explode(':', $time);

            // If only MM:SS is given, prepend 0 hours
            if (count($parts) === 2) {
                array_unshift($parts, 0);
            }
            // Pad to 3 elements if needed
            [$h, $m, $s] = array_pad($parts, 3, 0);

            return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
        });
        // If total seconds > 24 hours, convert manually to hours
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }

    private function avgTimeColumn($collection, $column): string
    {
        $count = $collection->count();
        if ($count === 0) {
            return '00:00:00';
        }

        $totalSeconds = $collection->sum(function ($row) use ($column) {
            $time = $row[$column] ?? '00:00:00';

            // Ensure it has 3 parts
            $parts = explode(':', $time);

            // If only MM:SS is given, prepend hours as 0
            if (count($parts) === 2) {
                array_unshift($parts, 0);
            }

            // If parts are invalid, default to 0
            [$h, $m, $s] = array_pad($parts, 3, 0);

            return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
        });

        $averageSeconds = $totalSeconds / $count;

        return gmdate('H:i:s', $averageSeconds);
    }

    private function secondsFromTime($time)
    {
        [$h, $m, $s] = array_pad(explode(':', $time ?? '00:00:00'), 3, 0);

        return ((int) $h * 3600) + ((int) $m * 60) + ((int) $s);
    }

    public function salaryReviewIndex(Request $request)
    {
        $data['title'] = _trans('common.Probation & Salary Review');

        // Get users whose salary review or contract end is due within 30 days
        $daysAhead = Carbon::now()->addDays(globalSetting('alert_before_days', 'base_settings') ?: 45)->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        $users = User::whereHas('salaryConfig', function ($query) use ($today, $daysAhead) {
            $query->where(function ($q) use ($today, $daysAhead) {
                // Users with next_reminder_date approaching
                $q->where('next_reminder_date', '<=', $daysAhead)
                  ->whereNotNull('next_reminder_date');
            })->orWhere(function ($q) use ($today, $daysAhead) {
                // Users with contract_end_date approaching
                $q->whereBetween('contract_end_date', [$today, $daysAhead])
                  ->whereNotNull('contract_end_date');
            });
        })
        // Exclude employees with approved terminations
        ->whereDoesntHave('termination', function ($query) {
            $query->where('status', 'approved');
        })
        ->with(['salaryConfig', 'designation', 'department'])
        ->where('company_id', getCompanyId())
        ->where('branch_id', getBranchId())
        ->isActive()
        ->orderBy('id', 'desc')
        ->paginate(request('per_page', 10));

        // Map additional data for each user
        $users->getCollection()->transform(function ($user) {
            $today = Carbon::now();
            $reviewDate = null;
            $reviewType = null;

            // Determine which date to use (prioritize the nearest date)
            $nextReminderDate = $user->salaryConfig->next_reminder_date ?? null;
            $contractEndDate = $user->salaryConfig->contract_end_date ?? null;

            if ($nextReminderDate && $contractEndDate) {
                // Both dates exist, use the nearest one
                $reminderCarbon = Carbon::parse($nextReminderDate);
                $contractCarbon = Carbon::parse($contractEndDate);
                if ($contractCarbon->lte($reminderCarbon)) {
                    $reviewDate = $contractCarbon;
                    $reviewType = 'contract_end';
                } else {
                    $reviewDate = $reminderCarbon;
                    $reviewType = 'salary_review';
                }
            } elseif ($contractEndDate) {
                $reviewDate = Carbon::parse($contractEndDate);
                $reviewType = 'contract_end';
            } elseif ($nextReminderDate) {
                $reviewDate = Carbon::parse($nextReminderDate);
                $reviewType = 'salary_review';
            }

            if ($reviewDate) {
                $daysRemaining = (int) round($today->diffInDays($reviewDate, false));
                $user->days_remaining = $daysRemaining;
                $user->days_text = $daysRemaining . ' ' . _trans('common.days');
                $user->badge_variant = $daysRemaining <= 3 ? 'destructive' : ($daysRemaining <= 7 ? 'warning' : 'info');
                $user->review_date = $reviewDate->format('Y-m-d');
                $user->review_type = $reviewType;

                // Set review title based on user status
                $reviewTitle = match (strtolower($user->status)) {
                    'contract' =>_trans('common.Contract Review'),
                    'probation', 'probition' =>_trans('common.Probation Review'),
                    default =>_trans('common.Salary Review'),
                };
                $user->review_title = $reviewTitle;
            }

            return $user;
        });

        $data['users'] = $users;

        return view('salary-review.index')->with($data);
    }

    public function processSalaryReview(Request $request)
    {
        try {
            $userId = $request->user_id;
            $user = User::findOrFail($userId);
            $currentStatus = $request->current_status;

            // Handle Probation Status Actions (handle both probation and probition spellings)
            if (in_array(strtolower($currentStatus), ['probation', 'probition'])) {
                $action = $request->salary_review_probation_action;

                switch ($action) {
                    case 'permanent':
                        // Update user status to permanent
                        $user->update(['status' => 'permanent']);

                        // Redirect to salary configuration page
                        return redirect()->route('user.form', [
                            'step' => 'salary-configuration',
                            'process_id' => encrypt($userId)
                        ])->with('success', _trans('common.Employee status updated to Permanent'));

                    case 'extend':
                        // Extend probation date
                        if ($request->filled('probation_next_reminder_date')) {
                            $user->salaryConfig()->update([
                                'next_reminder_date' => $request->probation_next_reminder_date
                            ]);

                            return redirect()->route('user.form', [
                                'step' => 'salary-configuration',
                                'process_id' => encrypt($userId)
                            ])->with('success', _trans('common.Probation period extended successfully'));
                        }
                        break;

                    case 'terminated':
                        // Create termination record using repository
                        $this->terminationRepository->store([
                            'employee_id' => $userId,
                            'type' => $request->termination_type ?? 'other',
                            'reason' => $request->termination_reason ?? 'Terminated via Probation Review',
                            'notice_date' => $request->termination_notice_date ?? now()->format('Y-m-d'),
                            'date' => $request->termination_date ?? now()->format('Y-m-d'),
                        ]);

                        return redirect()->route('salary-review.index')
                            ->with('success', _trans('common.Termination created successfully'));
                }
            }

            // Handle Permanent Status Actions
            if (strtolower($currentStatus) === 'permanent') {
                $action = $request->salary_review_permanent_action;

                switch ($action) {
                    case 'extend_cycle':
                        // Extend review cycle
                        if ($request->filled('permanent_next_date')) {
                            $user->salaryConfig()->update([
                                'next_reminder_date' => $request->permanent_next_date
                            ]);

                            return redirect()->route('salary-review.index')
                                ->with('success', _trans('common.Review cycle extended successfully'));
                        }
                        break;

                    case 'salary_configuration':
                        // Redirect to salary configuration for detailed changes
                        return redirect()->route('user.form', [
                            'step' => 'salary-configuration',
                            'process_id' => encrypt($userId)
                        ])->with('info', _trans('common.Please update salary configuration'));
                }
            }

            // Handle Contract Status Actions
            if (strtolower($currentStatus) === 'contract') {
                $action = $request->salary_review_contract_action;

                if ($action === 'renew_contract' && $request->filled('contract_end_date')) {
                    $user->salaryConfig()->update([
                        'contract_end_date' => $request->contract_end_date
                    ]);

                    return redirect()->route('salary-review.index')
                        ->with('success', _trans('common.Contract renewed successfully'));
                }
            }

            return redirect()->route('salary-review.index')
                ->with('success', _trans('common.Action processed successfully'));

        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', _trans('common.Something went wrong') . ': ' . $e->getMessage());
        }
    }
}
