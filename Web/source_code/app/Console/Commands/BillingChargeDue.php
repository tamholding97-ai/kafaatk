<?php

namespace App\Console\Commands;

use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use App\Services\Billing\Gateways\StripeGateway;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\CardException;
use Throwable;

/**
 * Renewals: charge the card a workspace saved at its first payment.
 *
 * CENTRAL only - it reads subscriptions and invoices, never tenant data.
 *
 * The outcome is NOT applied here. A successful charge makes Stripe send
 * payment_intent.succeeded, and the webhook applies it exactly as it does for a
 * first payment. That means one code path decides what a payment means, instead
 * of two that can drift - and the webhook path is the one covered by signature
 * verification and the idempotency ledger.
 *
 * Safe to run repeatedly. Three separate things stop a double charge:
 *
 *   1. the subscription row is locked FOR UPDATE while it is considered, so two
 *      overlapping runs cannot both pick it up;
 *   2. an invoice is only raised when none is open, so a run that dies after
 *      raising one does not raise another;
 *   3. the Stripe call carries an idempotency key derived from the invoice, so
 *      even a genuine retry resolves to the SAME payment intent rather than a
 *      second charge.
 */
class BillingChargeDue extends Command
{
    protected $signature = 'billing:charge-due
        {--dry-run : List what would be charged without calling Stripe}
        {--tenant= : Restrict to one workspace}';

    protected $description = 'Charge the saved card for subscriptions whose period has ended';

    public function handle(SubscriptionManager $subscriptions, StripeGateway $stripe): int
    {
        /*
         * A dry run makes no API call, so it must work regardless - an operator
         * checking what is about to be billed should not be blocked by the
         * gateway being switched off, which is exactly when they most want to
         * look.
         */
        if (! $this->option('dry-run') && ! $stripe->isConfigured()) {
            $this->error('Stripe is not configured; nothing can be charged.');

            return self::FAILURE;
        }

        $due = Subscription::query()
            ->with(['plan', 'tenant'])
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE])
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->whereNull('cancelled_at')
            ->when($this->option('tenant'), fn ($q) => $q->where('tenant_id', $this->option('tenant')))
            ->orderBy('id')
            ->get();

        if ($due->isEmpty()) {
            $this->info('Nothing due.');

            return self::SUCCESS;
        }

        $charged = 0;
        $softFailed = 0;
        $skipped = 0;

        foreach ($due as $subscription) {
            /*
             * A customer who asked to cancel keeps access to the end of the
             * period they paid for - and is then simply not charged again.
             * Checked here rather than in the query so the reason is visible.
             */
            if ($subscription->cancel_at_period_end) {
                $this->line("  = {$subscription->tenant_id}: cancelled at period end, not renewing");
                $skipped++;

                continue;
            }

            if (! $subscription->stripe_customer_id || ! $subscription->stripe_payment_method_id) {
                // No card on file. Nothing to do automatically; the customer has
                // to go through the checkout once. Left for the grace/dunning
                // sweep to handle rather than suspended here.
                $this->warn("  ! {$subscription->tenant_id}: no saved card, cannot renew automatically");
                $skipped++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("  ~ {$subscription->tenant_id}: would charge "
                    .number_format((float) ($subscription->plan->price ?? 0), 2)
                    .' '.($subscription->plan->currency ?? '?'));

                continue;
            }

            $result = $this->chargeOne($subscription, $subscriptions, $stripe);

            match ($result) {
                'charged' => $charged++,
                'soft-failed' => $softFailed++,
                default => $skipped++,
            };
        }

        $this->newLine();
        $this->info(($this->option('dry-run') ? 'Dry run. ' : '')
            ."Charged: {$charged}, failed: {$softFailed}, skipped: {$skipped}, considered: {$due->count()}.");

        // Non-zero on failures so a scheduler or CI notices, without stopping
        // the run - one declined card must not prevent the rest being charged.
        return $softFailed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return 'charged'|'soft-failed'|'skipped'
     */
    private function chargeOne(
        Subscription $subscription,
        SubscriptionManager $subscriptions,
        StripeGateway $stripe,
    ): string {
        // Re-read under a lock. Two overlapping runs must not both decide this
        // subscription is due.
        $invoice = DB::connection('central')->transaction(function () use ($subscription, $subscriptions) {
            $fresh = Subscription::whereKey($subscription->getKey())->lockForUpdate()->first();

            if (! $fresh || $fresh->current_period_end?->isFuture()) {
                return null;   // someone else already renewed it
            }

            return Invoice::where('tenant_id', $fresh->tenant_id)
                ->where('status', 'open')->latest('id')->first()
                ?? $subscriptions->issueInvoice($fresh);
        });

        if (! $invoice) {
            $this->line("  = {$subscription->tenant_id}: already renewed by another run");

            return 'skipped';
        }

        try {
            $paymentIntentId = $stripe->charge($invoice);

            $this->info("  + {$subscription->tenant_id}: charged "
                .number_format((float) $invoice->total, 2).' '.$invoice->currency
                ." ({$paymentIntentId})");

            /*
             * Deliberately not applied here - Stripe's webhook does that, using
             * the same verified path a first payment takes.
             */
            return 'charged';
        } catch (CardException $e) {
            return $this->softFail($subscription, $subscriptions, $invoice, $e);
        } catch (Throwable $e) {
            return $this->softFail($subscription, $subscriptions, $invoice, $e);
        }
    }

    /**
     * A declined or unauthenticated renewal.
     *
     * Never an immediate suspension. It opens the grace period through the same
     * path a failed first payment takes, so the workspace keeps working while
     * the customer sorts the card out, and only the existing sweep decides when
     * access is withdrawn.
     *
     * `authentication_required` is called out separately because it is not a
     * declined card: the bank wants the cardholder present for 3-D Secure, and
     * retrying off-session will fail forever. That one needs a human, so it is
     * recorded distinctly rather than buried as a generic failure.
     */
    private function softFail(
        Subscription $subscription,
        SubscriptionManager $subscriptions,
        Invoice $invoice,
        Throwable $e,
    ): string {
        $needsCustomer = $e instanceof CardException
            && $e->getStripeCode() === 'authentication_required';

        $this->error("  ! {$subscription->tenant_id}: "
            .($needsCustomer ? 'needs 3-D Secure confirmation' : 'charge failed')
            .' - '.$e->getMessage());

        $subscriptions->recordPaymentFailed($subscription, [
            'gateway' => StripeGateway::GATEWAY,
            'invoice_id' => $invoice->id,
            'amount' => $invoice->total,
            'currency' => $invoice->currency,
        ]);

        AuditLog::record(
            $needsCustomer ? 'subscription.renewal_needs_authentication' : 'subscription.renewal_failed',
            [
                'tenant_id' => $subscription->tenant_id,
                'target_type' => Subscription::class,
                'target_id' => (string) $subscription->id,
                'description' => $needsCustomer
                    ? 'The bank requires the cardholder to confirm this payment; it cannot be retried off-session.'
                    : 'Automatic renewal was declined.',
                'after' => ['invoice' => $invoice->number, 'error' => $e->getMessage()],
            ]
        );

        Log::warning('Subscription renewal failed', [
            'tenant_id' => $subscription->tenant_id,
            'invoice' => $invoice->number,
            'needs_customer_action' => $needsCustomer,
            'error' => $e->getMessage(),
        ]);

        return 'soft-failed';
    }
}
