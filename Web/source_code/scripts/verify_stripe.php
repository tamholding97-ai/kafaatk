<?php

// The Stripe gateway: does it reject what it must, apply what it should, and
// never do either twice?
//
// No network call is made. Webhook payloads are signed here with the same HMAC
// scheme Stripe uses, so the real verification path is exercised end to end
// without depending on Stripe being reachable or on live keys existing.

use App\Contracts\PaymentGateway;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\Subscription;
use App\Models\Central\WebhookEvent;
use App\Services\Billing\Gateways\StripeGateway;
use Illuminate\Http\Request;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');
$SIGNING = 'whsec_verify_signing_secret_0123456789';

// Stripe must be the active gateway for the webhook route to resolve to it.
config(['billing.gateway' => 'stripe']);
app()->forgetInstance(PaymentGateway::class);

PaymentGatewaySetting::updateOrCreate(
    ['gateway' => 'stripe'],
    [
        'is_enabled' => true,
        'mode' => 'test',
        'credentials' => ['test' => [
            'publishable_key' => 'pk_test_verify',
            'secret_key' => 'sk_test_verify',
            'webhook_secret' => $SIGNING,
        ]],
    ]
);

$gateway = app(PaymentGateway::class);
ok('the active gateway is Stripe', $gateway instanceof StripeGateway, get_class($gateway));
ok('it reports itself configured', $gateway->isConfigured());

echo PHP_EOL.'=== 1. amounts convert to the smallest unit ==='.PHP_EOL;

/*
 * A silent factor-of-100 error here is a 100x overcharge, so each case is
 * asserted rather than trusted. 19.99 is included because the naive
 * (int) (19.99 * 100) is 1998 on many platforms, undercharging every invoice.
 */
ok('799.00 SAR -> 79900', StripeGateway::toMinorUnit(799.00, 'SAR') === 79900);
ok('19.99 USD -> 1999 (not 1998)', StripeGateway::toMinorUnit(19.99, 'USD') === 1999,
    (string) StripeGateway::toMinorUnit(19.99, 'USD'));
ok('0.01 SAR -> 1', StripeGateway::toMinorUnit(0.01, 'SAR') === 1);
ok('a decimal string converts too', StripeGateway::toMinorUnit('49.50', 'SAR') === 4950);

// Zero-decimal currencies must NOT be multiplied - 1000 JPY is 1000, not 100000.
ok('1000 JPY stays 1000', StripeGateway::toMinorUnit(1000, 'JPY') === 1000,
    (string) StripeGateway::toMinorUnit(1000, 'JPY'));
ok('the round trip is lossless', StripeGateway::fromMinorUnit(79900, 'SAR') === 799.00);

echo PHP_EOL.'=== 2. an unsigned or wrongly signed webhook is rejected ==='.PHP_EOL;

/** Sign a payload exactly as Stripe does: t=<ts>,v1=<hmac(ts.payload)>. */
$sign = function (string $payload, string $secret, ?int $timestamp = null): string {
    $timestamp ??= time();

    return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
};

$post = function (string $payload, ?string $signature) use ($root) {
    $r = Request::create('http://'.$root.'/webhooks/stripe', 'POST', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
    ], $payload);

    if ($signature !== null) {
        $r->headers->set('Stripe-Signature', $signature);
    }

    return app()->handle($r);
};

$tenant = \App\Models\Central\Tenant::first();
$subscription = Subscription::where('tenant_id', $tenant?->id)->first();

$event = function (string $type, array $object, string $id) {
    return json_encode(['id' => $id, 'type' => $type, 'data' => ['object' => $object]]);
};

$unsignedPayload = $event('payment_intent.succeeded', ['id' => 'pi_unsigned'], 'evt_unsigned');

ok('no signature header -> 401', $post($unsignedPayload, null)->getStatusCode() === 401);
ok('a garbage signature -> 401', $post($unsignedPayload, 't=1,v1=deadbeef')->getStatusCode() === 401);
ok('signed with the WRONG secret -> 401',
    $post($unsignedPayload, $sign($unsignedPayload, 'whsec_not_the_real_one'))->getStatusCode() === 401);

/*
 * A captured payload replayed hours later must fail. Stripe's tolerance is on
 * the signed timestamp, which is why the timestamp is inside the HMAC.
 */
ok('a correctly signed but STALE delivery -> 401',
    $post($unsignedPayload, $sign($unsignedPayload, $SIGNING, time() - 86400))->getStatusCode() === 401);

ok('none of that touched the subscription',
    Subscription::find($subscription?->id)?->status === $subscription?->status);

echo PHP_EOL.'=== 3. a valid delivery is applied exactly once ==='.PHP_EOL;

