<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance\Attendance;
use App\Traits\LogAttendance;
use Tests\TestCase;

/**
 * An attendance open for 24 hours or more must still be closable.
 *
 * It was not. The duration columns were cast `datetime:H:i:s`, which cannot
 * represent 24 hours, so finalizeAttendance() threw while saving:
 *
 *     Could not parse '27:29:00'
 *
 * and returned a 500. Worse, it was permanent: CloseStaleAttendance and
 * ScheduleAutoCheckoutJobs go through the same code, so the row could not be
 * auto-closed either, and each passing hour made the number larger.
 */
class LongShiftDurationTest extends TestCase
{
    private function formatMinutes(int $minutes): string
    {
        $host = new class
        {
            use LogAttendance;

            public function call($m): string
            {
                return $this->minToTimeString($m);
            }
        };

        return $host->call($minutes);
    }

    public function test_durations_past_a_day_are_formatted_not_truncated(): void
    {
        // 27h 29m - the exact shape that was crashing production.
        $this->assertSame('27:29:00', $this->formatMinutes(27 * 60 + 29));

        // Not clamped to 23:59:59: a real 27-hour stay is data, and silently
        // rewriting it would hide the very thing worth noticing.
        $this->assertSame('48:00:00', $this->formatMinutes(48 * 60));
    }

    public function test_ordinary_durations_are_unchanged(): void
    {
        $this->assertSame('00:00:00', $this->formatMinutes(0));
        $this->assertSame('00:00:00', $this->formatMinutes(-5));
        $this->assertSame('08:30:00', $this->formatMinutes(8 * 60 + 30));
        $this->assertSame('23:59:00', $this->formatMinutes(23 * 60 + 59));
    }

    public function test_duration_columns_are_not_cast_to_a_datetime(): void
    {
        // The actual fix. A datetime cast on any of these reintroduces the
        // 500, because Carbon cannot parse an hour >= 24.
        $casts = (new Attendance)->getCasts();

        foreach ([
            'late_duration',
            'early_exit_duration',
            'over_time',
            'break_time',
            'worked_time',
            'stay_time',
        ] as $column) {
            $this->assertStringNotContainsString(
                'datetime',
                (string) ($casts[$column] ?? ''),
                "$column must not be cast to a datetime - it is a duration, and "
                .'MySQL TIME holds up to 838:59:59 while Carbon stops at 24h.'
            );
        }
    }

    public function test_the_json_columns_are_still_cast(): void
    {
        $casts = (new Attendance)->getCasts();

        $this->assertSame('array', $casts['check_in_info'] ?? null);
        $this->assertSame('array', $casts['check_out_info'] ?? null);
        $this->assertSame('array', $casts['attendance_log'] ?? null);
    }

    public function test_the_reporting_formatter_handles_a_long_duration(): void
    {
        // DailyAttendanceReportResource pipes these through
        // timeInHourMinutes(), which must not choke now that it receives a
        // plain string rather than a Carbon.
        $this->assertSame('27h 29m', timeInHourMinutes('27:29:00'));
        $this->assertSame('8h 30m', timeInHourMinutes('08:30:00'));
        $this->assertSame('0h 0m', timeInHourMinutes('00:00:00'));
        $this->assertSame('0h 0m', timeInHourMinutes(null));
    }
}
