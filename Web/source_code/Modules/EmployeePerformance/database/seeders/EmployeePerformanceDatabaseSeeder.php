<?php

namespace Modules\EmployeePerformance\database\seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class EmployeePerformanceDatabaseSeeder extends Seeder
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
            $this->call(PerformanceSeeder::class);
        }
    }
}