if (! $subscription) {
    ok('no subscription fixture available (skipped)', true);
} else {
    // A fresh open invoice to settle.
    $invoice = Invoice::create([
        'tenant_id' => $subscription->tenant_id,
        'subscription_id' => $subscription->id,
        'number' => 'INV-STRIPE-'.uniqid(),
        'status' => 'open',
        'subtotal' => 799, 'tax' => 0, 'total' => 799, 'amount_paid' => 0,
        'currency' => 'SAR',
        'period_start' => now(), 'period_end' => now()->addMonth(),
        'due_at' => now()->addDays(7),
    ]);

    $eventId = 'evt_verify_'.uniqid();
    $intentId = 'pi_verify_'.uniqid();

    $payload = $event('checkout.session.completed', [
        'id' => 'cs_verify',
        'client_reference_id' => $subscription->tenant_id,
        'payment_intent' => $intentId,
        'customer' => 'cus_verify_123',
        'payment_method' => 'pm_verify_123',
        'metadata' => [
            'tenant_id' => $subscription->tenant_id,
            'invoice_id' => (string) $invoice->id,
        ],
    ], $eventId);

    $first = $post($payload, $sign($payload, $SIGNING));
    ok('a valid delivery -> 200', $first->getStatusCode() === 200, 'status='.$first->getStatusCode());

    $invoice->refresh();
    ok('the NAMED invoice is marked paid', $invoice->status === 'paid', $invoice->status);
    ok('the subscription is active',
        Subscription::find($subscription->id)?->status === Subscription::STATUS_ACTIVE);

    $payment = Payment::where('invoice_id', $invoice->id)->first();
    ok('a payment row was written', $payment !== null);
    ok('it carries the Stripe payment intent id', $payment?->gateway_payment_id === $intentId,
        (string) $payment?->gateway_payment_id);
    ok('and is attributed to stripe', $payment?->gateway === 'stripe', (string) $payment?->gateway);

    /*
     * The saved card. Without it the next period cannot be charged off-session
     * and every renewal would need the customer present.
     */
    $fresh = Subscription::find($subscription->id);
    ok('the Stripe customer was remembered', $fresh?->stripe_customer_id === 'cus_verify_123');
    ok('the payment method was remembered', $fresh?->stripe_payment_method_id === 'pm_verify_123');

    // --- redelivery -------------------------------------------------------
    $second = $post($payload, $sign($payload, $SIGNING));
    ok('a redelivery -> 200 (so Stripe stops retrying)', $second->getStatusCode() === 200);
    ok('and is reported as a duplicate',
        (bool) json_decode($second->getContent(), true)['duplicate'] ?? false);
    ok('it did NOT write a second payment',
        Payment::where('invoice_id', $invoice->id)->count() === 1,
        'payments='.Payment::where('invoice_id', $invoice->id)->count());
    ok('only one webhook_events row exists for the id',
        WebhookEvent::where('event_id', $eventId)->count() === 1);
}

echo PHP_EOL.'=== 3b. Stripe reports one payment TWICE ==='.PHP_EOL;

/*
 * Regression for a live failure. Stripe emits BOTH checkout.session.completed
 * and payment_intent.succeeded for a single payment, carrying the same payment
 * intent id. They are different events, so the webhook_events claim does not
 * collapse them - and the second one used to hit the unique index on
 * (gateway, gateway_payment_id), throw, and return 500, which makes Stripe
 * retry that delivery forever.
 */
if ($subscription && isset($invoice, $intentId)) {
    $secondEventId = 'evt_second_'.uniqid();

    // Same pi_, different event id - exactly what Stripe sends.
    $twin = $event('payment_intent.succeeded', [
        'id' => $intentId,
        'customer' => 'cus_verify_123',
        'payment_method' => 'pm_verify_123',
        'metadata' => [
            'tenant_id' => $subscription->tenant_id,
            'invoice_id' => (string) $invoice->id,
        ],
    ], $secondEventId);

    $twinResponse = $post($twin, $sign($twin, $SIGNING));

    ok('the twin event -> 200, not 500', $twinResponse->getStatusCode() === 200,
        'status='.$twinResponse->getStatusCode());
    ok('it did NOT create a second payment row',
        Payment::where('gateway_payment_id', $intentId)->count() === 1,
        'rows='.Payment::where('gateway_payment_id', $intentId)->count());
    ok('and the delivery is not recorded as failed',
        WebhookEvent::where('event_id', $secondEventId)->value('status') !== 'failed',
        (string) WebhookEvent::where('event_id', $secondEventId)->value('status'));
}

echo PHP_EOL.'=== 3c. a saved card needs BOTH ids to be chargeable ==='.PHP_EOL;

