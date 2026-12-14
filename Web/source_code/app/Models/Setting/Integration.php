<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    protected $guarded = [];

    protected $casts = [
        'integration_steps' => 'array',
    ];

    public function settings()
    {
        return $this->hasMany(IntegrationSetting::class, 'integration_slug', 'slug');
    }
}
