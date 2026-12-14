<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only. Never updated, never deleted.
 */
class AuditLog extends CentralModel
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'super_admin_id', 'tenant_id', 'action',
        'target_type', 'target_id', 'description',
        'before', 'after', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
        'created_at' => 'datetime',
    ];

    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class);
    }

    /**
     * Record an operator action. Request details are captured here rather than
     * at the call site so that no caller can forget them.
     */
    public static function record(string $action, array $attributes = []): self
    {
        return static::create(array_merge([
            'action' => $action,
            'super_admin_id' => auth('super_admin')->id(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ], $attributes));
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
