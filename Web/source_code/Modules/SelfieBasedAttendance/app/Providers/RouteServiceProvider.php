<?php

namespace Modules\SelfieBasedAttendance\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'SelfieBasedAttendance';

    /**
     * Called before routes are registered.
     *
     * Register any model bindings or pattern based filters.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Define the routes for the application.
     */
    public function map(): void
    {
        $this->mapWebRoutes();
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     */
    protected function mapWebRoutes(): void
    {
        /*
         * ['web', 'tenant'] - the 'tenant' group is not optional here.
         *
         * These routes serve the HRM application, whose tables live in the
         * TENANT database. Registered with 'web' alone they were reachable but
         * ran with no tenancy initialised, so every query went to the central
         * connection and died on `Table 'kafaat_central.users' doesn't exist`.
         * That was 90 production 500s across four modules.
         *
         * The group is defined in bootstrap/app.php and is ordered
         * deliberately: resolve the tenant, reject tenant routes on the apex,
         * fail closed if no context, then enforce subscription status.
         *
         * Any new module must copy this line, not the plain 'web' one.
         */
        Route::middleware(['web', 'tenant'])->group(module_path($this->name, '/routes/web.php'));
    }
}
