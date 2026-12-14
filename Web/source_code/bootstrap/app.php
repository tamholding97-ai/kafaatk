<?php

use App\Http\Middleware\CentralGuard;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\IsDemoMode;
use App\Http\Middleware\LocalizationMiddleware;
use App\Http\Middleware\PermissionCheck;
use App\Http\Middleware\RequireTenancyOnTenantHost;
use App\Http\Middleware\XSS;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The six HRM route files below are TENANT routes. They are the product a
 * customer logs into, and every one of them reads employee, attendance or
 * payroll data, so all of them must run with a tenant resolved.
 *
 * They are registered in the `then` callback rather than via `web:` so that
 * each group gets its own middleware stack and host constraint:
 *
 *   central hosts (kafaatk.com)  -> routes/central.php, central connection
 *   *.kafaatk.com                -> the HRM app, tenant connection
 *
 * Registering them under `web:` would serve the whole HRM application on the
 * central domain with no tenant resolved, which is precisely the fail-open
 * behaviour this conversion exists to remove.
 */
$tenantRouteFiles = [
    __DIR__.'/../routes/web.php',
    __DIR__.'/../routes/user.php',
    __DIR__.'/../routes/report.php',
    __DIR__.'/../routes/settings.php',
    __DIR__.'/../routes/hrm-setup.php',
    __DIR__.'/../routes/payroll.php',
];

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () use ($tenantRouteFiles) {
            // Central app: apex + www only.
            foreach (config('tenancy.central_domains', []) as $centralDomain) {
                Route::middleware(['web', 'central'])
                    ->domain($centralDomain)
                    ->group(base_path('routes/central.php'));
            }

            // Tenant app: every other host, resolved by InitializeTenancyByDomain.
            foreach ($tenantRouteFiles as $routeFile) {
                Route::middleware(['web', 'tenant'])->group($routeFile);
            }
        },
    )
    /**
     * Broadcasting auth endpoint, on the TENANT stack.
     *
     * It was never registered at all, so private channels could not have been
     * authorized even if they had been declared - which is part of why the
     * notification channel was public. It must carry the `tenant` middleware:
     * the authorization callbacks in routes/channels.php compare the channel's
     * tenant segment against tenant(), and without tenancy initialised that
     * comparison has nothing to check against.
     */
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', 'tenant']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind the shared Traefik reverse proxy: without this, request()->isSecure() is false,
        // so redirect()->back() emits http:// URLs and the session cookie crosses a plaintext hop
        // before Traefik upgrades it. Scoped to the Docker proxy network rather than '*' — the
        // container publishes no ports, so Traefik is the only possible source of these headers.
        $middleware->trustProxies(at: ['172.16.0.0/12']);

        $middleware->redirectGuestsTo('/');
        $middleware->redirectUsersTo('staff/dashboard');
        $middleware->alias([
            'PermissionCheck' => PermissionCheck::class,
            'xss' => XSS::class,
            'IsDemoMode' => IsDemoMode::class,
        ]);

        /**
         * Multi-tenancy. Applied to every tenant-facing route file.
         *
         * Order matters:
         *   1. InitializeTenancyByDomain     resolve the tenant from the host
         *   2. PreventAccessFromCentralDomains  reject tenant routes on the apex
         *   3. EnsureTenantContext           fail-closed backstop, must be last
         *
         * A middleware *group*, not an alias: an alias maps a name to a single
         * class, so registering a list under alias() silently fails to expand.
         */
        $middleware->group('tenant', [
            InitializeTenancyByDomain::class,
            PreventAccessFromCentralDomains::class,
            EnsureTenantContext::class,

            /*
             * Access enforcement for a lapsed subscription. Runs after the
             * context is established, and how hard it enforces is an operator
             * setting (Billing -> Payment settings): full lockout, writes only,
             * or off. It never destroys data in any mode.
             */
            EnsureTenantIsActive::class,

            /*
             * Tenant-only, and it must run AFTER tenancy is initialised.
             *
             * This was previously appended to the global `web` group, which put
             * it on the CENTRAL stack as well. It calls Auth::check() on the
             * default `web` guard, whose provider is App\Models\User - a model
             * that only exists in a tenant database. On the central domain that
             * resolved against kafaat_central, so any visitor still holding a
             * "remember me" cookie from the old single-tenant app at this host
             * hit `Table 'kafaat_central.users' doesn't exist` and a hard 500 on
             * the landing page. (Auth::check() consults the recaller cookie even
             * when there is no session, which is why an anonymous curl saw 200
             * and a real browser did not.)
             *
             * Everything it touches - the user's `lang`, attendanceStatus(),
             * hasPermission() - is tenant data, so the tenant group is where it
             * belongs. See also the CentralGuard backstop below.
             */
            LocalizationMiddleware::class,
        ]);

        /*
         * Global backstop, on `web` rather than on `tenant`.
         *
         * `tenant` protects the routes that asked to be protected. This catches
         * the ones that did not: all six addon modules registered their routes
         * with a bare `web` group and no tenancy, so /award/*, /documents/*,
         * /bulletins and /employee-performance ran against the CENTRAL database
         * and produced 90 production 500s. They errored rather than leaked only
         * because those tables do not exist centrally.
         *
         * Addons are installed from an uploaded ZIP at runtime, so this cannot
         * be left to code review of each new module.
         *
         * Its position is set by the priority list in TenancyServiceProvider -
         * the `web` group expands BEFORE `tenant`, so without that entry this
         * would run ahead of tenancy initialisation and reject everything.
         */
        $middleware->appendToGroup('web', [
            RequireTenancyOnTenantHost::class,
        ]);

        /*
         * Central stack.
         *
         * Pins the default auth guard to `super_admin` for the whole central
         * domain, so that ANY call to Auth::check()/Auth::user() on a central
         * route resolves against the central `super_admins` table instead of a
         * tenant `users` table that does not exist here.
         *
         * Defence in depth for the bug described above: moving Localization out
         * of `web` fixes today's caller, but this makes the entire class of bug
         * impossible rather than fixing one instance of it.
         */
        $middleware->group('central', [
            CentralGuard::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * Someone asked for a subdomain that is not a workspace.
         *
         * stancl throws TenantCouldNotBeIdentifiedOnDomainException, whose
         * default rendering is a raw 500 stack page reading "Tenant could not
         * be identified on domain X" - which leaks that this is a multi-tenant
         * platform, looks broken, and tells a confused employee nothing.
         *
         * It is a 404, not a 500: the host simply does not name anything. Fail
         * closed is preserved - no tenant is resolved and nothing is served
         * from another workspace - this only changes what the visitor sees.
         */
        $exceptions->renderable(function (TenantCouldNotBeIdentifiedOnDomainException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No workspace exists at this address.',
                ], 404);
            }

            $host = $request->getHost();
            $root = config('tenancy_domains.root');
            $subdomain = str_ends_with($host, '.'.$root)
                ? substr($host, 0, -(strlen($root) + 1))
                : null;

            return response()->view('errors.workspace-not-found', [
                'subdomain' => $subdomain,
                'rootDomain' => $root,
            ], 404);
        });

        $exceptions->renderable(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return errorResponse('Unauthenticated', [], 401);
            }
        });

        $exceptions->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*')) {
                return errorResponse('The page you are looking for could not be found.', [], 404);
            }
        });
    })->create();
