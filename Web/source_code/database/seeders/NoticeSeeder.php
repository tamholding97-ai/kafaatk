<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Notice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class NoticeSeeder extends Seeder
{
    public function run()
    {
        $departmentIds = Department::pluck('id')->toArray();

        $titles = [
            'Holiday Announcement',
            'Policy Update',
            'Meeting Reminder',
            'Training Session',
            'System Maintenance',
            'Event Invitation',
            'Salary Disbursement Notice',
            'Office Closure',
            'Emergency Drill',
            'Performance Review Schedule',
            'Health & Safety Guidelines',
            'New Project Kickoff',
            'Client Visit',
            'Annual Leave Policy',
            'Team Building Program',
            'IT Security Alert',
            'Work From Home Policy',
            'New Joiner Introduction',
            'Office Renovation',
            'Bonus Announcement',
        ];

        $descriptions = [
            'Please be informed about the upcoming change. Kindly follow the updated instructions.',
            'This is to notify all employees about the upcoming holiday.',
            'Your presence is required at the scheduled meeting. Please attend on time.',
            'A mandatory training session will be held. Ensure your participation.',
            'The system will be under maintenance. Expect downtime during the mentioned period.',
            'We are pleased to invite all staff to the company event.',
            'Salary will be disbursed on the mentioned date. Kindly check your account.',
            'The office will remain closed due to unavoidable circumstances.',
            'An emergency drill will be conducted for safety purposes. Participation is mandatory.',
            'Performance reviews will be scheduled as per the following dates.',
            'Please adhere to the new safety guidelines issued by management.',
            'The new project will be launched soon. All concerned employees are requested to be prepared.',
            'A client visit is scheduled. Ensure proper arrangements are made.',
            'The annual leave policy has been updated. Review the changes carefully.',
            'A team-building program is organized to strengthen collaboration.',
            'Important IT security alert. Please change your password immediately.',
            'Work from home policy is revised. Kindly check the updated guidelines.',
            'We welcome new joiners to our team. Support them in onboarding.',
            'Office renovation work will take place. Expect minor disruptions.',
            'Management is pleased to announce the bonus disbursement.',
        ];

        $statuses = ['active', 'inactive'];

        $totalNotices = rand(15, 20);

        for ($i = 1; $i <= $totalNotices; $i++) {
            $notice = Notice::create([
                'title' => Arr::random($titles),
                'date' => now()->subDays(rand(0, 30))->toDateString(),
                'expire_date' => now()->addDays(rand(5, 15))->toDateString(),
                'description' => Arr::random($descriptions),
                'status' => Arr::random($statuses),
                'created_by' => 1,
                'company_id' => 1,
                'branch_id' => 1,
            ]);

            if (! empty($departmentIds)) {
                $notice->departments()->sync(
                    Arr::random($departmentIds, rand(1, min(3, count($departmentIds))))
                );
            }
        }

        $this->command->info("✅ Notices seeded: $totalNotices");
    }
}
