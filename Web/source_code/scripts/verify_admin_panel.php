<?php

// The operator panel: is it reachable ONLY by an authenticated operator, on a
// central host, and does every action leave an audit trail?

use App\Models\Central\AuditLog;
use App\Models\Central\Plan;
use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

$admin = SuperAdmin::firstOrCreate(
    ['email' => 'ops@'.$root],
    ['name' => 'Ops', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

/** Issue a request; $as = authenticate on the super_admin guard first. */
$call = function (string $method, string $host, string $uri, array $data = [], ?SuperAdmin $as = null) {
    // End tenancy between requests. app()->handle() does not, so a single
    // request to a tenant host would otherwise leave tenancy initialised for
    // everything after it - which is the long-lived-worker context leak the
    // brief calls out, and it made every later panel call fail with
    // "cannot run inside a tenant context".
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    $as ? Auth::guard('super_admin')->setUser($as) : Auth::guard('super_admin')->logout();

    $r = Request::create("http://{$host}{$uri}", $method, $data);
    $r->headers->set('Accept', 'application/json');
    $response = app()->handle($r);

    // Third element is the raw body: the operator UI renders HTML, so the
    // decoded-JSON element is null for those routes.
    return [
        $response->getStatusCode(),
        json_decode($response->getContent(), true),
        $response->getContent(),
    ];
};

echo PHP_EOL.'=== 1. the panel is closed to anonymous requests ==='.PHP_EOL;

[$anon] = $call('GET', $root, '/admin/dashboard');
ok('anonymous is refused', $anon !== 200, 'status='.$anon);

echo PHP_EOL.'=== 2. it is NOT served from a tenant subdomain ==='.PHP_EOL;

// NOTE: the tenant HRM app defines its OWN /admin/dashboard (routes/web.php),
// so this path exists on both hosts and they are separated by domain. What
// matters is that the tenant host never serves the OPERATOR payload, even to a
// user authenticated on the super_admin guard.
[$onTenant, $tenantBody] = $call('GET', 'acme.'.$root, '/admin/dashboard', [], $admin);
ok('tenant host does not serve the operator panel',
    $onTenant !== 200 || ! isset($tenantBody['tenants']['by_provisioning']),
    'status='.$onTenant);
ok('and leaks no fleet data', ! str_contains(json_encode($tenantBody), 'by_provisioning'));

echo PHP_EOL.'=== 3. an authenticated operator sees the fleet ==='.PHP_EOL;

[$status, $dash] = $call('GET', $root, '/admin/dashboard', [], $admin);
ok('dashboard returns 200', $status === 200, 'status='.$status);
ok('reports tenant totals', ($dash['tenants']['total'] ?? 0) >= 2, json_encode($dash['tenants']['by_status'] ?? []));
ok('reports provisioning health', isset($dash['tenants']['by_provisioning']));
ok('surfaces failed jobs', array_key_exists('failed_jobs', $dash));
ok('surfaces failed provisioning', array_key_exists('failed_provisioning', $dash));
ok('revenue grouped by currency, not summed', is_array($dash['revenue_collected'] ?? null));

echo PHP_EOL.'=== 4. tenant list and search ==='.PHP_EOL;

[, $list] = $call('GET', $root, '/admin/tenants', [], $admin);
ok('lists tenants', ($list['total'] ?? 0) >= 2, 'total='.($list['total'] ?? 0));

[, $search] = $call('GET', $root, '/admin/tenants?q=acme', [], $admin);
$ids = collect($search['data'] ?? [])->pluck('id')->all();
ok('search narrows results', $ids === ['acme'], implode(',', $ids));

[, $detail] = $call('GET', $root, '/admin/tenants/acme', [], $admin);
ok('detail includes domains', ! empty($detail['domains']));
ok('detail includes subscription', array_key_exists('subscription', $detail));

echo PHP_EOL.'=== 5. the panel never exposes tenant business data ==='.PHP_EOL;

$payload = json_encode($detail);
// The signup contact email IS retained centrally on purpose - it is account
// metadata an operator needs in order to contact the customer, not employee
// data. What must never appear is the tenant's HR content: employee records,
// attendance or payroll.
ok('no employee records in the response',
    ! str_contains($payload, 'ACME Shared Person') && ! str_contains($payload, 'ACME-DEPT'),
    'no employee/HR data');
ok('account contact retained for operators', str_contains($payload, 'admin@acme.test'));

echo PHP_EOL.'=== 6. operator actions work and are audited ==='.PHP_EOL;

$plan = Plan::first();
$before = AuditLog::count();

[$extStatus, $ext] = $call('POST', $root, '/admin/tenants/acme/extend',
    ['days' => 30, 'reason' => 'Goodwill after migration'], $admin);
ok('manual extension succeeds', $extStatus === 200, $ext['message'] ?? ('status='.$extStatus));

[$planStatus] = $call('POST', $root, '/admin/tenants/acme/plan', ['plan_id' => $plan->id], $admin);
ok('plan change succeeds', $planStatus === 200, 'status='.$planStatus);

[$suspStatus] = $call('POST', $root, '/admin/tenants/acme/suspend', ['reason' => 'panel test'], $admin);
ok('suspend succeeds', $suspStatus === 200, 'status='.$suspStatus);
ok('tenant is suspended', Tenant::find('acme')->status === Tenant::STATUS_SUSPENDED);

[$reactStatus] = $call('POST', $root, '/admin/tenants/acme/reactivate', [], $admin);
ok('reactivate succeeds', $reactStatus === 200, 'status='.$reactStatus);
ok('tenant usable again', Tenant::find('acme')->isUsable());

$after = AuditLog::count();
ok('actions were audited', $after > $before, "before={$before} after={$after}");

$actions = AuditLog::latest('id')->limit(10)->pluck('action')->all();
ok('extension audited', in_array('subscription.extended', $actions, true), implode(',', array_slice($actions, 0, 5)));
ok('audit names the operator',
    AuditLog::where('action', 'subscription.extended')->value('super_admin_id') === $admin->id);

echo PHP_EOL.'=== 7. impersonation is audited and validated ==='.PHP_EOL;

[$badStatus, $bad] = $call('POST', $root, '/admin/tenants/acme/impersonate',
    ['user_id' => 999999, 'reason' => 'support'], $admin);
ok('impersonating a non-existent user is refused', $badStatus === 422, $bad['message'] ?? ('status='.$badStatus));

$acmeUserId = Tenant::find('acme')->run(fn () => App\Models\User::min('id'));
[$impStatus, $imp] = $call('POST', $root, '/admin/tenants/acme/impersonate',
    ['user_id' => $acmeUserId, 'reason' => 'Investigating payroll report'], $admin);
ok('valid impersonation issues a link', $impStatus === 200, $imp['message'] ?? ('status='.$impStatus));
ok('link points at the tenant domain', str_contains($imp['url'] ?? '', 'acme.'.$root), $imp['url'] ?? '');
ok('impersonation audited BEFORE issue',
    AuditLog::where('action', 'impersonate.start')->where('tenant_id', 'acme')->exists());
ok('audit records the reason',
    str_contains((string) AuditLog::where('action', 'impersonate.start')->latest('id')->value('description'),
        'payroll'));

echo PHP_EOL.'=== 7a. an operator can actually sign in ==='.PHP_EOL;

/*
 * The panel required an authenticated operator but nothing could authenticate
 * one: there was no login route at all, so it was unreachable in a browser and
 * only testable by calling setUser() directly, as this script does elsewhere.
 */
$loginPost = function (array $data, ?string $host = null) use ($root) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    Auth::guard('super_admin')->logout();

    $r = Request::create('http://'.($host ?? $root).'/admin/login', 'POST', $data);
    $r->setLaravelSession(app('session.store'));
    $response = app()->handle($r);

    return [$response->getStatusCode(), $response->headers->get('Location'), Auth::guard('super_admin')->check()];
};

$loginPassword = 'a-very-long-operator-password';
$admin->forceFill(['password' => $loginPassword, 'is_active' => true])->save();

$getLogin = function () use ($root) {
    // Earlier sections authenticate the guard in-process via setUser(), and the
    // form deliberately redirects an operator who is already signed in. Sign
    // out first so this asserts the anonymous case it is meant to.
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    Auth::guard('super_admin')->logout();

    $response = app()->handle(Request::create('http://'.$root.'/admin/login', 'GET'));

    return [$response->getStatusCode(), $response->getContent()];
};

[$formStatus, $formBody] = $getLogin();
ok('the sign-in form is reachable', $formStatus === 200, 'status='.$formStatus);
ok('it posts to the operator login route', str_contains((string) $formBody, '/admin/login'));
ok('it carries a CSRF token', str_contains((string) $formBody, '_token'));

[, , $wrongAuthed] = $loginPost(['email' => $admin->email, 'password' => 'not-the-password']);
ok('a wrong password does not sign in', $wrongAuthed === false);

[, , $unknownAuthed] = $loginPost(['email' => 'nobody@'.$root, 'password' => $loginPassword]);
ok('an unknown operator does not sign in', $unknownAuthed === false);

[$okStatus, $okLocation, $okAuthed] = $loginPost(['email' => $admin->email, 'password' => $loginPassword]);
ok('correct credentials sign in', $okAuthed === true, 'status='.$okStatus);
ok('and land on the dashboard', str_contains((string) $okLocation, '/admin'), (string) $okLocation);
ok('the sign-in is audited', AuditLog::where('action', 'operator.login')->exists());

/*
 * A tenant employee credential must never open the operator panel. This is the
 * whole reason super_admins is a separate table on a separate guard.
 */
$tenantUser = Tenant::find('acme')->run(fn () => App\Models\User::first());
[, , $tenantAuthed] = $loginPost(['email' => $tenantUser->email, 'password' => 'password']);
ok('a tenant employee cannot sign in as an operator', $tenantAuthed === false, $tenantUser->email);

/* A disabled operator cannot obtain a session in the first place. */
$admin->forceFill(['is_active' => false])->save();
[, , $disabledAuthed] = $loginPost(['email' => $admin->email, 'password' => $loginPassword]);
ok('a disabled operator cannot sign in', $disabledAuthed === false);
$admin->forceFill(['is_active' => true])->save();

/* A logged-out browser is sent to the form, not shown a bare refusal. */
if (tenancy()->initialized) {
    tenancy()->end();
}
Auth::guard('super_admin')->logout();
$htmlReq = Request::create('http://'.$root.'/admin/dashboard', 'GET');
$htmlReq->headers->set('Accept', 'text/html');
$htmlResponse = app()->handle($htmlReq);
ok('a signed-out browser is redirected to sign in',
    $htmlResponse->isRedirect() && str_contains((string) $htmlResponse->headers->get('Location'), '/admin/login'),
    'status='.$htmlResponse->getStatusCode());

echo PHP_EOL.'=== 7b. the central database browser is operator-only and central-only ==='.PHP_EOL;

[$dbAnon] = $call('GET', $root, '/admin/ui/database');
ok('database browser closed to anonymous', $dbAnon !== 200, 'status='.$dbAnon);

[$dbStatus, , $dbBody] = $call('GET', $root, '/admin/ui/database', [], $admin);
ok('database browser renders for an operator', $dbStatus === 200,
    'status='.$dbStatus.($dbStatus === 200 ? '' : ' :: '.substr(strip_tags((string) $dbBody), 0, 400)));
ok('lists central tables', str_contains((string) $dbBody, '<code>tenants</code>')
    && str_contains((string) $dbBody, '<code>subscriptions</code>'));
ok('names the central database', str_contains((string) $dbBody, config('database.connections.central.database')));

/*
 * The browser must never be able to read a tenant table. Tenant databases hold
 * the attendance and payroll rows this whole conversion exists to keep apart,
 * and `users` exists in every one of them - so it is the sharpest possible
 * probe for "did this screen escape the central connection?".
 */
ok('does not list the tenant users table', ! str_contains((string) $dbBody, '<code>users</code>'));

[$badTable] = $call('GET', $root, '/admin/ui/database/users', [], $admin);
ok('browsing a tenant-only table is 404', $badTable === 404, 'status='.$badTable);

[$injStatus] = $call('GET', $root, '/admin/ui/database/'.rawurlencode('tenants; DROP TABLE tenants--'), [], $admin);
ok('an unknown table name never reaches a query', $injStatus === 404, 'status='.$injStatus);
ok('tenants table survived the attempt', App\Models\Central\Tenant::query()->exists());

[$rowsStatus, , $rowsBody] = $call('GET', $root, '/admin/ui/database/tenants', [], $admin);
ok('browsing a central table renders rows', $rowsStatus === 200 && str_contains((string) $rowsBody, 'acme'),
    'status='.$rowsStatus);

/*
 * Operator password hashes live in this database. A browsable admin page that
 * prints them is a credential leak, so masking is asserted, not assumed.
 */
[, , $adminsBody] = $call('GET', $root, '/admin/ui/database/super_admins', [], $admin);
ok('credential columns are masked', str_contains((string) $adminsBody, '••••'));
ok('no bcrypt hash is rendered', ! str_contains((string) $adminsBody, '$2y$'));

echo PHP_EOL.'=== 8. a disabled operator loses access immediately ==='.PHP_EOL;

$admin->forceFill(['is_active' => false])->save();
[$disabled] = $call('GET', $root, '/admin/dashboard', [], $admin->fresh());
ok('disabled operator is refused', $disabled !== 200, 'status='.$disabled);
$admin->forceFill(['is_active' => true])->save();

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL ADMIN PANEL CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} ADMIN PANEL CHECK(S) FAILED".PHP_EOL;
