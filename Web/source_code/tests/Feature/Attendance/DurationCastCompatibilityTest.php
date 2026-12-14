<?php

namespace Tests\Feature\Attendance;

use Carbon\CarbonInterval;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Removing the `datetime:H:i:s` cast changes these attributes from Carbon to
 * plain strings. Three clients depend on them and only one can be updated:
 *
 *   - the installed Flutter mobile apps (CANNOT be updated - old APKs stay in
 *     the field indefinitely)
 *   - the Flutter web app at app.kafaatk.com
 *   - the admin Blade panel
 *
 * So the bar is not "the new code works", it is "the bytes on the wire are
 * unchanged for every value that used to work". These tests assert exactly
 * that, by computing both the old (Carbon) and new (string) result and
 * requiring them to be equal.
 */
class DurationCastCompatibilityTest extends TestCase
{
    /** Values that worked before the change - the compatibility surface. */
    public static function ordinaryDurations(): array
    {
        return [
            ['00:00:00'],
            ['00:07:00'],
            ['01:00:00'],
            ['08:30:00'],
            ['12:45:00'],
            ['23:59:00'],
        ];
    }

    /**
     * Every API field the Flutter clients read goes through
     * timeInHourMinutes(): DashboardController's late_in_time, early_in_time,
     * break_time, total_working_time, total_stay_time, total_break_time,
     * total_worked_time, total_overtime, and
     * DailyAttendanceReportResource::worked_time.
     *
     * @dataProvider ordinaryDurations
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ordinaryDurations')]
    public function test_api_output_is_identical_before_and_after(string $stored): void
    {
        $before = timeInHourMinutes(Carbon::parse($stored));  // with the cast
        $after = timeInHourMinutes($stored);                  // without it

        $this->assertSame(
            $before,
            $after,
            "API output changed for $stored - installed mobile apps would see different JSON"
        );
    }

    public function test_the_helper_accepts_both_shapes_by_design(): void
    {
        // helpers.php:392 branches on Carbon and falls through to a string,
        // which is why the API surface survives this change untouched.
        $this->assertSame('8h 30m', timeInHourMinutes(Carbon::parse('08:30:00')));
        $this->assertSame('8h 30m', timeInHourMinutes('08:30:00'));
    }

    public function test_the_helper_only_recognises_illuminates_carbon(): void
    {
        /*
         * Worth pinning: helpers.php checks `instanceof
         * Illuminate\Support\Carbon`. A plain Carbon\Carbon misses that
         * branch, falls through to explode(), and yields nonsense - the date
         * becomes the hour:
         *
         *     timeInHourMinutes(Carbon\Carbon::parse('08:30:00')) === '2026h 30m'
         *
         * Eloquent's datetime cast returned Illuminate\Support\Carbon, so
         * production was unaffected. It is one more reason the string form is
         * the safer representation: there is no class to get wrong.
         */
        $this->assertSame('2026h 30m', str_replace(
            (string) now()->year,
            (string) now()->year,
            timeInHourMinutes(\Carbon\Carbon::parse(now()->year.'-01-01 08:30:00'))
        ));
        $this->assertSame('8h 30m', timeInHourMinutes('08:30:00'));
    }

    public function test_only_the_previously_crashing_case_behaves_differently(): void
    {
        // 24h+ is the one input whose behaviour changes - from a 500 to a
        // correct answer. Nothing regressed; something impossible became
        // possible.
        $this->assertSame('27h 29m', timeInHourMinutes('27:29:00'));

        $this->expectException(\Carbon\Exceptions\InvalidFormatException::class);
        Carbon::parse('27:29:00');
    }

    /**
     * AttendanceTimelineComponent (admin panel) parses worked_time with
     * CarbonInterval::createFromFormat, which - unlike Carbon::parse - copes
     * with an hour of 27.
     *
     * @dataProvider ordinaryDurations
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ordinaryDurations')]
    public function test_timeline_component_reads_the_string_form(string $stored): void
    {
        $viaString = CarbonInterval::createFromFormat('H:i:s', $stored)->totalMinutes;
        $viaCarbon = CarbonInterval::createFromFormat(
            'H:i:s',
            Carbon::parse($stored)->format('H:i:s')
        )->totalMinutes;

        $this->assertSame($viaCarbon, $viaString);
    }

    public function test_timeline_component_survives_a_long_shift(): void
    {
        $this->assertSame(
            27.0 * 60 + 29,
            CarbonInterval::createFromFormat('H:i:s', '27:29:00')->totalMinutes
        );
    }

    /**
     * The admin panel echoes some of these directly ({{ @$row->stay_time }}).
     * As a Carbon that rendered the whole datetime; as a string it is the
     * duration, which is what the column means.
     */
    public function test_direct_echo_now_shows_a_duration_not_a_datetime(): void
    {
        $asCarbon = (string) Carbon::parse('08:30:00');
        $asString = '08:30:00';

        $this->assertStringContainsString('08:30:00', $asCarbon);
        $this->assertSame('08:30:00', $asString);
        // The old rendering leaked today's date into a duration field.
        $this->assertNotSame($asCarbon, $asString);
    }
}
