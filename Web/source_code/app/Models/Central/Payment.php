<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends CentralModel
{
    protected $fillable = [
        'tenant_id', 'invoice_id', 'status', 'amount', 'currency',
        'gateway', 'gateway_payment_id', 'method',
        'failure_code', 'failure_message', 'processed_at', 'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'meta' => 'array',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function succeeded(): bool
    {
        return $this->status === 'succeeded';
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
