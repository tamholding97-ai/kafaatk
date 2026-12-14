<?php

// The company QR code: the thing an employee scans to point the mobile app at
// their workspace.
//
// Two properties matter more than the rest, and both are asserted here rather
// than assumed:
//
//  1. The payload carries ONLY a subdomain label. The app pins the root domain
//     and rebuilds the host itself, so a forged code cannot redirect the app -
//     or an employee's password - at another server. If this page ever starts
//     emitting a full API URL, that protection is gone and these checks fail.
//  2. One workspace's page never shows another workspace's code.

use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

/** Issue a request to a tenant host as one of its own users. */
$call = function (string $method, string $host, string $uri, bool $auth = true) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    Auth::guard('web')->logout();

    $tenantId = explode('.', $host)[0];

    if ($auth) {
        $user = Tenant::find($tenantId)?->run(fn () => App\Models\User::first());

        if ($user) {
            tenancy()->initialize(Tenant::find($tenantId));
            Auth::guard('web')->setUser($user);
            tenancy()->end();
        }
    }

    $r = Request::create('http://'.$host.$uri, $method);
    $r->setLaravelSession(app('session.store'));

    try {
        $response = app()->handle($r);

        return [$response->getStatusCode(), (string) $response->getContent(),
            $response->headers->get('Content-Type').'|'.$response->headers->get('Content-Disposition')];
    } catch (Throwable $e) {
        return [500, get_class($e).': '.$e->getMessage(), ''];
    } finally {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
};

/** Issue a request to the CENTRAL host. */
$central = function (string $uri, ?SuperAdmin $as = null) use ($root) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    $as ? Auth::guard('super_admin')->setUser($as) : Auth::guard('super_admin')->logout();

    try {
        $response = app()->handle(Request::create('http://'.$root.$uri, 'GET'));

        return [$response->getStatusCode(), (string) $response->getContent()];
    } catch (Throwable $e) {
        return [500, get_class($e).': '.$e->getMessage()];
    }
};

echo PHP_EOL.'=== 1. the page renders for a workspace admin ==='.PHP_EOL;

[$status, $body] = $call('GET', 'acme.'.$root, '/admin/settings/company-qr');
ok('the company QR page renders', $status === 200, 'status='.$status);
ok('it contains an SVG QR code', str_contains($body, '<svg') || str_contains($body, '<?xml'));
ok('it shows the workspace code as text', str_contains($body, 'acme'),
    'so it can be typed when a camera cannot be used');

echo PHP_EOL.'=== 2. the payload carries a LABEL, never an API URL ==='.PHP_EOL;

/*
 * The security property of the whole design. The app discards the host from the
 * payload and rebuilds it from a pinned root domain, which only works because
 * the payload never carries anything else worth trusting.
 */
$expected = 'https://'.$root.'/w/acme';
ok('the QR points at the workspace-code URL', str_contains($body, $expected), $expected);
ok('it does NOT embed an API base URL', ! str_contains($body, '/api/v1'));
ok('it does NOT embed a bearer token or key',
    ! preg_match('/(Bearer\s|sk_live|sk_test|whsec_)/', $body));

echo PHP_EOL.'=== 3. one workspace never sees another\'s code ==='.PHP_EOL;

ok('acme\'s page does not mention globex', ! str_contains($body, 'globex'));

[$gStatus, $gBody] = $call('GET', 'globex.'.$root, '/admin/settings/company-qr');
ok('globex gets its own page', $gStatus === 200, 'status='.$gStatus);
ok('and its own code', str_contains($gBody, 'https://'.$root.'/w/globex'));
ok('with no trace of acme', ! str_contains($gBody, '/w/acme'));

echo PHP_EOL.'=== 4. print and download ==='.PHP_EOL;

[$pStatus, $pBody] = $call('GET', 'acme.'.$root, '/admin/settings/company-qr/print');
ok('the print sheet renders', $pStatus === 200, 'status='.$pStatus);
ok('it is a standalone page, not the app shell',
    str_contains($pBody, '<!DOCTYPE html>') && ! str_contains($pBody, 'sidebar'));
ok('it carries the same code', str_contains($pBody, $expected));

