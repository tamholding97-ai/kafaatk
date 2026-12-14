<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Designation;
use Illuminate\Database\Seeder;

class DesignationSeeder extends Seeder
{
    public function run()
    {
        $input = session()->get('input');
        $company_id = $input['company_id'] ?? Company::first()?->id ?? 1;
        $branch_id = $input['branch_id'] ?? Branch::first()?->id ?? 1;

        $designations = [
            'CEO',
            'HR Manager',
            'Operations Manager',
            'Sales Manager',
        ];

        foreach ($designations as $designation) {
            Designation::firstOrCreate([
                'title' => $designation,
                'company_id' => $company_id,
                'branch_id' => $branch_id,
            ], [
                'status' => 'active',
            ]);
        }
    }
}
