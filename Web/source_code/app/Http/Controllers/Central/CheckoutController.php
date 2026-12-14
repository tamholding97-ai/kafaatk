<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\Gateways\StripeGateway;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The checkout page a workspace is sent to in order to pay.
 *
 * It shows what is owed and hands the customer to Stripe's hosted page. No card
 * detail reaches this server, and nothing here moves a subscription: the state
 * changes only when the verified webhook arrives, never on the strength of the
 * customer returning to the success URL, which anyone could visit.
 *
 * Reachable while a workspace is suspended - deliberately. The lockout blocks
 * the tenant app, not this page, so an operator can send a locked customer a
 * link and have them pay their way back in.
 */
class CheckoutController extends Controller
{
    public function __construct(
        private readonly SubscriptionManager $subscriptions,
    ) {}

    public function show(string $tenantId)
    {
        /*
         * No usable gateway means no way to pay, so there is no page to show.
         * Asked of the gateway rather than of config: "configured" means the
         * secret key AND the webhook signing secret are both stored. Without the
         * signing secret the customer would be charged and the subscription
         * would never activate.
         */
        abort_unless(app(StripeGateway::class)->isConfigured(), 404);

        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        abort_if($subscription === null, 404, 'This workspace has no subscription.');

        $invoice = Invoice::where('tenant_id', $tenantId)
            ->where('status', 'open')->latest('id')->first();

        /*
         * Raise an invoice only when there is genuinely something to collect.
         *
         * This used to be an unconditional `?? issueInvoice()`, so every visit
         * to the page after a successful payment minted ANOTHER open invoice -
         * the customer paid, came back, and was asked to pay again, with the
         * invoice table growing one row per page view.
         *
         * A trialing / past_due / unpaid subscription does have something to
         * collect; an already-active one does not.
         */
        if (! $invoice && $subscription->status !== Subscription::STATUS_ACTIVE) {
            $invoice = $this->subscriptions->issueInvoice($subscription);
        }

        /*
         * Whether a real card can be taken right now.
         *
         * Asked of the gateway rather than of config, so the page reflects the
         * actual state: Stripe switched on, with both a secret key and a webhook
         * signing secret stored. Without the signing secret the customer would
         * be charged and the subscription would never activate, so a
         * half-configured gateway must not be offered.
         */
        $stripe = app(StripeGateway::class);

        return view('central.checkout', [
            'tenant' => $tenant,
            'subscription' => $subscription->load('plan'),
            'invoice' => $invoice,
            'stripeReady' => $invoice !== null && $stripe->isConfigured(),
            'stripeMode' => $stripe->settings()?->mode,
            // Shown on the "you're all set" panel when nothing is outstanding.
            'lastPaid' => $invoice
                ? null
                : Invoice::where('tenant_id', $tenantId)
                    ->where('status', 'paid')->latest('id')->first(),
        ]);
    }

    /**
     * Hand the customer to Stripe's hosted checkout.
     *
     * Nothing is charged here and no card detail touches this server: Stripe
     * collects it, and tells us the outcome by webhook. The subscription only
     * changes state when that verified webhook arrives, never on the strength
     * of the customer returning to the success URL - a URL anyone can visit.
     */
    public function stripe(string $tenantId): RedirectResponse
    {
        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        abort_if($subscription === null, 404, 'This workspace has no subscription.');

        $invoice = Invoice::where('tenant_id', $tenantId)
            ->where('status', 'open')->latest('id')->first();

        if (! $invoice) {
            return back()->with('error', 'There is nothing outstanding to pay.');
        }

        $stripe = app(StripeGateway::class);

        if (! $stripe->isConfigured()) {
            return back()->with('error',
                'Card payments are not available yet. The platform operator needs to finish configuring Stripe.');
        }

        try {
            $url = $stripe->createCheckoutSession(
                $invoice,
                route('central.checkout', ['tenant' => $tenantId]).'?paid=1',
                route('central.checkout', ['tenant' => $tenantId]).'?cancelled=1',
            );
        } catch (Throwable $e) {
            Log::error('Stripe checkout session failed', [
                'tenant_id' => $tenantId,
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            // The customer gets a plain sentence; the detail goes to the log.
            return back()->with('error', 'We could not start the payment. Please try again in a moment.');
        }

        return redirect()->away($url);
    }
}
