<?php

namespace App\Observers;

use App\Models\Setting\Setting;
use Illuminate\Support\Facades\Cache;

class SettingObserver
{
    public function saved(Setting $setting)
    {
        $this->clearCache($setting);
    }

    public function deleted(Setting $setting)
    {
        $this->clearCache($setting);
    }

    public function updated(Setting $setting)
    {
        $this->clearCache($setting);
    }

    protected function clearCache(Setting $setting)
    {
        $companyId = $setting->company_id ?? 1;
        $branchId = $setting->branch_id ?? null;

        $cacheKey = "settings_{$companyId}_".($branchId ?? 'null');

        Cache::forget($cacheKey);
    }
}
