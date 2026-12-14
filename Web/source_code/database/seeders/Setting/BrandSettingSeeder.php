<?php

namespace Database\Seeders\Setting;

use App\Models\Setting\BrandSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class BrandSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Detailed format only for colors and UI elements
        $colorSettings = [

            // Colors For Web Theme
            ['name' => 'web_primary_color', 'value' => '#5641f3', 'platform' => 'web'],
            ['name' => 'web_secondary_color', 'value' => '#f26522', 'platform' => 'web'],
            ['name' => 'web_text_primary', 'value' => '#161F2B', 'platform' => 'web'],
            ['name' => 'web_text_secondary', 'value' => '#3D454F', 'platform' => 'web'],
            ['name' => 'web_text_tertiary', 'value' => '#FF991A', 'platform' => 'web'],
            ['name' => 'web_text_sub_title', 'value' => '#545C66', 'platform' => 'web'],
            ['name' => 'web_button_primary', 'value' => '#5641f3', 'platform' => 'web'],
            ['name' => 'web_button_text_color', 'value' => '#ffffff', 'platform' => 'web'],
            ['name' => 'web_border_primary', 'value' => '#eaeaea', 'platform' => 'web'],
            ['name' => 'web_border_secondary', 'value' => '#BDC7D2', 'platform' => 'web'],
            ['name' => 'web_bg_primary', 'value' => '#f0f3f5', 'platform' => 'web'],
            ['name' => 'web_bg_secondary', 'value' => '#ffffff', 'platform' => 'web'],
        ];

        $fields = [];

        foreach ($colorSettings as $item) {
            $fields[] = [
                'key' => $item['name'],
                'value' => $item['value'],
                'platform' => $item['platform'],
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'color',
                    'label' => ucfirst(str_replace('_', ' ', $item['name'])),
                    'placeholder' => 'Enter '.ucfirst(str_replace('_', ' ', $item['name'])),
                    'column' => 'col-md-6',
                ]),
            ];
        }

        // For Other Fields
        $otherFields = [
            [
                'key' => 'logo',
                'value' => json_encode([
                    'disk' => 'public',
                    'files' => ['seeder/brand/dark-logo.png'],
                ]),
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'image',
                    'label' => 'Logo',
                    'placeholder' => 'Upload Logo',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'logo_white',
                'value' => json_encode([
                    'disk' => 'public',
                    'files' => ['seeder/brand/white-logo.png'],
                ]),
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'image',
                    'label' => 'White Logo',
                    'placeholder' => 'Upload White Logo',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'favicon',
                'value' => json_encode([
                    'disk' => 'public',
                    'files' => ['seeder/brand/fav.png'],
                ]),
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'image',
                    'label' => 'Favicon',
                    'placeholder' => 'Upload Favicon',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'web_font_family',
                'value' => 'Open Sans',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'label' => 'Google Font',
                    'placeholder' => 'Select Font',
                    'column' => 'col-md-6',
                    'doc_text' => 'You have to integrate google font first. Go to Settings > Integrations > Then integrate Google Font',
                ]),
            ],
            [
                'key' => 'company_name',
                'value' => 'TrustedHRM',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Company Name',
                    'placeholder' => 'Enter Company Name',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'company_description',
                'value' => 'Partner up with TrustedHRM and have your ideas crafted with care and compassion.',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'label' => 'Company Description',
                    'placeholder' => 'Enter Company Description',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'company_phone',
                'value' => '+1920000000',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Phone',
                    'placeholder' => 'Enter Phone Number',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'company_email',
                'value' => 'yourmail@yourdomain.com',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Email',
                    'placeholder' => 'Enter Email Address',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'company_domain',
                'value' => 'TrustedHRM',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Domain',
                    'placeholder' => 'TrustedHRM',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'company_address',
                'value' => 'Abc 668 67428 Glens, Connellymouth, IA 99042',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'label' => 'Address',
                    'placeholder' => 'Enter Address',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'meta_title',
                'value' => 'TrustedHRM – Your Partner in Workforce Excellence.',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Meta Title',
                    'placeholder' => 'Enter Meta Title',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'meta_description',
                'value' => 'Trusted HRM - Borderless Dynamic Duty Schedule Management with Employee, Lifecycle, Asset, Credentials, Multi-Level Leave, Activity Timeline, Evaluation, Timesheet Management and more.',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'label' => 'Meta Description',
                    'placeholder' => 'Enter Meta Description',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'meta_keywords',
                'value' => 'attendance, finance, hr management, employee, human, laravel, leave,office, office-attendance, php, report, resource',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'label' => 'Meta Keywords',
                    'placeholder' => 'Enter Meta Keywords',
                    'column' => 'col-md-6',
                    'doc_text' => 'Enter keywords separated by comma (,) for better SEO results.',
                ]),
            ],
            [
                'key' => 'meta_image',
                'value' => json_encode([
                    'disk' => 'public',
                    'files' => ['seeder/brand/dark-logo.png'],
                ]),
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'image',
                    'label' => 'Meta Image',
                    'placeholder' => 'Upload Meta Image',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'android_url',
                'value' => '',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Android App URL',
                    'placeholder' => 'Enter Android App URL',
                    'column' => 'col-md-6',
                ]),
            ],
            [
                'key' => 'ios_url',
                'value' => '',
                'platform' => 'web',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'IOS App URL',
                    'placeholder' => 'Enter IOS App URL',
                    'column' => 'col-md-6',
                ]),
            ],
        ];

        // Merge them in one shot
        $fields = array_merge($fields, $otherFields);
        BrandSetting::insert($fields);

        Cache::forget('brand_settings');
    }
}
