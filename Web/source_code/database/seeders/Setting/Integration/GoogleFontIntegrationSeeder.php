<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class GoogleFontIntegrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first available company ID
        $company_id = \App\Models\Company::first()?->id ?? 1;

        $integrations = [];
        $fields = [];

        // Google Font Integration Start
        $integrations[] = [
            'name' => 'Google Font',
            'slug' => 'google_font',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/google-font.png',
            ]),
            'short_description' => 'Integrate Google Fonts to customize the typography of your application.',
            'integration_steps' => json_encode([
                'Step 1' => 'Generate your API key from Google Fonts Developer Console.',
                'Step 2' => 'Enter the API key below.',
                'Step 3' => 'Save and apply fonts in your theme settings.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'google_font',
                'key' => 'google_font_app_key',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Google font app key',
                    'placeholder' => 'Enter Google Fonts API key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://developers.google.com/fonts/docs/developer_api',
                    'doc_text' => 'You can find your API key in the Google Fonts Developer API documentation.',
                ]),
            ],
        ];

        // Google Font Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
