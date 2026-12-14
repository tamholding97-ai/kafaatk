<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends CentralModel
{
    public const STATUS_TRIALING = 'trialing';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'tenant_id', 'plan_id', 'status',
        'trial_ends_at', 'current_period_start', 'current_period_end',
        'grace_ends_at', 'dunning_attempts',
        'cancelled_at', 'suspended_at', 'suspension_reason',
        'gateway', 'gateway_subscription_id', 'meta',
        'stripe_customer_id', 'stripe_payment_method_id', 'cancel_at_period_end',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'grace_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'suspended_at' => 'datetime',
        'cancel_at_period_end' => 'datetime',
        'dunning_attempts' => 'integer',
        'meta' => 'array',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Whether the tenant may currently use the product.
     *
     * Read access and write access are deliberately separate questions:
     * a suspended tenant keeps all of its data and may still be readable by
     * support, but must not be able to write. See canWrite().
     */
    public function isUsable(): bool
    {
        if (in_array($this->status, [self::STATUS_TRIALING, self::STATUS_ACTIVE], true)) {
            return true;
        }

        // past_due is still usable until the grace period expires.
        return $this->status === self::STATUS_PAST_DUE
            && $this->grace_ends_at !== null
            && $this->grace_ends_at->isFuture();
    }

    /**
     * Suspension blocks writes but never destroys data.
     */
    public function canWrite(): bool
    {
        return $this->isUsable();
    }

    public function onTrial(): bool
    {
        return $this->status === self::STATUS_TRIALING
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    /**
     * The workspace this row belongs to.
     *
     * tenant_id is a STRING primary key (the subdomain), so the local/owner key
     * pair must be named explicitly - Eloquent's convention would look for an
     * integer `id`.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }
}
