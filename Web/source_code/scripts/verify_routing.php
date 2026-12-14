<?php

// Asserts the central/tenant route split resolves per-host, and that tenant
// routes fail CLOSED on unknown or central hosts.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Route;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

echo PHP_EOL.'=== 1. route registration ==='.PHP_EOL;

$routes = Route::getRoutes();
$central = collect($routes)->filter(fn ($r) => $r->getDomain() === $root);
$tenantWeb = collect($routes)->filter(
    fn ($r) => in_array('tenant', $r->gatherMiddleware(), true)
        || in_array(Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class, $r->gatherMiddleware(), true)
);

ok('central routes bound to apex host', $central->count() >= 2, $central->count().' routes on '.$root);
ok('tenant routes carry tenancy middleware', $tenantWeb->count() > 100, $tenantWeb->count().' routes');

$login = collect($routes)->first(fn ($r) => $r->getName() === 'login.form');
ok('HRM login is a TENANT route', $login && in_array('tenant', $login->gatherMiddleware(), true),
    $login ? implode(',', array_slice($login->gatherMiddleware(), 0, 3)) : 'not found');

// Every API route must resolve a tenant. Users, attendance and payroll all
// live in tenant databases, so an API route without tenancy queries the
// central connection - which has none of those tables.
// gatherMiddleware() returns group NAMES unexpanded, so a route carrying the
// 'tenant' group does not list InitializeTenancyByDomain by class. Accept
// either form.
$isTenantScoped = function ($r) {
    $mw = $r->gatherMiddleware();

    return in_array('tenant', $mw, true)
        || in_array(Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class, $mw, true);
};

$apiRoutes = collect($routes)->filter(fn ($r) => str_starts_with($r->uri(), 'api/'));
$apiUnscoped = $apiRoutes->reject($isTenantScoped);
ok('API routes exist', $apiRoutes->count() > 0, $apiRoutes->count().' routes');
ok('EVERY api/* route is tenant-scoped', $apiUnscoped->isEmpty(),
    $apiUnscoped->isEmpty() ? 'all '.$apiRoutes->count().' scoped'
        : 'unscoped: '.$apiUnscoped->take(3)->map(fn ($r) => $r->uri())->implode(', '));

echo PHP_EOL.'=== 2. tenant host resolves and serves the HRM app ==='.PHP_EOL;

$tenant = Tenant::find('acme');
ok('tenant acme exists', $tenant !== null);

$response = app()->handle(
    Illuminate\Http\Request::create('http://acme.'.$root.'/login', 'GET')
);
ok('GET acme.'.$root.'/login is not 404', $response->getStatusCode() !== 404,
    'status='.$response->getStatusCode());
ok('tenancy was initialised for the request', tenant('id') === 'acme',
    'tenant='.var_export(tenant('id'), true));

tenancy()->end();

echo PHP_EOL.'=== 3. FAIL CLOSED on an unknown host ==='.PHP_EOL;

$status = null;
try {
    $r = app()->handle(Illuminate\Http\Request::create('http://ghost.'.$root.'/login', 'GET'));
    $status = $r->getStatusCode();
} catch (Throwable $e) {
    $status = 'exception: '.class_basename($e);
}
ok('unknown subdomain does NOT return 200', $status !== 200, 'result='.$status);
ok('no tenant leaked into context', tenant() === null, var_export(tenant('id') ?? null, true));

echo PHP_EOL.'=== 4. central host does NOT serve the HRM app ==='.PHP_EOL;

$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/login', 'GET'));
ok('GET '.$root.'/login is not the HRM login', $r->getStatusCode() === 404,
    'status='.$r->getStatusCode());

$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/central-info', 'GET'));
$body = $r->getContent();
ok('central identity endpoint reports the central scope', $r->getStatusCode() === 200 && str_contains($body, '"scope":"central"'),
    'status='.$r->getStatusCode());

/*
 * The landing page renders and carries the signup form. Asserted on `/` because
 * this is the page a real visitor lands on, and it is the one route that must
 * survive a stale tenant "remember me" cookie (see CentralGuard).
 */
$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/', 'GET'));
$body = $r->getContent();
ok('central home serves the landing page with a signup form',
    $r->getStatusCode() === 200
        && str_contains($body, 'id="form"')
        && str_contains($body, 'name="subdomain"'),
    'status='.$r->getStatusCode());

