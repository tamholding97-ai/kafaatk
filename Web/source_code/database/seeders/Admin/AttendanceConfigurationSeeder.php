<?php

namespace Database\Seeders\Admin;

use App\Models\AttendanceConfiguration;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceConfigurationSeeder extends Seeder
{
    public function run()
    {
        AttendanceConfiguration::truncate();

        $attendanceConfigurations = [];
        $users = User::isActive()->with('role')->companyBranchFilter()->get();

        foreach ($users as $user) {
            $attendanceConfigurations[] = [
                'user_id' => $user->id,
                'time_zone' => 'Asia/Dhaka',
                'attendance_method' => json_encode(['normal_attendance', 'qr_based_attendance']),
                'weekends' => json_encode(['saturday', 'sunday']),
                'is_free_ip' => 1,
                'is_free_location' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        AttendanceConfiguration::insert($attendanceConfigurations);
    }
}
