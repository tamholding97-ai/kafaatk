<?php

namespace Database\Seeders\Admin;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\FileUploadService;
use App\Traits\LogEmployeeLifecycle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserSeeder extends Seeder
{
    use LogEmployeeLifecycle;

    public function run()
    {
        $input = session()->get('input');
        $company_id = @$input['company_id'] ?? Company::first()?->id ?? 1;
        $branch_id = @$input['branch_id'] ?? Branch::first()?->id ?? 1;

        try {
            $users = $this->getUsers();
            $icon = 1;

            // First pass: Create all users without manager_id to avoid circular dependencies
            foreach ($users as $user) {
                $filePath = FileUploadService::generateAvatar($user['name'], 'male');

                $image = [
                    'disk' => config('filesystems.default') ?: 'public',
                    'file' => $filePath,
                ];

                $user = [
                    'email' => $user['email'],
                    'name' => $user['name'],
                    'role_id' => $user['role_id'],
                    'company_id' => $company_id,
                    'branch_id' => $branch_id,
                    'department_id' => $user['department_id'],
                    'designation_id' => $user['designation_id'],
                    'designation_id' => $user['designation_id'],
                    'phone' => @$user['phone'],
                    'image' => $image,
                    'gender' => 'male',
                    'manager_id' => null,
                    'email_verified_at' => now(),
                    'status' => 'permanent',
                    'job_type' => 'full_time',
                    'password' => Hash::make('12345678'),
                    'employee_id' => $user['employee_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                User::create($user);
                $icon++;
            }
        } catch (Throwable $th) {
            Log::error($th);
            $this->command->error('Error creating users: '.$th->getMessage());
        }
    }

    protected function getUsers()
    {
        $input = session()->get('input');

        return [
            [
                'name' => $input['name'] ?? 'Super Admin',
                'email' => $input['email'] ?? 'admin@example.com',
                'phone' => $input['phone'] ?? '+1234567890',
                'role_id' => 1, // Super admin
                'department_id' => 1,
                'designation_id' => 1,
                'employee_id' => 'ADM-0001',
            ],
            [
                'name' => $input['name'] ?? 'HR Manager',
                'email' => $input['email'] ?? 'hr@example.com',
                'phone' => $input['phone'] ?? '+1234567891',
                'role_id' => 2, // HR (changed from 3)
                'department_id' => 2, // HR Department
                'designation_id' => 3, // HR Manager
                'manager_id' => 1,
                'employee_id' => 'HR-0001',
            ],
            [
                'name' => $input['name'] ?? 'Staff Member',
                'email' => $input['email'] ?? 'staff@example.com',
                'phone' => $input['phone'] ?? '+1234567892',
                'role_id' => 3, // Staff (changed from 4)
                'department_id' => 3, // IT Department
                'designation_id' => 5, // Software Developer
                'manager_id' => 2,
                'employee_id' => 'STF-0001',
            ],
            [
                'name' => 'John Doe',
                'email' => 'john.doe@example.com',
                'phone' => '+1234567893',
                'role_id' => 2, // HR (changed from 2)
                'department_id' => 2,
                'designation_id' => 3,
                'manager_id' => 2,
                'employee_id' => 'STF-0002',
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane.smith@example.com',
                'phone' => '+1234567894',
                'role_id' => 3, // Staff (changed from 4)
                'department_id' => 4, // Finance Department
                'designation_id' => 8, // Accountant
                'manager_id' => 1, // Super Admin
                'employee_id' => 'STF-0003',
            ],
        ];
    }
}
