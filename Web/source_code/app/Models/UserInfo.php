<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInfo extends BaseModel
{
    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
