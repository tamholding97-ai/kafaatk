<?php

namespace App\Models\Central;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;

/**
 * Operator account for kafaatk.com/admin/dashboard.
 *
 * Authenticates through its own guard, never the tenant `users` guard. There
 * is intentionally no relationship from here into any tenant database.
 */
class SuperAdmin extends CentralModel implements AuthenticatableContract
{
    use Authenticatable, Authorizable, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role',
        'is_active', 'email_verified_at', 'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function canImpersonate(): bool
    {
        return $this->is_active && in_array($this->role, ['owner', 'admin', 'support'], true);
    }

    public function canManageBilling(): bool
    {
        return $this->is_active && in_array($this->role, ['owner', 'admin', 'billing'], true);
    }
}