/*
 * Signup is a three-step flow: details -> plan -> payment. Assert the plan step
 * is actually on the page and offers a real, purchasable plan, so a broken or
 * empty plan catalogue is caught here rather than by a customer.
 *
 * A plan is created first: this script runs before verify_signup.php, so the
 * catalogue would otherwise be empty and the assertion would be measuring
 * nothing rather than the rendering it is meant to check.
 */
App\Models\Central\Plan::firstOrCreate(
    ['slug' => 'starter'],
    [
        'name' => 'Starter', 'price' => 299, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 14, 'max_employees' => 50, 'max_branches' => 3,
        'is_active' => true, 'is_public' => true, 'sort_order' => 10,
    ]
);

$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/', 'GET'));
$body = (string) $r->getContent();

ok('the signup form has a plan-selection step',
    str_contains($body, 'id="to-plan"') && str_contains($body, 'id="pane2"'));
ok('and offers at least one plan to choose',
    str_contains($body, 'name="plan"'),
    'plans on sale: '.App\Models\Central\Plan::where('is_active', true)->where('is_public', true)->count());
ok('the three steps are shown', substr_count($body, 'data-step="') === 3);

/*
 * Regression guard for the production 500.
 *
 * A visitor holding a `remember_web_*` cookie from the pre-SaaS single-tenant
 * app at this same hostname made LocalizationMiddleware call Auth::check() on
 * the central connection, which queried a users table that does not exist
 * centrally. Anonymous requests were fine, so this only broke returning users.
 */
$recaller = Illuminate\Support\Facades\Auth::guard('web')->getRecallerName();
$req = Illuminate\Http\Request::create('http://'.$root.'/', 'GET');
$req->cookies->set($recaller, '1|somerandomtoken|somehash');
$r = app()->handle($req);
ok('central home survives a stale tenant remember-me cookie', $r->getStatusCode() === 200,
    'status='.$r->getStatusCode());

/*
 * CentralGuard repoints the default auth guard for the central request. It must
 * put it back: shouldUse() mutates the shared AuthManager, so under Octane or a
 * queue worker a leak would leave every following TENANT request authenticating
 * against super_admins.
 */
ok('the default auth guard is restored after a central request',
    config('auth.defaults.guard') === Illuminate\Support\Facades\Auth::getDefaultDriver(),
    'default='.Illuminate\Support\Facades\Auth::getDefaultDriver());

echo PHP_EOL.'=== central and tenant route names must not collide ==='.PHP_EOL;

/*
 * Route names are GLOBAL - they are not scoped by domain. The central panel
 * originally registered its routes as `admin.*`, which are the same names the
 * tenant HRM app uses (routes/web.php has its own admin.dashboard). Whichever
 * was registered last won name lookups for the entire application, so
 * `route('admin.dashboard')` inside a TENANT request generated a URL on the
 * CENTRAL host: logging in to a workspace bounced the user to
 * https://kafaatk.com/admin/dashboard, where their session does not exist.
 *
 * Central names now live under `central.` for exactly this reason.
 */
$centralNames = [];
$tenantNames = [];
$centralDomains = config('tenancy.central_domains', []);

foreach (app('router')->getRoutes()->getRoutes() as $route) {
    $name = $route->getName();

    if (! $name) {
        continue;
    }

    if (in_array($route->getDomain(), $centralDomains, true)) {
        $centralNames[$name] = true;
    } elseif ($route->getDomain() === null) {
        $tenantNames[$name] = true;
    }
}

$collisions = array_keys(array_intersect_key($centralNames, $tenantNames));

ok('no route name is shared between the central and tenant apps',
    $collisions === [],
    $collisions === [] ? count($centralNames).' central / '.count($tenantNames).' tenant names'
        : 'collides: '.implode(', ', array_slice($collisions, 0, 6)));

/*
 * And `admin.dashboard` - the route the HRM app redirects to after login - must
 * resolve to the TENANT route, which carries no domain constraint and therefore
 * generates a URL on whatever host the request arrived on. If it resolves to a
 * central-domain route instead, every workspace login lands on kafaatk.com.
 */
$dashboardRoute = app('router')->getRoutes()->getByName('admin.dashboard');

