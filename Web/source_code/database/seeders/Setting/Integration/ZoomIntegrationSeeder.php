<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ZoomIntegrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companyId = DB::table('companies')->value('id');
        $integrations = [];
        $fields = [];

        // Zoom Integration Start
        $integrations[] = [
            'name' => 'Zoom',
            'slug' => 'zoom',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/zoom.png',
            ]),
            'short_description' => 'Create Zoom meeting links directly using OAuth API credentials.',
            'integration_steps' => json_encode([
                'Step 1' => 'Go to Zoom Marketplace (marketplace.zoom.us) and create an OAuth app.',
                'Step 2' => 'Set App Type to "OAuth" and Category to "Business".',
                'Step 3' => 'Add Redirect URL: {your-domain}/auth/zoom/callback (must match your app URL exactly).',
                'Step 4' => 'Add required scope: meeting:write:meeting:admin (for creating meetings).',
                'Step 5' => 'For Development apps: Add test users in the "Test" section who will authorize the app.',
                'Step 6' => 'Copy your Client ID and Client Secret from the app credentials page.',
                'Step 7' => 'Paste the credentials below and click "Authorize" to connect (must use a test user account).',
            ]),
            'status' => 'active',
            'company_id' => $companyId,
        ];

        $fields[] = [
            [
                'integration_slug' => 'zoom',
                'key' => 'zoom_client_id',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Zoom Client ID',
                    'placeholder' => 'Enter your Zoom Client ID',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://marketplace.zoom.us/develop/create',
                    'doc_text' => 'Client ID from your Zoom OAuth app.',
                ]),
            ],
            [
                'integration_slug' => 'zoom',
                'key' => 'zoom_client_secret',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Zoom Client Secret',
                    'placeholder' => 'Enter your Zoom Client Secret',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_text' => 'Client Secret from your Zoom OAuth app.',
                ]),
            ],
            [
                'integration_slug' => 'zoom',
                'key' => 'zoom_access_token',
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
                'integration_slug' => 'zoom',
                'key' => 'zoom_refresh_token',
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
                'integration_slug' => 'zoom',
                'key' => 'zoom_token_expires_at',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Token Expires At',
                    'placeholder' => 'Token expiration timestamp',
                    'column' => 'col-md-12',
                    'readonly' => true,
                    'doc_text' => 'Token expiration timestamp.',
                ]),
            ],
        ];

        // Zoom Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
