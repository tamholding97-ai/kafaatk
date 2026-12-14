<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GoogleCalendarIntegrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyId = DB::table('companies')->value('id');
        $integrations = [];
        $fields = [];

        // Google Calendar Integration Start
        $integrations[] = [
            'name' => 'Google Calendar',
            'slug' => 'google_calendar',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/google-calendar.png',
            ]),
            'short_description' => 'Create calendar events with Google Meet links automatically included.',
            'integration_steps' => json_encode([
                'Step 1' => 'Go to Google Cloud Console and create or select a project.',
                'Step 2' => 'Enable the Google Calendar API.',
                'Step 3' => 'Create OAuth 2.0 Client ID credentials.',
                'Step 4' => 'Add Redirect URL: https://your-domain.com/auth/google/callback (use your actual domain).',
                'Step 5' => 'Download the credentials JSON and copy Client ID and Secret.',
                'Step 6' => 'Paste the credentials below and click "Authorize" to connect.',
            ]),
            'status' => 'active',
            'company_id' => $companyId,
        ];

        $fields[] = [
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_calendar_client_id',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Google Calendar Client ID',
                    'placeholder' => 'Enter your Google OAuth 2.0 Client ID',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://console.cloud.google.com/apis/credentials',
                    'doc_text' => 'OAuth 2.0 Client ID from Google Cloud Console.',
                ]),
            ],
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_calendar_client_secret',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Google Calendar Client Secret',
                    'placeholder' => 'Enter your Google OAuth 2.0 Client Secret',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_text' => 'OAuth 2.0 Client Secret from Google Cloud Console.',
                ]),
            ],
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_calendar_project_id',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Google Project ID',
                    'placeholder' => 'Enter your Google Cloud Project ID',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_text' => 'Google Cloud Project ID where Calendar API is enabled.',
                ]),
            ],
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_access_token',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Access Token',
                    'placeholder' => 'OAuth access token (automatically set during authorization)',
                    'column' => 'col-md-12',
                    'readonly' => true,
                    'doc_text' => 'OAuth access token (automatically set during authorization).',
                ]),
            ],
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_refresh_token',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Refresh Token',
                    'placeholder' => 'OAuth refresh token (automatically set during authorization)',
                    'column' => 'col-md-12',
                    'readonly' => true,
                    'doc_text' => 'OAuth refresh token (automatically set during authorization).',
                ]),
            ],
            [
                'integration_slug' => 'google_calendar',
                'key' => 'google_token_expires_at',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Token Expires At',
                    'placeholder' => 'Token expiration timestamp (automatically set)',
                    'column' => 'col-md-12',
                    'readonly' => true,
                    'doc_text' => 'Token expiration timestamp.',
                ]),
            ],
        ];

        // Google Calendar Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
