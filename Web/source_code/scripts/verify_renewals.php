<?php

// Renewals: does the card on file get charged when a period ends, and does a
// failure land the workspace in grace rather than straight into a lockout?
//
// Stripe is never called here. What is asserted is the SELECTION logic (who is
// due, who is skipped and why) and the consequences of each outcome, because
// those are the parts that decide whether a paying customer keeps working.

use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$manager = app(SubscriptionManager::class);

/** Run an artisan command and capture its own output buffer. */
$run = function (string $command, array $args = []) {
    $output = new BufferedOutput;
    $code = Artisan::call($command, $args, $output);

    return [$code, $output->fetch()];
};

/*
 * Configure Stripe for this script rather than inheriting whatever the previous
 * verifier left behind - verify_stripe.php deliberately ends with the gateway
 * switched OFF, and a test that depends on another test's leftover state fails
 * for reasons that have nothing to do with what it is checking.
 */
App\Models\Central\PaymentGatewaySetting::updateOrCreate(
    ['gateway' => 'stripe'],
    [
        'is_enabled' => true,
        'mode' => 'test',
        'credentials' => ['test' => [
            'publishable_key' => 'pk_test_renewals',
            'secret_key' => 'sk_test_renewals',
            'webhook_secret' => 'whsec_renewals',
        ]],
    ]
);
app()->forgetInstance(App\Contracts\PaymentGateway::class);

$plan = Plan::where('is_active', true)->first();
$tenant = Tenant::first();

echo PHP_EOL.'=== 1. the renewal job is actually scheduled ==='.PHP_EOL;

/*
 * The gap this catches: sweepExpired() existed, was covered by the suite, and
 * was called by NOTHING in production. A failed payment opened a grace period
 * that never resolved, so a workspace could keep using the product for ever
 * without paying.
 */
$scheduled = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())
    ->map(fn ($e) => $e->command ?? '')
    ->implode(' | ');

ok('billing:charge-due is scheduled', str_contains($scheduled, 'billing:charge-due'));
ok('billing:sweep is scheduled', str_contains($scheduled, 'billing:sweep'));
ok('charging runs before sweeping',
    strpos($scheduled, 'billing:charge-due') < strpos($scheduled, 'billing:sweep'),
    'so a card that succeeds today is not swept an hour later');

echo PHP_EOL.'=== 2. who is due, and who is deliberately skipped ==='.PHP_EOL;

if (! $plan || ! $tenant) {
    ok('no plan/tenant fixture (skipped)', true);
} else {
    // A subscription whose period ended, with a card on file.
    $due = Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_start' => now()->subMonth(),
        'current_period_end' => now()->subDay(),
        'stripe_customer_id' => 'cus_renew_test',
        'stripe_payment_method_id' => 'pm_renew_test',
    ]);

    [, $out] = $run('billing:charge-due', ['--dry-run' => true, '--tenant' => $tenant->id]);
    ok('a lapsed subscription with a card is picked up', str_contains($out, 'would charge'), trim($out));

    // No card: cannot be renewed automatically, and must NOT be silently
    // suspended for it either.
    $due->forceFill(['stripe_customer_id' => null, 'stripe_payment_method_id' => null])->save();
    [, $out] = $run('billing:charge-due', ['--dry-run' => true, '--tenant' => $tenant->id]);
    ok('no saved card -> skipped, not charged', str_contains($out, 'no saved card'));
    ok('and it is not suspended for it',
        Subscription::find($due->id)?->status === Subscription::STATUS_ACTIVE);

    // Cancelled at period end: keeps access to the end of the paid period and
    // is simply not renewed.
    $due->forceFill([
        'stripe_customer_id' => 'cus_renew_test',
        'stripe_payment_method_id' => 'pm_renew_test',
        'cancel_at_period_end' => now(),
    ])->save();
    [, $out] = $run('billing:charge-due', ['--dry-run' => true, '--tenant' => $tenant->id]);
    ok('a cancelled subscription is not renewed', str_contains($out, 'cancelled at period end'));

    // Still inside the paid period: nothing to do.
    $due->forceFill([
        'cancel_at_period_end' => null,
        'current_period_end' => now()->addWeek(),
    ])->save();
    [, $out] = $run('billing:charge-due', ['--dry-run' => true, '--tenant' => $tenant->id]);
    ok('a subscription still in its period is left alone', ! str_contains($out, 'would charge'));

    $due->delete();
}

echo PHP_EOL.'=== 3. a failed renewal opens grace, it does NOT lock anyone out ==='.PHP_EOL;

