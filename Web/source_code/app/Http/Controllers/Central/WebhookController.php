<?php

namespace App\Http\Controllers\Central;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use App\Models\Central\WebhookEvent;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Inbound gateway webhooks. CENTRAL only.
 *
 * Order of operations matters, and it is:
 *
 *   1. VERIFY the signature. Anything unverified is rejected before it can
 *      touch a subscription - otherwise the endpoint is a way for anyone to
 *      grant themselves a paid plan.
 *   2. CLAIM the event id. A redelivered webhook must not charge or extend
 *      twice, and the claim rests on a unique index rather than a
 *      read-then-write check: two concurrent redeliveries would both pass an
 *      exists() test, but only one can win the insert.
 *   3. APPLY the effect.
 *
 * A duplicate returns 200, not an error. Providers retry non-2xx responses, so
 * answering "already handled" with a failure code causes them to retry forever.
 */
class WebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SubscriptionManager $subscriptions,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        if (! $this->gateway->verifyWebhook($request)) {
            Log::warning('Rejected unverified webhook', [
                'gateway' => $this->gateway->name(),
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $eventId = $this->gateway->webhookEventId($request);

        if ($eventId === null) {
            // Without an id the delivery cannot be de-duplicated, so it can
            // never be safely applied.
            return response()->json(['message' => 'Missing event id.'], 422);
        }

        $event = WebhookEvent::claim(
            $this->gateway->name(),
            $eventId,
            $this->gateway->webhookEventType($request),
            $request->all(),
        );

        if ($event === null) {
            // Already seen. 200 so the provider stops retrying.
            return response()->json(['message' => 'Duplicate ignored.', 'duplicate' => true]);
        }

        try {
            $applied = $this->apply($request, $event);
            $event->markProcessed($this->gateway->tenantIdFor($request));

            return response()->json(['message' => 'Processed.', 'action' => $applied]);
        } catch (Throwable $e) {
            $event->markFailed($e->getMessage());

            Log::error('Webhook processing failed', [
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);

            // 500 so the provider retries. The claim row already exists, so a
            // retry is recognised as a duplicate and will NOT double-apply -
            // it will need clearing manually once the cause is fixed.
            return response()->json(['message' => 'Processing failed.'], 500);
        }
    }

    private function apply(Request $request, WebhookEvent $event): string
    {
        $tenantId = $this->gateway->tenantIdFor($request);

        if ($tenantId === null) {
            return 'ignored:no-tenant';
        }

        $subscription = Subscription::where('tenant_id', $tenantId)
            ->whereNotIn('status', [Subscription::STATUS_CANCELLED, Subscription::STATUS_EXPIRED])
            ->latest('id')
            ->first();

        if (! $subscription) {
            return 'ignored:no-subscription';
        }

        /*
         * Ask the GATEWAY which invoice this settles.
         *
         * This used to read `invoice_id` off the top level of the request, which
         * is a shape no real provider sends - Stripe carries it in metadata - so
         * every live delivery would have fallen through to "the newest open
         * invoice". That is usually the right one and occasionally the wrong
         * one, and the wrong one means marking an invoice paid that nobody paid.
         *
         * The fallback is kept for events that genuinely name no invoice.
         */
        $invoiceId = $this->gateway->invoiceIdFor($request);

        $invoice = $invoiceId !== null
            ? Invoice::where('tenant_id', $tenantId)->find($invoiceId)
            : Invoice::where('tenant_id', $tenantId)->where('status', 'open')->latest('id')->first();

        // Remember the card Stripe just saved, so the next period can be charged
        // without the customer present. Written before the payment is applied so
        // a failure here cannot leave a paid invoice with no way to renew.
        $this->rememberSavedCard($request, $subscription);

        return match ($event->event_type) {
            PaymentGateway::EVENT_PAYMENT_SUCCEEDED => $this->paid($request, $subscription, $invoice),
            PaymentGateway::EVENT_PAYMENT_FAILED => $this->failed($subscription, $invoice),
            PaymentGateway::EVENT_SUBSCRIPTION_CANCELLED => $this->cancelled($subscription),
            default => 'ignored:unknown-type',
        };
    }

    /**
     * Store the Stripe customer + payment method for off-session renewals.
     *
     * Gateway-agnostic by feature detection rather than by type check: a
     * provider that has no such concept simply does not implement the method,
     * and nothing here changes.
     */
    private function rememberSavedCard(Request $request, Subscription $subscription): void
    {
        if (! method_exists($this->gateway, 'savedCardFor')) {
            return;
        }

        $card = $this->gateway->savedCardFor($request);

        $update = array_filter([
            'stripe_customer_id' => $card['customer'] ?? null,
            'stripe_payment_method_id' => $card['payment_method'] ?? null,
        ]);

        if ($update !== []) {
            $subscription->forceFill($update)->save();
        }
    }

    private function paid(Request $request, Subscription $subscription, ?Invoice $invoice): string
    {
        $this->subscriptions->recordPaymentSucceeded($subscription, $invoice, [
            'gateway' => $this->gateway->name(),

            // The provider's own payment id. Stored on the Payment row, where
            // the unique (gateway, gateway_payment_id) index makes recording the
            // same charge twice impossible even if every guard above failed.
            'gateway_payment_id' => method_exists($this->gateway, 'paymentIdFor')
                ? $this->gateway->paymentIdFor($request)
                : null,
        ]);

        return 'payment.succeeded';
    }

    private function failed(Subscription $subscription, ?Invoice $invoice): string
    {
        $this->subscriptions->recordPaymentFailed($subscription, [
            'gateway' => $this->gateway->name(),
            'invoice_id' => $invoice?->id,
            'amount' => $invoice?->total ?? 0,
            'currency' => $invoice?->currency ?? config('billing.default_currency'),
        ]);

        // Deliberately NOT an immediate suspension: the grace period and the
        // retry budget decide that, swept by SubscriptionManager::sweepExpired().
        return 'payment.failed';
    }

    private function cancelled(Subscription $subscription): string
    {
        $this->subscriptions->suspend($subscription, 'Cancelled at the payment provider.');

        return 'subscription.cancelled';
    }
}
