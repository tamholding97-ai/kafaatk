<?php

namespace App\Services\Billing\Gateways;

use App\Contracts\PaymentGateway;
use App\Models\Central\Invoice;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Throwable;

/**
 * Stripe, in Checkout mode.
 *
 * The customer is sent to Stripe's own hosted page, so no card detail ever
 * reaches this server. Stripe then tells us what happened by webhook, and
 * SubscriptionManager - not Stripe - decides what that means for access. This
 * class only ever translates between Stripe's vocabulary and the contract's.
 *
 * Credentials come from the central `payment_gateway_settings` row, not from
 * env, so keys can be rotated and test/live switched without a redeploy.
 *
 * Idempotency is layered deliberately, because every layer covers a different
 * failure:
 *
 *   - an `Idempotency-Key` on each outbound call, derived from the invoice, so
 *     a retried or double-clicked request reaches Stripe as the SAME operation
 *     and cannot create a second session or a second charge;
 *   - `webhook_events(gateway, event_id)` upstream in WebhookController, so a
 *     redelivered event is recognised before it is applied;
 *   - `payments(gateway, gateway_payment_id)` unique, so one Stripe charge can
 *     only ever produce one row in our ledger.
 */
class StripeGateway implements PaymentGateway
{
    public const GATEWAY = 'stripe';

    /**
     * Currencies Stripe treats as having no minor unit.
     *
     * For these, an amount is passed as-is; for everything else it is
     * multiplied by 100. Getting this wrong is not a rounding bug - it is a
     * 100x overcharge or a 100x undercharge, so the list is explicit rather
     * than inferred.
     *
     * @see https://docs.stripe.com/currencies#zero-decimal
     */
    private const ZERO_DECIMAL = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
        'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    private ?PaymentGatewaySetting $setting = null;

    public function name(): string
    {
        return self::GATEWAY;
    }

    // ------------------------------------------------------------------
    // Configuration
    // ------------------------------------------------------------------

    public function settings(): ?PaymentGatewaySetting
    {
        return $this->setting ??= PaymentGatewaySetting::where('gateway', self::GATEWAY)->first();
    }

    /**
     * Whether Stripe is switched on AND has the keys it needs.
     *
     * Callers check this before offering a payment. Refusing up front is much
     * better than letting a customer reach a checkout that cannot complete.
     */
    public function isConfigured(): bool
    {
        return (bool) $this->settings()?->isUsable();
    }

    public function publishableKey(): ?string
    {
        return $this->settings()?->publishableKey();
    }

    private function client(): StripeClient
    {
        $secret = $this->settings()?->secretKey();

        if (! filled($secret)) {
            // Loud, not silent. A missing key must never degrade into "no
            // payment was taken", which looks indistinguishable from free.
            throw new RuntimeException(
                'Stripe is not configured: no secret key is stored for the active mode.'
            );
        }

        return new StripeClient($secret);
    }

    // ------------------------------------------------------------------
    // Money
    // ------------------------------------------------------------------

    /**
     * Convert a decimal amount into Stripe's smallest currency unit.
     *
     * Rounded through an intermediate string to avoid binary floating point:
     * (int) (19.99 * 100) is 1998 on a surprising number of platforms, which
     * would undercharge every invoice by a penny.
     */
    public static function toMinorUnit(float|string $amount, string $currency): int
    {
        $amount = (float) $amount;

        if (in_array(strtoupper($currency), self::ZERO_DECIMAL, true)) {
            return (int) round($amount);
        }

        return (int) round($amount * 100);
    }

    public static function fromMinorUnit(int $amount, string $currency): float
    {
        if (in_array(strtoupper($currency), self::ZERO_DECIMAL, true)) {
            return (float) $amount;
        }

        return round($amount / 100, 2);
    }

    // ------------------------------------------------------------------
    // Taking a payment
    // ------------------------------------------------------------------