[$dStatus, $dBody, $headers] = $call('GET', 'acme.'.$root, '/admin/settings/company-qr/download');
ok('the download responds', $dStatus === 200, 'status='.$dStatus);
ok('as an SVG', str_contains($headers, 'image/svg+xml'), $headers);
ok('as an attachment named for the workspace',
    str_contains($headers, 'acme-workspace-qr.svg'));
ok('and the body really is SVG', str_contains($dBody, '<svg') || str_contains($dBody, '<?xml'));

echo PHP_EOL.'=== 5. it is permission-gated and route-shaped ==='.PHP_EOL;

foreach (['company-qr.index', 'company-qr.print', 'company-qr.download'] as $name) {
    $route = app('router')->getRoutes()->getByName($name);
    ok($name.' exists', $route !== null);
    ok($name.' requires a settings permission',
        $route && str_contains(implode(',', $route->gatherMiddleware()), 'general_settings_read'));
}

/*
 * Every action is a GET. A joining code has nothing to submit, and a write verb
 * here would be a way to change what employees scan.
 */
$verbs = [];
foreach (['company-qr.index', 'company-qr.print', 'company-qr.download'] as $name) {
    $verbs = array_merge($verbs, app('router')->getRoutes()->getByName($name)?->methods() ?? []);
}
ok('nothing here accepts a write verb',
    ! array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $verbs), implode(',', array_unique($verbs)));

echo PHP_EOL.'=== 6. the sidebar actually links to it ==='.PHP_EOL;

/*
 * Both of these shipped reachable only by typing the URL. A feature nobody can
 * find is a feature nobody has, so the link is asserted, not assumed.
 */
$sidebar = file_get_contents(base_path('app/View/Components/Sidebar.php'));
ok('the sidebar links to the QR page', str_contains($sidebar, "'company-qr.index'"));
ok('the sidebar links to Billing too', str_contains($sidebar, "'billing.index'"));

echo PHP_EOL.'=== 7. /w/{label} — where a phone camera lands ==='.PHP_EOL;

[$wStatus, $wBody] = $central('/w/acme');
ok('the workspace-code page renders', $wStatus === 200, 'status='.$wStatus);
ok('it names the workspace', str_contains($wBody, 'ACME') || str_contains($wBody, 'acme'));
ok('it tells the reader to scan from inside the app',
    stripos($wBody, 'inside it') !== false || stripos($wBody, 'scan') !== false);

/*
 * A workspace that does not exist must read IDENTICALLY to one that does.
 *
 * This URL travels in photographs, chat threads and shared albums. If the page
 * said "no such workspace", anyone could walk it to find out which companies
 * are customers here.
 */
[$unknownStatus, $unknownBody] = $central('/w/definitelynotarealworkspace');
ok('an unknown workspace still returns 200', $unknownStatus === 200, 'status='.$unknownStatus);
ok('and does not disclose that it is unknown',
    ! preg_match('/(not found|no such|does not exist|unknown workspace|invalid)/i', $unknownBody));
ok('and never 404s the way a missing page would', $unknownStatus !== 404);

// Junk that could not be a label is refused by the route pattern, not rendered.
[$junkStatus] = $central('/w/this-is-not-valid!!');
ok('a malformed label is refused by the route', $junkStatus === 404, 'status='.$junkStatus);

echo PHP_EOL.'=== 8. the operator panel shows the same code ==='.PHP_EOL;

$admin = SuperAdmin::firstOrCreate(
    ['email' => 'qrops@'.$root],
    ['name' => 'QR Ops', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

[$opStatus, $opBody] = $central('/admin/ui/tenants/acme', $admin);
ok('the tenant detail page renders', $opStatus === 200, 'status='.$opStatus);
ok('it shows the joining code', str_contains($opBody, $expected), $expected);
ok('it renders a QR image', str_contains($opBody, '<svg') || str_contains($opBody, '<?xml'));

// The panel's standing rule: no tenant HR data. A QR must not have broken it.
ok('and still leaks no tenant HR data', ! str_contains($opBody, 'ACME-SECRET-DEPT'));

[$anonStatus] = $central('/admin/ui/tenants/acme');
ok('an anonymous visitor cannot see it', $anonStatus !== 200, 'status='.$anonStatus);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL COMPANY QR CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} COMPANY QR CHECK(S) FAILED".PHP_EOL;
