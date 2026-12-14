<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Cache;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Tenant-scopes the cache by PREFIX rather than by tag.
 *
 * Replaces stancl's CacheTenancyBootstrapper, which separates tenants using
 * cache tags. Tags require a taggable store - Laravel's `database` and `file`
 * stores are not, and this deployment uses `database`. With the stock
 * bootstrapper the first cache call inside a tenant context throws
 * "This cache store does not support tagging".
 *
 * Prefixing works on every store, and it is what fixes the audit's sharpest
 * live defect (docs/tenancy-audit.md §10.1): globalSetting() caches
 * company-scoped rows under the process-wide keys `base_settings` and
 * `brand_settings` with rememberForever(), so whichever tenant warms the cache
 * first publishes its currency, date format, branding and policy text to every
 * other tenant. Under this bootstrapper those keys become
 * `<prefix>tenant_acme_base_settings`, and the collision disappears without
 * touching a single call site.
 *
 * The cache store is shared infrastructure even under database-per-tenant, so
 * this is required regardless of the database boundary.
 */
class PrefixCacheTenancyBootstrapper implements TenancyBootstrapper
{
    protected ?string $originalPrefix = null;

    protected bool $bootstrapped = false;

    public function bootstrap(Tenant $tenant): void
    {
        // Capture the central prefix once. A queue worker bootstraps and
        // reverts repeatedly; overwriting this on every tenant would eventually
        // save a tenant-prefixed value as the "original" and leak it back into
        // central context on revert.
        if (! $this->bootstrapped) {
            $this->originalPrefix = config('cache.prefix');
            $this->bootstrapped = true;
        }

        $this->setPrefix($this->originalPrefix.'tenant_'.$tenant->getTenantKey().'_');
    }

    public function revert(): void
    {
        if (! $this->bootstrapped) {
            return;
        }

        $this->setPrefix($this->originalPrefix);
        $this->bootstrapped = false;
    }

    /**
     * Laravel resolves the prefix when a store is constructed and then caches
     * the store instance, so changing config alone has no effect on an
     * already-resolved repository. Both the manager's store cache and the
     * container's `cache.store` binding have to be dropped for the next
     * resolution to pick up the new prefix.
     */
    protected function setPrefix(?string $prefix): void
    {
        config(['cache.prefix' => $prefix]);

        $manager = app('cache');

        foreach (array_keys(config('cache.stores', [])) as $store) {
            $manager->purge($store);
        }

        app()->forgetInstance('cache.store');
        Cache::clearResolvedInstances();
    }
}
