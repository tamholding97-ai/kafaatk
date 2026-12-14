<?php

namespace App\Console\Commands;

use App\Jobs\ScheduleAutoCheckoutJobs;
use App\Models\Attendance\DutySchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoCheckOut extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-check-out';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto Check Out for all users based on their duty schedule end time and max overtime';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $schedules = DutySchedule::where('status', 'active')->get();

        // Falls back to the TENANT's configured timezone, not a hardcoded one.
        // This previously defaulted to 'Asia/Dhaka' for any schedule without a
        // timezone, which fired auto-checkout at the wrong wall-clock time for
        // every company outside that zone - and attendance is timezone-critical.
        // The command runs inside tenant context (see routes/console.php), so
        // tenant('timezone') is the right authority.
        $tenantTimezone = tenant('timezone') ?: config('app.timezone');

        foreach ($schedules as $schedule) {
            $timezone = $schedule->timezone ?: $tenantTimezone;

            // Combine today's date with end_time (which is only time)
            $today = Carbon::now($timezone)->format('Y-m-d');
            $endTime = Carbon::parse("{$today} {$schedule->end_time}", $timezone);

            // Add overtime + buffer
            $runAtLocal = $endTime
                ->addMinutes($schedule->max_over_time)
                ->addMinutes(5);

            // If already passed, move to next day
            if ($runAtLocal->isPast()) {
                $runAtLocal->addDay();
            }

            // Convert to UTC (since Laravel queues use UTC internally)
            $runAtUtc = $runAtLocal->clone()->setTimezone('UTC');

            // Dispatch with UTC delay
            ScheduleAutoCheckoutJobs::dispatch([
                'company_id' => $schedule->company_id,
                'branch_id' => $schedule->branch_id,
                'duty_schedule_id' => $schedule->id,
            ])->delay($runAtUtc);

            $this->info("✅ Scheduled for shift '{$schedule->shift}' at {$runAtLocal->format('Y-m-d H:i:s')} ({$timezone}) / UTC: {$runAtUtc->format('Y-m-d H:i:s')}");
        }

        $this->info('🚀 All shift jobs scheduled successfully!');
    }
}
