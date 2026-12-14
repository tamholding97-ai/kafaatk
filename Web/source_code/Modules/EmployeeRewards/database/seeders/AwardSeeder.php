<?php

namespace Modules\EmployeeRewards\database\seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\EmployeeRewards\Models\Award;
use Modules\EmployeeRewards\Models\AwardType;

class AwardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // Disable FK checks
        \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        AwardType::truncate();
        Award::truncate();

        $employees = User::all();
        if ($employees->isEmpty()) {
            $this->command->warn('⚠️ No employees found. Seed users first.');

            return;
        }

        $awardTypeNames = [
            'Best Communicator Award',
            'Customer Service',
            'Employee of the Month',
            'Going the Extra Mile Award',
            'Good Behavior Recognition',
            'Hard Worker Award',
            'Innovation',
            'Leadership',
            'Most Punctual Award',
            'Outstanding Performance Award',
            'Perfect Attendance',
            'Positive Attitude Award',
            'Problem Solver Award',
            'Rising Star Award',
            'Team Player',
        ];

        $messages = [
            'Recognized for outstanding performance and dedication.',
            'Awarded for consistently achieving high goals.',
            'For exceptional leadership and teamwork.',
            'Acknowledged for innovative ideas and execution.',
            'Recognized for excellent customer service.',
            'Awarded for being an outstanding team player.',
            'Best new joiner contribution this month.',
            'For achieving highest sales target this period.',
            'For dedication and consistent commitment to work.',
            'Recognized for being punctual and disciplined.',
            'For excellent project delivery and execution.',
            'Acknowledged as an exceptional problem solver.',
            'Awarded for great improvement in performance.',
            'For maintaining excellent attendance record.',
            'Recognized as the star performer of the quarter.',
        ];

        $awards = [];
        $awardTypes = collect();

        // Create 10–15 award types
        $totalAwardTypes = rand(10, 15);
        $usedNames = collect($awardTypeNames)->random($totalAwardTypes);

        foreach ($usedNames as $index => $name) {
            $duration = rand(30, 180);
            $message = $messages[$index] ?? ("Awarded for $name");

            $fileName = Str::slug($name).'.png';

            $awardType = AwardType::create([
                'name' => $name,
                'duration' => $duration,
                'message' => $message,
                'status' => 'active',
                'badge' => [
                    'disk' => 'public',
                    'file' => "modules/employeerewards/badges/{$fileName}",
                ],
                'created_by' => 1,
                'updated_by' => 1,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $awardTypes->push($awardType);

            // Give award to a random employee
            $employee = $employees->random();
            $date = Carbon::now()->subDays(rand(0, 180));
            $expireDate = (clone $date)->addDays($duration);

            $awards[] = [
                'user_id' => $employee->id,
                'award_type_id' => $awardType->id,
                'date' => $date->toDateString(),
                'description' => $message,
                'status' => 'active',
                'show_popup' => true,
                'expire_date' => $expireDate->toDateString(),
                'created_by' => 1,
                'updated_by' => 1,
                'company_id' => $employee->company_id ?? 1,
                'branch_id' => $employee->branch_id ?? 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        Award::insert($awards);

        $this->command->info('✅ AwardType records: '.count($awardTypes));
        $this->command->info('✅ Award records: '.count($awards));
    }
}
