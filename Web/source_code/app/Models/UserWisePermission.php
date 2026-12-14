<?php

namespace App\Models;

class UserWisePermission extends BaseModel
{
    protected $fillable = ['user_id', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
