<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;

class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => [
                JobPipeline::make([
                    Jobs\CreateDatabase::class,

                    // Replaces Jobs\MigrateDatabase. This application has no
                    // core migrations - the 62-table tenant schema is a
                    // generated SQL baseline (database/schema/README.md), so
                    // the migrator has nothing to run. Jobs\SeedDatabase is
                    // likewise unused: the baseline seed is applied here too.
                    \App\Jobs\Tenancy\BuildTenantDatabase::class,

                ])->send(function (Events\TenantCreated $event) {
                    return $event->tenant;
                })->shouldBeQueued(false),
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [],
            Events\DeletingTenant::class => [],
            /**
             * Jobs\DeleteDatabase is deliberately NOT wired here.
             *
             * The package default drops the tenant's database on TenantDeleted.
             * This product stores employment, attendance and payroll records
             * that carry statutory retention obligations, and a cancelled
             * customer frequently returns or later requests an export.
             * Deprovisioning therefore withdraws access and retains data - see
             * App\Services\Tenancy\TenantArchiver, which contains no DROP,
             * DELETE or TRUNCATE and must never acquire one.
             *
             * Destroying a tenant database is a manual, deliberate operation
             * performed by a human against a verified backup.
             */
            Events\TenantDeleted::class => [],

            // Domain events
            Events\CreatingDomain::class => [],
            Events\DomainCreated::class => [],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        //
    }

    public function boot()
    {
        $this->bootEvents();
        $this->mapRoutes();

        $this->makeTenancyMiddlewareHighestPriority();
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        $this->app->booted(function () {
            if (file_exists(base_path('routes/tenant.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->group(base_path('routes/tenant.php'));
            }
        });
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            Middleware\PreventAccessFromCentralDomains::class,

            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,

            /*
             * Ours, and they must outrank `auth`.
             *
             * Laravel prioritises Authenticate in its default list, so without
             * these entries an unauthenticated request to a SUSPENDED workspace
             * was answered by the auth middleware first - a 302 to the login
             * page on the web and a 401 on the API - instead of the 402 that
             * says the account is not paid. The lockout still held, but it
             * announced itself as "please log in", which is both wrong and
             * unactionable: logging in was never going to help.
             *
             * Ordered after tenancy initialisation because both need a resolved
             * tenant to have an opinion.
             */
            /*
             * The global backstop. It lives on the `web` group, which expands
             * BEFORE the `tenant` group, so without a priority entry it would
             * run ahead of InitializeTenancyByDomain and abort every legitimate
             * tenant request. Listed here it sorts after identification, which
             * is the only position where its question ("did tenancy actually
             * initialise?") has a meaningful answer.
             */
            \App\Http\Middleware\RequireTenancyOnTenantHost::class,

            \App\Http\Middleware\EnsureTenantContext::class,
            \App\Http\Middleware\EnsureTenantIsActive::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $this->app[\Illuminate\Contracts\Http\Kernel::class]->prependToMiddlewarePriority($middleware);
        }
    }
}
