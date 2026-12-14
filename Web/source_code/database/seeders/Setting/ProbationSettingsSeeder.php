<?php

namespace Database\Seeders\Setting;

use App\Models\Company;
use App\Models\Setting\Setting;
use Illuminate\Database\Seeder;

class ProbationSettingsSeeder extends Seeder
{
    public function run()
    {
        // Get the first available company ID
        $company_id = Company::first()?->id ?? 1;

        $data = [
            // Probation Duration
            [
                'group' => 'Probation & Increment',
                'key' => 'probation_duration_days',
                'value' => '90',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'number',
                    'label' => 'Probation Duration (Days)',
                    'placeholder' => 'Enter Duration in Days',
                    'column' => 'col-md-4',
                    'validation' => 'required|integer|min:1',
                ],
            ],

            // Increment Cycle
            [
                'group' => 'Probation & Increment',
                'key' => 'increment_cycle',
                'value' => '12',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        '3' => 'Quarterly (3 Months)',
                        '6' => 'Bi-Annual (6 Months)',
                        '12' => 'Annual (12 Months)',
                    ],
                    'label' => 'Increment Cycle',
                    'placeholder' => 'Select Increment Cycle',
                    'column' => 'col-md-4',
                    'validation' => 'required',
                ],
            ],

            // Alert Before Time
            [
                'group' => 'Probation & Increment',
                'key' => 'alert_before_days',
                'value' => '7',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'number',
                    'label' => 'Alert Before Days',
                    'placeholder' => 'Enter Days Before Alert',
                    'column' => 'col-md-4',
                    'validation' => 'required|integer|min:1',
                ],
            ],

        ];

        foreach ($data as $setting) {
            Setting::create($setting);
        }
    }
}
