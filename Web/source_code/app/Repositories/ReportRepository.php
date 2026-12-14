<?php

namespace App\Repositories;

use App\Facades\Pdf;
use App\Models\Attendance\Attendance;
use App\Models\Attendance\Weekend;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Exception;
use Illuminate\Support\Facades\Auth;

class ReportRepository
{
    public function __construct(
        protected LeaveRequest $leaveRequestModel,
        protected Attendance $attendanceModel,
        protected User $userModel,
        protected Weekend $weekendModel,
        protected Holiday $holidayModel
    ) {}

    public function employees()
    {
        return $this->userModel
            ->select('id', 'name', 'department_id', 'designation_id')
            ->companyBranchFilter()
            ->isActive()
            ->get();
    }

    public function department()
    {
        return Department::active()->select('id', 'title')->get();
    }

    public function leaveReport($request, $fields = ['*'])
    {
        return $this->leaveRequestModel->select($fields)
            ->latest()
            ->with([
                'applicant:id,name,designation_id',
                'applicant.designation:id,title',
                'type',
                'referredTo:id,name',
            ])
            ->when($request->search, function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereHas('applicant', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                            ->orWhereHas('designation', function ($q3) use ($search) {
                                $q3->where('title', 'like', "%{$search}%");
                            });
                    });
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->paginate($request->limit ?? 10);
    }

    // public function attendanceReport($request)
    // {
    //     $userId = $request->user_id;
    //     $month = $request->month ? Carbon::parse($request->month) : now();

    //     $startOfMonth = $month->copy()->startOfMonth();
    //     $endOfMonth = $month->copy()->endOfMonth();

    //     $weekendDays = cache()->remember('weekend_days', 3600, function () {
    //         return $this->weekendModel
    //             ->where('is_weekend', 1)
    //             ->pluck('name')
    //             ->map(fn($d) => strtolower($d))
    //             ->toArray();
    //     });

    //     $holidays = $this->holidayModel
    //         ->select('date')
    //         ->whereBetween('date', [$startOfMonth, $endOfMonth])
    //         ->pluck('date')
    //         ->map(fn($d) => Carbon::parse($d)->toDateString())
    //         ->flip();

    //     $usersQuery = $this->userModel
    //         ->with('salaryConfig')
    //         ->select(['id', 'name', 'employee_id', 'image'])
    //         ->isActive()
    //         ->companyBranchFilter();

    //     if ($userId) {
    //         $usersQuery->where('id', $userId);
    //     }

    //     $usersPaginated = $usersQuery->paginate($request->limit ?? 10);
    //     $userIds = $usersPaginated->pluck('id');

    //     if ($userIds->isEmpty()) {
    //         return $usersPaginated;
    //     }

    //     $attendances = $this->attendanceModel
    //         ->select('user_id', 'date')
    //         ->whereIn('user_id', $userIds)
    //         ->whereBetween('date', [$startOfMonth, $endOfMonth])
    //         ->get()
    //         ->groupBy('user_id')
    //         ->map(fn($rows) => $rows->pluck('date')->map(fn($d) => Carbon::parse($d)->toDateString())->flip());

    //     $leaves = $this->leaveRequestModel
    //         ->select('user_id', 'leave_from', 'leave_to')
    //         ->whereIn('user_id', $userIds)
    //         ->where('status', 'approved')
    //         ->where('leave_from', '<=', $endOfMonth)
    //         ->where('leave_to', '>=', $startOfMonth)
    //         ->get()
    //         ->groupBy('user_id');

    //     $period = CarbonPeriod::create($startOfMonth, $endOfMonth);

    //     $report = $usersPaginated->getCollection()->map(function ($user) use ($attendances, $leaves, $period, $weekendDays, $holidays, $month) {
    //         $days = [];
    //         $userAttendances = $attendances->get($user->id, collect());
    //         $userLeaves = $leaves->get($user->id, collect());

    //         $totalAbsent = 0;
    //         $totalPresent = 0;
    //         $totalLeave = 0;

