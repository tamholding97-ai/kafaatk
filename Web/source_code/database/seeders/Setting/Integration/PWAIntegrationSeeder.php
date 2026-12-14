<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class PWAIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        // Get the first available company ID
        $company_id = \App\Models\Company::first()?->id ?? 1;

        $integrations = [];
        $fields = [];

        $integrations[] = [
            'name' => 'PWA',
            'slug' => 'pwa',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/pwa.png',
            ]),
            'short_description' => 'Progressive Web App (PWA) enables your web application to work like a native app with offline support, push notifications, and home screen installation.',
            'integration_steps' => json_encode([
                'Step 1' => 'Configure basic PWA settings like name, description, and colors.',
                'Step 2' => 'Upload or specify paths to PWA icons in various sizes.',
                'Step 3' => 'Enable desired PWA features like offline support and push notifications.',
                'Step 4' => 'Test your PWA installation and functionality.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        // PWA Integration Settings Start
        $fields[] = [
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_enabled',
                'value' => '1',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'label' => 'PWA Enabled',
                    'placeholder' => 'Enable or disable PWA functionality',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:0,1',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Enable Progressive Web App features for your application.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_name',
                'value' => 'HRM Application',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'App Name',
                    'placeholder' => 'Enter your PWA application name',
                    'column' => 'col-md-12',
                    'validation' => 'required|string|max:255',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Full name of your PWA application that appears in the app launcher.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_short_name',
                'value' => 'HRM',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Short Name',
                    'placeholder' => 'Enter short name (max 12 characters)',
                    'column' => 'col-md-12',
                    'validation' => 'required|string|max:12',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Short name for your PWA (maximum 12 characters for home screen display).',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_description',
                'value' => 'Human Resource Management System',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'textarea',
                    'options' => [],
                    'label' => 'Description',
                    'placeholder' => 'Enter your PWA description',
                    'column' => 'col-md-12',
                    'validation' => 'required|string|max:500',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Description of your PWA application for app stores and browsers.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_theme_color',
                'value' => '#2978E5',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'color',
                    'options' => [],
                    'label' => 'Theme Color',
                    'placeholder' => 'Select theme color',
                    'column' => 'col-md-12',
                    'validation' => 'required|regex:/^#[0-9A-F]{6}$/i',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Primary theme color for your PWA (used in browser UI and system bars).',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_background_color',
                'value' => '#ffffff',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'color',
                    'options' => [],
                    'label' => 'Background Color',
                    'placeholder' => 'Select background color',
                    'column' => 'col-md-12',
                    'validation' => 'required|regex:/^#[0-9A-F]{6}$/i',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Background color for your PWA (used during app launch and loading).',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_display',
                'value' => 'standalone',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'standalone' => 'Standalone (App-like)',
                        'minimal-ui' => 'Minimal UI',
                        'browser' => 'Browser',
                        'fullscreen' => 'Fullscreen',
                    ],
                    'label' => 'Display Mode',
                    'placeholder' => 'Select display mode',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:standalone,minimal-ui,browser,fullscreen',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'How your PWA should be displayed when launched from the home screen.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_orientation',
                'value' => 'portrait-primary',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'portrait-primary' => 'Portrait Primary',
                        'portrait-secondary' => 'Portrait Secondary',
                        'landscape-primary' => 'Landscape Primary',
                        'landscape-secondary' => 'Landscape Secondary',
                        'any' => 'Any',
                    ],
                    'label' => 'Orientation',
                    'placeholder' => 'Select orientation',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:portrait-primary,portrait-secondary,landscape-primary,landscape-secondary,any',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Preferred orientation for your PWA on mobile devices.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_start_url',
                'value' => '/',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Start URL',
                    'placeholder' => 'Enter start URL (e.g., /)',
                    'column' => 'col-md-12',
                    'validation' => 'required|string|max:255',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'URL where your PWA should start when launched from the home screen.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_scope',
                'value' => '/',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Scope',
                    'placeholder' => 'Enter scope (e.g., /)',
                    'column' => 'col-md-12',
                    'validation' => 'required|string|max:255',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Scope of your PWA (usually root / for full app access).',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_status_bar_style',
                'value' => 'default',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'default' => 'Default',
                        'black' => 'Black',
                        'black-translucent' => 'Black Translucent',
                    ],
                    'label' => 'Status Bar Style',
                    'placeholder' => 'Select status bar style',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:default,black,black-translucent',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Status bar style for iOS devices when PWA is launched.',
                ]),
            ],

            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_72x72',
                'value' => '/pwa-icons/icon-72x72.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '72x72 Icon',
                    'placeholder' => 'Upload 72x72 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 72x72 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_96x96',
                'value' => '/pwa-icons/icon-96x96.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '96x96 Icon',
                    'placeholder' => 'Upload 96x96 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 96x96 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_128x128',
                'value' => '/pwa-icons/icon-128x128.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '128x128 Icon',
                    'placeholder' => 'Upload 128x128 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 128x128 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_144x144',
                'value' => '/pwa-icons/icon-144x144.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '144x144 Icon',
                    'placeholder' => 'Upload 144x144 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 144x144 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_152x152',
                'value' => '/pwa-icons/icon-152x152.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '152x152 Icon',
                    'placeholder' => 'Upload 152x152 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 152x152 pixel icon (Apple Touch Icon). Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_192x192',
                'value' => '/pwa-icons/icon-192x192.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '192x192 Icon',
                    'placeholder' => 'Upload 192x192 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 192x192 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_384x384',
                'value' => '/pwa-icons/icon-384x384.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '384x384 Icon',
                    'placeholder' => 'Upload 384x384 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 384x384 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_icon_512x512',
                'value' => '/pwa-icons/icon-512x512.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => '512x512 Icon',
                    'placeholder' => 'Upload 512x512 pixel icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload 512x512 pixel icon for your PWA. Recommended: PNG format.',
                ]),
            ],
            [
                'integration_slug' => 'pwa',
                'key' => 'pwa_apple_touch_icon',
                'value' => '/pwa-icons/icon-152x152.png',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'file',
                    'options' => [
                        'accept' => 'image/png,image/jpeg,image/svg+xml',
                        'max_size' => '2048',
                    ],
                    'label' => 'Apple Touch Icon',
                    'placeholder' => 'Upload Apple touch icon (PNG, JPG, SVG)',
                    'column' => 'col-md-12',
                    'validation' => 'required|image|mimes:png,jpg,jpeg,svg|max:2048',
                    'doc_link' => 'https://web.dev/progressive-web-apps/',
                    'doc_text' => 'Upload Apple touch icon for iOS devices. Recommended: PNG format.',
                ]),
            ],
        ];

        // PWA Integration Settings End

        // Delete existing PWA integration and settings if they exist
        Integration::where('slug', 'pwa')->delete();
        IntegrationSetting::where('integration_slug', 'pwa')->delete();

        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
