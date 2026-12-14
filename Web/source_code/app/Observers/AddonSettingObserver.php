<?php

namespace App\Observers;

use Illuminate\Support\Facades\Cache;

class AddonSettingObserver
{
    public function saved()
    {
        Cache::forget('addon_settings');
    }

    public function updated()
    {
        Cache::forget('addon_settings');
    }
}
