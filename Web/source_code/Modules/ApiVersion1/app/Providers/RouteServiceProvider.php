<?php

namespace Modules\ApiVersion1\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'ApiVersion1';

    /**
     * The mobile API is TENANT-scoped.
     *
     * These routes previously ran on the bare `api` group, which has no
     * StartSession. Tenant context was resolved from the session, so it was
     * never set, the subdomain lookup found nothing, and every request fell
     * through to `Company::first()` - pinning 100% of mobile traffic to
     * company 1 regardless of which company the bearer token belonged to.
     * See docs/tenancy-audit.md §14.3.
     *
     * Resolving from the request host instead makes the tenant an explicit
     * property of the URL the app is talking to, and EnsureTenantContext
     * aborts when it cannot be resolved rather than guessing.
     */
    protected array $middleware = ['api', 'tenant'];

    public function boot(): void
    {
        parent::boot();
    }

    public function map(): void
    {
        $this->mapAuthApiRoutes();
        $this->mapApiRoutes();
        $this->mapLiveChatApiRoutes();
    }

    protected function mapAuthApiRoutes(): void
    {
        $this->mapTenantApi('/routes/auth.php');
    }

    protected function mapApiRoutes(): void
    {
        $this->mapTenantApi('/routes/api.php');
    }

    protected function mapLiveChatApiRoutes(): void
    {
        $this->mapTenantApi('/routes/livechat.php');
    }

    private function mapTenantApi(string $routeFile): void
    {
        Route::middleware($this->middleware)
            ->prefix('api')
            ->name('api.')
            ->group(module_path($this->name, $routeFile));
    }
}
