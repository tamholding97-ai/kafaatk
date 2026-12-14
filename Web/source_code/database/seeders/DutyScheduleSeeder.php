<?php

namespace Database\Seeders;

use App\Models\Attendance\DutySchedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DutyScheduleSeeder extends Seeder
{
    public function run()
    {
        $input = session()->get('input');
        $companyId = $input['company_id'] ?? \App\Models\Company::first()?->id ?? 1;
        $branchId = $input['branch_id'] ?? \App\Models\Branch::first()?->id ?? 1;

        // helper closure: convert Dhaka time to UTC
        $toUtc = fn ($time) => Carbon::createFromFormat('H:i:s', $time, 'Asia/Dhaka')
            ->setTimezone('UTC')
            ->format('H:i:s');

        $baseData = [
            'status' => 'active',
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $shifts = [
            [
                'shift' => 'Morning Shift',
                'start_time' => $toUtc('10:00:00'),
                'end_time' => $toUtc('18:00:00'),
                'checkin_consider_time' => 15,
                'checkout_consider_time' => 20,
                'is_tardy_applicable' => 1,
                'hour' => 8,
                'max_over_time' => 60,
                'end_on_same_date' => 1,
                'early_checkin_buffer' => 29,
            ],
            [
                'shift' => 'Day Shift',
                'start_time' => $toUtc('14:00:00'),
                'end_time' => $toUtc('20:00:00'),
                'checkin_consider_time' => 10,
                'checkout_consider_time' => 10,
                'is_tardy_applicable' => 1,
                'hour' => 9,
                'max_over_time' => 120,
                'end_on_same_date' => 1,
                'early_checkin_buffer' => 30,
            ],
            [
                'shift' => 'Evening Shift',
                'start_time' => $toUtc('17:00:00'),
                'end_time' => $toUtc('23:30:00'),
                'checkin_consider_time' => 20,
                'checkout_consider_time' => 20,
                'is_tardy_applicable' => 1,
                'hour' => 7,
                'max_over_time' => 29,
                'end_on_same_date' => 1,
                'early_checkin_buffer' => 15,
            ],
        ];

        if (config('app.app_demo')) {
            $demoShifts = [
                [
                    'shift' => 'Night Shift',
                    'start_time' => $toUtc('23:00:00'),
                    'end_time' => $toUtc('07:00:00'), // correctly handles next day
                    'checkin_consider_time' => 30,
                    'checkout_consider_time' => 30,
                    'is_tardy_applicable' => 0,
                    'hour' => 8,
                    'max_over_time' => 380,
                    'end_on_same_date' => 0,
                    'early_checkin_buffer' => 30,
                ],
                [
                    'shift' => 'Part Time Morning',
                    'start_time' => $toUtc('09:00:00'),
                    'end_time' => $toUtc('13:00:00'),
                    'checkin_consider_time' => 10,
                    'checkout_consider_time' => 10,
                    'is_tardy_applicable' => 0,
                    'hour' => 4,
                    'max_over_time' => 120,
                    'end_on_same_date' => 1,
                    'early_checkin_buffer' => 30,
                ],
                [
                    'shift' => 'Part Time Evening',
                    'start_time' => $toUtc('14:00:00'),
                    'end_time' => $toUtc('18:00:00'),
                    'checkin_consider_time' => 10,
                    'checkout_consider_time' => 10,
                    'is_tardy_applicable' => 0,
                    'hour' => 4,
                    'max_over_time' => 60,
                    'end_on_same_date' => 1,
                    'early_checkin_buffer' => 30,
                ],
            ];

            // Merge demo shifts with existing shifts
            $shifts = array_merge($shifts, $demoShifts);
        }

        // merge with common fields
        $shifts = array_map(fn ($shift) => array_merge($shift, $baseData), $shifts);

        DutySchedule::insert($shifts);
    }
}