ok('admin.dashboard resolves to the tenant route', $dashboardRoute?->getDomain() === null,
    'domain='.var_export($dashboardRoute?->getDomain(), true));

echo PHP_EOL.'=== the workspace front door ==='.PHP_EOL;

/*
 * stancl's routes/tenant.php scaffold registered its own `/` from inside
 * app->booted(), which runs after bootstrap/app.php - so it won the lookup and
 * every customer visiting their workspace root was shown
 * "This is your multi-tenant application. The id of the current tenant is X".
 * It also bypassed EnsureTenantContext and EnsureTenantIsActive.
 */
$r = app()->handle(Illuminate\Http\Request::create('http://acme.'.$root.'/', 'GET'));
$body = (string) $r->getContent();

ok('tenant root returns a page', $r->getStatusCode() === 200, 'status='.$r->getStatusCode());
ok('and NOT stancl\'s developer placeholder',
    ! str_contains($body, 'This is your multi-tenant application'));
ok('it names the company', str_contains($body, 'Acme'), 'company name rendered');
ok('it offers a sign-in link', str_contains($body, '/login'));

$homeRoute = app('router')->getRoutes()->getByName('tenant.home');
ok('the root route carries the tenant middleware group',
    $homeRoute && in_array('tenant', $homeRoute->middleware(), true),
    $homeRoute ? implode(',', $homeRoute->middleware()) : 'missing');

echo PHP_EOL.'=== an address with no workspace ==='.PHP_EOL;

/*
 * stancl throws TenantCouldNotBeIdentifiedOnDomainException, which renders as a
 * raw 500 reading "Tenant could not be identified on domain X" - it leaks that
 * this is a multi-tenant platform and tells a confused employee nothing.
 */
/*
 * End tenancy first. app()->handle() does not reset it between in-process
 * requests, so the acme request above leaves tenancy initialised - and the
 * "no tenant was initialised" assertion below would be reading that leftover
 * state rather than anything this request did.
 */
if (tenancy()->initialized) {
    tenancy()->end();
}

$r = app()->handle(Illuminate\Http\Request::create('http://nosuchcompany.'.$root.'/', 'GET'));
$body = (string) $r->getContent();

ok('an unknown subdomain is a 404, not a 500', $r->getStatusCode() === 404,
    'status='.$r->getStatusCode());
ok('it explains no workspace exists', str_contains($body, 'No workspace at this address'));
ok('it names the address that was tried', str_contains($body, 'nosuchcompany'));
ok('it does not leak the internal exception',
    ! str_contains($body, 'could not be identified'));
ok('it offers a way forward', str_contains($body, 'Create a workspace'));

// Fail-closed still holds: nothing was served from another workspace.
ok('no tenant was initialised while rendering it', ! tenancy()->initialized);

echo PHP_EOL.'=== branded error pages ==='.PHP_EOL;

$r = app()->handle(Illuminate\Http\Request::create('http://acme.'.$root.'/no-such-page', 'GET'));
$body = (string) $r->getContent();

ok('a tenant 404 renders the branded page', $r->getStatusCode() === 404
    && str_contains($body, 'Page not found'), 'status='.$r->getStatusCode());
ok('it is not the stock Laravel error page', ! str_contains($body, 'normalize.css'));
ok('it carries the brand colour', str_contains($body, '--primary:'));

$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/no-such-page', 'GET'));
ok('a central 404 renders the branded page too', $r->getStatusCode() === 404
    && str_contains((string) $r->getContent(), 'Page not found'),
    'status='.$r->getStatusCode());

echo PHP_EOL.'=== 9. EVERY module route carries tenancy ==='.PHP_EOL;

/*
 * The check that would have caught 90 production 500s.
 *
 * All six addon modules registered their routes with a bare `web` group, so
 * /award/*, /documents/*, /bulletins and /employee-performance ran with no
 * tenancy and queried the CENTRAL database. Nothing in the suite noticed,
 * because every check until now looked at the six core route files.
 *
 * Addons are installed from an uploaded ZIP at runtime, so this asserts the
 * property for whatever modules happen to be enabled rather than for a list
 * hardcoded here.
 */
$enabled = collect(json_decode((string) file_get_contents(base_path('modules_statuses.json')), true) ?: [])
    ->filter()
    ->keys();

ok('modules_statuses.json lists enabled modules', $enabled->count() > 0, $enabled->count().' enabled');

