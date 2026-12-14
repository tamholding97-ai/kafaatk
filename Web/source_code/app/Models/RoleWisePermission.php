<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleWisePermission extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'permissions' => 'array',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }
}
