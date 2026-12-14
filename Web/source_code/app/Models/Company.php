<?php

namespace App\Models;

use App\Models\Attendance\Weekend;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'id',
        'name',
        'company_name',
        'email',
        'phone',
        'total_employee',
        'business_type',
        'trade_licence_number',
        'subdomain',
        'status_id',
        'trade_licence_id',
        'country_id',
        'is_subscription',
        'company_uid',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'company_id', 'id');
    }

    public function weekends(): HasMany
    {
        return $this->hasMany(Weekend::class, 'company_id', 'id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'company_id', 'id');
    }

    public function roles()
    {
        return $this->hasMany(Role::class, 'company_id', 'id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'company_id', 'id');
    }

    public function admin(): HasOne
    {
        return $this->hasOne(User::class, 'company_id', 'id')->whereHas('role', function ($q) {
            $q->where('slug', 'admin');
        });
    }
}
