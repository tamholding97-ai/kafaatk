<?php

// The operator console: does every page actually render, and do the destructive
// verbs refuse what they must? A 500 on an admin page is invisible until an
// operator hits it, so every route is exercised here.

use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 56).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

$admin = SuperAdmin::firstOrCreate(
    ['email' => 'console@'.$root],
    ['name' => 'Console Op', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

/** GET/POST as the operator. Returns [status, body]. */
$call = function (string $method, string $uri, array $data = [], ?SuperAdmin $as = null) use ($root, $admin) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    $who = $as ?? $admin;
    $who ? Auth::guard('super_admin')->setUser($who) : Auth::guard('super_admin')->logout();

    $r = Request::create('http://'.$root.$uri, $method, $data);
    $r->setLaravelSession(app('session.store'));

    try {
        $response = app()->handle($r);

        return [$response->getStatusCode(), (string) $response->getContent()];
    } catch (Throwable $e) {
        return [500, get_class($e).': '.$e->getMessage()];
    }
};

// Fixtures the console needs something to render.
$plan = Plan::firstOrCreate(
    ['slug' => 'console-test'],
    ['name' => 'Console Test', 'price' => 100, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 7, 'max_employees' => 10, 'max_branches' => 1,
        'is_active' => true, 'is_public' => true, 'sort_order' => 50]
);
$tenant = Tenant::first();
$subscription = Subscription::first();
$invoice = Invoice::first();

echo PHP_EOL.'=== 1. every console page renders ==='.PHP_EOL;

$pages = [
    'overview' => '/admin/',
    'workspaces' => '/admin/ui/tenants',
    'workspace detail' => '/admin/ui/tenants/'.($tenant?->id ?? 'none'),
    'workspace edit' => '/admin/ui/tenants/'.($tenant?->id ?? 'none').'/edit',
    'plans' => '/admin/ui/plans',
    'plan create' => '/admin/ui/plans/create',
    'plan edit' => '/admin/ui/plans/'.$plan->id.'/edit',
    'subscriptions' => '/admin/ui/subscriptions',
    'invoices' => '/admin/ui/invoices',
    'payments' => '/admin/ui/payments',
    'operators' => '/admin/ui/operators',
    'operator create' => '/admin/ui/operators/create',
    'operator edit' => '/admin/ui/operators/'.$admin->id.'/edit',
    'audit log' => '/admin/ui/audit',
    'webhooks' => '/admin/ui/webhooks',
    'failed jobs' => '/admin/ui/failed-jobs',
    'database' => '/admin/ui/database',
];

if ($subscription) {
    $pages['subscription detail'] = '/admin/ui/subscriptions/'.$subscription->id;
}
if ($invoice) {
    $pages['invoice detail'] = '/admin/ui/invoices/'.$invoice->id;
}

foreach ($pages as $label => $uri) {
    [$status, $body] = $call('GET', $uri);
    ok($label.' renders', $status === 200,
        $status === 200 ? '' : 'status='.$status.' :: '.substr(strip_tags($body), 0, 160));
}

echo PHP_EOL.'=== 2. the console wears the new shell ==='.PHP_EOL;

[, $shell] = $call('GET', '/admin/');
ok('sidebar is present', str_contains($shell, '<aside>'));
ok('theme toggle is present', str_contains($shell, 'theme-toggle'));
ok('every nav group is linked',
    str_contains($shell, '/admin/ui/plans')
        && str_contains($shell, '/admin/ui/subscriptions')
        && str_contains($shell, '/admin/ui/invoices')
        && str_contains($shell, '/admin/ui/operators')
        && str_contains($shell, '/admin/ui/audit')
        && str_contains($shell, '/admin/ui/webhooks'));

echo PHP_EOL.'=== 3. destructive verbs refuse what they must ==='.PHP_EOL;

/*
 * A plan that a live subscription references must not be deletable: plan_id is
 * a real FK, so deleting either fails at the database or orphans a paying
 * customer.
 */
if ($subscription) {
    $inUse = Plan::find($subscription->plan_id);
    $before = Plan::whereKey($inUse->id)->exists();
    $call('DELETE', '/admin/ui/plans/'.$inUse->id);
    ok('a plan in use cannot be deleted', Plan::whereKey($inUse->id)->exists() === $before,
        'plan '.$inUse->slug);
}

$unused = Plan::firstOrCreate(
    ['slug' => 'console-disposable'],
    ['name' => 'Disposable', 'price' => 1, 'currency' => 'SAR', 'interval' => 'monthly',
        'is_active' => true, 'is_public' => false, 'sort_order' => 99]
);
$call('DELETE', '/admin/ui/plans/'.$unused->id);
ok('an unused plan CAN be deleted', ! Plan::whereKey($unused->id)->exists());

/*
 * Lockout protection. Both must be enforced in the controller - hiding a button
 * is not enforcement - or the platform can be made permanently unadministrable.
 */
$call('DELETE', '/admin/ui/operators/'.$admin->id);
ok('an operator cannot delete themselves', SuperAdmin::whereKey($admin->id)->exists());

$call('POST', '/admin/ui/operators/'.$admin->id.'/toggle');
ok('an operator cannot deactivate themselves',
    (bool) SuperAdmin::find($admin->id)?->is_active === true);

// With only one active owner, that owner must survive an attempt by another.
$second = SuperAdmin::firstOrCreate(
    ['email' => 'second@'.$root],
    ['name' => 'Second', 'password' => 'another-very-long-password', 'role' => 'owner', 'is_active' => true]
);
SuperAdmin::whereKey($second->id)->update(['is_active' => false]);

$call('DELETE', '/admin/ui/operators/'.$admin->id, [], $second->fresh());
ok('the last active owner cannot be deleted by another',
    SuperAdmin::whereKey($admin->id)->exists());

echo PHP_EOL.'=== 4. financial records are never destroyed ==='.PHP_EOL;

$invoiceCount = Invoice::count();
$paymentCount = Payment::count();

if ($invoice) {
    $call('POST', '/admin/ui/invoices/'.$invoice->id.'/void');
    ok('voiding does not delete the invoice', Invoice::whereKey($invoice->id)->exists());
}

ok('no invoice row disappeared', Invoice::count() >= $invoiceCount, 'before='.$invoiceCount.' after='.Invoice::count());
ok('no payment row disappeared', Payment::count() >= $paymentCount, 'before='.$paymentCount.' after='.Payment::count());

/*
 * The audit log must expose no write verb at all. Asserted against the route
 * table rather than by trying URLs, so a future addition is caught even if it
 * is named something unexpected.
 */
$auditWriteRoutes = collect(app('router')->getRoutes()->getRoutes())
    ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'central.admin.audit.'))
    ->filter(fn ($r) => array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
    ->map(fn ($r) => $r->getName())
    ->values()->all();

ok('the audit log has no write routes', $auditWriteRoutes === [], implode(',', $auditWriteRoutes));

$paymentWriteRoutes = collect(app('router')->getRoutes()->getRoutes())
    ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'central.admin.payments.'))
    ->filter(fn ($r) => array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
    ->map(fn ($r) => $r->getName())
    ->values()->all();

ok('the payment ledger has no write routes', $paymentWriteRoutes === [], implode(',', $paymentWriteRoutes));

echo PHP_EOL.'=== 5. a workspace is archived, never dropped ==='.PHP_EOL;

$archiveRoutes = collect(app('router')->getRoutes()->getRoutes())
    ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'central.admin.tenants.'))
    ->filter(fn ($r) => in_array('DELETE', $r->methods(), true))
    ->map(fn ($r) => $r->getName())->values()->all();

