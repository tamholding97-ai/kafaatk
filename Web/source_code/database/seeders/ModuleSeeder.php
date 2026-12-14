<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Facades\Module;

class ModuleSeeder extends Seeder
{
    public function run()
    {
        $activeModules = Module::allEnabled();

        foreach ($activeModules as $module) {
            Artisan::call('addon:install', [
                'name' => $module->getName(),
            ]);
        }
    }
}
