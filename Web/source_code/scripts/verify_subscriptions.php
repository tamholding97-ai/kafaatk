<?php

// Subscriptions: the state machine, webhook idempotency, and the guarantee
// that suspension withdraws ACCESS without destroying DATA.

use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\Central\WebhookEvent;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$manager = app(SubscriptionManager::class);
$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

$plan = Plan::create([
    'name' => 'Growth', 'slug' => 'growth-'.uniqid(),
    'price' => 499.00, 'currency' => 'SAR', 'interval' => 'monthly', 'trial_days' => 14,
    'max_employees' => 50, 'max_branches' => 3,
    'features' => ['payroll' => true, 'selfie_attendance' => false],
]);

echo PHP_EOL.'=== 1. plan limits and feature flags ==='.PHP_EOL;
ok('employee limit readable', $plan->limitFor('employees') === 50, (string) $plan->limitFor('employees'));
ok('enabled feature is allowed', $plan->allowsFeature('payroll'));
ok('disabled feature is denied', ! $plan->allowsFeature('selfie_attendance'));
ok('unknown feature denied by default', ! $plan->allowsFeature('does_not_exist'));

echo PHP_EOL.'=== 2. trial -> active -> past_due -> suspended -> active ==='.PHP_EOL;

$sub = $manager->startTrial($acme, $plan);
ok('starts on trial', $sub->status === Subscription::STATUS_TRIALING, $sub->status);
ok('trial is usable', $sub->isUsable() && $sub->canWrite());

$invoice = $manager->issueInvoice($sub);
ok('invoice issued', $invoice->status === 'open' && (float) $invoice->total === 499.00, $invoice->number);
ok('invoice snapshots the price', ($invoice->line_items[0]['amount'] ?? null) == 499.00);

$manager->recordPaymentSucceeded($sub, $invoice, ['gateway' => 'stripe', 'gateway_payment_id' => 'pay_1']);
$sub->refresh();
$invoice->refresh();
ok('payment activates subscription', $sub->status === Subscription::STATUS_ACTIVE, $sub->status);
ok('invoice marked paid', $invoice->isPaid() && $invoice->paid_at !== null);
ok('payment recorded', Payment::where('invoice_id', $invoice->id)->where('status', 'succeeded')->exists());

$manager->recordPaymentFailed($sub, ['gateway' => 'stripe', 'invoice_id' => $invoice->id]);
$sub->refresh();
ok('failure moves to past_due', $sub->status === Subscription::STATUS_PAST_DUE, $sub->status);
ok('grace period opened', $sub->grace_ends_at?->isFuture() === true, (string) $sub->grace_ends_at);
ok('past_due is STILL usable during grace', $sub->isUsable() && $sub->canWrite());

// Force the grace period to have elapsed, then sweep.
$sub->forceFill(['grace_ends_at' => now()->subDay()])->save();
$swept = $manager->sweepExpired();
$sub->refresh();
ok('sweep suspends after grace expires', $sub->status === Subscription::STATUS_SUSPENDED, $sub->status);
ok('sweep reports the tenant', in_array('acme', $swept, true), implode(',', $swept));
ok('suspended cannot write', ! $sub->canWrite());
ok('tenant record synced to suspended', Tenant::find('acme')->status === Tenant::STATUS_SUSPENDED);

echo PHP_EOL.'=== 3. suspension withdraws ACCESS, never DATA ==='.PHP_EOL;

$acmeData = $acme->run(fn () => [
    'users' => DB::table('users')->count(),
    'attendances' => DB::table('attendances')->count(),
]);
ok('suspended tenant keeps its users', $acmeData['users'] >= 1, json_encode($acmeData));
ok('suspended tenant keeps its attendance', $acmeData['attendances'] >= 1);
ok('invoices retained', Invoice::where('tenant_id', 'acme')->exists());
ok('database still present', app(\App\Services\Tenancy\TenantArchiver::class)->assertRestorable('acme'));

echo PHP_EOL.'=== 4. a suspended tenant cannot bypass via direct request ==='.PHP_EOL;

$hit = function (string $method, string $uri) {
    $r = Request::create('http://acme.'.config('tenancy_domains.root').$uri, $method);
    $r->headers->set('Accept', 'application/json');

    return app()->handle($r)->getStatusCode();
};

/*
 * Enforcement is now TOTAL by default, not writes-only.
 *
 * This assertion previously required reads to keep working - the original
 * policy, which preserved read/export so a lapsed customer could still produce
 * records they may be legally obliged to retain. That policy was deliberately
 * reversed: a suspended workspace stops entirely, for everyone, on web and app.
 * Reads-only survives as an operator-selectable mode; see verify_lockout.php,
 * which exercises all three settings.
 */
$writeStatus = $hit('POST', '/login');
ok('write request blocked with 402', $writeStatus === 402, 'status='.$writeStatus);

$readStatus = $hit('GET', '/login');
ok('read request ALSO blocked under full lockout', $readStatus === 402, 'status='.$readStatus);

echo PHP_EOL.'=== 5. paying restores everything ==='.PHP_EOL;

$manager->recordPaymentSucceeded($sub, null, ['gateway' => 'stripe']);
$sub->refresh();
ok('payment reactivates from suspended', $sub->status === Subscription::STATUS_ACTIVE, $sub->status);
ok('tenant usable again', Tenant::find('acme')->isUsable());
ok('writes allowed again', $hit('POST', '/login') !== 402);

echo PHP_EOL.'=== 6. webhooks are IDEMPOTENT ==='.PHP_EOL;

// The failure mode: a redelivered webhook charging twice or extending twice.
$first = WebhookEvent::claim('stripe', 'evt_duplicate_1', 'payment.succeeded', ['x' => 1]);
$second = WebhookEvent::claim('stripe', 'evt_duplicate_1', 'payment.succeeded', ['x' => 1]);
$third = WebhookEvent::claim('stripe', 'evt_duplicate_1', 'payment.succeeded', ['x' => 1]);

ok('first delivery is claimed', $first instanceof WebhookEvent);
ok('redelivery returns null', $second === null, var_export($second, true));
ok('third delivery also null', $third === null);
ok('only ONE row stored', WebhookEvent::where('event_id', 'evt_duplicate_1')->count() === 1);

$other = WebhookEvent::claim('stripe', 'evt_distinct_2', 'payment.succeeded', []);
ok('a genuinely new event is claimed', $other instanceof WebhookEvent);

$first->markProcessed('acme');
ok('processed state recorded', $first->fresh()->status === 'processed');

echo PHP_EOL.'=== 7. billing state is per tenant ==='.PHP_EOL;

$globexSub = $manager->activeFor($globex);
ok('globex has no subscription of its own', $globexSub === null, $globexSub?->status ?? 'none');
ok('globex unaffected by acme billing', Tenant::find('globex')->isUsable());
ok('acme invoices not visible to globex',
    Invoice::where('tenant_id', 'globex')->count() === 0, 'count='.Invoice::where('tenant_id', 'globex')->count());

echo PHP_EOL.'=== 8. every transition is audited ==='.PHP_EOL;

$actions = AuditLog::where('tenant_id', 'acme')->pluck('action')->unique()->values()->all();
foreach (['subscription.trial_started', 'subscription.payment_succeeded', 'subscription.payment_failed', 'subscription.suspended'] as $expected) {
    ok("audited: {$expected}", in_array($expected, $actions, true));
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL SUBSCRIPTION CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} SUBSCRIPTION CHECK(S) FAILED".PHP_EOL;
