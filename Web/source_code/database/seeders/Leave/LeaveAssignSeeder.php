<?php

namespace Database\Seeders\Leave;

use App\Models\Department;
use App\Models\Leave\LeaveAssign;
use App\Models\Leave\LeaveType;
use Illuminate\Database\Seeder;

class LeaveAssignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $input = session()->get('input');
        $company_id = @$input['company_id'] ?? 1;
        $branch_id = @$input['branch_id'] ?? 1;

        // Get departments
        $departments = Department::where('company_id', $company_id)
            ->where('branch_id', $branch_id)
            ->where('status', 'active')
            ->get();

        if ($departments->isEmpty()) {
            $this->command->info('No active departments found. Skipping leave assignment seeding.');

            return;
        }

        // Get leave types
        $leaveTypes = LeaveType::where('company_id', $company_id)
            ->where('branch_id', $branch_id)
            ->where('status', 'active')
            ->where('name', '!=', 'Unpaid Leave')
            ->get();

        if ($leaveTypes->isEmpty()) {
            $this->command->info('No active leave types found. Skipping leave assignment seeding.');

            return;
        }

        $this->command->info('Creating department-level leave assignments...');

        // Create department-level leave assignments
        $departmentAssignCount = 0;
        foreach ($departments as $department) {
            foreach ($leaveTypes as $leaveType) {
                // Determine days based on leave type
                $days = $this->getDaysForLeaveType($leaveType);

                LeaveAssign::create([
                    'type_id' => $leaveType->id,
                    'days' => $days,
                    'status' => 'active',
                    'user_id' => null,
                    'department_id' => $department->id,
                    'company_id' => $company_id,
                    'branch_id' => $branch_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $departmentAssignCount++;
            }
        }

        $this->command->info("Created {$departmentAssignCount} department-level leave assignments.");
        $this->command->info('Leave assignments created successfully!');
    }

    /**
     * Determine appropriate days for a leave type
     *
     * @param  LeaveType  $leaveType
     * @return int
     */
    private function getDaysForLeaveType($leaveType)
    {
        // Use primary_assign as a base value and add some variation
        $baseValue = $leaveType->primary_assign;

        // Add a small random variation (±10%)
        $variation = rand(-10, 10) / 100;
        $days = round($baseValue * (1 + $variation));

        // Ensure minimum days
        return max(1, $days);
    }
}
