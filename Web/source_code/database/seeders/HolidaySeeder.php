<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $year = now()->year;

        $holidays = [
            ['month_day' => '01-01', 'title' => 'New Year'],
            ['month_day' => '03-17', 'title' => 'Sheikh Mujib\'s Birthday'],
            ['month_day' => '03-26', 'title' => 'Independence Day'],
            ['month_day' => '04-14', 'title' => 'Bengali New Year'],
            ['month_day' => '04-21', 'title' => 'Good Friday'],
            ['month_day' => '05-01', 'title' => 'May Day'],
            ['month_day' => '05-07', 'title' => 'Buddha Purnima'],
            ['month_day' => '05-17', 'title' => 'Jumatul Bidah'],
            ['month_day' => '05-21', 'title' => 'Eid ul-Fitr'],
            ['month_day' => '06-07', 'title' => 'National Mourning Day'],
            ['month_day' => '08-15', 'title' => 'National Mourning Day'],
            ['month_day' => '10-02', 'title' => 'Durga Puja'],
            ['month_day' => '10-19', 'title' => 'Eid ul-Adha'],
            ['month_day' => '11-10', 'title' => 'Muharram'],
            ['month_day' => '12-16', 'title' => 'Victory Day'],
            ['month_day' => '12-25', 'title' => 'Christmas Day'],
        ];

        $company_id = session('input.company_id', 1);
        $branch_id = session('input.branch_id', 1);

        foreach ($holidays as $holidayData) {
            Holiday::create([
                'title' => $holidayData['title'],
                'date' => "{$year}-{$holidayData['month_day']}",
                'short_description' => "{$holidayData['title']} holiday",
                'status' => 'active',
                'company_id' => $company_id,
                'branch_id' => $branch_id,
                'created_by' => 1,
                'updated_by' => 1,
            ]);
        }
    }
}
