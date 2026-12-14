<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;

class WebhookEvent extends CentralModel
{
    protected $fillable = [
        'gateway', 'event_id', 'event_type', 'tenant_id',
        'status', 'payload', 'error', 'attempts', 'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'processed_at' => 'datetime',
    ];

    /**
     * Claim an inbound webhook for processing, exactly once.
     *
     * Returns the new record on first delivery, or null if this
     * (gateway, event_id) has already been seen - in which case the caller
     * MUST NOT apply the side effect again. A webhook processed twice means a
     * double charge or a double subscription extension.
     *
     * Correctness rests on the unique index, not on a read-then-write check:
     * two concurrent redeliveries would both pass an exists() test, but only
     * one can win the insert.
     */
    public static function claim(string $gateway, string $eventId, ?string $eventType = null, array $payload = []): ?self
    {
        try {
            return static::create([
                'gateway' => $gateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'payload' => $payload,
                'status' => 'received',
            ]);
        } catch (QueryException $e) {
            // 23000 = integrity constraint violation (duplicate key).
            if ($e->getCode() === '23000') {
                return null;
            }

            throw $e;
        }
    }

    public function markProcessed(?string $tenantId = null): void
    {
        $this->forceFill([
            'status' => 'processed',
            'tenant_id' => $tenantId ?? $this->tenant_id,
            'processed_at' => now(),
        ])->save();
    }

    public function markFailed(string $error): void
    {
        $this->forceFill([
            'status' => 'failed',
            'error' => $error,
            'attempts' => $this->attempts + 1,
        ])->save();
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
