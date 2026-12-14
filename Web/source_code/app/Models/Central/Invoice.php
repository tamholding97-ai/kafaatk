<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends CentralModel
{
    protected $fillable = [
        'tenant_id', 'subscription_id', 'number', 'status',
        'subtotal', 'tax', 'total', 'amount_paid', 'currency',
        'period_start', 'period_end', 'due_at', 'paid_at',
        'gateway', 'gateway_invoice_id', 'billing_details', 'line_items',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
        'billing_details' => 'array',
        'line_items' => 'array',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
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