/*
 * `setup_future_usage` alone saves a PaymentMethod attached to no Customer,
 * which cannot be charged off-session. The live test caught exactly that: a
 * payment method was stored, a customer was not, and every renewal would have
 * failed a month later. The session now sets customer_creation => always.
 */
ok('the checkout session asks Stripe to create a Customer',
    str_contains(file_get_contents(base_path('app/Services/Billing/Gateways/StripeGateway.php')),
        "'customer_creation' => 'always'"));

if ($subscription) {
    $fresh = Subscription::find($subscription->id);
    ok('both ids are stored after a payment',
        filled($fresh?->stripe_customer_id) && filled($fresh?->stripe_payment_method_id),
        'customer='.($fresh?->stripe_customer_id ?: 'MISSING')
            .' pm='.($fresh?->stripe_payment_method_id ?: 'MISSING'));
}

echo PHP_EOL.'=== 4. the invoice comes from metadata, not a guess ==='.PHP_EOL;

/*
 * The handler used to read invoice_id off the top level and otherwise take the
 * newest open invoice. Stripe never sends it at the top level, so every live
 * delivery would have taken the guess - and the guess marks the WRONG invoice
 * paid whenever more than one is open.
 */
$probe = Request::create('http://'.$root.'/webhooks/stripe', 'POST', [], [], [], [], json_encode([
    'id' => 'evt_x', 'type' => 'payment_intent.succeeded',
    'data' => ['object' => ['id' => 'pi_x', 'metadata' => ['invoice_id' => '4242', 'tenant_id' => 'acme']]],
]));
$probe->headers->set('CONTENT_TYPE', 'application/json');

ok('invoiceIdFor reads metadata', $gateway->invoiceIdFor($probe) === '4242',
    (string) $gateway->invoiceIdFor($probe));
ok('tenantIdFor reads metadata', $gateway->tenantIdFor($probe) === 'acme');
ok('paymentIdFor reads the intent id', $gateway->paymentIdFor($probe) === 'pi_x');

echo PHP_EOL.'=== 5. unknown events are acknowledged, not retried forever ==='.PHP_EOL;

$unknown = $event('customer.updated', ['id' => 'cus_1'], 'evt_unknown_'.uniqid());
$resp = $post($unknown, $sign($unknown, $SIGNING));
ok('an unhandled event type -> 200', $resp->getStatusCode() === 200, 'status='.$resp->getStatusCode());
/**
 * A bare request carrying just an event type, for mapping checks.
 *
 * CONTENT_TYPE matters: without it Laravel does not parse the JSON body, so
 * input('type') is null and EVERY type maps to unknown - which would make these
 * assertions pass for entirely the wrong reason.
 */
$typed = function (string $type) use ($root) {
    return Request::create('http://'.$root.'/webhooks/stripe', 'POST', [], [], [],
        ['CONTENT_TYPE' => 'application/json'],
        json_encode(['id' => 'evt_map', 'type' => $type, 'data' => ['object' => []]]));
};

ok('customer.updated maps to unknown',
    $gateway->webhookEventType($typed('customer.updated')) === PaymentGateway::EVENT_UNKNOWN);
ok('checkout.session.completed maps to succeeded',
    $gateway->webhookEventType($typed('checkout.session.completed')) === PaymentGateway::EVENT_PAYMENT_SUCCEEDED);
ok('payment_intent.payment_failed maps to failed',
    $gateway->webhookEventType($typed('payment_intent.payment_failed')) === PaymentGateway::EVENT_PAYMENT_FAILED);
ok('charge.failed maps to failed',
    $gateway->webhookEventType($typed('charge.failed')) === PaymentGateway::EVENT_PAYMENT_FAILED);

echo PHP_EOL.'=== 6. a half-configured gateway refuses to take money ==='.PHP_EOL;

$setting = PaymentGatewaySetting::where('gateway', 'stripe')->first();

// No signing secret: a customer would be charged and the subscription would
// never activate, which is the worst possible half-working state.
$setting->credentials = ['test' => ['secret_key' => 'sk_test_verify', 'webhook_secret' => null]];
$setting->save();
app()->forgetInstance(PaymentGateway::class);

ok('no signing secret -> not configured',
    app(PaymentGateway::class)->isConfigured() === false);

$setting->is_enabled = false;
$setting->credentials = ['test' => [
    'secret_key' => 'sk_test_verify', 'webhook_secret' => $SIGNING,
]];
$setting->save();
app()->forgetInstance(PaymentGateway::class);

ok('switched off -> not configured', app(PaymentGateway::class)->isConfigured() === false);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL STRIPE CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} STRIPE CHECK(S) FAILED".PHP_EOL;
