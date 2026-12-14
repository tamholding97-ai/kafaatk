<?php

// The webhook endpoint as an HTTP surface, the checkout page, and the operator
// panel UI.
//
// verify_stripe.php exercises the gateway class directly. This file covers what
// that one cannot: that the same behaviour holds through a real request to the
// real route, and that the lifecycle EFFECTS - activation, no double extension,
// grace on failure - land as expected when driven that way.

use App\Contracts\PaymentGateway;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use App\Models\Central\WebhookEvent;
use App\Services\Billing\SubscriptionManager;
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
$manager = app(SubscriptionManager::class);

/*
 * Stripe, configured with a signing secret known to this script so deliveries
 * can be signed the way Stripe signs them. No network call is made and no live
 * key is needed - the point is to drive the real verification path.
 */
$SIGNING = 'whsec_gateway_ui_signing_secret_0123';

config(['billing.gateway' => 'stripe']);
app()->forgetInstance(PaymentGateway::class);

PaymentGatewaySetting::updateOrCreate(
    ['gateway' => 'stripe'],
    [
        'is_enabled' => true,
        'mode' => 'test',
        'credentials' => ['test' => [
            'publishable_key' => 'pk_test_gwui',
            'secret_key' => 'sk_test_gwui',
            'webhook_secret' => $SIGNING,
        ]],
    ]
);

/** Sign a raw body exactly as Stripe does: t=<ts>,v1=<hmac(ts.body)>. */
$sign = function (string $body, ?string $secret = null) use ($SIGNING): string {
    $ts = time();

    return 't='.$ts.',v1='.hash_hmac('sha256', $ts.'.'.$body, $secret ?? $SIGNING);
};

/**
 * POST a Stripe event to the real webhook route.
 *
 * The body is passed as raw content, not form fields: signature verification
 * hashes the exact bytes, so anything that re-encodes them would pass here and
 * fail against Stripe.
 */
$hook = function (array $event, ?string $signature = null) use ($root, $sign) {
    $body = json_encode($event);
    $r = Request::create("http://{$root}/webhooks/stripe", 'POST', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $body);

    if ($signature !== false) {
        $r->headers->set('Stripe-Signature', $signature ?? $sign($body));
    }

    $res = app()->handle($r);

    return [$res->getStatusCode(), json_decode($res->getContent(), true)];
};

/** A Stripe event envelope carrying our tenant/invoice metadata. */
$stripeEvent = function (string $type, string $id, string $tenantId, ?int $invoiceId, string $paymentIntent) {
    return [
        'id' => $id,
        'type' => $type,
        'data' => ['object' => [
            'id' => $paymentIntent,
            'object' => 'payment_intent',
            'metadata' => array_filter([
                'tenant_id' => $tenantId,
                'invoice_id' => $invoiceId ? (string) $invoiceId : null,
            ]),
        ]],
    ];
};

