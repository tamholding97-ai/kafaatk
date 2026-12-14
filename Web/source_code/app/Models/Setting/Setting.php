<?php

namespace App\Models\Setting;

use App\Models\BaseModel;
use App\Traits\CompanyBranchTrait;
use Illuminate\Support\Facades\Cache;

class Setting extends BaseModel
{
    use CompanyBranchTrait;

    protected $fillable = ['name', 'value', 'context', 'company_id'];

    protected $casts = [
        'input_info' => 'array',
    ];

    protected static function booted()
    {
        static::created(function () {
            Cache::forget('base_settings');
        });

        static::updated(function () {
            Cache::forget('base_settings');
        });
    }
}
