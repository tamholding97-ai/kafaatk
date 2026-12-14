<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WeekendSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Get the first available company and branch IDs
        $company_id = \App\Models\Company::first()?->id ?? 1;
        $branch_id = \App\Models\Branch::first()?->id ?? 1;

        $days = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

        $weekends = [];

        foreach ($days as $key => $day) {
            $weekends[] = [
                'name' => $day,
                'is_weekend' => $key < 2 ? true : false, // Making Saturday and Sunday as weekends
                'company_id' => $company_id,
                'branch_id' => $branch_id,
            ];
        }

        DB::table('weekends')->insert($weekends);
    }
}
