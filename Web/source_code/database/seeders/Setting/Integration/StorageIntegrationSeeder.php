<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class StorageIntegrationSeeder extends Seeder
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

        // Storage Integration Settings Start
        $integrations[] = [
            'name' => 'Storage',
            'slug' => 'storage',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/storage.png',
            ]),
            'short_description' => 'Configure file storage options for your application, including local storage or cloud storage like AWS S3.',
            'integration_steps' => json_encode([
                'Step 1' => 'Choose your preferred default storage option (Local or S3).',
                'Step 2' => 'If using AWS S3, enter your access key, secret key, region, and bucket information.',
                'Step 3' => 'Save the configuration and test file uploads to ensure connectivity.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'storage',
                'key' => 'default_storage',
                'value' => 'public',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'public' => 'Local',
                        's3' => 'S3',
                    ],
                    'label' => 'Default Storage',
                    'placeholder' => 'Choose storage type',
                    'column' => 'col-md-12',
                    'validation' => 'required',
                    'doc_link' => 'https://laravel.com/docs/filesystem',
                    'doc_text' => 'Choose your preferred storage driver (e.g., Local, S3).',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_access_key_id',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'AWS Access Key ID',
                    'placeholder' => 'Enter AWS Access Key ID',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_secret_access_key',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'AWS Secret Access Key',
                    'placeholder' => 'Enter AWS Secret Access Key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_default_region',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'AWS Default Region',
                    'placeholder' => 'e.g. us-east-1',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_bucket',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'AWS Bucket Name',
                    'placeholder' => 'Enter your S3 bucket name',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_endpoint_url',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'S3 or S3 Compatible Endpoint URL',
                    'placeholder' => 'Enter your S3 or S3 compatible endpoint URL (https://s3.amazonaws.com)',
                    'column' => 'col-md-12',
                    'validation' => 'nullable|max:255',
                    'doc_text' => 'If you have a custom endpoint URL for S3 or S3-compatible services, enter it here. Leave blank for default endpoints.',
                ]),
            ],
            [
                'integration_slug' => 'storage',
                'key' => 'aws_use_path_style_endpoint',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'label' => 'Use Path Style Endpoint',
                    'placeholder' => 'Select path style usage',
                    'column' => 'col-md-12',
                    'validation' => 'required',
                    'doc_link' => 'https://docs.aws.amazon.com/AmazonS3/latest/userguide/VirtualHosting.html',
                    'doc_text' => 'Enable this if your provider requires path-style access for S3.',
                ]),
            ],
        ];

        // Storage Integration Settings End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
