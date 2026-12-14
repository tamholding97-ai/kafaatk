<?php

namespace App\Contracts;

use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use Illuminate\Http\Request;

/**
 * What a payment provider must supply.
 *
 * Deliberately provider-agnostic: no Stripe/Moyasar/Tap type ever appears in
 * the application. Local Saudi acquirers differ substantially from Stripe -
 * some have no native recurring-billing primitive at all - so the domain code
 * owns the subscription state machine (App\Services\Billing\SubscriptionManager)
 * and a gateway only reports what happened with money.
 *
 * Implementations must be side-effect free with respect to subscription state:
 * they translate provider events into the vocabulary below, and the manager
 * decides what that means for access.
 */
interface PaymentGateway
{
    /**
     * Short identifier persisted on invoices/payments, e.g. 'manual', 'stripe'.
     */
    public function name(): string;

    /**
     * Verify a webhook actually came from the provider.
     *
     * MUST reject anything unverified. A webhook endpoint that trusts its
     * payload is a way for anyone to grant themselves a paid subscription.
     */
    public function verifyWebhook(Request $request): bool;

    /**
     * The provider's own unique id for this event, used as the idempotency key.
     * Returning null means "not idempotent-safe" and the event is rejected.
     */
    public function webhookEventId(Request $request): ?string;

    /**
     * Normalise a provider event into one of the vocabulary constants below.
     */
    public function webhookEventType(Request $request): string;

    /**
     * Which tenant an event concerns, or null when it cannot be determined.
     */
    public function tenantIdFor(Request $request): ?string;

    /**
     * Which invoice an event settles, or null when the event does not name one.
     *
     * Added because the webhook handler used to read `invoice_id` off the top
     * level of the request and otherwise guess at "the tenant's latest open
     * invoice". Real providers do not put it there - Stripe carries it in
     * `metadata` on the payment intent or checkout session - so the guess would
     * have been taken on every live delivery. Usually right is not good enough
     * when the wrong answer marks the wrong invoice paid.
     *
     * Returning null is legitimate and still means "fall back to the open
     * invoice"; what matters is that a gateway which DOES know gets to say so.
     */
    public function invoiceIdFor(Request $request): ?string;

    /**
     * Begin (or resume) a paid subscription with the provider.
     *
     * @return string|null the provider's subscription id
     */
    public function startSubscription(Subscription $subscription): ?string;

    public function cancelSubscription(Subscription $subscription): void;

    /**
     * Request payment for an invoice. Returns the provider payment id.
     */
    public function charge(Invoice $invoice): ?string;

    // ------------------------------------------------------------------
    // Normalised event vocabulary. Gateways map their own event names onto
    // these; SubscriptionManager only ever sees these.
    // ------------------------------------------------------------------
    public const EVENT_PAYMENT_SUCCEEDED = 'payment.succeeded';

    public const EVENT_PAYMENT_FAILED = 'payment.failed';

    public const EVENT_SUBSCRIPTION_CANCELLED = 'subscription.cancelled';

    public const EVENT_UNKNOWN = 'unknown';
}
