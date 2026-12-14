<?php

namespace App\View\Components;

use Carbon\Carbon;
use Carbon\CarbonInterval;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AttendanceTimelineComponent extends Component
{
    public $row;

    public $timeline;

    public $times;

    public $duration;

    public $totalWorking;

    private $userTimezone;

    protected $attendanceDate;

    /**
     * Create a new component instance.
     */
    public function __construct($row)
    {
        $this->row = $row;
        $this->userTimezone = auth()->user()->time_zone ?? config('app.timezone');

        if ($row == null) {
            $this->timeline = [];
            $this->times = [];
            $this->duration = 'N/A';

            return;
        }

        $schedule_start_time = $row->check_in_info['schedule_start_time'] ?? '00:00:00';
        $schedule_end_time = $row->check_in_info['schedule_end_time'] ?? '23:59:59';
        $checkin_consider_time = (int) ($row->check_in_info['checkin_consider_time'] ?? 0);
        $checkout_consider_time = (int) ($row->check_in_info['checkout_consider_time'] ?? 0);

        $this->attendanceDate = @$row->check_in ? Carbon::parse($row->check_in)->startOfDay() : Carbon::now()->startOfDay();

        $scheduleStart = $this->parseTime($schedule_start_time, $this->attendanceDate);
        $scheduleEnd = $this->parseTime($schedule_end_time, $this->attendanceDate);

        $attendance = collect($row->attendance_log ?? []);
        $breaks = $attendance->filter(fn ($log) => $log['type'] === 'break')->sortBy('start_time')->values();

        $firstStart = @$row->check_in ? $this->parseTime($row->check_in, $this->attendanceDate) : $scheduleStart;
        $checkOut = @$row->check_out ? $this->parseTime($row->check_out, $this->attendanceDate) : null;

        if (! $checkOut && isset($row->check_in_info['auto_check_out_time'])) {
            $autoCheckoutTime = $this->parseTime($row->check_in_info['auto_check_out_time'], $this->attendanceDate);
            if (now()->greaterThan($autoCheckoutTime)) {
                $checkOut = $scheduleEnd->copy();
            }
        }

        $this->duration = $this->formatMinutesToHours($firstStart->diffInMinutes($checkOut ?: now()));

        $isCurrentDay = $this->attendanceDate->isToday();
        $currentTime = $isCurrentDay ? Carbon::now() : ($checkOut ?: $firstStart->copy()->addHours(8));

        $endBoundary = $checkOut ?: $currentTime;
        if ($endBoundary->lessThanOrEqualTo($firstStart)) {
            $endBoundary->addDay();
        }

        $totalDuration = $firstStart->diffInMinutes($endBoundary);

        $breaksBeforeScheduleEnd = $breaks->filter(function ($break) use ($scheduleEnd) {
            $breakStart = $this->parseTime($break['start_time'], $this->attendanceDate);

            return $breakStart->lessThan($scheduleEnd);
        })->values();

        $breaksInOvertime = $breaks->filter(function ($break) use ($scheduleEnd) {
            $breakStart = $this->parseTime($break['start_time'], $this->attendanceDate);

            return $breakStart->greaterThanOrEqualTo($scheduleEnd);
        })->values();

        $timeline = collect();

        if ($row->status == 'absent') {
            $timeline->push([
                'type' => 'Absent',
                'title' => 'Absent',
                'reason' => 'Not present',
                'start_time' => $this->tzFormat($scheduleStart),
                'end_time' => $this->tzFormat($firstStart),
                'difference' => 0,
                'class' => 'late',
                'percent' => 100,
            ]);
        } else {
            // Late/Consider time
            if ($firstStart->greaterThan($scheduleStart)) {
                $delayMinutes = $scheduleStart->diffInMinutes($firstStart);
                $percent = $totalDuration > 0 ? round(($delayMinutes / $totalDuration) * 100, 2) : 0;
                $timeline->push([
                    'type' => $delayMinutes > $checkin_consider_time ? 'late' : 'consider_time',
                    'title' => $delayMinutes > $checkin_consider_time ? 'Late' : 'Consider',
                    'reason' => $delayMinutes > $checkin_consider_time ? 'Late Arrival' : 'Consider Time',
                    'start_time' => $this->tzFormat($scheduleStart),
                    'end_time' => $this->tzFormat($firstStart),
                    'difference' => $delayMinutes,
                    'class' => $delayMinutes > $checkin_consider_time ? 'late' : 'consider',
                    'percent' => $percent,
                ]);
            }

            $lastEnd = $firstStart->copy();

            // Process breaks before schedule end
            foreach ($breaksBeforeScheduleEnd as $break) {
                $breakStart = $this->parseTime($break['start_time'], $this->attendanceDate);
                $breakEnd = $this->parseTime($break['end_time'] ?? null, $this->attendanceDate) ?? $currentTime;

                if ($lastEnd->lt($breakStart)) {
                    $difference = $lastEnd->diffInMinutes($breakStart);
                    $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                    $timeline->push([
                        'type' => 'check_in',
                        'title' => 'Working',
                        'reason' => 'Working',
                        'start_time' => $this->tzFormat($lastEnd),
                        'end_time' => $this->tzFormat($breakStart),
                        'difference' => $difference,
                        'class' => 'working',
                        'percent' => $percent,
                    ]);
                }

                $difference = $breakStart->diffInMinutes($breakEnd);
                $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                $timeline->push([
                    'type' => 'break',
                    'title' => 'Break',
                    'reason' => $break['reason'] ?? 'On Break',
                    'start_time' => $this->tzFormat($breakStart),
                    'end_time' => $this->tzFormat($breakEnd),
                    'difference' => $difference,
                    'class' => 'break',
                    'percent' => $percent,
                ]);

                $lastEnd = $breakEnd->copy();
            }

            // Working block before scheduleEnd
            if ($lastEnd->lt($endBoundary) && $lastEnd->lt($scheduleEnd)) {
                $workingEnd = $endBoundary->lessThanOrEqualTo($scheduleEnd) ? $endBoundary : $scheduleEnd;
                $difference = $lastEnd->diffInMinutes($workingEnd);
                $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                $timeline->push([
                    'type' => 'check_in',
                    'title' => 'Working',
                    'reason' => 'Working',
                    'start_time' => $this->tzFormat($lastEnd),
                    'end_time' => $this->tzFormat($workingEnd),
                    'difference' => $difference,
                    'class' => 'working',
                    'percent' => $percent,
                ]);
                $lastEnd = $workingEnd->copy();
            }

            // Left early
            if ($checkOut && $checkOut->lt($scheduleEnd)) {
                $difference = $checkOut->diffInMinutes($scheduleEnd);
                $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                $timeline->push([
                    'type' => 'left_early',
                    'title' => 'Left Early',
                    'reason' => 'Checked out before scheduled end',
                    'start_time' => $this->tzFormat($checkOut),
                    'end_time' => $this->tzFormat($scheduleEnd),
                    'difference' => $difference,
                    'class' => 'late',
                    'percent' => $percent,
                ]);
            }

            // Overtime
            if ($endBoundary->gt($scheduleEnd)) {
                $overtimeStart = $scheduleEnd->copy();
                foreach ($breaksInOvertime as $break) {
                    $breakStart = $this->parseTime($break['start_time'], $this->attendanceDate);
                    $breakEnd = $this->parseTime($break['end_time'] ?? null, $this->attendanceDate) ?? $currentTime;

                    if ($overtimeStart->lt($breakStart)) {
                        $difference = $overtimeStart->diffInMinutes($breakStart);
                        $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                        $timeline->push([
                            'type' => 'overtime',
                            'title' => 'Overtime',
                            'reason' => '',
                            'start_time' => $this->tzFormat($overtimeStart),
                            'end_time' => $this->tzFormat($breakStart),
                            'difference' => $difference,
                            'class' => 'overtime',
                            'percent' => $percent,
                        ]);
                    }

                    $difference = $breakStart->diffInMinutes($breakEnd);
                    $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                    $timeline->push([
                        'type' => 'break',
                        'title' => 'Break',
                        'reason' => $break['reason'] ?? '',
                        'start_time' => $this->tzFormat($breakStart),
                        'end_time' => $this->tzFormat($breakEnd),
                        'difference' => $difference,
                        'class' => 'break',
                        'percent' => $percent,
                    ]);

                    $overtimeStart = $breakEnd->copy();
                }

                if ($overtimeStart->lt($endBoundary)) {
                    $difference = $overtimeStart->diffInMinutes($endBoundary);
                    $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                    $timeline->push([
                        'type' => 'overtime',
                        'title' => 'Overtime',
                        'reason' => '',
                        'start_time' => $this->tzFormat($overtimeStart),
                        'end_time' => $this->tzFormat($endBoundary),
                        'difference' => $difference,
                        'class' => 'overtime',
                        'percent' => $percent,
                    ]);
                }
            }

            if ($isCurrentDay && ! $row->check_out && $currentTime->lt($scheduleEnd)) {
                $difference = $currentTime->diffInMinutes($scheduleEnd);
                $percent = $totalDuration > 0 ? round(($difference / $totalDuration) * 100, 2) : 0;
                $timeline->push([
                    'type' => 'remaining',
                    'title' => 'Remaining',
                    'reason' => '',
                    'start_time' => $this->tzFormat($currentTime),
                    'end_time' => $this->tzFormat($scheduleEnd),
                    'difference' => $difference,
                    'class' => 'remaining',
                    'percent' => $percent,
                ]);
            }
        }

        $this->timeline = $timeline->values();

        $timeData = $this->generateTimeSlotsFromScheduleAndLogs(
            $schedule_start_time,
            $schedule_end_time,
            $row->attendance_log ?? [],
            $row->check_out ?? null,
            60,
            $isCurrentDay,
            $this->attendanceDate
        );

        /*
         * worked_time is a plain "HH:MM:SS" duration string, not a Carbon.
         *
         * It used to be cast `datetime:H:i:s`, hence the `?->format()` here.
         * That cast has been removed because it cannot represent 24 hours or
         * more - see the note on Attendance::$casts - so this must read the
         * string directly. `?->` would not have saved it either: it guards
         * null, not "this is a string".
         *
         * createFromFormat('H:i:s', ...) handles an hour of 27 fine; it is
         * Carbon::parse() that does not.
         */
        $this->totalWorking = @$this->row->worked_time ? $this->formatMinutesToHours(
            CarbonInterval::createFromFormat('H:i:s', (string) $this->row->worked_time)->totalMinutes
        ) : 'N/A';

        $this->times = $timeData['slots'];
    }

    private function parseTime($time, Carbon $attendanceDate)
    {
        if (! $time) {
            return null;
        }

        try {
            return Carbon::parse($time);
        } catch (\Exception $e) {
            $cleanTime = substr($time, 0, 8);

            return Carbon::createFromFormat('H:i:s', $cleanTime)->setDateFrom($attendanceDate);
        }
    }

    private function tzFormat(Carbon $time)
    {
        $formatted = $time->copy()->setTimezone($this->userTimezone);
        if ($formatted->toDateString() === $this->attendanceDate->toDateString()) {
            return $formatted->format('h:i A');
        } else {
            return $formatted->format('h:i A');
        }
    }

    private function formatMinutesToHours($minutes)
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        if ($hours > 0 && $mins > 0) {
            return "{$hours}h {$mins}min";
        }
        if ($hours > 0) {
            return "{$hours}h";
        }

        return "{$mins}min";
    }

    private function generateTimeSlotsFromScheduleAndLogs($schedule_start_time, $schedule_end_time, $attendance, $check_out, $interval, $isCurrentDay, $attendanceDate)
    {
        $scheduleStart = $this->parseTime($schedule_start_time, $attendanceDate);
        $scheduleEnd = $this->parseTime($schedule_end_time, $attendanceDate);

        $currentTime = $isCurrentDay ? Carbon::now() : ($check_out ? $this->parseTime($check_out, $attendanceDate) : $scheduleEnd);

        // Determine the first time (earliest of schedule start or check-in)
        $firstCandidates = [$scheduleStart];
        if (@$this->row->check_in) {
            $checkInTime = $this->parseTime($this->row->check_in, $attendanceDate);
            $firstCandidates[] = $checkInTime;
        }
        if (! empty($attendance)) {
            $firstLogStart = data_get($attendance, '0.start_time');
            if ($firstLogStart) {
                $firstCandidates[] = $this->parseTime($firstLogStart, $attendanceDate);
            }
        }
        $first = collect($firstCandidates)->filter()->min();

        // Determine the last time (latest of schedule end, check-out, or current time for ongoing shifts)
        $lastCandidates = [$scheduleEnd];
        if ($check_out) {
            $checkOutTime = $this->parseTime($check_out, $attendanceDate);
            $lastCandidates[] = $checkOutTime;
        }
        if (! empty($attendance)) {
            $lastLogEnd = data_get($attendance, count($attendance) - 1 .'.end_time');
            if ($lastLogEnd) {
                $lastCandidates[] = $this->parseTime($lastLogEnd, $attendanceDate);
            }
        }
        if ($isCurrentDay) {
            $lastCandidates[] = $currentTime;
        }
        $last = collect($lastCandidates)->filter()->max();

        // Handle next-day transition
        if ($last->lessThanOrEqualTo($first)) {
            $last->addDay();
        }

        // Generate slots starting from first to last
        $slotCarbons = [];
        if ($first->equalTo($scheduleStart) && @$this->row->check_in) {
            $checkInTime = $this->parseTime($this->row->check_in, $attendanceDate);
            if ($checkInTime->lessThan($scheduleStart)) {
                $slotCarbons[] = $checkInTime->copy(); // Add check-in as first slot if earlier
            }
        }
        $slotCarbons[] = $scheduleStart->copy(); // Always include schedule start

        $current = $scheduleStart->copy()->addMinutes($interval);
        while ($current->lessThan($scheduleEnd)) {
            $slotCarbons[] = $current->copy();
            $current->addMinutes($interval);
        }
        $slotCarbons[] = $scheduleEnd->copy(); // Always include schedule end

        // Add check-out if it exists and is after schedule end
        if ($check_out) {
            $checkOutTime = $this->parseTime($check_out, $attendanceDate);
            if ($checkOutTime->greaterThan($scheduleEnd)) {
                if ($checkOutTime->lessThanOrEqualTo($scheduleStart)) {
                    $checkOutTime->addDay();
                }
                $slotCarbons[] = $checkOutTime->copy();
            }
        } elseif ($isCurrentDay && $currentTime->greaterThan($scheduleEnd)) {
            if ($currentTime->lessThanOrEqualTo($scheduleStart)) {
                $currentTime->addDay();
            }
            $slotCarbons[] = $currentTime->copy();
        }

        // Sort slots chronologically
        $slotCarbons = collect($slotCarbons)->sort()->unique(function ($carbon) {
            return $carbon->toDateTimeString();
        })->values()->toArray();

        // Downsample to max 11 slots if necessary
        $count = count($slotCarbons);
        $maxSlots = 11;
        if ($count > $maxSlots) {
            $result = [];
            for ($i = 0; $i < $maxSlots; $i++) {
                $index = (int) round($i * ($count - 1) / ($maxSlots - 1));
                $result[] = $slotCarbons[$index];
            }
            $slotCarbons = $result;
        }

        // Format slots
        $slots = array_map(function ($carbon) {
            return $this->tzFormat($carbon);
        }, $slotCarbons);

        return ['slots' => $slots, 'start' => $first, 'end' => $last];
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.attendance-timeline-component');
    }
}
