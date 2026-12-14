<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Models\Attendance\Attendance;
use App\Repositories\DashboardRepository;
use App\Repositories\NoticeRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        protected NoticeRepository $repository,
        protected Attendance $attendanceModel,
        protected DashboardRepository $dashboardRepository,
    ) {}

    public function statistic(Request $request)
    {
        $today = Carbon::now()->toDateString();
        $todayAttendance = $this->attendanceModel->whereDate('date', $today)
            ->where('user_id', Auth::id())
            ->first();

        $monthlyAttendanceSummary = $this->dashboardRepository->monthlyAttendanceSummary();
        $currentMonthLeave = $this->dashboardRepository->currentMonthLeave();
        $leaveSummary = Auth::user()->leaveSummary();

        $dutySchedule = Auth::user()->attendanceConfig->dutySchedules->first();

        $data = [
            'duty_schedule_info' => [
                'shift' => $dutySchedule->shift,
                'start_time' => formatTime($dutySchedule->start_time),
                'end_time' => formatTime($dutySchedule->end_time),
                'checkin_consider_time' => $dutySchedule->checkin_consider_time,
                'early_checkin_buffer' => $dutySchedule->early_checkin_buffer,
                'checkout_consider_time' => $dutySchedule->checkout_consider_time,
                'hour' => $dutySchedule->hour,
                'max_over_time' => $dutySchedule->max_over_time,
            ],
            'check_in_info' => [
                'check_in_time' => $todayAttendance ? formatTime(date('H:i:s', strtotime(@$todayAttendance->check_in))) : formatTime(date('H:i:s', strtotime(now()))),
                'working_time' => $this->getTodayWorkingTime($todayAttendance),
                'status' => $todayAttendance ? $todayAttendance->status : 'not_checkin',
            ],
            'break_info' => [
                'start_time' => $this->getBreakStartTime($todayAttendance),
                'total_break' => $this->getTodayWorkingTime($todayAttendance, 'break_time'),
                'is_in_break' => $todayAttendance && (($todayAttendance->status == 'break' ? true : false)),
            ],
            'leave_info' => [
                'total_leave' => $leaveSummary->sum('assigns_days'),
                'total_leave_taken' => $leaveSummary->sum('approved_days'),
            ],
            'today_time_log' => [
                'late_in_time' => timeInHourMinutes(@$todayAttendance->late_duration),
                'early_in_time' => timeInHourMinutes(@$todayAttendance->early_exit_duration),
                'break_time' => timeInHourMinutes(@$todayAttendance->break_time),
                'total_working_time' => timeInHourMinutes(@$todayAttendance->worked_time),
            ],
            'current_month_report' => [
                'total_present' => $monthlyAttendanceSummary->total_present,
                'total_stay_time' => timeInHourMinutes($monthlyAttendanceSummary->total_stay_time),
                'total_break_time' => timeInHourMinutes(@$monthlyAttendanceSummary->total_break_time),
                'total_worked_time' => timeInHourMinutes($monthlyAttendanceSummary->total_worked_time),
                'total_overtime' => timeInHourMinutes(@$monthlyAttendanceSummary->total_over_time),
                'total_late_time' => timeInHourMinutes(@$monthlyAttendanceSummary->total_late_time),
                'total_early_exit_time' => timeInHourMinutes(@$monthlyAttendanceSummary->total_early_exit_time),
                'total_leaves' => $currentMonthLeave,
            ],
            'unread_notification_count' => Auth::user()->unreadNotifications()->count(),

            /*
             * Whether this employee must take a selfie to clock in.
             *
             * The app has had a complete selfie flow all along - camera screen,
             * preview, retake, confirm - gated on exactly this key:
             *
             *     selfieBasedAttendance: json["selfie_based_attendance"]
             *
             * It was never sent. The string "selfie" appeared nowhere in this
             * module, so the app read null, `null == true` was false, and every
             * check-in went straight through with no camera - on workspaces
             * where selfie attendance was switched on and correctly saved.
             *
             * Per USER, not per workspace: attendance_method lives on
             * attendance_configurations, so one employee can be selfie-based
             * while a colleague is not.
             */
            'selfie_based_attendance' => isEnabledSelfieBaseAttendance(),
        ];

        return successResponse('Dashboard Data', $data);
    }

    private function getTodayWorkingTime($todayAttendance, $type = 'working_time')
    {
        $totalMinutes = 0;
        $hours = 0;
        $minutes = 0;

        if ($todayAttendance) {
            $schedule_start_time = $todayAttendance->check_in_info['schedule_start_time'] ?? '00:00:00';
            $schedule_end_time = $todayAttendance->check_in_info['schedule_end_time'] ?? '23:59:59';

            $attendanceDate = @$todayAttendance->check_in ? Carbon::parse($todayAttendance->check_in)->startOfDay() : Carbon::now()->startOfDay();

            $scheduleStart = $this->parseTime($schedule_start_time, $attendanceDate);
            $scheduleEnd = $this->parseTime($schedule_end_time, $attendanceDate);

            $attendance = collect($todayAttendance->attendance_log ?? []);
            $breaks = $attendance->filter(fn ($log) => $log['type'] === 'break')->sortBy('start_time')->values();

            $firstStart = @$todayAttendance->check_in ? $this->parseTime($todayAttendance->check_in, $attendanceDate) : $scheduleStart;
            $checkOut = @$todayAttendance->check_out ? $this->parseTime($todayAttendance->check_out, $attendanceDate) : null;

            if (! $checkOut && isset($todayAttendance->check_in_info['auto_check_out_time'])) {
                $autoCheckoutTime = $this->parseTime($todayAttendance->check_in_info['auto_check_out_time'], $attendanceDate);
                if (now()->greaterThan($autoCheckoutTime)) {
                    $checkOut = $scheduleEnd->copy();
                }
            }

            $isCurrentDay = $attendanceDate->isToday();
            $currentTime = $isCurrentDay ? Carbon::now() : ($checkOut ?: $firstStart->copy()->addHours(8));

            $endBoundary = $checkOut ?: $currentTime;
            if ($endBoundary->lessThanOrEqualTo($firstStart)) {
                $endBoundary->addDay();
            }

            $totalDuration = $firstStart->diffInMinutes($endBoundary);

            $breaksBeforeScheduleEnd = $breaks->filter(function ($break) use ($scheduleEnd, $attendanceDate) {
                $breakStart = $this->parseTime($break['start_time'], $attendanceDate);

                return $breakStart->lessThan($scheduleEnd);
            })->values();

            $breaksInOvertime = $breaks->filter(function ($break) use ($scheduleEnd, $attendanceDate) {
                $breakStart = $this->parseTime($break['start_time'], $attendanceDate);

                return $breakStart->greaterThanOrEqualTo($scheduleEnd);
            })->values();

            $totalBreakMinutes = $breaksBeforeScheduleEnd->sum('difference') + $breaksInOvertime->sum('difference');

            $totalBreakMinutes = round($totalBreakMinutes, 2);

            $totalMinutes = $totalDuration - $totalBreakMinutes;

            if ($type == 'break_time') {
                $totalMinutes = $totalBreakMinutes;
            }

            $hours = abs(floor($totalMinutes / 60));
            $minutes = abs(floor($totalMinutes % 60));
        }

        return "{$hours}h {$minutes}m";
    }

    private function parseTime($time, Carbon $attendanceDate)
    {
        if (! $time) {
            return null;
        }

        try {
            return Carbon::parse($time);
        } catch (Exception $e) {
            $cleanTime = substr($time, 0, 8);

            return Carbon::createFromFormat('H:i:s', $cleanTime)->setDateFrom($attendanceDate);
        }
    }

    private function getBreakStartTime($todayAttendance)
    {
        $attendance = collect($todayAttendance->attendance_log ?? []);
        $breaks = $attendance->filter(fn ($log) => $log['type'] === 'break')->sortBy('start_time')->values();

        $lastBreak = optional($breaks->last())['start_time'];

        return formatTime($lastBreak ?? Carbon::now());
    }

    private function getBreakStatus($todayAttendance)
    {
        //        $attendance = collect($todayAttendance->attendance_log ?? []);
        //        $breaks = $attendance->filter(fn($log) => $log['type'] === 'break')->sortBy('start_time')->values();
        //        return $breaks
    }
}