ok('there is no DELETE route for a workspace', $archiveRoutes === [], implode(',', $archiveRoutes));
ok('archive and restore both exist',
    app('router')->getRoutes()->getByName('central.admin.tenants.archive') !== null
        && app('router')->getRoutes()->getByName('central.admin.tenants.restore') !== null);

echo PHP_EOL.'=== 6. a customer-controlled name cannot inject script ==='.PHP_EOL;

/*
 * Workspace names are typed into the PUBLIC signup form, then rendered in the
 * operator console's page header. @yield emits its section verbatim, so a name
 * containing markup would have executed in the operator's session - the
 * highest-privilege session on the platform. The layout escapes title/subtitle
 * centrally; this proves it for a real page.
 */
if ($tenant) {
    $originalName = $tenant->name;
    $tenant->setAttribute('name', '<script>alert("xss")</script>Acme');
    $tenant->save();

    [$xssStatus, $xssBody] = $call('GET', '/admin/ui/tenants/'.$tenant->id.'/edit');

    ok('the page still renders', $xssStatus === 200, 'status='.$xssStatus);
    ok('the injected script is not emitted raw', ! str_contains($xssBody, '<script>alert("xss")</script>'));
    ok('it is escaped instead', str_contains($xssBody, '&lt;script&gt;'));

    $tenant->setAttribute('name', $originalName);
    $tenant->save();
}

echo PHP_EOL.'=== 7. an invoice cannot be paid twice ==='.PHP_EOL;

/*
 * markPaid() used to check "already paid?" against the route-bound model,
 * outside its transaction. Two submits could both pass and both write a
 * Payment, double-crediting the customer - and nothing downstream catches it,
 * because manual settlements carry a null gateway_payment_id and MySQL treats
 * NULLs as distinct in the unique index.
 */
// Create the fixture rather than hoping one survived the earlier sections -
// they void and settle invoices, so relying on leftovers made this assertion
// silently skip and prove nothing.
$payable = null;

if ($subscription) {
    $payable = Invoice::create([
        'tenant_id' => $subscription->tenant_id,
        'subscription_id' => $subscription->id,
        'number' => 'INV-CONSOLE-'.uniqid(),
        'status' => 'open',
        'subtotal' => 100,
        'tax' => 0,
        'total' => 100,
        'amount_paid' => 0,
        'currency' => 'SAR',
        'period_start' => now(),
        'period_end' => now()->addMonth(),
        'due_at' => now()->addDays(7),
    ]);
}

if ($payable) {
    $paymentsBefore = Payment::where('invoice_id', $payable->id)->count();
    $form = ['reason' => 'console test', 'method' => 'bank_transfer'];

    $call('POST', '/admin/ui/invoices/'.$payable->id.'/mark-paid', $form);
    $call('POST', '/admin/ui/invoices/'.$payable->id.'/mark-paid', $form);

    $paymentsAfter = Payment::where('invoice_id', $payable->id)->count();

    ok('the invoice is marked paid', Invoice::find($payable->id)?->status === 'paid');
    ok('a second settlement is refused', $paymentsAfter === $paymentsBefore + 1,
        'payments before='.$paymentsBefore.' after='.$paymentsAfter);
} else {
    ok('no open invoice to settle (skipped)', true);
}

echo PHP_EOL.'=== 8. still closed to anyone who is not an operator ==='.PHP_EOL;

foreach (['/admin/ui/plans', '/admin/ui/operators', '/admin/ui/audit', '/admin/ui/invoices'] as $uri) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    Auth::guard('super_admin')->logout();
    $r = Request::create('http://'.$root.$uri, 'GET');
    $r->headers->set('Accept', 'application/json');
    $status = app()->handle($r)->getStatusCode();
    ok('anonymous refused: '.$uri, $status !== 200, 'status='.$status);
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL CONSOLE CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} CONSOLE CHECK(S) FAILED".PHP_EOL;
