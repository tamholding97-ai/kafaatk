<?php

namespace App\Repositories;

use App\Models\Attendance\Attendance;
use App\Models\Attendance\Weekend;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Modules\Tardy\Models\TardyRecord;

class DutyCalendarRepository
{
    public function getDutyCalendar($userId, $startDate = null, $endDate = null): array
    {
        if (! $userId) {
            return [];
        }

        if (! $startDate || ! $endDate) {
            $now = Carbon::now();

            $startDate = $now->copy()->startOfMonth();
            $endDate = $now->copy()->endOfMonth();
        } else {
            $startDate = Carbon::parse($startDate);
            $endDate = Carbon::parse($endDate);
        }

        $mapData = [];

        $user = User::with(['dutySchedules', 'department'])->find($userId);

        if (! $user) {
            throwException('User not found!');
        }

        $weekendNames = @$user->attendanceConfig->weekends ?? Weekend::where('is_weekend', 1)->pluck('name')->toArray();

        $dayIndexes = [
            'sunday' => 0,
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
        ];

        $weekendIndexes = collect($weekendNames)
            ->map(fn ($day) => $dayIndexes[strtolower($day)] ?? null)
            ->filter(fn ($value) => $value !== null)
            ->values()
            ->toArray();

        $holidayDates = $user->department
            ? $user->department->holidays()
                ->whereBetween('date', [$startDate, $endDate])
                ->get()
                ->mapWithKeys(fn ($holiday) => [
                    $holiday->date->toDateString() => [
                        'holiday_id' => $holiday->id,
                        'title' => $holiday->title,
                    ],
                ])
            : collect();

        $defaultShift = $user->dutySchedules->first();

        // Calculate total days (inclusive)
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $monthNumber = $startDate->format('m');
        $year = $endDate->format('Y');

        for ($day = 1; $day <= $totalDays; $day++) {
            $date = Carbon::create($year, $monthNumber, $day);
            $dateStr = $date->toDateString();

            $event = [
                'date' => $dateStr,
                'start' => $dateStr,
                'end' => $dateStr,
                'duty_schedule_id' => null,
                'is_editable' => true,
            ];

            if (in_array($date->dayOfWeek, $weekendIndexes)) {
                $mapData[] = array_merge($event, [
                    'title' => 'Weekend',
                    'color' => '#dc3545',
                    'is_weekend' => true,
                ]);

                continue;
            }

            $holiday = $holidayDates->get($dateStr);

            if ($holiday) {
                $mapData[] = array_merge($event, [
                    'title' => $holiday['title'],
                    'color' => '#dc3545',
                    'holiday_id' => $holiday['holiday_id'],
                ]);

                continue;
            }

            $approvedLeaves = collect($user->approvedLeaveDates())
                ->filter(fn ($leave) => Carbon::parse($leave['date'])->between($startDate, $endDate))
                ->keyBy('date');

            if ($approvedLeaves->has($dateStr)) {
                $mapData[] = array_merge($event, [
                    'title' => 'Leave',
                    'color' => '#dc3545',
                    'is_leave' => true,
                ]);

                continue;
            }

            if ($defaultShift) {
                $mapData[] = array_merge($event, [
                    'title' => "{$defaultShift->shift} (".formatTime($defaultShift->start_time).' - '.formatTime($defaultShift->end_time).')',
                    'color' => '',
                    'duty_schedule_id' => $defaultShift->id,
                    'start_time' => formatTime($defaultShift->start_time),
                    'end_time' => formatTime($defaultShift->end_time),
                    'hour' => $defaultShift->hour,
                    'is_weekend' => false,
                ]);
            }
        }

        return $mapData;
    }

    public function getAttendanceSummary($userId, $startDate = null, $endDate = null, $isForceGenerate = false)
    {
        $today = Carbon::today()->toDateString();

        // Duty Calendar as a collection
        $dutyCalendars = collect($this->getDutyCalendar($userId, $startDate, $endDate));

        // All duty schedule dates (where duty_schedule_id is present)
        $dutyScheduleDatesAll = $dutyCalendars
            ->whereNotNull('duty_schedule_id')
            ->pluck('date')
            ->map(fn ($d) => (string) $d)
            ->values();

        // Duty schedule dates up to today (<= today)
        $dutyScheduleDatesUpToToday = $dutyScheduleDatesAll
            ->filter(fn ($d) => $d <= $today)
            ->values();

        // Duty schedule dates after today (> today) -> force attendance
        $dutyScheduleDatesAfterToday = $dutyScheduleDatesAll
            ->filter(fn ($d) => $d > $today)
            ->values();

        // Weekend count
        $weekendCount = $dutyCalendars->where('is_weekend', true)->count();

        // Present dates take from attendance)
        $attendanceDates = Attendance::where('user_id', $userId)
            ->whereBetween('date', [$startDate, $today])
            ->pluck('date')
            ->map(fn ($d) => (string) $d)
            ->unique()
            ->values();

        // Approved leaves within the period (overlapping the period)
        $approvedLeaves = LeaveRequest::where('user_id', $userId)
            ->where('status', 'approved')
            ->where('leave_from', '>=', $startDate)
            ->where('leave_to', '<=', $endDate)
            ->get();

        $totalApprovedLeave = $approvedLeaves->sum('days');
        $totalPaidLeave = $approvedLeaves->where('force_paid_leave', 0)->sum('days');
        $totalForcePaidLeave = $approvedLeaves->where('force_paid_leave', 1)->sum('days');

        // Absent calculation up to today
        // It will be absent when duty_schedule_id exists for that date and no attendance exists for same date.
        $absentDates = $dutyScheduleDatesUpToToday->diff($attendanceDates)->values();

        // Force attendance: duty days after today
        $totalForceAttendance = $dutyScheduleDatesAfterToday->count();

        // Tardy count within the date range
        $tardyCount = 0;
        if (isModuleActive('Tardy')) {
            $tardyCount = TardyRecord::where('user_id', $userId)
                ->whereBetween('date', [$startDate, $endDate])
                ->count();
        }

        // Total working days = duty schedule dates + approved leaves
        $totalWorkingDays = $dutyScheduleDatesAll->count() + $totalApprovedLeave;

        if ($isForceGenerate) {
            $totalAbsent = $absentDates->count();
            $totalPresent = $attendanceDates->count() + $totalForceAttendance;
        } else {
            $totalAbsent = $absentDates->count() + $totalForceAttendance;
            $totalPresent = $attendanceDates->count();
            $totalForceAttendance = 0;
        }

        return [
            'total_days' => $totalWorkingDays + $weekendCount,
            'total_weekend' => $weekendCount,
            'total_working_days' => $totalWorkingDays,
            'total_absent' => $totalAbsent,
            'total_present' => $totalPresent,
            'total_attendance' => $attendanceDates->count(),
            'total_force_attendance' => $totalForceAttendance,
            'total_approved_leave' => $totalApprovedLeave,
            'total_paid_leave' => $totalPaidLeave,
            'total_force_paid_leave' => $totalForcePaidLeave,
            'total_tardy' => $tardyCount,
        ];
    }
}
