<?php

namespace Modules\EmployeeRewards\database\seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class EmployeeRewardDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        if (config('app.app_demo')) {
            $this->call(AwardSeeder::class);
        }
    }
}
