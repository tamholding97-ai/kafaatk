<?php

namespace Database\Seeders\Setting;

use App\Models\Company;
use App\Models\Setting\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run()
    {
        // Get the first available company ID
        $company_id = Company::first()?->id ?? 1;

        $data = [
            [
                'group' => 'General',
                'key' => 'date_format',
                'value' => 'd/m/Y',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        'd-m-Y' => 'DD-MM-YYYY',
                        'm-d-Y' => 'MM-DD-YYYY',
                        'Y-m-d' => 'YYYY-MM-DD',
                        'd/m/Y' => 'DD/MM/YYYY',
                        'm/d/Y' => 'MM/DD/YYYY',
                        'Y/m/d' => 'YYYY/MM/DD',
                        'd.M.Y' => 'DD.MM.YYYY',
                        'M d, Y' => 'Mon DD, YYYY',
                        'd M Y' => 'DD Mon YYYY',
                        'l, d M Y' => 'Day, DD Mon YYYY',
                        'D, d M Y' => 'Abbr-Day, DD Mon YYYY',
                        'F j, Y' => 'Month DD, YYYY',
                        'j F Y' => 'DD Month YYYY',
                    ],
                    'label' => 'Date Format',
                    'placeholder' => 'Select Format',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'time_format',
                'value' => 'h:i A',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        'H:i' => '24-hour (HH:MM)',
                        'H:i:s' => '24-hour (HH:MM:SS)',
                        'h:i A' => '12-hour (HH:MM AM/PM)',
                        'h:i:s A' => '12-hour (HH:MM:SS AM/PM)',
                        'g:i A' => '12-hour (H:MM AM/PM, no leading 0)',
                        'g:i:s A' => '12-hour (H:MM:SS AM/PM, no leading 0)',
                    ],
                    'label' => 'Time Format',
                    'placeholder' => 'Select Format',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'fiscal_year',
                'value' => '1',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        '1' => 'January - December',
                        '2' => 'February - January',
                        '3' => 'March - February',
                        '4' => 'April - March',
                        '5' => 'May - April',
                        '6' => 'June - May',
                        '7' => 'July - June',
                        '8' => 'August - July',
                        '9' => 'September - August',
                        '10' => 'October - September',
                        '11' => 'November - October',
                        '12' => 'December - November',
                    ],
                    'label' => 'Fiscal Year',
                    'placeholder' => 'Select Fiscal Year',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'salary_deduction_from',
                'value' => 'basic_salary',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        'basic_salary' => 'Basic Salary',
                        'gross_salary' => 'Gross Salary',
                    ],
                    'label' => 'Salary Deduction From',
                    'placeholder' => 'Salary Deduction From',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'show_language_switcher_on_header',
                'value' => '1',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select_switcher',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'label' => 'Show Language On Header',
                    'placeholder' => 'Select Status',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'skip_mail_configuration',
                'value' => '0',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select_switcher',
                    'options' => [
                        '1' => 'Yes',
                        '0' => 'No',
                    ],
                    'label' => 'Skip Mail Configuration.',
                    'placeholder' => 'Select Status',
                    'column' => 'col-md-3',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'default_latitude',
                'value' => '23.8040930',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'number',
                    'label' => 'Default Latitude',
                    'placeholder' => 'Default Latitude',
                    'column' => 'col-md-2',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'default_longitude',
                'value' => '90.4152376',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'number',
                    'label' => 'Default Longitude',
                    'placeholder' => 'Default Longitude',
                    'column' => 'col-md-2',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'General',
                'key' => 'default_map_zoom',
                'value' => '12',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'number',
                    'label' => 'Default Map Zoom',
                    'placeholder' => 'Default Map Zoom',
                    'column' => 'col-md-2',
                    'validation' => 'required',
                ],
            ],

            // Currency Start
            [
                'group' => 'Currency',
                'key' => 'currency',
                'value' => 2,
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        1 => 'BDT',
                        2 => 'USD',
                        3 => 'INR',
                    ],
                    'label' => 'Default Currency',
                    'placeholder' => 'Select Currency',
                    'column' => 'col-md-4',
                    'validation' => 'required',
                ],
            ],
            [
                'group' => 'Currency',
                'key' => 'currency_symbol',
                'value' => '$',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'text',
                    'label' => 'Currency Symbol',
                    'placeholder' => 'Enter Symbol (e.g. $)',
                    'column' => 'col-md-4',
                    'validation' => 'required|string|max:3',
                ],
            ],
            [
                'group' => 'Currency',
                'key' => 'currency_code',
                'value' => 'USD',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'text',
                    'label' => 'Currency Code',
                    'placeholder' => 'Enter Code (e.g. USD)',
                    'column' => 'col-md-4',
                    'validation' => 'required|string|max:3',
                ],
            ],
            // Currency End
            [
                'group' => 'Pages',
                'key' => 'terms_and_conditions',
                'value' => 'By downloading or using the Trusted HRM app, you agree to use the app as provided by Onesttech (“Service Provider”) for commercial purposes. Unauthorized copying, modification, or redistribution of the app is prohibited. The Service Provider may update, modify, or discontinue the app at any time. Users are responsible for their device’s security, maintaining updates, and complying with applicable laws. Continued use of the app constitutes acceptance of these terms.',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'editor',
                    'label' => 'Terms and Conditions',
                    'placeholder' => 'Enter Terms & Conditions',
                    'column' => 'col-md-12',
                    'validation' => 'nullable',
                ],
            ],
            [
                'group' => 'Pages',
                'key' => 'privacy_policy',
                'value' => 'The Trusted HRM app collects device and usage information such as IP address, operating system, pages visited, and location data to provide personalized services and improve app functionality. Aggregated and anonymized data may be shared with third-party services for analytics. Personal data is retained only as long as necessary. The app does not knowingly collect information from children under 13. Users may opt out by uninstalling the app. Safeguards are implemented to protect your data, and continued use indicates consent to this policy. For inquiries, contact sales@onesttech.com.',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'editor',
                    'label' => 'Privacy Policy',
                    'placeholder' => 'Enter Privacy Policy',
                    'column' => 'col-md-12',
                    'validation' => 'nullable',
                ],
            ],
            [
                'group' => 'Pages',
                'key' => '247_support',
                'value' => '8801959335555',
                'status' => 'active',
                'company_id' => $company_id,
                'input_info' => [
                    'type' => 'editor',
                    'label' => '247 Support',
                    'placeholder' => 'Enter 247 Support',
                    'column' => 'col-md-12',
                    'validation' => 'nullable',
                ],
            ],
        ];

        foreach ($data as $setting) {
            Setting::create($setting);
        }
    }
}
