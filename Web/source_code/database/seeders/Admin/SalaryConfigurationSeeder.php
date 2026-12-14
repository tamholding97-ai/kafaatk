<?php

namespace Database\Seeders\Admin;

use App\Models\SalaryConfiguration;
use App\Models\User;
use Illuminate\Database\Seeder;

class SalaryConfigurationSeeder extends Seeder
{
    public function run()
    {
        $salaryConfigurations = [];
        $users = User::isActive()->companyBranchFilter()->get('id');

        foreach ($users as $user) {
            if ($user->id == 1) {
                $basicSalary = 60000;
            } elseif ($user->id == 2) {
                $basicSalary = 40000;
            } else {
                $basicSalary = 30000;
            }

            $salaryConfigurations[] =
                [
                    'user_id' => $user->id,
                    'joining_date' => '2020-01-01',
                    'payslip_type' => 'monthly',
                    'basic_salary' => $basicSalary,
                    'gross_salary' => $basicSalary * 2,
                    'payment_method' => 'bank',
                    'bank_name' => 'Bank of America',
                    'bank_account' => random_int(1000000000, 9999999999),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
        }

        SalaryConfiguration::insert($salaryConfigurations);
    }
}
