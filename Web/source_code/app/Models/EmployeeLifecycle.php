<?php

namespace App\Models;

class EmployeeLifecycle extends BaseModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loggedBy()
    {
        return $this->belongsTo(User::class, 'logged_by');
    }
}
