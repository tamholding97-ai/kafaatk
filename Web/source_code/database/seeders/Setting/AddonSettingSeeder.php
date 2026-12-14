<?php

namespace Database\Seeders\Setting;

use App\Models\Setting\AddonSetting;
use Illuminate\Database\Seeder;

class AddonSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'module' => 'Credential',
                'has_permission' => '',
                'key' => 'test_key1',
                'value' => 'Nice',
                'status' => 'active',
                'input_info' => [
                    'type' => 'text',
                    'options' => [], // For select options
                    'label' => 'ABC',
                    'placeholder' => 'ABC',
                    'column' => 'col-md-6',
                    'validation' => 'required|max:255',
                ],
            ],
            [
                'module' => 'Credential',
                'has_permission' => '',
                'key' => 'test_key2',
                'value' => 'opt1',
                'status' => 'active',
                'input_info' => [
                    'type' => 'select',
                    'options' => [
                        'opt1' => 'option 1',
                        'opt2' => 'option 2',
                        'opt3' => 'option 3',
                    ],
                    'label' => 'ABCa',
                    'placeholder' => 'ABCx',
                    'column' => 'col-md-6',
                    'validation' => 'required',
                ],
            ],
            [
                'module' => 'Credential',
                'has_permission' => '',
                'key' => 'test_key3',
                'value' => 123654,
                'status' => 'active',
                'input_info' => [
                    'type' => 'number',
                    'options' => [],
                    'label' => 'ABC',
                    'placeholder' => 'ABC',
                    'column' => 'col-md-6',
                    'validation' => 'required|numeric',
                ],
            ],
            [
                'module' => 'SingleDeviceLogin',
                'has_permission' => '',
                'key' => 'test_key4',
                'value' => 123654,
                'status' => 'active',
                'input_info' => [
                    'type' => 'file',
                    'options' => [],
                    'label' => 'EFF',
                    'placeholder' => 'EFF',
                    'column' => 'col-md-6',
                    'validation' => 'required',
                ],
            ],
            [
                'module' => 'SingleDeviceLogin',
                'has_permission' => '',
                'key' => 'test_key5',
                'value' => 123654,
                'status' => 'active',
                'input_info' => [
                    'type' => 'number',
                    'options' => [],
                    'label' => 'RTT',
                    'placeholder' => 'RTT',
                    'column' => 'col-md-6',
                    'validation' => 'required|numeric',
                ],
            ],
        ];

        foreach ($data as $key => $value) {
            AddonSetting::create($value);
        }
    }
}
