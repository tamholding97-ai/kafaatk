<?php

namespace App\Console\Commands;

use App\Models\Attendance\Attendance;
use App\Models\User;
use App\Traits\LogAttendance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Fail-safe: close any attendance still open long past its own end time.
 *
 * WHY THIS EXISTS
 *
 * `app:auto-check-out` is the normal path, but it starts from
 * `DutySchedule::where('status', 'active')` - so an employee assigned to a
 * schedule that is `pending` (or anything other than active) is never scheduled
 * for auto-checkout at all. Nothing else closes their day.
 *
 * That is not hypothetical. Two employees on a live workspace started a break,
 * could not end it, and were left with `status = 'break'` permanently, because
 * their schedule was `pending`. The mobile app renders a full-screen lock
 * whenever the dashboard reports `is_in_break`, and the only exit is an End
 * Break button - so a break that never closes is an app that never opens again.
 * There was no recovery: not at midnight, not ever.
 *
 * So this sweep deliberately does NOT ask the schedule table anything. It works
 * from the attendance row's own `check_in_info->auto_check_out_time`, which is
 * stamped at check-in and is therefore true regardless of what happened to the
 * schedule afterwards. If a row is open well past the moment it said it would
 * close, it gets closed.
 *
 * SAFETY
 *
 * - Only ever closes. Never deletes a row, a log entry or a break.
 * - Closes at the SCHEDULED end time, not at sweep time, so nobody is credited
 *   hours they did not work.
 * - A grace period, so it can never race the normal auto-checkout path.
 * - Per row failure isolation: one bad row cannot stop the rest, which is the
 *   failure that made `ScheduleAutoCheckoutJobs` abandon a whole shift the
 *   moment it hit a deleted employee.
 */
class CloseStaleAttendance extends Command
{
    use LogAttendance;

    protected $signature = 'app:close-stale-attendance
                            {--grace=120 : Minutes past auto_check_out_time before a row is considered stranded}
                            {--dry-run : Report what would be closed and change nothing}';

    protected $description = 'Close attendance records left open past their own auto-checkout time (fail-safe for non-active schedules)';

    public function handle(): int
    {
        $grace = (int) $this->option('grace');
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subMinutes($grace);

        /*
         * `check_in_info` is a JSON column, so the comparison is a string
         * comparison on 'Y-m-d H:i:s' - which sorts correctly precisely because
         * that format is zero-padded and big-endian. Filtering in SQL rather
         * than in PHP keeps this cheap on a workspace with a lot of history.
         */
        $stranded = Attendance::query()
            ->whereNull('check_out')
            ->whereIn('status', ['check_in', 'break'])
            ->whereNotNull('check_in')
            ->where('check_in_info->auto_check_out_time', '<', $cutoff->toDateTimeString())
            ->get();

        if ($stranded->isEmpty()) {
            $this->info('No stranded attendance rows.');

            return self::SUCCESS;
        }

        $this->warn("{$stranded->count()} stranded attendance row(s) past their auto-checkout time by more than {$grace} minutes.");

        $closed = 0;
        $failed = 0;

        foreach ($stranded as $attendance) {
            $label = "attendance {$attendance->id} (user {$attendance->user_id}, {$attendance->date}, status {$attendance->status})";

            if ($dryRun) {
                $this->line("  would close  {$label}");
                $closed++;

                continue;
            }

            try {
                DB::transaction(fn () => $this->close($attendance));
                $this->info("  closed       {$label}");
                $closed++;
            } catch (Throwable $e) {
                // Isolated on purpose - the next row still gets its chance.
                $failed++;
                $this->error("  FAILED       {$label}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info($dryRun
            ? "Dry run: {$closed} row(s) would be closed."
            : "Closed {$closed} row(s), {$failed} failure(s).");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Close one row: end any open break, then check out, at the scheduled end.
     *
     * Mirrors LogAttendance::autoCheckOut() rather than calling it, because
     * that path runs through syncAttendance() and dereferences the User - and
     * the employee may have been deleted while their break was open, which is
     * exactly one of the ways a row gets stranded here.
     */
    protected function close(Attendance $attendance): void
    {
        $info = $attendance->check_in_info ?? [];

        // Prefer the scheduled end; fall back to the stamped auto-checkout
        // moment. Never `now()` - that would invent worked hours.
        $closeAt = Carbon::parse($info['schedule_end_time'] ?? $info['auto_check_out_time']);

        $logs = collect($attendance->attendance_log ?? []);
        $openBreak = $logs->keys()->last(fn ($key) => empty($logs[$key]['end_time']));

        if (! is_null($openBreak)) {
            $break = $logs[$openBreak];
            $start = Carbon::parse($break['start_time']);

            // A break cannot end before it began: if the shift end precedes the
            // break start (a break opened during overtime, say), close it at the
            // start so `difference` can never go negative.
            $breakEnd = $closeAt->lt($start) ? $start : $closeAt;

            $break['end_time'] = $breakEnd->format('Y-m-d H:i:s');
            $break['difference'] = $start->diffInMinutes($breakEnd);
            $break['reason'] = 'Auto closed - shift ended while still on break';

            $logs->put($openBreak, $break);
        }

        $attendance->attendance_log = $logs->toArray();
        $attendance->check_out = $closeAt;
        $attendance->check_out_info = [
            'ip_address' => null,
            'latitude' => null,
            'longitude' => null,
            'location' => 'N/A',
            'reason' => null,
            'is_manual' => false,
            'manual_checkout_by' => null,
            'is_auto_checkout' => true,
        ];
        $attendance->status = 'check_out';
        $attendance->checkout_status = 'auto_check_out';
        $attendance->stay_time = $this->calculateStayTime($attendance->check_in, $closeAt);
        $attendance->save();

        /*
         * finalizeAttendance() recomputes overtime and stay time and writes the
         * tardy record. It reads only the model, never $this->user, so it is
         * safe for a row whose employee no longer exists - but it does need
         * $this->now set, which is normally done by syncAttendance().
         */
        $this->now = $closeAt;

        if (User::find($attendance->user_id)) {
            $this->finalizeAttendance('check_out', $attendance, $closeAt, (object) [
                'reason' => null,
                'is_auto_checkout' => true,
            ]);
        }
    }
}
