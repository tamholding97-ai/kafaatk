<?php

namespace App\Jobs;

use App\Traits\LogEmployeeLifecycle;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class UserAttendanceCheckJob implements ShouldQueue
{
    use Dispatchable, LogEmployeeLifecycle, Queueable;

    protected $attendances;

    /**
     * Create a new job instance.
     */
    public function __construct($attendance)
    {
        $this->attendances = $attendance;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        foreach ($this->attendances as $attendance) {
            if ($attendance->check_out) {
                continue;
            }

            $schedule = $attendance->schedule;
            if (! $schedule || ! $schedule->end_time) {
                continue;
            }

            $checkIn = Carbon::parse($attendance->check_in);
            $endTime = Carbon::createFromTimeString($schedule->end_time);
            if (! $schedule->end_on_same_date) {
                $endTime->addDay();
            }
            $checkOutTime = $endTime->copy()->addMinutes($schedule->max_over_time);

            // Auto set check-out
            $attendance->check_out = $checkOutTime;
            $attendance->checkout_status = 'left_later';

            // Optionally calculate stay/worked time
            $stayMinutes = $checkIn->diffInMinutes($checkOutTime);
            $attendance->stay_time = sprintf('%02d:%02d', intdiv($stayMinutes, 60), $stayMinutes % 60);

            $attendance->save();
        }
    }
}
