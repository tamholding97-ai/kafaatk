<?php

namespace App\Models\Setting;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BrandSetting extends BaseModel
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'input_info' => 'array',
    ];
}