    //         foreach ($period as $date) {
    //             $dateStr = $date->toDateString();
    //             $dayName = strtolower($date->format('l'));
    //             $status = 'A';
    //             $class = 'text-danger';

    //             if ($date->isAfter(Carbon::today())) {
    //                 $status = '-';
    //                 $class = '';
    //             } elseif (isset($holidays[$dateStr])) {
    //                 $status = 'H';
    //                 $class = 'text-info';
    //             } elseif (in_array($dayName, $weekendDays)) {
    //                 $status = 'W';
    //                 $class = 'text-secondary';
    //             } elseif (isset($userAttendances[$dateStr])) {
    //                 $status = 'P';
    //                 $class = 'text-success';
    //                 $totalPresent++;
    //             } elseif ($userLeaves->contains(fn($leave) => $date->between($leave->leave_from, $leave->leave_to))) {
    //                 $status = 'L';
    //                 $class = 'text-warning';
    //                 $totalLeave++;
    //             } else {
    //                 $totalAbsent++;
    //             }

    //             $days[] = [
    //                 'status' => $status,
    //                 'class' => $class,
    //             ];
    //         }

    //         return [
    //             'user_id' => $user->id,
    //             'name' => $user->name,
    //             'employee_id' => $user->employee_id,
    //             'image' => $user->image,
    //             'month' => $month->format('F Y'),
    //             'days' => $days,
    //             'total_absent' => $totalAbsent,
    //             'total_present' => $totalPresent,
    //             'total_leave' => $totalLeave,
    //         ];
    //     });

    //     $usersPaginated->setCollection($report);

    //     return $usersPaginated;
    // }

    public function attendanceReport($request)
    {
        $userId = $request->user_id;
        $month = $request->month ? Carbon::parse($request->month) : now();

        $startOfMonth = $month->copy()->startOfMonth();
        $endOfMonth = $month->copy()->endOfMonth();

        $weekendDays = cache()->remember('weekend_days', 3600, function () {
            return $this->weekendModel
                ->where('is_weekend', 1)
                ->pluck('name')
                ->map(fn ($d) => strtolower($d))
                ->toArray();
        });

        $holidays = $this->holidayModel
            ->select('date')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $usersQuery = $this->userModel
            ->with('salaryConfig')
            ->select(['id', 'name', 'employee_id', 'image'])
            ->isActive()
            ->companyBranchFilter();

        if ($userId) {
            $usersQuery->where('id', $userId);
        }

        $usersPaginated = $usersQuery->paginate($request->limit ?? 10);
        $userIds = $usersPaginated->pluck('id');

        if ($userIds->isEmpty()) {
            return $usersPaginated;
        }

        $attendances = $this->attendanceModel
            ->select('user_id', 'date')
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('user_id')
            ->map(
                fn ($rows) => $rows->pluck('date')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->flip()
            );

        $leaves = $this->leaveRequestModel
            ->select('user_id', 'leave_from', 'leave_to')
            ->whereIn('user_id', $userIds)
            ->where('status', 'approved')
            ->where('leave_from', '<=', $endOfMonth)
            ->where('leave_to', '>=', $startOfMonth)
            ->get()
            ->groupBy('user_id');

        $periodDates = collect(CarbonPeriod::create($startOfMonth, $endOfMonth))
            ->map(fn ($d) => $d->copy());

        $report = $usersPaginated->getCollection()->map(
            function ($user) use ($attendances, $leaves, $periodDates, $weekendDays, $holidays, $month) {

                $days = [];
                $notJoinedDays = 0;

                $userAttendances = $attendances->get($user->id, collect());
                $userLeaves = $leaves->get($user->id, collect());

                // 🚨 Joining Date from salaryConfig
                $joiningDate = optional($user->salaryConfig)->joining_date
                    ? Carbon::parse($user->salaryConfig->joining_date)
                    : null;

                // 🚀 Convert leave ranges → flat date lookup
                $leaveDates = collect();
                foreach ($userLeaves as $leave) {

                    $start = Carbon::parse($leave->leave_from);
                    $end = Carbon::parse($leave->leave_to);

                    while ($start->lte($end)) {
                        $leaveDates->push($start->toDateString());
                        $start->addDay();
                    }
                }
                $leaveDates = $leaveDates->flip();

                $totalAbsent = 0;
                $totalPresent = 0;
                $totalLeave = 0;

                foreach ($periodDates as $date) {

                    $dateStr = $date->toDateString();
                    $dayName = strtolower($date->format('l'));

                    // 🚨 Before Joining
                    if ($joiningDate && $date->lt($joiningDate)) {
                        $notJoinedDays++;

                        continue;
                    }

                    $status = 'A';
                    $class = 'text-danger';

                    if ($date->isAfter(today())) {
                        $status = '-';
                        $class = '';
                    } elseif (isset($holidays[$dateStr])) {
                        $status = 'H';
                        $class = 'text-info';
                    } elseif (in_array($dayName, $weekendDays)) {
                        $status = 'W';
                        $class = 'text-secondary';
                    } elseif (isset($userAttendances[$dateStr])) {
                        $status = 'P';
                        $class = 'text-success';
                        $totalPresent++;
                    } elseif (isset($leaveDates[$dateStr])) {
                        $status = 'L';
                        $class = 'text-warning';
                        $totalLeave++;
                    } else {
                        $totalAbsent++;
                    }

                    $days[] = [
                        'status' => $status,
                        'class' => $class,
                    ];
                }

                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'employee_id' => $user->employee_id,
                    'image' => $user->image,
                    'month' => $month->format('F Y'),
                    'not_joined_days' => $notJoinedDays,
                    'days' => $days,
                    'total_absent' => $totalAbsent,
                    'total_present' => $totalPresent,
                    'total_leave' => $totalLeave,
                ];
            }
        );

