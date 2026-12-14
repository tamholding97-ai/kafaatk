<?php

// Plan limits: enforced server-side at creation, on EVERY path - not hidden
// in the UI, and not bypassable by talking to the API directly.

use App\Exceptions\PlanLimitExceededException;
use App\Models\Branch;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\User;
use App\Services\Billing\PlanLimitEnforcer;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$manager = app(SubscriptionManager::class);
$globex = Tenant::find('globex');

// Clear any prior subscription so this suite is idempotent.
Subscription::where('tenant_id', 'globex')->delete();

$headcount = $globex->run(fn () => DB::table('users')->whereNull('deleted_at')->count());

// A plan whose employee limit is exactly the current headcount: the tenant is
// already AT its limit, so the very next create must be refused.
$tightPlan = Plan::create([
    'name' => 'Starter', 'slug' => 'starter-'.uniqid(),
    'price' => 99, 'currency' => 'SAR', 'interval' => 'monthly', 'trial_days' => 30,
    'max_employees' => $headcount, 'max_branches' => null,
    'features' => ['payroll' => true, 'selfie_attendance' => false],
]);
$manager->startTrial($globex, $tightPlan);

echo PHP_EOL.'=== 1. usage reporting ==='.PHP_EOL;

$usage = $globex->run(fn () => app(PlanLimitEnforcer::class)->usage('employees'));
ok('reports current usage', $usage['used'] === $headcount, json_encode($usage));
ok('reports the limit', $usage['limit'] === $headcount);
ok('reports zero remaining', $usage['remaining'] === 0);

$branchUsage = $globex->run(fn () => app(PlanLimitEnforcer::class)->usage('branches'));
ok('NULL limit means unlimited, not zero', $branchUsage['limit'] === null && $branchUsage['remaining'] === null,
    json_encode($branchUsage));

echo PHP_EOL.'=== 2. creation is refused at the limit ==='.PHP_EOL;

$blocked = $globex->run(function () {
    try {
        User::create([
            'name' => 'Over Limit', 'email' => 'over.limit@globex.test',
            'password' => Hash::make('x'), 'branch_id' => 1, 'status' => 'permanent',
        ]);

        return 'CREATED';
    } catch (PlanLimitExceededException $e) {
        return $e->getMessage();
    }
});
ok('over-limit employee is refused', $blocked !== 'CREATED', $blocked);
ok('refusal names the plan and numbers', str_contains($blocked, 'Starter') && str_contains($blocked, (string) $headcount),
    $blocked);

$after = $globex->run(fn () => DB::table('users')->whereNull('deleted_at')->count());
ok('no row was written', $after === $headcount, "before={$headcount} after={$after}");

echo PHP_EOL.'=== 3. an unlimited resource still works ==='.PHP_EOL;

$branchOk = $globex->run(function () {
    try {
        $b = Branch::create(['name' => 'Second Branch '.uniqid(), 'status' => 'active']);

        return $b->exists ? 'CREATED' : 'FAILED';
    } catch (\Throwable $e) {
        return get_class($e).': '.$e->getMessage();
    }
});
ok('branch with NULL limit is allowed', $branchOk === 'CREATED', $branchOk);

echo PHP_EOL.'=== 4. raising the plan immediately unblocks ==='.PHP_EOL;

$tightPlan->forceFill(['max_employees' => $headcount + 5])->save();

$nowAllowed = $globex->run(function () {
    try {
        $u = User::create([
            'name' => 'Within Limit', 'email' => 'within.limit@globex.test',
            'password' => Hash::make('x'), 'branch_id' => 1, 'status' => 'permanent',
        ]);

        return $u->exists ? 'CREATED' : 'FAILED';
    } catch (\Throwable $e) {
        return get_class($e).': '.$e->getMessage();
    }
});
ok('creation allowed after upgrade', $nowAllowed === 'CREATED', $nowAllowed);

echo PHP_EOL.'=== 5. feature flags are enforced too ==='.PHP_EOL;

$featureResult = $globex->run(function () {
    $enforcer = app(PlanLimitEnforcer::class);
    $out = [];
    try {
        $enforcer->assertFeatureEnabled('payroll');
        $out['payroll'] = 'allowed';
    } catch (PlanLimitExceededException $e) {
        $out['payroll'] = 'blocked';
    }
    try {
        $enforcer->assertFeatureEnabled('selfie_attendance');
        $out['selfie'] = 'allowed';
    } catch (PlanLimitExceededException $e) {
        $out['selfie'] = 'blocked';
    }

    return $out;
});
ok('included feature allowed', $featureResult['payroll'] === 'allowed', json_encode($featureResult));
ok('excluded feature blocked', $featureResult['selfie'] === 'blocked');

echo PHP_EOL.'=== 6. limits are per tenant, never shared ==='.PHP_EOL;

// acme has its own (generous) plan from the subscription suite; globex being
// at its cap must not restrict acme.
$acme = Tenant::find('acme');
$acmeCreate = $acme->run(function () {
    try {
        $u = User::create([
            'name' => 'Acme Hire', 'email' => 'acme.hire.'.uniqid().'@acme.test',
            'password' => Hash::make('x'), 'branch_id' => 1, 'status' => 'permanent',
        ]);

        return $u->exists ? 'CREATED' : 'FAILED';
    } catch (\Throwable $e) {
        return get_class($e);
    }
});
ok('acme unaffected by globex hitting its cap', $acmeCreate === 'CREATED', $acmeCreate);

echo PHP_EOL.'=== 7. a suspended tenant cannot create at all ==='.PHP_EOL;

$sub = Subscription::where('tenant_id', 'globex')->latest('id')->first();
$manager->suspend($sub, 'limit-test');

$writeStatus = (function () {
    // A route that actually exists: an unmatched URI 404s during routing,
    // before any route-group middleware runs, so it would prove nothing.
    $r = Illuminate\Http\Request::create('http://globex.'.config('tenancy_domains.root').'/login', 'POST');
    $r->headers->set('Accept', 'application/json');

    return app()->handle($r)->getStatusCode();
})();
ok('suspended tenant write blocked over HTTP', $writeStatus === 402, 'status='.$writeStatus);

$manager->reactivate($sub);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL PLAN LIMIT CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} PLAN LIMIT CHECK(S) FAILED".PHP_EOL;