foreach ($enabled as $module) {
    $provider = base_path("Modules/{$module}/app/Providers/RouteServiceProvider.php");

    if (! file_exists($provider)) {
        continue;   // not every module ships web routes
    }

    /*
     * CODE ONLY - comments stripped with the tokenizer before matching.
     *
     * The first version of this check grepped the raw file, and the docblock
     * these providers carry explains the rule by quoting ['web', 'tenant'].
     * So the check matched its own documentation and passed while the actual
     * mount was broken. Verified by reintroducing the bug: this check said
     * PASS. A check that cannot fail is worse than no check, because it is
     * counted as coverage.
     */
    $code = '';
    foreach (token_get_all((string) file_get_contents($provider)) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= $token[1];
        } else {
            $code .= $token;
        }
    }

    if (! str_contains($code, 'routes/web.php')) {
        continue;
    }

    // ApiVersion1 mounts through a $middleware property rather than a literal.
    $mountsTenant = str_contains($code, "['web', 'tenant']")
        || str_contains($code, "'api', 'tenant'")
        || str_contains($code, '$this->middleware');

    ok("{$module} mounts web routes WITH tenancy", $mountsTenant,
        $mountsTenant ? '' : "Modules/{$module}/app/Providers/RouteServiceProvider.php");
}

/*
 * The same property asserted against the ROUTER rather than the source, so a
 * module that mounts its routes some other way is still caught.
 */
$moduleRoutes = collect(Route::getRoutes())->filter(
    fn ($r) => str_starts_with((string) $r->getActionName(), 'Modules\\')
        && ! str_contains((string) $r->getActionName(), 'ApiVersion1')
);

$untenanted = $moduleRoutes->reject(fn ($r) => in_array('tenant', $r->gatherMiddleware(), true));

ok('module routes are registered at all', $moduleRoutes->count() > 0, $moduleRoutes->count().' routes');
ok('NO module route is missing the tenant group', $untenanted->isEmpty(),
    $untenanted->isEmpty() ? '' : $untenanted->take(3)->map(fn ($r) => $r->uri())->implode(', '));

echo PHP_EOL.'=== 10. the fail-closed backstop ==='.PHP_EOL;

/*
 * A route registered with `web` alone must abort on a tenant host rather than
 * silently run against the central connection. Registered here at runtime so
 * the assertion does not depend on such a route existing in the product.
 */
Route::middleware('web')->get('/_probe_no_tenancy', fn () => 'reached');
app('router')->getRoutes()->refreshNameLookups();

$tenant = Tenant::where('provisioning_status', 'completed')->first();

if (! $tenant) {
    ok('no provisioned tenant to probe (skipped)', true);
} else {
    $r = app()->handle(Illuminate\Http\Request::create(
        'http://'.$tenant->id.'.'.$root.'/_probe_no_tenancy', 'GET'
    ));
    ok('a web-only route is REFUSED on a tenant host', $r->getStatusCode() === 404,
        'status='.$r->getStatusCode());
    ok('and did not reach the handler', ! str_contains((string) $r->getContent(), 'reached'));
}

// Central hosts must be untouched by the backstop.
$r = app()->handle(Illuminate\Http\Request::create('http://'.$root.'/', 'GET'));
ok('the apex landing page still works', in_array($r->getStatusCode(), [200, 302], true),
    'status='.$r->getStatusCode());

echo PHP_EOL.'=== 11. the module routes that were 500ing ==='.PHP_EOL;

if (! $tenant) {
    ok('no provisioned tenant (skipped)', true);
} else {
    foreach (['/award/unseen-award', '/documents/types', '/employee-performance', '/bulletins'] as $uri) {
        $r = app()->handle(Illuminate\Http\Request::create('http://'.$tenant->id.'.'.$root.$uri, 'GET'));
        $code = $r->getStatusCode();

        // 200 or a redirect to login is correct; 500 is the production bug.
        ok("{$uri} does not 500 on a tenant host", $code !== 500, 'status='.$code);

        // And must not be reachable on the apex.
        $c = app()->handle(Illuminate\Http\Request::create('http://'.$root.$uri, 'GET'))->getStatusCode();
        ok("{$uri} is refused on the apex", $c !== 200, 'status='.$c);
    }
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL ROUTING CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} CHECK(S) FAILED".PHP_EOL;
