<?php

// A workspace managing its own subscription.
//
// The isolation question is the one that matters: this controller reads and
// writes CENTRAL billing tables from inside a TENANT request, so the checks
// below are mostly about proving a workspace can only ever reach its own row.

use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\SubscriptionManager;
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
$manager = app(SubscriptionManager::class);

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

/** Issue a request to a tenant host as its first user. */
$call = function (string $method, string $host, string $uri, array $data = [], bool $auth = true) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }

    Auth::guard('web')->logout();

    $tenantId = explode('.', $host)[0];

    if ($auth) {
        // Sign in as a real user of THAT workspace, inside its own context.
        $user = Tenant::find($tenantId)?->run(fn () => App\Models\User::first());

        if ($user) {
            tenancy()->initialize(Tenant::find($tenantId));
            Auth::guard('web')->setUser($user);
            tenancy()->end();
        }
    }

    $r = Request::create('http://'.$host.$uri, $method, $data);
    $r->setLaravelSession(app('session.store'));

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

/*
 * Grant the billing permission to each workspace's first admin.
 *
 * These fixtures predate the permission, and a test that silently depends on
 * seed contents fails for reasons unrelated to what it is checking. Production
 * gets the same grant from TenantProvisioner::grantPlatformPermissions() and
 * from the regenerated baseline seed.
 */
