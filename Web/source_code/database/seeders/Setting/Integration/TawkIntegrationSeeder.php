<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class TawkIntegrationSeeder extends Seeder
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

        // Tawk Integration Start
        $integrations[] = [
            'name' => 'Tawk',
            'slug' => 'tawk',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/tawk.png',
            ]),
            'short_description' => 'Integrate Tawk.to to enable live chat support on your platform.',
            'integration_steps' => json_encode([
                'Step 1' => 'Log in to your Tawk.to dashboard.',
                'Step 2' => 'Copy the unique path (https://embed.tawk.to/[Copy This Section of URL]) from the JavaScript widget script.',
                'Step 3' => 'Paste it below and enable the integration.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'tawk',
                'key' => 'is_tawk_enable',
                'value' => '0',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'label' => 'Enable tawk',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'placeholder' => 'Enable or disable Tawk integration',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:0,1',
                    'doc_link' => 'https://www.tawk.to',
                    'doc_text' => 'Enable or disable live chat by toggling this option.',
                ]),
            ],
            [
                'integration_slug' => 'tawk',
                'key' => 'tawk_chat_widget_script',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'label' => 'Tawk widget script',
                    'placeholder' => 'e.g. 68c7bd4785491925b62dc9/1j5wwrro1d',
                    'column' => 'col-md-12',
                    'validation' => 'required',
                    'doc_text' => 'https://embed.tawk.to/[Copy This Section of URL]',
                ]),
            ],
        ];

        // Tawk Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
