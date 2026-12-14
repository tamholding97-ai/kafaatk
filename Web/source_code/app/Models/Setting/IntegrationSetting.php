<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class IntegrationSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'input_info' => 'array',
    ];

    public function integration()
    {
        return $this->belongsTo(Integration::class, 'integration_slug', 'slug');
    }
}
