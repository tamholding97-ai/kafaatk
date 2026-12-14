<?php

namespace App\Jobs;

use App\Models\Attendance\Attendance;
use App\Traits\LogAttendance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScheduleAutoCheckoutJobs implements ShouldQueue
{
    use \App\Traits\NotifiesDecisions;
    use LogAttendance, Queueable;

    protected $schedule;

    /**
     * Create a new job instance.
     */
    public function __construct($schedule)
    {
        $this->schedule = $schedule;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $attendance = Attendance::where('duty_schedule_id', $this->schedule['duty_schedule_id'])
            ->select('user_id', 'check_in_info')
            ->where('status', '!=', 'check_out')
            ->get();

        $attendance->each(function ($att) {
            /*
             * One employee must not be able to abandon the rest of the shift.
             *
             * This loop had no isolation, so the first row that threw ended the
             * job - and a deleted employee with an open attendance row throws
             * on the very first thing syncAttendance() does. Everyone rostered
             * after them silently stayed checked in, or worse, stayed on break,
             * which locks the mobile app behind its break overlay.
             */
            try {
                $this->checkOutOne($att);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning(
                    "Auto-checkout skipped user {$att->user_id}: {$e->getMessage()}"
                );
            }
        });
    }

    protected function checkOutOne($att): void
    {
        /*
         * Complete payload, including the keys an auto-checkout has no
         * value for.
         *
         * syncAttendance() reads this as an object, so a missing key is an
         * "Undefined property" error rather than a null - which is exactly
         * how every scheduled auto-checkout was failing. Stating them
         * explicitly makes the absence deliberate instead of accidental.
         */
        $request = [
            'user_id' => $att->user_id,
            'is_auto_checkout' => true,
            'latitude' => null,
            'longitude' => null,
            'reason' => null,
            'selfie_image' => null,
            'manual_attendance' => false,
        ];

        $this->syncAttendance('auto_check_out', (object) $request);

        /*
         * Tell them the system closed their day.
         *
         * An auto-checkout silently rewrites someone's attendance record -
         * the time they are marked as having left is one the system chose,
         * not one they punched. If that is wrong they need to know in order
         * to query it, and a payroll deduction weeks later is a bad way to
         * find out.
         */
        $this->notifyDecision(
            $att->user_id,
            'You were checked out automatically',
            'You had not checked out, so your shift was closed automatically. '
                .'Speak to HR if that is not right.',
            route('attendance.index'),
            'attendance',
        );
    }
}
