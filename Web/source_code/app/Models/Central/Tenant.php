<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A tenant: one customer company, one database.
 *
 * Lives in the CENTRAL database. The `id` is the subdomain label ("acme"), so
 * the database name is `tenant_acme` — readable in backups, dumps and slow
 * query logs, unlike a UUID.
 *
 * Business data (employees, attendance, payroll) never appears here. This row
 * records only who the tenant is and what state their account is in.
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $connection = 'central';

    protected $keyType = 'string';

    /**
     * The primary key is the caller-supplied subdomain label ("acme"), never
     * generated and never auto-incrementing.
     *
     * These have to be METHOD overrides, not properties. stancl's
     * GeneratesIds trait defines getIncrementing() as a method returning
     * `! app()->bound(UniqueIdentifierGenerator::class)`, and a method always
     * beats an inherited property. With 'id_generator' => null nothing binds
     * that contract, so the trait reports incrementing = true; Eloquent then
     * treats the string key as an auto-increment column and overwrites it with
     * lastInsertId() after INSERT - which is 0 for a string primary key. Every
     * tenant silently became id 0 and database `tenant_0`.
     */
    public function getIncrementing(): bool
    {
        return false;
    }

    public function shouldGenerateId(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_ARCHIVED = 'archived';

    /**
     * Attributes stored as real columns rather than inside the `data` JSON
     * blob. Everything listed here is queried or filtered by the super-admin
     * panel, so it needs to be indexable.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'status',
            'timezone',
            'currency',
            'provisioning_status',
            'provisioned_at',
            'archived_at',
        ];
    }

    protected $casts = [
        'provisioned_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function subscription(): HasMany
    {
        return $this->hasMany(Subscription::class, 'tenant_id', 'id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'tenant_id', 'id');
    }

    /**
     * The primary hostname for this tenant, e.g. acme.kafaatk.com.
     */
    public function primaryDomain(): string
    {
        return $this->id.'.'.config('tenancy_domains.root');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Suspended and archived tenants keep every byte of their data. Only
     * access is withdrawn - see App\Services\Tenancy\TenantArchiver.
     */
    public function isUsable(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_PENDING], true);
    }
}