    /**
     * A hosted Checkout Session for one invoice.
     *
     * Returns the URL to send the customer to. `setup_future_usage` saves the
     * card against a Customer so later periods can be charged off-session
     * without asking again.
     */
    public function createCheckoutSession(Invoice $invoice, string $successUrl, string $cancelUrl): string
    {
        $tenantId = $invoice->tenant_id;
        $currency = strtolower($invoice->currency ?: config('billing.default_currency'));

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'client_reference_id' => $tenantId,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,

            /*
             * Force a Customer to exist.
             *
             * In `payment` mode Stripe does NOT create one unless asked, and
             * `setup_future_usage` alone then saves a PaymentMethod attached to
             * nothing. That is not reusable: charging off-session requires both
             * a customer and a payment method, so renewals would have failed for
             * every workspace that paid - discovered only a month later, when
             * the first one came up for renewal.
             */
            'customer_creation' => 'always',

            // Carried through to the payment intent so the webhook can name the
            // exact invoice rather than guessing at the newest open one.
            'metadata' => [
                'tenant_id' => $tenantId,
                'invoice_id' => (string) $invoice->id,
                'invoice_number' => (string) $invoice->number,
            ],
            'payment_intent_data' => [
                'setup_future_usage' => 'off_session',
                'metadata' => [
                    'tenant_id' => $tenantId,
                    'invoice_id' => (string) $invoice->id,
                ],
            ],

            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => self::toMinorUnit($invoice->total, $currency),
                    'product_data' => [
                        'name' => $invoice->subscription?->plan?->name
                            ? $invoice->subscription->plan->name.' plan'
                            : 'Subscription',
                        'description' => 'Invoice '.$invoice->number,
                    ],
                ],
            ]],
        ], [
            // Same invoice, same key: a double-click or a retried request
            // resolves to the one session instead of opening a second.
            'idempotency_key' => 'checkout_invoice_'.$invoice->id,
        ]);

        return $session->url;
    }

    /**
     * Charge a saved card off-session, for a renewal.
     *
     * Returns the payment intent id on success. A card that needs the customer
     * present (3-D Secure) throws, and the caller treats that as a soft failure
     * rather than retrying blindly - see BillingChargeDue.
     */
    public function charge(Invoice $invoice): ?string
    {
        $subscription = $invoice->subscription;

        if (! $subscription?->stripe_customer_id || ! $subscription?->stripe_payment_method_id) {
            throw new RuntimeException(
                "No saved card for workspace [{$invoice->tenant_id}]; it must pay through the checkout once first."
            );
        }

        $currency = strtolower($invoice->currency ?: config('billing.default_currency'));

        $intent = $this->client()->paymentIntents->create([
            'amount' => self::toMinorUnit($invoice->total, $currency),
            'currency' => $currency,
            'customer' => $subscription->stripe_customer_id,
            'payment_method' => $subscription->stripe_payment_method_id,
            'off_session' => true,
            'confirm' => true,
            'metadata' => [
                'tenant_id' => $invoice->tenant_id,
                'invoice_id' => (string) $invoice->id,
            ],
        ], [
            // Keyed on the invoice, so a scheduler that runs twice - or a
            // process that dies after Stripe charged but before we recorded it
            // - cannot charge the customer a second time.
            'idempotency_key' => 'charge_invoice_'.$invoice->id,
        ]);

        return $intent->id;
    }

    // ------------------------------------------------------------------
    // Webhooks
    // ------------------------------------------------------------------

    /**
     * Verify against the RAW body.
     *
     * Stripe signs the exact bytes it sent. Re-encoding `$request->all()` would
     * produce different bytes and fail every time, so this deliberately uses
     * getContent(). The SDK also enforces a timestamp tolerance, which is what
     * stops a captured payload being replayed later.
     */
    public function verifyWebhook(Request $request): bool
    {
        $secret = $this->settings()?->webhookSecret();

        if (! filled($secret)) {
            Log::warning('Stripe webhook rejected: no signing secret is configured.');

            return false;
        }

        try {
            Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );

            return true;
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature rejected', ['error' => $e->getMessage()]);

            return false;
        } catch (Throwable $e) {
            // A malformed body is not a valid delivery either.
            Log::warning('Stripe webhook could not be parsed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function webhookEventId(Request $request): ?string
    {
        $id = $request->input('id');

        return is_string($id) && str_starts_with($id, 'evt_') ? $id : null;
    }

    /**
     * Map Stripe's event names onto the contract's vocabulary.
     *
     * Anything unrecognised becomes EVENT_UNKNOWN, which the handler
     * acknowledges with a 200 and ignores. Answering an unknown event with an
     * error would make Stripe retry it forever.
     */
    public function webhookEventType(Request $request): string
    {
        return match ((string) $request->input('type')) {
            'checkout.session.completed',
            'payment_intent.succeeded',
            'invoice.payment_succeeded' => PaymentGateway::EVENT_PAYMENT_SUCCEEDED,

            'payment_intent.payment_failed',
            'charge.failed',
            'invoice.payment_failed' => PaymentGateway::EVENT_PAYMENT_FAILED,

            'customer.subscription.deleted' => PaymentGateway::EVENT_SUBSCRIPTION_CANCELLED,

            default => PaymentGateway::EVENT_UNKNOWN,
        };
    }

    public function tenantIdFor(Request $request): ?string
    {
        $object = (array) $request->input('data.object', []);

        // client_reference_id is set on the Checkout Session; metadata carries
        // it on the payment intent, which is what later events reference.
        foreach ([
            $object['client_reference_id'] ?? null,
            $object['metadata']['tenant_id'] ?? null,
        ] as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }

    public function invoiceIdFor(Request $request): ?string
    {
        $object = (array) $request->input('data.object', []);

        $invoiceId = $object['metadata']['invoice_id'] ?? null;

        return filled($invoiceId) ? (string) $invoiceId : null;
    }

    /**
     * The provider's payment id for this event, stored on the Payment row.
     *
     * The unique (gateway, gateway_payment_id) index means recording the same
     * Stripe charge twice is impossible even if everything upstream failed.
     */
    public function paymentIdFor(Request $request): ?string
    {
        $object = (array) $request->input('data.object', []);

        foreach ([
            $object['payment_intent'] ?? null,   // checkout.session.*
            $object['id'] ?? null,               // payment_intent.*
        ] as $candidate) {
            if (is_string($candidate) && str_starts_with($candidate, 'pi_')) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The Stripe customer and payment method to reuse for renewals.
     *
     * @return array{customer:?string,payment_method:?string}
     */
    public function savedCardFor(Request $request): array
    {
        $object = (array) $request->input('data.object', []);

        return [
            'customer' => is_string($object['customer'] ?? null) ? $object['customer'] : null,
            'payment_method' => is_string($object['payment_method'] ?? null) ? $object['payment_method'] : null,
        ];
    }

    // ------------------------------------------------------------------
    // Subscription lifecycle
    //
    // We own recurrence, not Stripe: there is no Stripe Subscription object in
    // play, so these are deliberately inert. Renewals happen because
    // BillingChargeDue charges the saved card, and cancelling simply means we
    // stop doing that.
    // ------------------------------------------------------------------

    public function startSubscription(Subscription $subscription): ?string
    {
        return $subscription->stripe_customer_id;
    }

    public function cancelSubscription(Subscription $subscription): void
    {
        // Nothing to cancel at Stripe. The card stays on file until the
        // customer's own record is removed; we simply stop charging it.
    }
}
