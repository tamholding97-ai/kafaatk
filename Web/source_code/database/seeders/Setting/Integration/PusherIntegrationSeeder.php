<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Company;
use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class PusherIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        $company_id = Company::first()?->id ?? 1;

        $integrations = [];
        $fields = [];

        $integrations[] = [
            'name' => 'Pusher',
            'slug' => 'pusher',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/pusher.png',
            ]),
            'short_description' => 'Enable real-time communication in your app using Pusher Channels.',
            'integration_steps' => json_encode([
                'Step 1' => 'Log in to your Pusher account and create an app.',
                'Step 2' => 'Copy your App ID, Key, Secret, and Cluster.',
                'Step 3' => 'Paste the credentials into the fields below.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'pusher',
                'key' => 'pusher_app_id',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Pusher App ID',
                    'placeholder' => 'Enter your Pusher App ID',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://pusher.com/docs/channels/getting_started',
                    'doc_text' => 'Used to identify your Pusher app.',
                ]),
            ],
            [
                'integration_slug' => 'pusher',
                'key' => 'pusher_app_key',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Pusher App Key',
                    'placeholder' => 'Enter your Pusher App Key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'pusher',
                'key' => 'pusher_app_secret',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Pusher App Secret',
                    'placeholder' => 'Enter your Pusher App Secret',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'pusher',
                'key' => 'pusher_app_cluster',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Pusher App Cluster',
                    'placeholder' => 'e.g. mt1',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
        ];

        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
