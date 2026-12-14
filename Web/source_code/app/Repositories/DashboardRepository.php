<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\Attendance\Attendance;
use App\Models\Attendance\DutySchedule;
use App\Models\Attendance\Weekend;
use App\Models\Branch;
use App\Models\Department;
use App\Models\ExpenseClaim;
use App\Models\Holiday;
use App\Models\Leave\LeaveRequest;
use App\Models\Notice;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserInfo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardRepository
{
    protected $todayAttendanceCache = null;

    protected $todayUsersCache = null;

    public function __construct(
        protected DutyCalendarRepository $dutyCalendarRepository,
        protected User $userModel,
        protected Department $departmentModel,
        protected Branch $branchModel,
        protected SupportTicket $supportTicketModel,
        protected ExpenseClaim $expenseClaimModel,
        protected LeaveRequest $leaveRequestModel,
        protected DutySchedule $dutyScheduleModel,
        protected UserInfo $userInfoModel,
        protected Attendance $attendanceModel,
        protected Holiday $holidayModel,
        protected Notice $noticeModel
    ) {}

    public function staffDashboard($request = null)
    {
        $authUser = Auth::user();
        $today = Carbon::now()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $request->merge([
            'employee_id' => $authUser->id,
            'month' => now()->format('F'),
            'year' => now()->format('Y'),
        ]);

        $data['todayAttendance'] = $this->attendanceModel->whereDate('date', $today)
            ->where('user_id', $authUser->id)
            ->first();

        $data['monthlyAttendanceSummary'] = $this->monthlyAttendanceSummary();

        $data['appointments'] = Appointment::active()
            ->select('id', 'start_time', 'title', 'date', 'location')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('appointment_with', $authUser->id)
            ->orderBy('date')
            ->get();

        $data['notices'] = Notice::active()
            ->select('id', 'title', 'date', 'attachment')
            ->whereHas('departments', fn ($q) => $q->where('department_id', $authUser->department_id))
            ->orderBy('date')
            ->get();

        $data['currentMonthLeave'] = $this->currentMonthLeave();

        $data['leaveSummary'] = $authUser->leaveSummary('Unpaid Leave');
        $data['todays_attendance'] = $authUser->lastAttendance;

        // Get holiday data for calendar
        $data['holidays'] = $this->getHolidayData();
        $data['weekends'] = $this->getWeekendData();

        return $data;
    }

    public function monthlyAttendanceSummary()
    {
        $startDate = Carbon::now()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->endOfMonth()->toDateString();

        $attendanceSummary = $this->attendanceModel
            ->selectRaw('
                COUNT(*) as total_present,
                SEC_TO_TIME(SUM(TIME_TO_SEC(stay_time))) as total_stay_time,
                SEC_TO_TIME(SUM(TIME_TO_SEC(break_time))) as total_break_time,
                SEC_TO_TIME(SUM(TIME_TO_SEC(worked_time))) as total_worked_time,
                SEC_TO_TIME(SUM(TIME_TO_SEC(over_time))) as total_over_time,
                SEC_TO_TIME(SUM(TIME_TO_SEC(late_duration))) as total_late_time,
                SEC_TO_TIME(SUM(TIME_TO_SEC(early_exit_duration))) as total_early_exit_time
            ')
            ->whereBetween('date', [$startDate, $endDate])
            ->where('user_id', Auth::id())
            ->first();

        return $attendanceSummary;
    }

    public function currentMonthLeave()
    {
        $authUser = Auth::user();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        return collect($authUser->approvedLeaveDates())
            ->filter(function ($leave) use ($startOfMonth, $endOfMonth) {
                return $leave['date'] >= $startOfMonth && $leave['date'] <= $endOfMonth;
            })
            ->count();
    }

    protected function getHolidayData()
    {
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();
        $userDeptId = Auth::user()->department_id;

        $holidays = $this->holidayModel
            ->with('departments')
            ->select('id', 'date')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('status', 'active')
            ->whereHas('departments', function ($q) use ($userDeptId) {
                $q->where('department_id', $userDeptId);
            })
            ->get();

        return $holidays->map(function ($holiday) {
            return Carbon::parse($holiday->date)->format('d-m-Y');
        })->toArray();
    }

    protected function getWeekendData()
    {
        $currentYear = Carbon::now()->year;

        // Get weekend configuration
        $weekendDays = Weekend::where('is_weekend', true)
            ->pluck('name')
            ->map(function ($day) {
                return strtolower($day);
            })
            ->toArray();

        // Generate weekend dates for current year
        $weekendDates = [];
        $startDate = Carbon::create($currentYear, 1, 1);
        $endDate = Carbon::create($currentYear, 12, 31);

        $currentDate = $startDate->copy();
        while ($currentDate->lte($endDate)) {
            $dayName = strtolower($currentDate->format('l'));
            if (in_array($dayName, $weekendDays)) {
                $weekendDates[] = $currentDate->format('d-m-Y');
            }
            $currentDate->addDay();
        }

        return $weekendDates;
    }

    public function hrDashboard($request = null)
    {
        $authUser = Auth::user();
        $today = Carbon::now()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $request->merge([
            'employee_id' => $authUser->id,
            'month' => now()->format('F'),
            'year' => now()->format('Y'),
        ]);

        $attendanceData = $this->getTodayAttendanceData();
        $userData = $this->getTodayUsersData();

        $data['todayAttendance'] = $attendanceData->where('user_id', $authUser->id)->first();

        $data['meetings'] = [];

        $data['appointments'] = Appointment::active()
            ->select('id', 'start_time', 'title', 'date', 'location')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('appointment_with', $authUser->id)
            ->orderBy('date')
            ->get();

        $data['notices'] = Notice::active()
            ->select('id', 'title', 'date', 'attachment')
            ->whereHas('departments', fn ($q) => $q->where('department_id', $authUser->department_id))
            ->orderBy('date')
            ->get();

        $data['totalEmployee'] = User::isActive()->companyBranchFilter()->count();
        $data['leaveSummary'] = $authUser->leaveSummary('Unpaid Leave');

        $todayPresents = $this->todayPresentOptimized($attendanceData);
        $todayAbsents = $this->todayAbsentOptimized($userData);
        $todayLeaves = $this->todayLeaveOptimized($userData);
        $todayBreaks = $this->todayBreakOptimized($attendanceData);

        $data['todayPresents'] = $todayPresents;
        $data['todayAbsents'] = $todayAbsents;
        $data['todayLeaves'] = $todayLeaves;
        $data['todayBreaks'] = $todayBreaks;
        $data['presentCount'] = $todayPresents->count();
        $data['breakCount'] = $todayBreaks->count();
        $data['leaveCount'] = $todayLeaves->count();
        $data['absentCount'] = $todayAbsents->count();
        $data['departmentWiseAttendance'] = $this->getDepartmentWiseAttendance();

        $data['holidays'] = $this->getHolidayData();
        $data['weekends'] = $this->getWeekendData();

        $data['totalSupportTicket'] = $this->supportTicketModel
            ->where('user_id', $authUser->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'open')
            ->count();

        // $data['totalDocumentRequest'] = UserDocumentRequest::where('user_id', $authUser->id)->whereBetween('created_at', [$startOfMonth, $endOfMonth])
        //     ->where('status', 'pending')
        //     ->count();

        $data['totalClaim'] = $this->expenseClaimModel
            ->where('user_id', $authUser->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'pending')
            ->count();

        $data['totalLeaveRequest'] = $this->leaveRequestModel
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'pending')
            ->count();

        $data['totalNotice'] = $this->noticeModel
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'active')
            ->count();

        // Get probation and salary review data
        $data['probationSalaryReviews'] = $this->getProbationSalaryReviews();

        return $data;
    }

    /**
     * Get employees with upcoming probation or salary review dates
     */
    protected function getProbationSalaryReviews($limit = 10)
    {
        $daysAhead = Carbon::now()->addDays(globalSetting('alert_before_days', 'base_settings') ?: 45)->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        $users = User::whereHas('salaryConfig', function ($query) use ($today, $daysAhead) {
            $query->where(function ($q) use ($daysAhead) {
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
            ->companyBranchFilter()
            ->isActive()
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get();

        // Map additional data for each user
        return $users->map(function ($user) {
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
                $user->days_text = $daysRemaining.' '._trans('common.days');
                $user->badge_variant = $daysRemaining <= 3 ? 'destructive' : ($daysRemaining <= 7 ? 'warning' : 'info');
                $user->review_date = $reviewDate->format('Y-m-d');
                $user->review_type = $reviewType;

                // Set status based on user status
                $user->status = match (strtolower($user->status)) {
                    'contract' => _trans('common.Contract Review'),
                    'probation', 'probition' => _trans('common.Probation Review'),
                    default => _trans('common.Salary Review'),
                };
            }

            return $user;
        });
    }

    protected function getTodayAttendanceData()
    {
        if ($this->todayAttendanceCache !== null) {
            return $this->todayAttendanceCache;
        }

        $today = Carbon::now()->toDateString();

        $this->todayAttendanceCache = $this->attendanceModel->with([
            'user:id,name,image,department_id',
            'user.department:id,title',
            'schedule:id,shift,start_time,end_time,checkin_consider_time',
            'user.attendanceConfig:id,user_id',
            'user.attendanceConfig.dutySchedules:id,shift,start_time,end_time',
        ])
            ->select('id', 'user_id', 'date', 'check_in', 'check_out', 'duty_schedule_id', 'checkin_status', 'checkout_status', 'late_duration', 'early_exit_duration', 'attendance_log', 'worked_time', 'break_time', 'over_time')
            ->whereDate('date', $today)
            ->get();

        return $this->todayAttendanceCache;
    }

    protected function getTodayUsersData()
    {
        if ($this->todayUsersCache !== null) {
            return $this->todayUsersCache;
        }

        $today = Carbon::now()->toDateString();

        $this->todayUsersCache = User::with([
            'department',
            'approvedLeaves' => function ($query) use ($today) {
                $query->whereDate('leave_from', '<=', $today)
                    ->whereDate('leave_to', '>=', $today);
            },
            'attendances' => function ($query) use ($today) {
                $query->whereDate('date', $today);
            },
        ])
            ->select('id', 'name', 'department_id', 'image')
            ->companyBranchFilter()
            ->get();

        return $this->todayUsersCache;
    }

    protected function todayPresentOptimized($attendanceData)
    {
        return $attendanceData
            ->where('check_in', '!=', null)
            ->sortByDesc('check_in')
            ->map(function ($item) {
                $scheduleStartTime = optional($item->schedule)->start_time;
                $checkInTime = $item->check_in;
                $considerMinutes = (int) (optional($item->schedule)->checkin_consider_time ?? 0);

                if ($scheduleStartTime && $checkInTime) {
                    $schedule = Carbon::parse($scheduleStartTime);
                    $checkin = Carbon::parse($checkInTime);

                    // 1. Before schedule start -> early
                    if ($checkin->lt($schedule)) {
                        $earlyDuration = $schedule->diff($checkin)->format('%H:%I:%S');
                        $item->variant = 'success';
                        $item->duration = '+'.timeInHourMinutes($earlyDuration);

                        // 2. After schedule start but within checkin_consider_time
                    } elseif ($checkin->between($schedule, $schedule->copy()->addMinutes($considerMinutes))) {
                        $item->variant = 'success';
                        $item->duration = 'On Time';

                        // 3. Otherwise -> late
                    } else {
                        $item->variant = 'destructive';
                        $item->duration = '-'.timeInHourMinutes($item->late_duration);
                    }
                }

                return $item;
            })
            ->values();
    }

    protected function todayAbsentOptimized($userData)
    {
        return $userData->filter(function ($user) {
            $hasAttendance = $user->attendances->isNotEmpty();
            $hasApprovedLeave = $user->approvedLeaves->isNotEmpty();

            return ! $hasAttendance && ! $hasApprovedLeave;
        })->values();
    }

    protected function todayLeaveOptimized($userData)
    {
        return $userData->filter(function ($user) {
            return $user->approvedLeaves->isNotEmpty();
        })->values();
    }

    protected function todayBreakOptimized($attendanceData)
    {
        $logs = collect();

        $attendancesWithLogs = $attendanceData->whereNotNull('attendance_log');

        foreach ($attendancesWithLogs as $attendance) {
            foreach ($attendance->attendance_log ?? [] as $log) {
                $log['user'] = $attendance->user;
                $logs->push($log);
            }
        }

        return $logs->sortByDesc(function ($item) {
            return strtotime($item['start_time']);
        })->values();
    }

    public function getDepartmentWiseAttendance()
    {
        $today = Carbon::now()->toDateString();

        $departments = $this->departmentModel
            ->select('id', 'title')
            ->where('status', 'active')
            ->with([
                'users' => function ($query) {
                    $query->isActive()
                        ->select('id', 'name', 'department_id');
                },
                'users.attendances' => function ($query) use ($today) {
                    $query->select('id', 'user_id', 'date', 'check_in', 'check_out')
                        ->whereDate('date', $today);
                },
                'users.approvedLeaves' => function ($query) use ($today) {
                    $query->select('id', 'user_id', 'leave_from', 'leave_to', 'status')
                        ->whereDate('leave_from', '<=', $today)
                        ->whereDate('leave_to', '>=', $today);
                },
            ])
            ->get();

        $departmentData = [];

        foreach ($departments as $department) {
            $totalEmployees = $department->users->count();

            $presentEmployees = $department->users->filter(function ($user) {
                $hasAttendance = $user->attendances->isNotEmpty();
                $notOnLeave = $user->approvedLeaves->isEmpty();

                return $hasAttendance && $notOnLeave;
            })->count();

            $percentage = $totalEmployees > 0 ? round(($presentEmployees / $totalEmployees) * 100) : 0;

            $departmentData[] = [
                'id' => $department->id,
                'title' => $department->title,
                'total_employees' => $totalEmployees,
                'present_employees' => $presentEmployees,
                'percentage' => $percentage,
            ];
        }

        usort($departmentData, function ($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });

        return $departmentData;
    }

    public function adminDashboard($request = null)
    {
        $authUser = Auth::user();
        $today = Carbon::now()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $data['totalEmployee'] = $this->userModel->isActive()->count();
        $data['totalDepartment'] = $this->departmentModel->where('status', 'active')->count();
        $data['totalBranch'] = $this->branchModel->where('status', 'active')->count();

        $data['totalSupportTicket'] = $this->supportTicketModel
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();
        $data['totalClaim'] = $this->expenseClaimModel
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'active')
            ->count();
        $data['totalLeaveRequest'] = $this->leaveRequestModel
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'approved')
            ->count();

        $data['totalShift'] = $this->dutyScheduleModel->where('status', 'active')->count();
        $data['totalFemaleEmployee'] = $this->userModel->where('gender', 'female')->where('status', 'permanent')->count();
        $data['totalMaleEmployee'] = $this->userModel->where('gender', 'male')->where('status', 'permanent')->count();
        $data['totalMarriedEmployee'] = $this->userInfoModel->where('marital_status', 'Married')->count();
        $data['totalUnMarriedEmployee'] = $this->userInfoModel->where('marital_status', 'Single')->count();

        $data['totalBloodGroup'] = $this->userInfoModel
            ->distinct('blood_group')
            ->count('blood_group');

        $data['totalAppointment'] = Appointment::count();

        $data['onTimeLeaveCount'] = $this->attendanceModel->whereDate('date', $today)
            ->whereNotNull('check_in')
            ->where('checkin_status', 'on_time')
            ->count();

        $data['presentCount'] = $this->attendanceModel->whereDate('date', $today)
            ->whereNotNull('check_in')
            ->count();

        $attendanceData = $this->getTodayAttendanceData();
        $userData = $this->getTodayUsersData();

        $todayLates = $this->todayLateOptimized($attendanceData);
        $todayAbsents = $this->todayAbsentOptimized($userData);
        $todayEarlyLeaves = $this->todayEarlyLeaveOptimized($attendanceData);
        $todayPresents = $this->todayPresentOptimized($attendanceData);
        $todayLeaves = $this->todayLeaveOptimized($userData);
        $todayBreaks = $this->todayBreakOptimized($attendanceData);

        $data['lateCount'] = $todayLates->count();
        $data['absentCount'] = $todayAbsents->count();
        $data['earlyLeaveCount'] = $todayEarlyLeaves->count();
        $data['pendingLeaveCount'] = LeaveRequest::where('status', 'pending')->count();

        $data['leaveCount'] = LeaveRequest::where('status', 'approved')
            ->whereDate('leave_from', '<=', $today)
            ->whereDate('leave_to', '>=', $today)
            ->count();

        $data['appointments'] = Appointment::select('id', 'start_time', 'title', 'date', 'location')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('appointment_with', $authUser->id)
            ->orderBy('date')
            ->get();

        $data['notices'] = Notice::select('id', 'title', 'date', 'attachment')
            ->whereHas('departments', fn ($q) => $q->where('department_id', $authUser->department_id))
            ->orderBy('date')
            ->get();

        $weekends = Weekend::get()->keyBy('name');

        // Week starts from Saturday
        $startDate = Carbon::now()->startOfWeek(Carbon::SATURDAY);

        $days = collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])->map(function ($dayName, $index) use ($startDate, $weekends) {
            return [
                'name' => ucfirst($dayName),
                'short' => ucfirst(substr($dayName, 0, 2)),
                'date' => $startDate->copy()->addDays($index)->format('d'),
                'is_weekend' => $weekends[$dayName]->is_weekend ?? false,
            ];
        });

        $data['days'] = $days;

        $data['todayLates'] = $todayLates;
        $data['todayEarlyLeaves'] = $todayEarlyLeaves;
        $data['todayAbsent'] = $todayAbsents;
        $data['todayPresents'] = $todayPresents;
        $data['todayLeaves'] = $todayLeaves;
        $data['todayBreaks'] = $todayBreaks;
        $data['todayActivityFeeds'] = $this->todayActivityFeedOptimized($attendanceData);

        // Get holiday data for calendar
        $data['holidays'] = $this->getHolidayData();
        $data['weekends'] = $this->getWeekendData();

        return $data;
    }

    protected function todayLateOptimized($attendanceData)
    {
        return $attendanceData
            ->where('checkin_status', 'late')
            ->whereNotNull('late_duration')
            ->where('late_duration', '!=', '00:00:00')
            ->values();
    }

    protected function todayEarlyLeaveOptimized($attendanceData)
    {
        return $attendanceData
            ->where('checkout_status', 'left_early')
            ->values();
    }

    protected function todayActivityFeedOptimized($attendanceData)
    {
        $logs = collect();

        $attendancesWithCheckIn = $attendanceData->whereNotNull('check_in');

        foreach ($attendancesWithCheckIn as $attendance) {
            $user = $attendance->user;

            // 1. Check-in
            if ($attendance->check_in) {
                $logs->push([
                    'type' => 'in',
                    'time' => $attendance->check_in,
                    'user' => $user,
                ]);
            }

            // 2. Break logs
            foreach ($attendance->attendance_log ?? [] as $log) {
                // Break start
                if (! empty($log['start_time'])) {
                    $logs->push([
                        'type' => 'break',
                        'time' => $attendance->date.' '.$log['start_time'],
                        'user' => $user,
                    ]);
                }

                // Break end (back)
                if (! empty($log['end_time'])) {
                    $logs->push([
                        'type' => 'back',
                        'time' => $attendance->date.' '.$log['end_time'],
                        'user' => $user,
                    ]);
                }
            }

            // 3. Check-out
            if ($attendance->check_out) {
                $logs->push([
                    'type' => 'out',
                    'time' => $attendance->check_out,
                    'user' => $user,
                ]);
            }
        }

        // Sort by time DESC
        return $logs->sortByDesc(fn ($log) => strtotime($log['time']))->values();
    }

    public function todayLate()
    {
        return $this->todayLateOptimized($this->getTodayAttendanceData());
    }

    public function todayEarlyLeave()
    {
        return $this->todayEarlyLeaveOptimized($this->getTodayAttendanceData());
    }

    public function todayActivity()
    {
        $attendanceData = $this->getTodayAttendanceData();
        $todayPresents = $this->todayPresentOptimized($attendanceData);
        $todayBreaks = $this->todayBreakOptimized($attendanceData);

        $todayPresentHtml = view('backend.dashboard.inc.today.present_activity', compact('todayPresents'))->render();
        $todayBreakHtml = view('backend.dashboard.inc.today.break_activity', compact('todayBreaks'))->render();

        return [
            'today_present_html' => $todayPresentHtml,
            'today_break_html' => $todayBreakHtml,
        ];
    }

    protected function todayPresent()
    {
        return $this->todayPresentOptimized($this->getTodayAttendanceData());
    }

    protected function todayAbsent()
    {
        return $this->todayAbsentOptimized($this->getTodayUsersData());
    }

    protected function todayLeave()
    {
        return $this->todayLeaveOptimized($this->getTodayUsersData());
    }

    protected function todayBreak()
    {
        return $this->todayBreakOptimized($this->getTodayAttendanceData());
    }

    protected function todayActivityFeed()
    {
        return $this->todayActivityFeedOptimized($this->getTodayAttendanceData());
    }
}
