<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * config/cors.php is published rather than left to the framework fallback,
 * and three of its values are load-bearing enough to pin.
 */
class CorsConfigTest extends TestCase
{
    public function test_uploaded_files_are_cors_enabled(): void
    {
        // Without files/* every avatar and attendance selfie is a hard image
        // failure in a browser client on another origin - Flutter 3.44 has no
        // HTML renderer left, so all images are fetched via XHR.
        $this->assertContains('files/*', config('cors.paths'));
        $this->assertContains('api/*', config('cors.paths'));
    }

    public function test_credentials_are_not_supported(): void
    {
        // Auth is a bearer token. Enabling this is the first step toward a
        // session cookie spanning tenant subdomains, which SESSION_DOMAIN is
        // pinned to null to prevent.
        $this->assertFalse(config('cors.supports_credentials'));
    }

    public function test_the_wildcard_origin_is_not_used(): void
    {
        $origins = config('cors.allowed_origins');

        $this->assertNotEmpty($origins);
        $this->assertNotContains('*', $origins);
    }

    public function test_date_is_exposed_so_a_browser_client_can_read_it(): void
    {
        // Date is not CORS-safelisted; unexposed, the browser hides it from JS.
        $this->assertContains('Date', config('cors.exposed_headers'));
    }
}
