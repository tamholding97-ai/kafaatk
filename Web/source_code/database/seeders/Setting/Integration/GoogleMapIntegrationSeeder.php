<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class GoogleMapIntegrationSeeder extends Seeder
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

        // Google Map Integration Start
        $integrations[] = [
            'name' => 'Google Map',
            'slug' => 'google_map',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/google-map.png',
            ]),
            'short_description' => 'Integrate Google Maps to enable location features in your application.',
            'integration_steps' => json_encode([
                'Step 1' => 'Go to Google Cloud Console and create a project.',
                'Step 2' => 'Enable Maps JavaScript API.',
                'Step 3' => 'Generate an API key and paste it below.',
                'Step 4' => 'Save and test the map functionality.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'google_map',
                'key' => 'google_map_key',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Google map key',
                    'placeholder' => 'Enter Google Maps API key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://developers.google.com/maps/documentation/javascript/get-api-key',
                    'doc_text' => 'Use this key to load Google Maps in your application.',
                ]),
            ],
        ];

        // Google Map Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
