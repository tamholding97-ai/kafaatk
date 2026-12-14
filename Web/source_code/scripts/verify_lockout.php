<?php

// A workspace that stops paying stops working - completely, for everyone, on
// web and on mobile - and its data survives untouched.
//
// The last clause is the one that matters most: everything else here is a
// business rule, but "suspension never destroys data" is the promise the whole
// billing design rests on.

use App\Models\Central\PlatformSetting;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

$locked = Tenant::find('acme');
$other = Tenant::find('globex');

/** Hit a tenant host and report the status. */
$hit = function (string $host, string $uri, string $method = 'GET', bool $json = false) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    $r = Request::create('http://'.$host.$uri, $method);

    if ($json) {
        $r->headers->set('Accept', 'application/json');
    }

    try {
        $response = app()->handle($r);

        return [$response->getStatusCode(), (string) $response->getContent()];
    } catch (Throwable $e) {
        return [500, get_class($e).': '.$e->getMessage()];
    } finally {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
};

/** Row counts inside a workspace, to prove nothing was destroyed. */
$census = fn (Tenant $t) => $t->run(fn () => [
    'users' => DB::table('users')->count(),
    'attendances' => DB::table('attendances')->count(),
    'departments' => DB::table('departments')->count(),
]);

$before = $census($locked);
$otherBefore = $census($other);

// Default policy for this run.
PlatformSetting::set(PlatformSetting::KEY_ENFORCEMENT, PlatformSetting::ENFORCE_FULL);

echo PHP_EOL.'=== 1. a healthy workspace is untouched ==='.PHP_EOL;

[$status] = $hit('acme.'.$root, '/login');
ok('an active workspace still serves its login', $status === 200, 'status='.$status);

echo PHP_EOL.'=== 2. suspend it ==='.PHP_EOL;

$subscription = Subscription::where('tenant_id', 'acme')->latest('id')->first();
app(App\Services\Billing\SubscriptionManager::class)->suspend($subscription, 'lockout verification');

ok('the tenant record is suspended',
    Tenant::find('acme')?->status === Tenant::STATUS_SUSPENDED,
    (string) Tenant::find('acme')?->status);
ok('and it reports itself unusable', Tenant::find('acme')?->isUsable() === false);

echo PHP_EOL.'=== 3. FULL lockout: everything is blocked ==='.PHP_EOL;

foreach ([
    'the landing page' => ['/', 'GET'],
    'the login page' => ['/login', 'GET'],
    'signing in' => ['/login', 'POST'],
    'the dashboard' => ['/admin/dashboard', 'GET'],
    'attendance' => ['/attendance', 'GET'],
] as $label => [$uri, $method]) {
    [$code] = $hit('acme.'.$root, $uri, $method);
    ok($label.' is blocked', $code === 402, 'status='.$code);
}

[$code, $body] = $hit('acme.'.$root, '/login');
ok('the refusal explains itself', str_contains($body, 'suspended'));
ok('and says nothing was deleted', stripos($body, 'deleted') !== false);

echo PHP_EOL.'=== 4. the mobile API is blocked by the same code ==='.PHP_EOL;

/*
 * The API shares the `tenant` middleware group, so there is no second
 * implementation to drift - but that is exactly the kind of assumption worth
 * asserting rather than trusting.
 */
foreach (['/api/v1/dashboard', '/api/v1/configuration', '/api/v1/notices'] as $uri) {
    [$code, $body] = $hit('acme.'.$root, $uri, 'GET', json: true);
    ok('API '.$uri.' is blocked', $code === 402, 'status='.$code);
    ok('  it returns a machine-readable code', str_contains($body, 'workspace_suspended'));
}

echo PHP_EOL.'=== 5. DATA IS UNTOUCHED ==='.PHP_EOL;

$after = $census($locked);

ok('users unchanged', $after['users'] === $before['users'],
    $before['users'].' -> '.$after['users']);
ok('attendance unchanged', $after['attendances'] === $before['attendances'],
    $before['attendances'].' -> '.$after['attendances']);
ok('departments unchanged', $after['departments'] === $before['departments'],
    $before['departments'].' -> '.$after['departments']);

echo PHP_EOL.'=== 6. a DIFFERENT workspace is completely unaffected ==='.PHP_EOL;

[$code] = $hit('globex.'.$root, '/login');
ok('globex still serves its login', $code === 200, 'status='.$code);

$otherAfter = $census($other);
ok('and its data is untouched too', $otherAfter === $otherBefore, json_encode($otherAfter));

echo PHP_EOL.'=== 7. enforcement is an operator setting ==='.PHP_EOL;

// --- writes only ---
PlatformSetting::set(PlatformSetting::KEY_ENFORCEMENT, PlatformSetting::ENFORCE_WRITES);

[$readCode] = $hit('acme.'.$root, '/login');
[$writeCode] = $hit('acme.'.$root, '/login', 'POST');

ok('read-only mode allows a GET', $readCode === 200, 'status='.$readCode);
ok('read-only mode still blocks a POST', $writeCode === 402, 'status='.$writeCode);

// --- off ---
PlatformSetting::set(PlatformSetting::KEY_ENFORCEMENT, PlatformSetting::ENFORCE_OFF);

[$offRead] = $hit('acme.'.$root, '/login');
[$offWrite] = $hit('acme.'.$root, '/login', 'POST');

ok('off allows reads', $offRead === 200, 'status='.$offRead);
ok('off allows writes too', $offWrite !== 402, 'status='.$offWrite);

/*
 * A corrupt or unrecognised value must NOT disable enforcement - a typo in a
 * settings row would otherwise hand free access to every lapsed workspace.
 */
PlatformSetting::set(PlatformSetting::KEY_ENFORCEMENT, 'nonsense');
ok('an unrecognised mode falls back to FULL',
    PlatformSetting::enforcement() === PlatformSetting::ENFORCE_FULL,
    PlatformSetting::enforcement());

PlatformSetting::set(PlatformSetting::KEY_ENFORCEMENT, PlatformSetting::ENFORCE_FULL);

echo PHP_EOL.'=== 8. paying restores everything ==='.PHP_EOL;

app(App\Services\Billing\SubscriptionManager::class)
    ->recordPaymentSucceeded($subscription->fresh());

[$restored] = $hit('acme.'.$root, '/login');
ok('the workspace is reachable again', $restored === 200, 'status='.$restored);
ok('the tenant record is active again', Tenant::find('acme')?->isUsable() === true);

$final = $census($locked);
ok('and its data came back intact', $final === $before, json_encode($final));

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL LOCKOUT CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} LOCKOUT CHECK(S) FAILED".PHP_EOL;
