<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class RecaptchaIntegrationSeeder extends Seeder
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

        // reCAPTCHA Integration Start
        $integrations[] = [
            'name' => 'reCAPTCHA',
            'slug' => 'recaptcha',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/recaptcha.png',
            ]),
            'short_description' => 'Add Google reCAPTCHA to your forms for enhanced security against bots.',
            'integration_steps' => json_encode([
                'Step 1' => 'Go to https://www.google.com/recaptcha/admin/create and register your domain.',
                'Step 2' => 'Copy the Site Key and Secret Key.',
                'Step 3' => 'Paste both keys below and enable reCAPTCHA.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'recaptcha',
                'key' => 'is_recaptcha_enable',
                'value' => '0',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'label' => 'Enable recaptcha',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'placeholder' => 'Select to enable or disable',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:0,1',
                    'doc_link' => 'https://developers.google.com/recaptcha/docs/v3',
                    'doc_text' => 'Enable Google reCAPTCHA to protect your forms from bots.',
                ]),
            ],
            [
                'integration_slug' => 'recaptcha',
                'key' => 'recaptcha_sitekey',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Recaptcha sitekey',
                    'placeholder' => 'Enter your reCAPTCHA Site Key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'recaptcha',
                'key' => 'recaptcha_secret',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Recaptcha secret',
                    'placeholder' => 'Enter your reCAPTCHA Secret Key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
        ];

        // reCAPTCHA Integration End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
