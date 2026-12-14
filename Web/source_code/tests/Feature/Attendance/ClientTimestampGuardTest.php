<?php

namespace Tests\Feature\Attendance;

use App\Traits\LogAttendance;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Bounds on the client-supplied punch time in LogAttendance::syncAttendance().
 *
 * The behaviour under test is a security boundary, not a formatting detail:
 * before this guard existed, `utc_date` + `utc_time` from the employee's own
 * device were written to the attendance row verbatim, so changing a device
 * clock moved the recorded punch time.
 */
class ClientTimestampGuardTest extends TestCase
{
    private const SERVER_NOW = '2026-09-02 12:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(self::SERVER_NOW);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Exposes the protected trait method without dragging in a repository. */
    private function resolve(string $claimed): Carbon
    {
        $host = new class
        {
            use LogAttendance;

            public function call(string $claimed): Carbon
            {
                return $this->resolveClientTimestamp($claimed, 1);
            }
        };

        return $host->call($claimed);
    }

    public function test_a_recently_queued_offline_punch_keeps_its_own_timestamp(): void
    {
        // The legitimate case this field exists for: the punch happened 30
        // minutes ago and sat in the offline queue until the device
        // reconnected. The server must not overwrite it with "now".
        $this->assertSame(
            '2026-09-02 11:30:00',
            $this->resolve('2026-09-02 11:30:00')->toDateTimeString()
        );
    }

    public function test_small_forward_clock_skew_is_tolerated(): void
    {
        $this->assertSame(
            '2026-09-02 12:02:00',
            $this->resolve('2026-09-02 12:02:00')->toDateTimeString()
        );
    }

    public function test_a_future_punch_is_rejected_in_favour_of_the_server_clock(): void
    {
        // A punch that has already happened cannot be in the future. This is
        // the forgery direction that lets an employee clock in early.
        $this->assertSame(
            self::SERVER_NOW,
            $this->resolve('2026-09-02 14:00:00')->toDateTimeString()
        );
    }

    public function test_a_punch_backdated_beyond_the_queue_window_is_rejected(): void
    {
        // 3 days back: further than the offline queue could plausibly hold,
        // and the direction that lets an employee claim an early arrival.
        $this->assertSame(
            self::SERVER_NOW,
            $this->resolve('2026-08-30 06:00:00')->toDateTimeString()
        );
    }

    public function test_an_unparseable_timestamp_falls_back_to_the_server_clock(): void
    {
        // syncAttendance() is reachable from jobs and commands that run no
        // FormRequest, so date_format validation cannot be assumed.
        $this->assertSame(self::SERVER_NOW, $this->resolve('not-a-date')->toDateTimeString());
    }

    public function test_the_bounds_are_asymmetric(): void
    {
        // Guards the design intent: a wide backdate window (offline queue) and
        // a narrow forward one (clock skew only). Making these symmetric would
        // silently re-open the early-clock-in forgery.
        $this->assertGreaterThan(
            (int) config('attendance.max_client_future_minutes'),
            (int) config('attendance.max_client_backdate_minutes')
        );
    }
}