foreach (['acme', 'globex'] as $id) {
    Tenant::find($id)?->run(function () {
        $userId = Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->min('id');
        $row = Illuminate\Support\Facades\DB::table('user_wise_permissions')->where('user_id', $userId)->first();
        $perms = $row ? (json_decode((string) $row->permissions, true) ?: []) : [];

        foreach (['billing_read', 'billing_manage'] as $p) {
            if (! in_array($p, $perms, true)) {
                $perms[] = $p;
            }
        }

        if ($row) {
            Illuminate\Support\Facades\DB::table('user_wise_permissions')
                ->where('user_id', $userId)->update(['permissions' => json_encode($perms)]);
        } else {
            Illuminate\Support\Facades\DB::table('user_wise_permissions')->insert([
                'user_id' => $userId, 'permissions' => json_encode($perms),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // hasPermission() caches per user; the fixture change must be visible.
        Illuminate\Support\Facades\Cache::forget('user_permissions_'.$userId);
    });
}

// Make sure both workspaces have something to manage.
foreach (['acme', 'globex'] as $id) {
    if (! Subscription::where('tenant_id', $id)->exists()) {
        $manager->startTrial(Tenant::find($id), Plan::where('is_active', true)->first());
    }
}

$acmeSub = Subscription::where('tenant_id', 'acme')->latest('id')->first();
$globexSub = Subscription::where('tenant_id', 'globex')->latest('id')->first();

// Captured before acme does anything, so section 6's "globex is untouched"
// assertion compares against a genuine baseline rather than a value read one
// line earlier.
$globexPlanBefore = $globexSub?->plan_id;

echo PHP_EOL.'=== 0. existing workspaces get the billing permission backfilled ==='.PHP_EOL;

/*
 * Workspaces provisioned before self-service billing existed have a complete
 * permission row that simply predates billing_read/billing_manage. Nothing in
 * repair-admins' original checks noticed that, so their administrator got a 403
 * on a page we had just told them to use. This proves the backfill sees it.
 */
$stripped = Tenant::find('globex')?->run(function () {
    $adminId = Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->min('id');
    $row = Illuminate\Support\Facades\DB::table('user_wise_permissions')->where('user_id', $adminId)->first();
    $perms = $row ? (json_decode((string) $row->permissions, true) ?: []) : [];

    // Put it back the way a pre-billing workspace looks.
    $without = array_values(array_diff($perms, App\Services\Tenancy\TenantProvisioner::PLATFORM_PERMISSIONS));
    Illuminate\Support\Facades\DB::table('user_wise_permissions')
        ->where('user_id', $adminId)->update(['permissions' => json_encode($without)]);
    Illuminate\Support\Facades\Cache::forget('user_permissions_'.$adminId);

    return ['admin' => $adminId, 'count' => count($without)];
});

$out = new Symfony\Component\Console\Output\BufferedOutput;
Illuminate\Support\Facades\Artisan::call('tenants:repair-admins', ['tenant' => ['globex'], '--dry-run' => true], $out);
ok('a dry run REPORTS the missing permission', str_contains($out->fetch(), 'would repair'));

$after = Tenant::find('globex')?->run(fn () => json_decode((string) Illuminate\Support\Facades\DB::table('user_wise_permissions')
    ->where('user_id', $stripped['admin'])->value('permissions'), true) ?: []);
ok('a dry run CHANGES nothing', ! in_array('billing_manage', $after, true));

Illuminate\Support\Facades\Artisan::call('tenants:repair-admins', ['tenant' => ['globex']], $out);

$after = Tenant::find('globex')?->run(fn () => json_decode((string) Illuminate\Support\Facades\DB::table('user_wise_permissions')
    ->where('user_id', $stripped['admin'])->value('permissions'), true) ?: []);
ok('the real run grants billing_read', in_array('billing_read', $after, true));
ok('and billing_manage', in_array('billing_manage', $after, true));
ok('without dropping what was already there',
    count($after) === $stripped['count'] + 2, count($after).' vs '.$stripped['count'].'+2');

// Re-running must be a no-op, not a second append.
Illuminate\Support\Facades\Artisan::call('tenants:repair-admins', ['tenant' => ['globex']], $out);
$twice = Tenant::find('globex')?->run(fn () => json_decode((string) Illuminate\Support\Facades\DB::table('user_wise_permissions')
    ->where('user_id', $stripped['admin'])->value('permissions'), true) ?: []);
ok('re-running is idempotent', count($twice) === count($after), count($twice).' vs '.count($after));

// An ordinary employee must NOT pick up billing from the repair.
$employeeHasBilling = Tenant::find('globex')?->run(function () {
    $ids = Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->orderBy('id')->pluck('id');
    if ($ids->count() < 2) {
        return false;
    }
    $perms = json_decode((string) Illuminate\Support\Facades\DB::table('user_wise_permissions')
        ->where('user_id', $ids[1])->value('permissions'), true) ?: [];

    return in_array('billing_manage', $perms, true);
});
ok('a non-admin employee is NOT granted billing', $employeeHasBilling === false);

echo PHP_EOL.'=== 1. the billing page is permission-gated ==='.PHP_EOL;

$route = app('router')->getRoutes()->getByName('billing.index');
ok('the billing route exists', $route !== null);
ok('it requires billing_read',
    $route && str_contains(implode(',', $route->gatherMiddleware()), 'billing_read'),
    $route ? implode(',', array_slice($route->gatherMiddleware(), 0, 4)) : '');

foreach (['billing.plan', 'billing.cancel', 'billing.resume'] as $name) {
    $r = app('router')->getRoutes()->getByName($name);
    ok($name.' requires billing_manage',
        $r && str_contains(implode(',', $r->gatherMiddleware()), 'billing_manage'));
}

ok('the permission is in the catalogue',
    str_contains(file_get_contents(base_path('app/Permissions/setting.json')), 'billing_manage'));

echo PHP_EOL.'=== 2. a workspace sees only its OWN subscription ==='.PHP_EOL;

/*
 * The controller resolves the tenant from tenant(), never from input, so there
 * is no parameter to tamper with. Asserted anyway: this is the one place a
 * tenant request touches a cross-tenant table.
 */
[$status, $body] = $call('GET', 'acme.'.$root, '/admin/settings/billing');
ok('acme can open its billing page', $status === 200, 'status='.$status);

$globexInvoice = App\Models\Central\Invoice::where('tenant_id', 'globex')->value('number');

if ($globexInvoice) {
    ok('and sees no trace of another workspace', ! str_contains($body, $globexInvoice),
        'globex invoice '.$globexInvoice);
}
ok('nor another workspace name', ! str_contains($body, 'GLOBEX'));

echo PHP_EOL.'=== 3. changing plan ==='.PHP_EOL;

$small = Plan::firstOrCreate(
    ['slug' => 'tiny-probe'],
    ['name' => 'Tiny', 'price' => 5, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 0, 'max_employees' => 1, 'max_branches' => 1,
        'is_active' => true, 'is_public' => true, 'sort_order' => 95]
);
$big = Plan::firstOrCreate(
    ['slug' => 'huge-probe'],
    ['name' => 'Huge', 'price' => 5000, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 0, 'max_employees' => null, 'max_branches' => null,
        'is_active' => true, 'is_public' => true, 'sort_order' => 96]
);

$before = Subscription::find($acmeSub->id)->plan_id;
$call('POST', 'acme.'.$root, '/admin/settings/billing/plan', ['plan' => 'huge-probe']);
ok('a workspace can move to a larger plan',
    Subscription::find($acmeSub->id)?->plan_id === $big->id);

/*
 * A downgrade the workspace has already outgrown must be refused WITH the
 * numbers. Allowing it leaves the company instantly over cap, with every later
 * "add employee" refused and nothing connecting that to a plan change days
 * earlier.
 */
$employees = Tenant::find('acme')->run(fn () => App\Models\User::whereNull('deleted_at')->count());
[$downStatus] = $call('POST', 'acme.'.$root, '/admin/settings/billing/plan', ['plan' => 'tiny-probe']);

ok('a downgrade below current usage is refused',
    Subscription::find($acmeSub->id)?->plan_id === $big->id,
    'acme has '.$employees.' employees, Tiny allows 1');

// A plan that is not on sale must not be reachable by posting its slug.
$hidden = Plan::firstOrCreate(
    ['slug' => 'hidden-probe'],
    ['name' => 'Hidden', 'price' => 1, 'currency' => 'SAR', 'interval' => 'monthly',
        'is_active' => true, 'is_public' => false, 'sort_order' => 97]
);
$call('POST', 'acme.'.$root, '/admin/settings/billing/plan', ['plan' => 'hidden-probe']);
ok('a non-public plan cannot be selected',
    Subscription::find($acmeSub->id)?->plan_id !== $hidden->id);

echo PHP_EOL.'=== 4. cancelling stops at the END of the paid period ==='.PHP_EOL;

$periodEnd = Subscription::find($acmeSub->id)?->current_period_end;

$call('POST', 'acme.'.$root, '/admin/settings/billing/cancel', ['reason' => 'verification']);
$cancelled = Subscription::find($acmeSub->id);

ok('the cancellation is recorded', $cancelled?->cancel_at_period_end !== null);
ok('but the subscription is NOT ended now',
    $cancelled?->status !== Subscription::STATUS_CANCELLED, (string) $cancelled?->status);
ok('and the workspace still works',
    $cancelled?->isUsable() === true);
ok('the paid period is unchanged',
    (string) $cancelled?->current_period_end === (string) $periodEnd);

[$stillWorks] = $call('GET', 'acme.'.$root, '/admin/settings/billing');
ok('its billing page is still reachable', $stillWorks === 200, 'status='.$stillWorks);

// The renewal job must leave a cancelled subscription alone.
$cancelled->forceFill(['current_period_end' => now()->subDay()])->save();
$out = new Symfony\Component\Console\Output\BufferedOutput;
Illuminate\Support\Facades\Artisan::call('billing:charge-due', ['--dry-run' => true, '--tenant' => 'acme'], $out);
ok('the renewal job does not charge it again',
    str_contains($out->fetch(), 'cancelled at period end'));

echo PHP_EOL.'=== 5. cancelling is reversible while the period runs ==='.PHP_EOL;

$call('POST', 'acme.'.$root, '/admin/settings/billing/resume');
ok('the workspace can withdraw its cancellation',
    Subscription::find($acmeSub->id)?->cancel_at_period_end === null);

echo PHP_EOL.'=== 5b. a period that lapses actually ENDS access ==='.PHP_EOL;

/*
 * The check that was missing, and the reason 579 green checks did not catch a
 * live defect.
 *
 * Section 4 only asserted that the renewal job PRINTED "cancelled at period
 * end". Nothing asserted the promised lockout ever happened - and it did not.
 * No code path moved a subscription off `active` when its period expired, so
 * cancelling bought permanent free access while billing/index.blade.php told
 * the customer in writing that the workspace would lock.
 *
 * Driven on `initech` - created earlier in the suite by verify_signup.php -
 * rather than on acme or globex, because this section deliberately SUSPENDS a
 * workspace and the sections either side of it assert those two are healthy
 * and untouched.
 */
$lapseTenant = Tenant::find('initech');

if (! $lapseTenant) {
    // Loud, not a silent skip: its absence means the suite order changed and
    // this section stopped running at all.
    ok('the initech fixture exists for the lapse test', false, 'verify_signup.php must run first');
} else {
    $plan = Plan::where('is_active', true)->first();

    // (a) cancelled by the customer -> closed exactly at period end, no grace.
    Subscription::where('tenant_id', $lapseTenant->id)
        ->update(['status' => Subscription::STATUS_CANCELLED]);

    $lapseSub = $manager->startTrial($lapseTenant, $plan);
    $lapseSub->forceFill([
        'status' => Subscription::STATUS_ACTIVE,
        'cancel_at_period_end' => now()->subDays(3),
        'current_period_end' => now()->subDay(),
    ])->save();

    $manager->sweepExpired();
    $lapsed = Subscription::find($lapseSub->id);

    ok('a cancelled subscription ends when the period does',
        $lapsed?->status === Subscription::STATUS_CANCELLED, (string) $lapsed?->status);
    ok('it is stamped with when it ended', $lapsed?->cancelled_at !== null);
    ok('it is no longer usable', $lapsed?->isUsable() === false);
    ok('the workspace record is suspended too',
        Tenant::find($lapseTenant->id)?->isUsable() === false,
        (string) Tenant::find($lapseTenant->id)?->status);

    [$lockedOut] = $call('GET', $lapseTenant->id.'.'.$root, '/admin/settings/billing');
    ok('and the workspace is genuinely locked out', $lockedOut === 402, 'status='.$lockedOut);

    // The promise the UI makes is "locked, but nothing deleted". Hold us to it.
    $stillThere = $lapseTenant->run(fn () => Illuminate\Support\Facades\DB::table('users')->count());
    ok('no tenant data was destroyed', $stillThere > 0, $stillThere.' users still present');

    /*
     * (b) NOT cancelled - the period simply lapsed with no charge taken. That
     * gets the grace window, because a charge never ATTEMPTED (scheduler
     * outage, a Stripe incident, an operator mid-way through fixing a card) is
     * not the same as one refused. Closing on the day would lock out customers
     * who did nothing wrong.
     */
    Subscription::where('tenant_id', $lapseTenant->id)
        ->update(['status' => Subscription::STATUS_CANCELLED]);

    $graceSub = $manager->startTrial($lapseTenant, $plan);
    $graceSub->forceFill([
        'status' => Subscription::STATUS_ACTIVE,
        'cancel_at_period_end' => null,
        'current_period_end' => now()->subDays(2),
    ])->save();

    $manager->sweepExpired();
    ok('a recent unpaid lapse is NOT locked out immediately',
        Subscription::find($graceSub->id)?->status === Subscription::STATUS_ACTIVE,
        (string) Subscription::find($graceSub->id)?->status);

    $graceSub->forceFill([
        'current_period_end' => now()->subDays(SubscriptionManager::GRACE_DAYS + 1),
    ])->save();

    $manager->sweepExpired();
    ok('but one past the grace window is',
        Subscription::find($graceSub->id)?->status === Subscription::STATUS_SUSPENDED,
        (string) Subscription::find($graceSub->id)?->status);

    // acme and globex must be untouched by any of that.
    ok('the lapse sweep did not touch acme',
        Subscription::find($acmeSub->id)?->isUsable() === true,
        (string) Subscription::find($acmeSub->id)?->status);
    ok('nor globex',
        Subscription::find($globexSub->id)?->isUsable() === true,
        (string) Subscription::find($globexSub->id)?->status);
}

echo PHP_EOL.'=== 6. one workspace cannot touch another ==='.PHP_EOL;

/*
 * $globexPlanBefore is captured at the TOP of this file, before acme does
 * anything. It used to be read here, one line above the assertion that
 * compared it to itself - a check that could not fail.
 */
ok('globex plan unchanged throughout',
    Subscription::find($globexSub->id)?->plan_id === $globexPlanBefore,
    'was '.var_export($globexPlanBefore, true));
ok('globex was never set to cancel',
    Subscription::find($globexSub->id)?->cancel_at_period_end === null);

echo PHP_EOL.'=== 7. a suspended workspace cannot reach this page at all ==='.PHP_EOL;

/*
 * Recovery is deliberately not self-service: the lockout blocks the entire app,
 * including this page, which is why paying happens on the central checkout.
 */
$manager->suspend(Subscription::find($acmeSub->id), 'billing page lockout check');

[$lockedStatus] = $call('GET', 'acme.'.$root, '/admin/settings/billing');
ok('the billing page is blocked while suspended', $lockedStatus === 402, 'status='.$lockedStatus);

$manager->recordPaymentSucceeded(Subscription::find($acmeSub->id));
ok('and returns once paid',
    $call('GET', 'acme.'.$root, '/admin/settings/billing')[0] === 200);

// Tidy the probe plans.
foreach ([$small, $big, $hidden] as $p) {
    if (! Subscription::where('plan_id', $p->id)->exists()) {
        $p->delete();
    }
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL TENANT BILLING CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} TENANT BILLING CHECK(S) FAILED".PHP_EOL;
