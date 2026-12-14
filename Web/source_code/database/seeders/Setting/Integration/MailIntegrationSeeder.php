<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class MailIntegrationSeeder extends Seeder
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

        // Mail Integration Settings Start
        $integrations[] = [
            'name' => 'Mail',
            'slug' => 'mail',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/mail.png',
            ]),
            'short_description' => 'Configure your outgoing email service using SMTP.',
            'integration_steps' => json_encode([
                'Step 1' => 'Enter your SMTP host, port, and credentials.',
                'Step 2' => 'Choose encryption method (TLS or SSL).',
                'Step 3' => 'Specify sender address and name.',
                'Step 4' => 'Save the configuration and send a test email to verify setup.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'mail',
                'key' => 'mail_host',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Mail host',
                    'placeholder' => 'smtp.example.com',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_port',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Mail port',
                    'placeholder' => '587',
                    'column' => 'col-md-12',
                    'validation' => 'required|numeric',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_username',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Mail username',
                    'placeholder' => 'Enter SMTP username',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_password',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'password',
                    'label' => 'Mail password',
                    'placeholder' => 'Enter SMTP password',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_encryption',
                'value' => 'tls',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'tls' => 'TLS',
                        'ssl' => 'SSL',
                    ],
                    'label' => 'Mail encryption',
                    'placeholder' => 'Select encryption',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:tls,ssl',
                    'doc_link' => 'https://laravel.com/docs/mail',
                    'doc_text' => 'Choose encryption method for your SMTP connection.',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_from_address',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Mail from address',
                    'placeholder' => 'no-reply@example.com',
                    'column' => 'col-md-12',
                    'validation' => 'required|email|max:255',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_from_name',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'label' => 'Mail from name',
                    'placeholder' => 'Your App Name',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                ]),
            ],
            [
                'integration_slug' => 'mail',
                'key' => 'mail_send_method',
                'value' => 'default',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'select',
                    'options' => [
                        'default' => 'Default',
                        'queue' => 'Queue',
                    ],
                    'label' => 'Mail Send Method',
                    'placeholder' => 'Select Method',
                    'column' => 'col-md-12',
                    'validation' => 'required|in:default,queue',
                    'doc_text' => 'By default, emails are sent immediately, which may cause slight delays. To improve performance, you can choose the "Queue" option to send emails in the background.
⚠️ Important: If you select "Queue" but the job queue is not running, the email will not be sent.',
                ]),
            ],
        ];

        // Mail Integration Settings End
        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