if ($plan && $tenant) {
    $sub = Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_start' => now()->subMonth(),
        'current_period_end' => now()->subDay(),
    ]);

    $manager->recordPaymentFailed($sub, [
        'gateway' => 'stripe',
        'amount' => $plan->price,
        'currency' => $plan->currency,
    ]);

    $sub->refresh();
    ok('the subscription moves to past_due', $sub->status === Subscription::STATUS_PAST_DUE, $sub->status);
    ok('a grace period is opened', $sub->grace_ends_at !== null, (string) $sub->grace_ends_at);
    ok('grace is in the FUTURE', $sub->grace_ends_at?->isFuture() === true);
    ok('the workspace is STILL usable during grace', $sub->isUsable() === true);

    // Only once grace has lapsed does the sweep withdraw access.
    $sub->forceFill(['grace_ends_at' => now()->subMinute()])->save();
    [, $sweepOut] = $run('billing:sweep');

    $sub->refresh();
    ok('the sweep suspends it after grace expires',
        $sub->status === Subscription::STATUS_SUSPENDED, $sub->status);
    ok('and names the workspace it suspended', str_contains($sweepOut, $tenant->id));

    /*
     * Suspension withdraws ACCESS, never data. Asserted because it is the
     * single promise the whole billing design rests on.
     */
    $rows = $sub->tenant?->run(fn () => \Illuminate\Support\Facades\DB::table('users')->count());
    ok('the workspace still has its data', $rows === null || $rows > 0, 'users='.var_export($rows, true));

    // And paying puts it back.
    $manager->recordPaymentSucceeded($sub->fresh());
    ok('paying reactivates it', Subscription::find($sub->id)?->status === Subscription::STATUS_ACTIVE);

    $sub->delete();
}

echo PHP_EOL.'=== 3b. a plan\'s trial length is actually honoured ==='.PHP_EOL;

/*
 * The fallback was `$plan->trial_days ?: 14`, and PHP evaluates `0 ?: 14` to
 * 14 - so a plan deliberately set to zero trial days silently handed out a
 * fortnight of free access, and no amount of editing the plan in the console
 * could turn the trial off. Asserted per value because the bug was invisible
 * at 14 and only showed at 0.
 */
$trialTenant = Tenant::where('id', '!=', $tenant?->id)->first() ?? $tenant;

if ($trialTenant && $plan) {
    foreach ([0, 3, 14] as $days) {
        /*
         * Invoices first. `invoices.subscription_id` is a foreign key WITHOUT
         * cascade - deliberately, because billing history must survive - so
         * deleting the subscription straight off raises a constraint violation
         * and aborts this whole file.
         *
         * That was happening on every run: the exception is rendered by tinker
         * rather than thrown as a PHP fatal, so the suite's old "count PASS and
         * FAIL lines" verdict never noticed a file dying two thirds of the way
         * through and still reported a clean run.
         */
        $doomed = Subscription::where('tenant_id', $trialTenant->id)->pluck('id');

        if ($doomed->isNotEmpty()) {
            App\Models\Central\Payment::whereIn('invoice_id',
                App\Models\Central\Invoice::whereIn('subscription_id', $doomed)->pluck('id')
            )->delete();

            App\Models\Central\Invoice::whereIn('subscription_id', $doomed)->delete();
        }

        Subscription::where('tenant_id', $trialTenant->id)->delete();

        $probePlan = Plan::create([
            'name' => "Trial {$days}", 'slug' => 'trial-probe-'.$days.'-'.uniqid(),
            'price' => 10, 'currency' => 'SAR', 'interval' => 'monthly',
            'trial_days' => $days, 'is_active' => true, 'is_public' => false, 'sort_order' => 90,
        ]);

        $sub = $manager->startTrial($trialTenant, $probePlan);
        $actual = (int) round(now()->diffInDays($sub->trial_ends_at, false));

        ok("trial_days={$days} gives a {$days}-day trial", $actual === $days,
            "got {$actual} day(s)");

        $sub->delete();
        $probePlan->delete();
    }

    Subscription::where('tenant_id', $trialTenant->id)->delete();
}

echo PHP_EOL.'=== 4. a dry run changes nothing ==='.PHP_EOL;

$before = Subscription::select('id', 'status')->get()->pluck('status', 'id')->toJson();
$run('billing:charge-due', ['--dry-run' => true]);
$run('billing:sweep', ['--dry-run' => true]);
$after = Subscription::select('id', 'status')->get()->pluck('status', 'id')->toJson();

ok('no subscription changed state', $before === $after);

echo PHP_EOL.'=== 5. an unauthenticated card is distinguishable from a decline ==='.PHP_EOL;

/*
 * A bank demanding 3-D Secure is not a declined card: retrying off-session will
 * fail forever, so it needs a human. It is recorded under its own audit action
 * so it can be found, rather than buried among ordinary failures.
 */
$source = file_get_contents(base_path('app/Console/Commands/BillingChargeDue.php'));

ok('authentication_required is handled specifically',
    str_contains($source, "'authentication_required'"));
ok('it gets its own audit action',
    str_contains($source, 'subscription.renewal_needs_authentication'));
ok('a failed renewal never suspends directly',
    ! str_contains($source, '->suspend('));

echo PHP_EOL.'=== 6. the charge is idempotent by construction ==='.PHP_EOL;

$gatewaySource = file_get_contents(base_path('app/Services/Billing/Gateways/StripeGateway.php'));

ok('the off-session charge carries an idempotency key',
    str_contains($gatewaySource, "'idempotency_key' => 'charge_invoice_'"));
ok('the checkout session carries one too',
    str_contains($gatewaySource, "'idempotency_key' => 'checkout_invoice_'"));
ok('the renewal locks the subscription row',
    str_contains($source, 'lockForUpdate'));
ok('and only raises an invoice when none is open',
    str_contains($source, "where('status', 'open')"));

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL RENEWAL CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} RENEWAL CHECK(S) FAILED".PHP_EOL;