$admin = SuperAdmin::firstOrCreate(
    ['email' => 'ops2@'.$root],
    ['name' => 'Ops', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

$call = function (string $method, string $uri, array $data = [], array $headers = [], ?SuperAdmin $as = null) use ($root) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $as ? Auth::guard('super_admin')->setUser($as) : Auth::guard('super_admin')->logout();

    $r = Request::create("http://{$root}{$uri}", $method, $data);
    $r->headers->set('Accept', 'application/json');
    foreach ($headers as $k => $v) {
        $r->headers->set($k, $v);
    }
    $res = app()->handle($r);

    return [$res->getStatusCode(), json_decode($res->getContent(), true), $res->getContent()];
};

// A tenant with a live subscription to drive.
$acme = Tenant::find('acme');

// Retire any existing subscription rather than deleting it: invoices hold a
// foreign key to subscriptions precisely so billing history survives, so a
// delete is correctly refused. Marking it cancelled makes activeFor() return
// null and lets a fresh trial start.
Subscription::where('tenant_id', 'acme')
    ->update(['status' => Subscription::STATUS_CANCELLED]);
$plan = Plan::firstOrCreate(
    ['slug' => 'gateway-test'],
    ['name' => 'Gateway Test', 'price' => 250, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 7, 'max_employees' => null, 'max_branches' => null, 'features' => []]
);
$sub = $manager->startTrial($acme, $plan);
$invoice = $manager->issueInvoice($sub);

echo PHP_EOL.'=== 1. the webhook REJECTS anything unverified ==='.PHP_EOL;

$reject = $stripeEvent('payment_intent.succeeded', 'evt_reject_1', 'acme', $invoice->id, 'pi_reject_1');

[$noSig] = $hook($reject, false);
ok('unsigned delivery rejected', $noSig === 401, 'status='.$noSig);

[$badSig] = $hook($reject, 't=1,v1=deadbeef');
ok('wrong signature rejected', $badSig === 401, 'status='.$badSig);

[$wrongSecret] = $hook($reject, $sign(json_encode($reject), 'whsec_not_ours'));
ok('signed with the wrong secret rejected', $wrongSecret === 401, 'status='.$wrongSecret);

$sub->refresh();
ok('no subscription change from rejected calls', $sub->status === Subscription::STATUS_TRIALING, $sub->status);

/*
 * A delivery with no event id cannot be de-duplicated, so it must not be
 * applied at all: accepting it would mean a Stripe retry credits the customer
 * twice with nothing to detect it.
 */
$noIdEvent = $stripeEvent('payment_intent.succeeded', '', 'acme', $invoice->id, 'pi_noid');
unset($noIdEvent['id']);
[$noId] = $hook($noIdEvent);
ok('missing event id rejected', $noId === 422, 'status='.$noId);

echo PHP_EOL.'=== 2. a signed payment activates the subscription ==='.PHP_EOL;

$eventId = 'evt_gwui_'.uniqid();
[$paid] = $hook($stripeEvent('payment_intent.succeeded', $eventId, 'acme', $invoice->id, 'pi_gwui_'.uniqid()));

$sub->refresh();
$invoice->refresh();
ok('webhook accepted', $paid === 200, 'status='.$paid);
ok('subscription is active', $sub->status === Subscription::STATUS_ACTIVE, $sub->status);
ok('invoice marked paid', $invoice->isPaid());

echo PHP_EOL.'=== 3. a redelivery does NOT apply twice ==='.PHP_EOL;

$periodBefore = $sub->current_period_end;

// Same event id, same bytes - exactly what Stripe sends when it retries.
[$dup, $dupBody] = $hook($stripeEvent('payment_intent.succeeded', $eventId, 'acme', $invoice->id, 'pi_gwui_dup'));

$sub->refresh();
ok('duplicate answered 200, not an error', $dup === 200, 'status='.$dup);
ok('reported as duplicate', ($dupBody['duplicate'] ?? false) === true);
ok('period NOT extended twice', (string) $sub->current_period_end === (string) $periodBefore,
    (string) $sub->current_period_end);
ok('only one webhook row stored', WebhookEvent::where('event_id', $eventId)->count() === 1);

echo PHP_EOL.'=== 4. a failed payment opens grace, does not suspend ==='.PHP_EOL;

[$failed] = $hook($stripeEvent(
    'payment_intent.payment_failed', 'evt_gwui_fail_'.uniqid(), 'acme', $invoice->id, 'pi_gwui_fail'
));

$sub->refresh();
ok('failure accepted', $failed === 200, 'status='.$failed);
ok('moved to past_due', $sub->status === Subscription::STATUS_PAST_DUE, $sub->status);
ok('still usable during grace', $sub->isUsable());
ok('grace period opened', $sub->grace_ends_at !== null);

echo PHP_EOL.'=== 5. the checkout page offers a real card payment ==='.PHP_EOL;

[$coStatus, , $html] = $call('GET', '/checkout/acme');
ok('checkout renders', $coStatus === 200, 'status='.$coStatus);
ok('posts to the Stripe route',
    str_contains($html, '/checkout/acme/stripe'));
ok('offers to pay by card', stripos($html, 'by card') !== false);

// The simulated outcome picker is gone; its absence is the check.
ok('no simulated success option', ! str_contains($html, 'value="succeeded"'));
ok('no simulated failure option', ! str_contains($html, 'value="failed"'));
ok('page never claims no money moves',
    stripos($html, 'no money moves') === false && stripos($html, 'No card is taken') === false);

// Not the specific invoice: paying one correctly causes show() to issue a new
// OPEN invoice, so pinning the old number tests the wrong thing.
ok('shows an invoice and amount',
    str_contains($html, 'INV-') && str_contains($html, $invoice->currency), $invoice->currency);

/*
 * With no usable gateway the page must say so rather than render a dead button.
 * Restored immediately afterwards - later sections depend on it.
 */
PaymentGatewaySetting::where('gateway', 'stripe')->update(['is_enabled' => false]);
app()->forgetInstance(PaymentGateway::class);

[$offStatus, , $offHtml] = $call('GET', '/checkout/acme');
ok('an unconfigured gateway 404s the checkout', $offStatus === 404, 'status='.$offStatus);

PaymentGatewaySetting::where('gateway', 'stripe')->update(['is_enabled' => true]);
app()->forgetInstance(PaymentGateway::class);

echo PHP_EOL.'=== 6. the operator panel UI ==='.PHP_EOL;

[$anon] = $call('GET', '/admin/');
ok('panel closed to anonymous', $anon !== 200, 'status='.$anon);

[$dash, , $dashHtml] = $call('GET', '/admin/', [], [], $admin);
ok('dashboard renders for an operator', $dash === 200, 'status='.$dash);
ok('shows workspace counts', str_contains($dashHtml, 'Workspaces'));
ok('shows revenue by currency', str_contains($dashHtml, 'Grouped by currency'));
ok('surfaces failed jobs', str_contains($dashHtml, 'Failed jobs'));

[$list, , $listHtml] = $call('GET', '/admin/ui/tenants', [], [], $admin);
ok('tenant list renders', $list === 200, 'status='.$list);
ok('lists acme', str_contains($listHtml, 'acme'));

[$detail, , $detailHtml] = $call('GET', '/admin/ui/tenants/acme', [], [], $admin);
ok('tenant detail renders', $detail === 200, 'status='.$detail);
ok('offers plan change', str_contains($detailHtml, 'Change plan'));
ok('offers manual extension', str_contains($detailHtml, 'Extend'));
ok('offers impersonation', str_contains($detailHtml, 'Support access'));
ok('states suspension keeps data', str_contains($detailHtml, 'All data is retained'));

[$jobs, , $jobsHtml] = $call('GET', '/admin/ui/failed-jobs', [], [], $admin);
ok('failed jobs page renders', $jobs === 200, 'status='.$jobs);
ok('shows provisioning failures section', str_contains($jobsHtml, 'Failed queue jobs'));

echo PHP_EOL.'=== 7. the panel still renders no employee/HR data ==='.PHP_EOL;

// Names and emails appear ONLY in the impersonation picker; nothing else from
// the tenant database should reach the panel.
ok('no attendance data in the panel', ! str_contains($detailHtml, 'ACME-SECRET-DEPT'));
ok('no payroll data in the panel', ! str_contains($detailHtml, 'salary'));

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL GATEWAY + UI CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} GATEWAY/UI CHECK(S) FAILED".PHP_EOL;
