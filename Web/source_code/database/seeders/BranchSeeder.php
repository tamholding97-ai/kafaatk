<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        if (Schema::hasTable('companies')) {
            $company = DB::table('companies')->first();

            // If no company exists, create one first
            if (! $company) {
                // Get the first available country ID
                $country = DB::table('countries')->first();
                $country_id = $country ? $country->id : 1;

                $company = DB::table('companies')->insertGetId([
                    'name' => 'Mr Owner',
                    'company_name' => 'Main Company',
                    'email' => 'hello@demo.com',
                    'phone' => '0XXXXXXXXXX',
                    'total_employee' => 100,
                    'business_type' => 'Service',
                    'country_id' => $country_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $company_id = $company;
            } else {
                $company_id = $company->id;
            }

            // Create Head Office
            Branch::firstOrCreate([
                'name' => 'Head Office',
                'company_id' => $company_id,
            ], [
                'address' => 'Unknown Street, Texas, USA',
                'phone' => '01234567890',
                'email' => 'headoffice@gmail.test',
                'is_main' => true,
            ]);

            if (config('app.app_demo')) {
                // Create Second Branch
                Branch::firstOrCreate([
                    'name' => 'Second Branch',
                    'company_id' => $company_id,
                ], [
                    'address' => '456 New York, USA',
                    'phone' => '09876543210',
                    'email' => 'secondbranch@gmail.test',
                    'is_main' => false,
                ]);
            }
        }
    }
}
