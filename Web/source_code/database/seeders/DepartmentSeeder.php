<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run()
    {
        $input = session()->get('input');
        $company_id = $input['company_id'] ?? Company::first()?->id ?? 1;
        $branch_id = $input['branch_id'] ?? Branch::first()?->id ?? 1;

        $departments = [
            'Admin',
            'Operation',
            'Executive',
            'IT',
        ];

        foreach ($departments as $department) {
            Department::firstOrCreate([
                'title' => $department,
                'company_id' => $company_id,
                'branch_id' => $branch_id,
            ], [
                'status' => 'active',
            ]);
        }
    }
}