        $usersPaginated->setCollection($report);

        return $usersPaginated;
    }

    public function attendanceDetails($request, $fields = ['*'])
    {
        $userId = $request->user_id;
        $month = $request->month ? Carbon::createFromFormat('Y-m', $request->month) : now();

        $startOfMonth = $month->copy()->startOfMonth()->toDateString();
        $endOfMonth = $month->copy()->endOfMonth()->toDateString();

        $weekendDays = $this->weekendModel
            ->where('is_weekend', 1)
            ->pluck('name')
            ->map(fn ($d) => strtolower($d))
            ->toArray();

        $holidays = $this->holidayModel
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $usersQuery = $this->userModel->select($fields)->isActive()->companyBranchFilter();
        if ($userId) {
            $usersQuery->where('id', $userId);
        }

        $usersPaginated = $usersQuery->paginate($request->limit ?? 10);
        $userIds = $usersPaginated->pluck('id');

        $attendances = $this->attendanceModel
            ->select('user_id', 'date', 'check_in', 'check_out', 'stay_time', 'late_duration', 'early_exit_duration', 'worked_time')
            ->whereIn('user_id', $userIds)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->whereHas('user', fn ($q) => $q->companyBranchFilter())
            ->get()
            ->groupBy('user_id')
            ->map(function ($rows) {
                return $rows->mapWithKeys(function ($row) {
                    $date = Carbon::parse($row->date)->toDateString();

                    return [
                        $date => [
                            'user_id' => $row->user_id,
                            'date' => $date,
                            'check_in' => $row->check_in ? Carbon::parse($row->check_in)->format('H:i:s') : null,
                            'check_out' => $row->check_out ? Carbon::parse($row->check_out)->format('H:i:s') : null,
                            /*
                             * Already "HH:MM:SS" in the database, so pass it
                             * through rather than round-tripping it through
                             * Carbon. Carbon::parse() throws on a duration of
                             * 24 hours or more ("27:29:00"), which is exactly
                             * what a forgotten check-out produces - and it
                             * made the report 500 for the same rows that could
                             * not be checked out.
                             */
                            'stay_time' => $row->stay_time ?: null,
                            'late_duration' => $row->late_duration ?: null,
                            'early_exit_duration' => $row->early_exit_duration ?: null,
                            'worked_time' => $row->worked_time ?: null,
                        ],
                    ];
                });
            });

        $leaves = $this->leaveRequestModel
            ->whereIn('user_id', $userIds)
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('leave_from', [$startOfMonth, $endOfMonth])
                    ->orWhereBetween('leave_to', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($nested) use ($startOfMonth, $endOfMonth) {
                        $nested->where('leave_from', '<=', $startOfMonth)
                            ->where('leave_to', '>=', $endOfMonth);
                    });
            })
            ->get()
            ->groupBy('user_id');

        $period = CarbonPeriod::create($startOfMonth, $endOfMonth);

        $report = $usersPaginated->getCollection()->map(function ($user) use ($attendances, $leaves, $period, $weekendDays, $holidays) {
            $days = [];
            $userAttendances = $attendances->get($user->id, collect());
            $userLeaves = $leaves->get($user->id, collect());

            foreach ($period as $date) {
                $dateStr = $date->toDateString();
                $dayName = strtolower($date->format('l'));

                if (isset($holidays[$dateStr])) {
                    $days[$dateStr] = ['status' => 'Holiday'];
                } elseif (in_array($dayName, $weekendDays)) {
                    $days[$dateStr] = ['status' => 'Weekend'];
                } elseif (isset($userAttendances[$dateStr])) {
                    $days[$dateStr] = $userAttendances[$dateStr];
                } elseif ($userLeaves->contains(fn ($leave) => $date->between($leave->leave_from, $leave->leave_to))) {
                    $days[$dateStr] = ['status' => 'Leave'];
                } else {
                    $days[$dateStr] = ['status' => 'Absent'];
                }
            }

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'employee_id' => $user->employee_id,
                'image' => $user->image,
                'month' => $period->first()->format('F Y'),
                'days' => $days,
            ];
        });

        $usersPaginated->setCollection($report);

        return $usersPaginated;
    }

    public function processChronologicalDays($collection)
    {
        $firstEmployee = $collection->first();
        if (! $firstEmployee || ! isset($firstEmployee['days'])) {
            return [];
        }

        $days = $firstEmployee['days'];
        $chronologicalDays = [];

        foreach ($days as $date => $dayData) {
            $carbonDate = Carbon::parse($date);

            if (isset($dayData['status'])) {
                if ($dayData['status'] === 'Weekend') {
                    $chronologicalDays[$date] = [
                        'type' => 'weekend',
                        'date' => $date,
                        'formatted_date' => $carbonDate->format('d M Y'),
                        'day_indicator' => 'W',
                    ];
                } elseif ($dayData['status'] === 'Holiday') {
                    $chronologicalDays[$date] = [
                        'type' => 'holiday',
                        'date' => $date,
                        'formatted_date' => $carbonDate->format('d M Y'),
                        'day_indicator' => 'H',
                    ];
                }
            } else {
                $chronologicalDays[$date] = [
                    'type' => 'regular',
                    'date' => $date,
                    'formatted_date' => $carbonDate->format('d F Y'),
                ];
            }
        }

        ksort($chronologicalDays);

        return $chronologicalDays;
    }

    public function processEmployeeStats($collection)
    {
        $employeeStats = [];

        foreach ($collection as $employee) {
            $totalAbsent = 0;
            $totalPresent = 0;
            $employeeDays = $employee['days'];

            foreach ($employeeDays as $dayData) {
                if (isset($dayData['status'])) {
                    if ($dayData['status'] === 'Absent') {
                        $totalAbsent++;
                    } elseif (
                        $dayData['status'] === 'Weekend' ||
                        $dayData['status'] === 'Holiday'
                    ) {
                        continue;
                    } elseif (
                        $dayData['status'] === 'Present' ||
                        (isset($dayData['check_in']) && $dayData['check_in'])
                    ) {
                        $totalPresent++;
                    }
                } else {
                    $totalPresent++;
                }
            }

            /*
             * Was: asset('storage/'.$file), with an asset('assets/images/avatar.png')
             * fallback that does not exist in public/.
             *
             * Under tenancy that produced https://<tenant>/storage/<file>, which
             * the public/storage symlink maps to CENTRAL storage - so it could
             * never serve a tenant's file, and would serve the platform's file
             * if one happened to share the name. Nothing reads this key today,
             * which is the only reason it was not a live bug; getFilePath() is
             * the app's own idiom and is correct per tenant.
             */
            $imageUrl = getFilePath($employee['image'] ?? null, 'avatar');

            $employeeStats[$employee['user_id']] = [
                'totalAbsent' => $totalAbsent,
                'totalPresent' => $totalPresent,
                'imageUrl' => $imageUrl,
            ];
        }

        return $employeeStats;
    }

    public function monthlyTimeSheet($request)
    {
        $employeeId = $request->get('employee_id') ?? Auth::id();

        $month = $request->month ? Carbon::parse($request->month) : now();

        $startOfMonth = $month->copy()->startOfMonth();
        $endOfMonth = $month->copy()->endOfMonth();

        $weekendDays = $this->weekendModel
            ->where('is_weekend', 1)
            ->pluck('name')
            ->map(fn ($d) => strtolower($d))
            ->toArray();

        $holidays = $this->holidayModel
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $user = $this->userModel
            ->select('id', 'name', 'designation_id', 'image')
            ->with([
                'designation:id,title',
                'attendances' => function ($query) use ($startOfMonth, $endOfMonth) {
                    $query->select('id', 'user_id', 'date', 'check_in', 'check_out', 'stay_time', 'worked_time', 'break_time', 'late_duration', 'early_exit_duration', 'check_in_info', 'check_out_info', 'attendance_log')
                        ->whereBetween('date', [$startOfMonth, $endOfMonth])
                        ->orderBy('date');
                },
                'approvedLeaves' => function ($query) use ($startOfMonth, $endOfMonth) {
                    $query->select('id', 'user_id', 'reason', 'leave_from', 'leave_to')
                        ->where('status', 'approved')
                        ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                            $q->whereBetween('leave_from', [$startOfMonth, $endOfMonth])
                                ->orWhereBetween('leave_to', [$startOfMonth, $endOfMonth])
                                ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                                    $q2->where('leave_from', '<=', $startOfMonth)
                                        ->where('leave_to', '>=', $endOfMonth);
                                });
                        });
                },
            ])
            ->where('id', $employeeId)
            ->first();

        if (! $user) {
            return null;
        }

        $attendanceMap = $user->attendances->keyBy('date');
        $leaveMap = collect();

        foreach ($user->approvedLeaves as $leave) {
            $leaveStart = Carbon::parse($leave->leave_from);
            $leaveEnd = Carbon::parse($leave->leave_to);

            for ($date = $leaveStart->copy(); $date->lte($leaveEnd); $date->addDay()) {
                $leaveMap->put($date->toDateString(), $leave);
            }
        }

        $data = [];
        $totalWorkedMinutes = 0;
        $totalWorkingDays = 0;
        $totalPossibleWorkingDays = 0;

        $period = CarbonPeriod::create($startOfMonth, $endOfMonth);

        foreach ($period as $day) {
            $dayName = strtolower($day->format('l'));
            $dateString = $day->toDateString();
            $isWeekend = in_array($dayName, $weekendDays);
            $isHoliday = isset($holidays[$dateString]);

            if (! $isWeekend && ! $isHoliday) {
                $totalPossibleWorkingDays++;
            }

            $attendance = $attendanceMap->get($dateString);
            $leave = $leaveMap->get($dateString);
            $isLeave = $leave ? true : false;

            if ($attendance && $attendance->stay_time) {

                if (preg_match('/(\d+):(\d+):(\d+)/', $attendance->stay_time, $matches)) {
                    $hours = (int) $matches[1];
                    $minutes = (int) $matches[2];
                    $seconds = (int) $matches[3];

                    if (! $isWeekend && ! $isHoliday) {
                        $totalWorkedMinutes += ($hours * 60) + $minutes + ($seconds / 60);
                        $totalWorkingDays++;
                    }
                }
            }

            if (! $isWeekend) {
                $data[] = [
                    'day' => $day->format('l'),
                    'date' => formatDate($day->format('Y-m-d')),
                    'check_in' => $this->formatCheckTime($attendance->check_in ?? '--'),
                    'check_out' => $this->formatCheckTime($attendance->check_out ?? '--'),
                    'stay_time' => $this->formatTimeString($attendance->stay_time ?? '--'),
                    'break_time' => $this->formatTimeString($attendance->break_time ?? '--'),
                    'break_count' => $attendance?->attendance_log ? count($attendance->attendance_log) : 0,
                    'worked_time' => $this->formatTimeString($attendance->worked_time ?? '--'),
                    'late_time' => $this->formatTimeString($attendance->late_duration ?? '--'),
                    'late_reason' => $attendance->check_in_info['reason'] ?? null,
                    'early_exit_time' => $this->formatTimeString($attendance->early_exit_duration ?? '--'),
                    'early_exit_reason' => $attendance->check_out_info['reason'] ?? null,
                    'is_holiday' => $isHoliday,
                    'is_leave' => $isLeave,
                ];
            }
        }

        $attendancePercentage = $totalPossibleWorkingDays > 0
            ? round(($totalWorkingDays / $totalPossibleWorkingDays) * 100, 2)
            : 0;

        $totalHours = intdiv($totalWorkedMinutes, 60);
        $totalMinutes = $totalWorkedMinutes % 60;

        $totalPossibleMinutes = $totalPossibleWorkingDays * 8 * 60;
        $possibleHours = intdiv($totalPossibleMinutes, 60);
        $possibleMinutes = $totalPossibleMinutes % 60;

        $dutySchedule = $user->dutySchedules->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $user->avatar,
            'designation' => $user->designation->title ?? 'N/A',
            'month' => $month->format('F Y'),
            'duty_schedule' => @$dutySchedule->shift.' ('.formatTime(@$dutySchedule->start_time).' - '.formatTime(@$dutySchedule->end_time).')',
            'attendance' => $attendancePercentage,
            'total_working_hours' => "{$totalHours}H:{$totalMinutes}M / {$possibleHours}H:{$possibleMinutes}M",
            'total_working_days' => "{$totalWorkingDays} days / {$totalPossibleWorkingDays} days",
            'data' => $data,
        ];
    }

    private function formatCheckTime($timeString, $default = '--')
    {
        if (! $timeString || $timeString === '--') {
            return $default;
        }

        try {
            if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2}:\d{2})/', $timeString, $matches)) {
                $time = Carbon::parse($matches[2]);

                return formatTime($time->format('H:i:s'));
            } elseif (preg_match('/(\d{2}):(\d{2}):(\d{2})/', $timeString, $matches)) {
                $time = Carbon::parse($matches[0]);

                return formatTime($time->format('H:i:s'));
            } else {
                return $default;
            }
        } catch (Exception $e) {
            return $default;
        }
    }

    private function formatTimeString($timeString, $default = '--')
    {
        if (! $timeString || $timeString === '--') {
            return $default;
        }

        try {
            if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2}:\d{2})/', $timeString, $matches)) {
                $time = Carbon::parse($matches[2]);
                $hours = $time->hour;
                $minutes = $time->minute;
            } elseif (preg_match('/(\d{2}):(\d{2}):(\d{2})/', $timeString, $matches)) {
                $hours = (int) $matches[1];
                $minutes = (int) $matches[2];
            } else {
                return $default;
            }

            if ($hours > 0) {
                return $minutes > 0 ? "{$hours} H {$minutes} M" : "{$hours} H";
            } else {
                return $minutes > 0 ? "{$minutes} M" : '0 M';
            }
        } catch (Exception $e) {
            return $default;
        }
    }

    public function downloadPDF($request)
    {
        $collection = $this->monthlyTimeSheet($request);

        $pdf = Pdf::setOptions(['isRemoteEnabled' => true])->loadView('reports.monthly_timesheet_pdf', compact('collection'));

        return $pdf->download('monthly-timesheet.pdf');
    }
}
