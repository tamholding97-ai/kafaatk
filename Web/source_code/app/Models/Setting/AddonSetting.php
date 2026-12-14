<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class AddonSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'input_info' => 'array',
    ];
}
