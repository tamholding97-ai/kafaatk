<?php

namespace App\Models;

use App\Models\Attendance\Attendance;
use App\Models\Attendance\DutySchedule;
use App\Models\Leave\LeaveAssign;
use App\Models\Leave\LeaveRequest;
use App\Traits\ModuleSupportTraits;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\HasApiTokens;
use Modules\EmployeeRewards\Models\Award;
use Modules\Notification\Models\Notification;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, ModuleSupportTraits, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'image',
    ];

    protected $appends = ['avatar', 'personal_notification_channel', 'department_notification_channel'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'company_id' => 'integer',
        'attendance_method' => 'json',
        'image' => 'json',
        'password' => 'hashed',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->initializeSupportsConditionalTraits();
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($model) {
            // Only allow permanent deletion if user status is inactive
            $allowedStatuses = ['suspended', 'terminated', 'retired', 'layoff', 'resigned'];

            if ($model->isForceDeleting() && ! in_array($model->status, $allowedStatuses)) {
                throw new Exception('Cannot permanently delete user. User must have status: suspended, terminated, retired, layoff, or resigned.');
            }
        });
    }

    public function getAvatarAttribute()
    {
        return getFilePath($this->image, 'avatar');
    }

    public function scopeIsActive($query)
    {
        return $query->whereNotIn('status', ['suspended', 'terminated', 'retired', 'layoff', 'resigned']);
    }

    public function scopeCompanyBranchFilter($query)
    {
        return $query->where('company_id', getCompanyId())->where('branch_id', getBranchId());
    }

    public function permissions(): HasOne
    {
        return $this->hasOne(UserWisePermission::class);
    }

    public function personalInfo(): HasOne
    {
        return $this->hasOne(UserInfo::class);
    }

    public function attendanceConfig(): HasOne
    {
        return $this->hasOne(AttendanceConfiguration::class);
    }

    public function getTimeZoneAttribute()
    {
        return Cache::flexible("user_{$this->id}_time_zone", [3600, 7200], function () {
            if ($this->relationLoaded('attendanceConfig')) {
                return $this->attendanceConfig?->time_zone ?? config('app.timezone');
            }

            $this->load('attendanceConfig:id,user_id,time_zone');

            return $this->attendanceConfig?->time_zone ?? config('app.timezone');
        });
    }

    public function salaryConfig(): HasOne
    {
        return $this->hasOne(SalaryConfiguration::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id')->withDefault();
    }

    public function deActiveCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id')->where('status_id', '!=', 1)->withDefault();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'id')->withDefault();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id')->withDefault();
    }

    public function personalDocument(): HasOne
    {
        return $this->hasOne(UserPersonalDocument::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    // DutySchedule Start

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
    // DutySchedule End

    // Employee Lifecycle Start

    public function dutySchedules()
    {
        return $this->belongsToMany(DutySchedule::class, 'user_duty_schedules', 'user_id', 'duty_schedule_id');
    }
    // Employee Lifecycle End

    // Credential Access Start

    public function lifecycle()
    {
        return $this->hasMany(EmployeeLifecycle::class, 'user_id', 'id');
    }

    public function termination()
    {
        return $this->hasOne(Termination::class, 'employee_id', 'id');
    }
    // Credential Access End

    // Holiday Start

    public function credentialAccesses()
    {
        return $this->hasMany(CredentialAccess::class);
    }

    public function isHoliday($date)
    {
        return $this->holidays()->where('date', $date)->exists();
    }
    // Holiday End

    // Leave Start

    public function holidays()
    {
        return $this->hasManyThrough(
            Holiday::class,
            HolidayAppliedDepartment::class,
            'department_id',
            'id',
            'department_id',
            'holiday_id'
        );
    }

    public function leaveAssigns(): HasMany
    {
        return $this->hasMany(LeaveAssign::class, 'user_id', 'id');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'user_id', 'id');
    }

    public function approvedLeaveDates($date = null)
    {
        $dates = collect();

        $this->approvedLeaves()->get()->each(function ($leave) use (&$dates) {
            $from = Carbon::parse($leave->leave_from);
            $to = Carbon::parse($leave->leave_to);

            while ($from->lte($to)) {
                $dates->push([
                    'date' => $from->format('Y-m-d'),
                    'leave_request_id' => $leave->id,
                ]);
                $from->addDay();
            }
        });

        $dates = $dates->unique('date')->values()->toArray();

        if ($date) {
            $leaveDates = collect($dates)->pluck('date')->all();

            return in_array($date, $leaveDates);
        } else {
            return $dates;
        }
    }

    public function approvedLeaves()
    {
        return $this->hasMany(LeaveRequest::class, 'user_id', 'id')->where('status', 'approved');
    }

    public function leaveSummary($ignoreType = null)
    {
        $fiscalMonth = globalSetting('fiscal_year', 'base');
        $now = now();

        $fiscalYearStart = $now->month >= $fiscalMonth
            ? Carbon::create($now->year, $fiscalMonth, 1)->startOfDay()
            : Carbon::create($now->year - 1, $fiscalMonth, 1)->startOfDay();

        $fiscalYearEnd = $fiscalYearStart->copy()->addYear()->subDay()->endOfDay();

        $leaves = $this->leaves()
            ->when($ignoreType, fn ($query) => $query->whereHas('type', fn ($q) => $q->where('name', '!=', $ignoreType)))
            ->with(['leaveRequests' => function ($query) use ($fiscalYearStart, $fiscalYearEnd) {
                $query->where('user_id', $this->id)
                    ->where('status', 'approved')
                    ->whereBetween('leave_from', [$fiscalYearStart->format('d-m-Y'), $fiscalYearEnd->format('d-m-Y')]);
            }])
            ->get()
            ->map(function ($leave) {
                $approvedDays = $leave->leaveRequests->sum('days');
                $latestRequestId = $leave->leaveRequests->sortByDesc('created_at')->first()?->id;

                return [
                    'leave_type_id' => $leave->type_id,
                    'leave_assign_id' => $leave->id,
                    'leave_request_id' => $latestRequestId,
                    'type' => @$leave->type->name,
                    'is_paid' => @$leave->type->is_paid,
                    'assigns_days' => $leave->days,
                    'approved_days' => $approvedDays,
                    'remaining_days' => max(0, $leave->days - $approvedDays),
                    'status' => max(0, $leave->days - $approvedDays) > 0 ? 'Available' : 'Unavailable',
                    'role' => 'Departmental',
                ];
            });

        $myLeaves = $this->personalLeaves()
            ->with(['leaveRequests' => function ($query) use ($fiscalYearStart, $fiscalYearEnd) {
                $query->where('user_id', $this->id)
                    ->where('status', 'approved')
                    ->whereBetween('leave_from', [$fiscalYearStart, $fiscalYearEnd]);
            }])
            ->get()
            ->map(function ($leave) {
                $approvedDays = $leave->leaveRequests->sum('days');
                $latestRequestId = $leave->leaveRequests->sortByDesc('created_at')->first()?->id;

                return [
                    'leave_type_id' => $leave->type_id,
                    'leave_assign_id' => $leave->id,
                    'leave_request_id' => $latestRequestId,
                    'type' => @$leave->type->name,
                    'is_paid' => @$leave->type->is_paid,
                    'assigns_days' => $leave->days,
                    'approved_days' => $approvedDays,
                    'remaining_days' => max(0, $leave->days - $approvedDays),
                    'status' => max(0, $leave->days - $approvedDays) > 0 ? 'Available' : 'Unavailable',
                    'role' => 'Personal',
                ];
            });

        return collect($leaves->merge($myLeaves)->toArray());
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(LeaveAssign::class, 'department_id', 'department_id')
            ->where('status', 'active')
            ->whereHas('type', function ($query) {
                $query->where('status', 'active')
                    ->whereIn('gender', ['All', $this->gender]);
            })
            ->with('type');
    }
    // Leave End

    // Attendance Start

    public function personalLeaves(): HasMany
    {
        return $this->hasMany(LeaveAssign::class, 'user_id')
            ->where('status', 'active')
            ->whereHas('type', function ($query) {
                $query->where('status', 'active');
            })
            ->with('type');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'user_id', 'id');
    }

    public function attendance()
    {
        return $this->hasOne(Attendance::class, 'user_id', 'id')->autoCheckOut();
    }

    public function lastAttendance()
    {
        return $this->hasOne(Attendance::class, 'user_id', 'id')->latest('id');
    }

    public function attendanceWithAutoCheckOut()
    {
        return $this->hasOne(Attendance::class, 'user_id', 'id')->autoCheckOut()->latest('id');
    }

    public function todayAttendance()
    {
        return $this->hasOne(Attendance::class, 'user_id', 'id')->isInSchedule()->latest('id');
    }

    public function attendanceStatus($status = null)
    {
        return $this->attendanceWithAutoCheckOut?->status == $status ? true : false;
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class, 'department_id', 'id');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class, 'user_id', 'id');
    }

    public function location_log()
    {
        return $this->hasOne(LocationLog::class, 'user_id', 'id')->orderBy('id', 'desc');
    }

    // Personal Notification Channel

    public function getPersonalNotificationChannelAttribute(): string
    {
        return 'user_'.$this->id.'_company_'.$this->company_id;
    }

    // Department Notification Channel
    public function getDepartmentNotificationChannelAttribute(): string
    {
        return 'department_'.$this->department_id.'_company_'.$this->company_id;
    }

    public function staffMembers()
    {
        return $this->hasMany(User::class, 'manager_id', 'id');
    }

    /**
     * Define what content should be embedded for the AI Assistant
     *
     * @return array
     */
    public function getEmbeddableContent()
    {
        $content = [
            "Name: {$this->name}",
            "Email: {$this->email}",
            "Employee ID: {$this->employee_id}",
        ];

        if ($this->department) {
            $content[] = "Department: {$this->department->title}";
        }

        if ($this->designation) {
            $content[] = "Designation: {$this->designation->title}";
        }

        if ($this->manager) {
            $content[] = "Manager: {$this->manager->name}";
        }

        if ($this->joining_date) {
            $content[] = "Joining Date: {$this->joining_date}";
        }

        if ($this->is_admin) {
            $content[] = 'Role: Administrator';
        } elseif ($this->is_hr) {
            $content[] = 'Role: HR Manager';
        }

        return $content;
    }

    /**
     * Define context for this model
     *
     * @return array
     */
    public function getEmbeddingContext()
    {
        return [
            'type' => class_basename($this),
            'id' => $this->id,
            'category' => $this->department ? $this->department->title : 'Staff',
        ];
    }

    public function unreadNotifications()
    {
        if (isModuleActive('Notification')) {
            return $this->hasMany(Notification::class, 'receiver_id', 'id')
                ->select('id', 'receiver_id', 'title', 'message', 'is_seen', 'web_redirect_url', 'created_at')
                ->where('is_seen', 0);
        }

        return collect();
    }

    public function payslips()
    {
        return $this->hasMany(PaySlip::class, 'user_id', 'id');
    }
}
