<?php

namespace App\Observers;

use App\Models\Setting\IntegrationSetting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class IntegrationSettingObserver
{
    public function saved(IntegrationSetting $integrationSetting)
    {
        // Clear integration settings cache
        Cache::forget('integration_settings');
        Artisan::call('config:clear');
    }

    public function updated(IntegrationSetting $integrationSetting)
    {
        // Clear integration settings cache
        Cache::forget('integration_settings');
    }
}
