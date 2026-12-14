<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends CentralModel
{
    protected $fillable = [
        'name', 'slug', 'description',
        'price', 'currency', 'interval', 'trial_days',
        'max_employees', 'max_branches', 'max_storage_mb',
        'features', 'is_active', 'is_public', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'trial_days' => 'integer',
        'max_employees' => 'integer',
        'max_branches' => 'integer',
        'max_storage_mb' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * A NULL limit means unlimited. Callers must use this rather than testing
     * the raw column, so that "no limit" is never mistaken for "limit of 0".
     */
    public function limitFor(string $key): ?int
    {
        return $this->{'max_'.$key};
    }

    public function allowsFeature(string $feature): bool
    {
        return (bool) data_get($this->features, $feature, false);
    }
}
