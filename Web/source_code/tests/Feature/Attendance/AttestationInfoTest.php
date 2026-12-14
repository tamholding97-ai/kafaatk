<?php

namespace Tests\Feature\Attendance;

use App\Traits\LogAttendance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The client-declared platform recorded alongside each punch.
 *
 * This is audit metadata, and the value arrives from the client, so the thing
 * worth testing is that a client cannot put arbitrary content into it.
 */
class AttestationInfoTest extends TestCase
{
    private function info(array $payload): array
    {
        $host = new class
        {
            use LogAttendance;

            public function call($request): array
            {
                return $this->attestationInfo($request);
            }
        };

        return $host->call((object) $payload);
    }

    public static function allowedPlatforms(): array
    {
        return [['android'], ['ios'], ['browser'], ['server']];
    }

    #[DataProvider('allowedPlatforms')]
    public function test_known_platforms_are_recorded(string $platform): void
    {
        $this->assertSame($platform, $this->info(['attestation_platform' => $platform])['attestation_platform']);
    }

    public function test_an_unrecognised_platform_is_normalised_to_unknown(): void
    {
        // Not an error - an older client build sends nothing at all, and that
        // must not be recorded as though it were a known platform.
        $this->assertSame('unknown', $this->info([])['attestation_platform']);
        $this->assertSame('unknown', $this->info(['attestation_platform' => 'Android'])['attestation_platform']);
    }

    public function test_arbitrary_client_text_cannot_reach_the_audit_record(): void
    {
        // The whole point of the whitelist: this is stored in the attendance
        // row's JSON and rendered back in the admin panel.
        $this->assertSame(
            'unknown',
            $this->info(['attestation_platform' => '<script>alert(1)</script>'])['attestation_platform']
        );
    }

    public function test_mock_location_flag_is_coerced_to_a_real_boolean(): void
    {
        // JSON and form-encoded clients disagree about how to send a boolean,
        // so "false"/"0"/0 must not end up truthy in the record.
        foreach ([true, 'true', '1', 1] as $truthy) {
            $this->assertTrue($this->info(['mock_location_checked' => $truthy])['mock_location_checked']);
        }

        foreach ([false, 'false', '0', 0, null] as $falsy) {
            $this->assertFalse($this->info(['mock_location_checked' => $falsy])['mock_location_checked']);
        }

        $this->assertFalse($this->info([])['mock_location_checked']);
    }
}
