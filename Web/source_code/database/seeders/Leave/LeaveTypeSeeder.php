<?php

namespace Database\Seeders\Leave;

use App\Models\Leave\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run()
    {
        $input = session()->get('input');
        $company_id = @$input['company_id'] ?? 1;
        $branch_id = @$input['branch_id'] ?? 1;

        $leaveTypes = [
            [
                'name' => 'Unpaid Leave',
                'status' => 'active',
                'is_paid' => 0,
                'primary_assign' => 0,
                'gender' => 'All',
            ],
        ];

        if (config('app.app_demo')) {
            $demoLeaveTypes = [
                [
                    'name' => 'Casual Leave',
                    'status' => 'active',
                    'is_paid' => 1,
                    'primary_assign' => 15,
                    'gender' => 'All',
                ],
                [
                    'name' => 'Sick Leave',
                    'status' => 'active',
                    'is_paid' => 1,
                    'primary_assign' => 12,
                    'gender' => 'All',
                ],
                [
                    'name' => 'Maternity Leave',
                    'status' => 'active',
                    'is_paid' => 1,
                    'primary_assign' => 90,
                    'gender' => 'Female',
                ],
                [
                    'name' => 'Paternity Leave',
                    'status' => 'active',
                    'is_paid' => 1,
                    'primary_assign' => 7,
                    'gender' => 'Male',
                ],
                [
                    'name' => 'Marriage Leave',
                    'status' => 'active',
                    'is_paid' => 1,
                    'primary_assign' => 5,
                    'gender' => 'All',
                ],
            ];

            $leaveTypes = array_merge($leaveTypes, $demoLeaveTypes);
        }

        foreach ($leaveTypes as $leaveType) {
            LeaveType::firstOrCreate(
                [
                    'name' => $leaveType['name'],
                    'company_id' => $company_id,
                    'branch_id' => $branch_id,
                ],
                [
                    'status' => $leaveType['status'],
                    'is_paid' => $leaveType['is_paid'],
                    'primary_assign' => $leaveType['primary_assign'],
                    'gender' => $leaveType['gender'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
