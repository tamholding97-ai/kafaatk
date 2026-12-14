<?php

namespace Database\Seeders\Setting\Integration;

use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Database\Seeder;

class StripeIntegrationSeeder extends Seeder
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

        $integrations[] = [
            'name' => 'Stripe',
            'slug' => 'stripe',
            'has_permission' => null,
            'image' => json_encode([
                'disk' => config('filesystems.default'),
                'file' => 'seeder/integration/stripe.png',
            ]),
            'short_description' => 'Integrate Stripe to enable secure online payments in your application.',
            'integration_steps' => json_encode([
                'Step 1' => 'Go to your Stripe Dashboard.',
                'Step 2' => 'Navigate to Developers > API Keys.',
                'Step 3' => 'Copy the "Publishable key" and "Secret key" and paste them below.',
            ]),
            'status' => 'active',
            'company_id' => $company_id,
        ];

        $fields[] = [
            [
                'integration_slug' => 'stripe',
                'key' => 'stripe_key',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Stripe Key',
                    'placeholder' => 'Enter your Stripe Key',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://dashboard.stripe.com/apikeys',
                    'doc_text' => 'This is your Stripe publishable API key.',
                ]),
            ],
            [
                'integration_slug' => 'stripe',
                'key' => 'stripe_secret',
                'value' => '',
                'status' => 'active',
                'input_info' => json_encode([
                    'type' => 'text',
                    'options' => [],
                    'label' => 'Stripe Secret',
                    'placeholder' => 'Enter your Stripe Secret',
                    'column' => 'col-md-12',
                    'validation' => 'required|max:255',
                    'doc_link' => 'https://dashboard.stripe.com/apikeys',
                    'doc_text' => 'This is your Stripe secret API key.',
                ]),
            ],
        ];

        Integration::insert($integrations);
        IntegrationSetting::insert(array_merge(...$fields));
    }
}
