<?php

namespace App\Services\Billing;

use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Platform\PlatformMailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The subscription state machine.
 *
 * Owned by the application, not by a payment provider - see
 * App\Contracts\PaymentGateway for why. A gateway reports money events; this
 * class decides what they mean for access.
 *
 * The invariant everything here protects: SUSPENSION WITHDRAWS ACCESS, IT NEVER
 * DESTROYS DATA. No method drops a database, deletes a tenant's records, or
 * removes an invoice. A lapsed customer who pays is fully restored by a status
 * change alone.
 *
 *   trialing ──pay──► active ──fail──► past_due ──grace ends──► suspended
 *       │                │                 │                        │
 *       └──trial ends────┘                 └────pay─────► active ◄──┘
 */
class SubscriptionManager
{
    /**
     * How long a tenant keeps working after a failed payment.
     *
     * Deliberately generous: an expired card should not lock a company out of
     * its own attendance and payroll records mid-month.
     */
    public const GRACE_DAYS = 14;

    /** Payment retries before the subscription is suspended. */
    public const MAX_DUNNING_ATTEMPTS = 4;

    public function startTrial(Tenant $tenant, Plan $plan): Subscription
    {
        if ($this->activeFor($tenant)) {
            throw new RuntimeException("Tenant [{$tenant->id}] already has a subscription.");
        }

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_TRIALING,
            /*
             * `??`, not `?:`.
             *
             * trial_days is a non-nullable column defaulting to 0, and PHP
             * evaluates `0 ?: 14` to 14 - so a plan deliberately set to zero
             * trial days silently handed out a fortnight of free access, and no
             * amount of editing the plan could turn the trial off.
             */
            'trial_ends_at' => now()->addDays($plan->trial_days ?? 14),
            'current_period_start' => now(),
            'current_period_end' => now()->addDays($plan->trial_days ?? 14),
        ]);

        AuditLog::record('subscription.trial_started', [
            'tenant_id' => $tenant->id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'after' => ['plan' => $plan->slug, 'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String()],
        ]);

        /*
         * Welcome. This is also the only record the customer gets of their
         * workspace address - a subdomain typed once during signup and then
         * needed forever.
         */
        $this->mailTenant(
            $subscription,
            'Your Kafaat workspace is ready',
            function ($tenant, $mailer) use ($plan, $subscription) {
                $lines = ['Your workspace is set up and ready to use at '.$mailer->workspaceUrl($tenant).'.'];

                if ($subscription->trial_ends_at?->isFuture()) {
                    $lines[] = 'You are on the '.$plan->name.' plan, free until '
                        .$subscription->trial_ends_at->toFormattedDateString().'.';
                } else {
                    $lines[] = 'You are on the '.$plan->name.' plan.';
                }

                $lines[] = 'Sign in with the administrator email you registered with.';

                return $lines;
            },
            fn ($tenant, $mailer) => ['text' => 'Open your workspace', 'url' => $mailer->workspaceUrl($tenant)],
        );

        return $subscription;
    }

    /**
     * Send a platform message about this subscription to the workspace owner.
     *
     * Resolves the tenant and defers body construction to closures so nothing is
     * built - or queried - when platform mail is switched off, which is the
     * common case on a fresh install.
     *
     * Never throws. Callers here are payment webhooks and the nightly billing
     * sweep: a webhook that fails because SMTP is down gets retried by Stripe and
     * the payment applies twice, and a sweep that dies halfway leaves the rest of
     * the fleet unswept. Mail is the least important thing in either path.
     *
     * @param  callable(Tenant, PlatformMailer): array<int,string>  $lines
     * @param  (callable(Tenant, PlatformMailer): array{text:string,url:string})|null  $action
     */
    protected function mailTenant(
        Subscription $subscription,
        string $subject,
        callable $lines,
        ?callable $action = null,
    ): void {
        try {
            $tenant = $subscription->tenant ?? Tenant::find($subscription->tenant_id);

            if (! $tenant) {
                return;
            }

            $mailer = app(PlatformMailer::class);

            $mailer->toTenant(
                $tenant,
                $subject,
                $lines($tenant, $mailer),
                $action ? $action($tenant, $mailer) : null,
            );
        } catch (\Throwable $e) {
            // Belt and braces: PlatformMailer already swallows send failures,
            // this covers the body-building closures too.
            \Illuminate\Support\Facades\Log::error('Subscription mail failed', [
                'subscription' => $subscription->id,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * A successful payment. Always restores access, whatever state we were in -
     * including from `suspended`, which is the whole point of not destroying
     * anything on suspension.
     */
    public function recordPaymentSucceeded(Subscription $subscription, ?Invoice $invoice = null, array $meta = []): Subscription
    {
        return DB::connection('central')->transaction(function () use ($subscription, $invoice, $meta) {
            $before = $subscription->status;
            $plan = $subscription->plan;

            $subscription->forceFill([
                'status' => Subscription::STATUS_ACTIVE,
                'current_period_start' => now(),
                'current_period_end' => $plan?->interval === 'yearly' ? now()->addYear() : now()->addMonth(),
                'grace_ends_at' => null,
                'dunning_attempts' => 0,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            if ($invoice) {
                $invoice->forceFill([
                    'status' => 'paid',
                    'amount_paid' => $invoice->total,
                    'paid_at' => now(),
                ])->save();

                /*
                 * One provider payment, one ledger row.
                 *
                 * Stripe reports a single payment TWICE - once as
                 * checkout.session.completed and again as
                 * payment_intent.succeeded - and both carry the same payment
                 * intent id. They are different events, so the
                 * webhook_events(gateway, event_id) claim does not collapse
                 * them; without this guard the second one hit the unique index
                 * on (gateway, gateway_payment_id), threw, and the handler
                 * returned 500 - which makes Stripe retry the delivery forever.
                 *
                 * Checked rather than caught: relying on the constraint to
                 * throw means every duplicate writes an error to the log and
                 * leaves a failed webhook_events row behind, which is noise
                 * that hides real failures.
                 */
                $gatewayPaymentId = $meta['gateway_payment_id'] ?? null;

                $alreadyRecorded = $gatewayPaymentId !== null
                    && Payment::where('gateway', $meta['gateway'] ?? 'unknown')
                        ->where('gateway_payment_id', $gatewayPaymentId)
                        ->exists();

                if (! $alreadyRecorded) {
                    Payment::create([
                        'tenant_id' => $subscription->tenant_id,
                        'invoice_id' => $invoice->id,
                        'status' => 'succeeded',
                        'amount' => $invoice->total,
                        'currency' => $invoice->currency,
                        'gateway' => $meta['gateway'] ?? 'unknown',
                        'gateway_payment_id' => $gatewayPaymentId,
                        'processed_at' => now(),
                    ]);
                }
            }

            AuditLog::record('subscription.payment_succeeded', [
                'tenant_id' => $subscription->tenant_id,
                'target_type' => Subscription::class,
                'target_id' => (string) $subscription->id,
                'before' => ['status' => $before],
                'after' => ['status' => $subscription->status],
            ]);

            $this->syncTenantStatus($subscription);

            /*
             * Receipt. Sent whether this was a first payment, a renewal or a
             * customer paying their way out of a lockout - in every case money
             * left their account and they are entitled to a record of it.
             *
             * Deliberately inside the transaction callback but after the state
             * change, so a mail failure cannot roll back a payment that Stripe
             * has already taken. PlatformMailer swallows its own errors.
             */
            $this->mailTenant(
                $subscription,
                'Payment received - Kafaat',
                function ($tenant, $mailer) use ($subscription, $invoice) {
                    $lines = ['We have received your payment. Thank you.'];

                    if ($invoice) {
                        $lines[] = 'Invoice '.$invoice->number.': '
                            .number_format((float) $invoice->total, 2).' '.$invoice->currency.'.';
                    }

                    if ($subscription->current_period_end) {
                        $lines[] = 'Your subscription is active until '
                            .$subscription->current_period_end->toFormattedDateString().'.';
                    }

                    return $lines;
                },
                fn ($tenant, $mailer) => ['text' => 'Open your workspace', 'url' => $mailer->workspaceUrl($tenant)],
            );

            return $subscription;
        });
    }

    /**
     * A failed payment. Moves to past_due and opens a grace period; only after
     * the grace period AND the retry budget are exhausted is access withdrawn.
     */
    public function recordPaymentFailed(Subscription $subscription, array $meta = []): Subscription
    {
        $before = $subscription->status;

        $subscription->forceFill([
            'status' => Subscription::STATUS_PAST_DUE,
            'dunning_attempts' => $subscription->dunning_attempts + 1,
            'grace_ends_at' => $subscription->grace_ends_at ?? now()->addDays(self::GRACE_DAYS),
        ])->save();

        if (isset($meta['invoice_id'])) {
            Payment::create([
                'tenant_id' => $subscription->tenant_id,
                'invoice_id' => $meta['invoice_id'],
                'status' => 'failed',
                'amount' => $meta['amount'] ?? 0,
                'currency' => $meta['currency'] ?? 'SAR',
                'gateway' => $meta['gateway'] ?? 'unknown',
                'gateway_payment_id' => $meta['gateway_payment_id'] ?? null,
                'failure_code' => $meta['failure_code'] ?? null,
                'failure_message' => $meta['failure_message'] ?? null,
                'processed_at' => now(),
            ]);
        }

        AuditLog::record('subscription.payment_failed', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['status' => $before],
            'after' => [
                'status' => $subscription->status,
                'attempt' => $subscription->dunning_attempts,
                'grace_ends_at' => $subscription->grace_ends_at?->toIso8601String(),
            ],
        ]);

        /*
         * Warn them BEFORE the lockout, while they can still fix it.
         *
         * Until now nothing told a customer their card had failed: the first
         * they knew was the workspace refusing to open days later, with no
         * explanation and no obvious action. Naming the date access ends is the
         * whole point of this message.
         */
        $this->mailTenant(
            $subscription,
            'Your Kafaat payment did not go through',
            function ($tenant, $mailer) use ($subscription) {
                $lines = ['We could not take payment for your subscription.'];

                if ($subscription->grace_ends_at) {
                    $lines[] = 'Your workspace keeps working until '
                        .$subscription->grace_ends_at->toFormattedDateString()
                        .'. After that it locks until payment is made.';
                }

                $lines[] = 'Nothing is deleted at any point. Your data stays exactly as it is.';

                return $lines;
            },
            fn ($tenant, $mailer) => ['text' => 'Update payment details', 'url' => $mailer->checkoutUrl($tenant)],
        );

        return $subscription;
    }

    /**
     * Withdraw access. Data is untouched - see the class docblock.
     */
    public function suspend(Subscription $subscription, string $reason): Subscription
    {
        $before = $subscription->status;

        $subscription->forceFill([
            'status' => Subscription::STATUS_SUSPENDED,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ])->save();

        AuditLog::record('subscription.suspended', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'description' => $reason,
            'before' => ['status' => $before],
            'after' => ['status' => $subscription->status],
        ]);

        $this->syncTenantStatus($subscription);

        /*
         * Tell the customer their workspace has locked, and how to unlock it.
         *
         * This is the message that most needs to exist: from inside the
         * workspace everything simply stops, and the lockout blocks the tenant
         * billing page too, so the checkout link in this mail is the customer's
         * only self-service route back. Sending is best-effort and never throws
         * - see PlatformMailer.
         */
        $this->mailTenant(
            $subscription,
            'Your Kafaat workspace has been locked',
            fn ($tenant, $mailer) => [
                'Access to your workspace has been suspended because the subscription is not paid.',
                'Nothing has been deleted. Every employee record, attendance entry and payslip is exactly as you left it, and everything returns the moment payment goes through.',
                'Reason on file: '.$reason,
            ],
            fn ($tenant, $mailer) => ['text' => 'Pay and restore access', 'url' => $mailer->checkoutUrl($tenant)],
        );

        return $subscription;
    }

    public function reactivate(Subscription $subscription): Subscription
    {
        $before = $subscription->status;

        $subscription->forceFill([
            'status' => Subscription::STATUS_ACTIVE,
            'suspended_at' => null,
            'suspension_reason' => null,
            'grace_ends_at' => null,
            'dunning_attempts' => 0,
        ])->save();

        AuditLog::record('subscription.reactivated', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['status' => $before],
            'after' => ['status' => $subscription->status],
        ]);

        $this->syncTenantStatus($subscription);

        // Only worth a message if they were actually locked out. Reactivating an
        // already-active subscription is an operator no-op, not news.
        if ($before === Subscription::STATUS_SUSPENDED) {
            $this->mailTenant(
                $subscription,
                'Your Kafaat workspace is back online',
                fn ($tenant, $mailer) => [
                    'Your subscription is active again and everyone can sign in as normal.',
                    'Nothing was lost while it was locked.',
                ],
                fn ($tenant, $mailer) => ['text' => 'Open your workspace', 'url' => $mailer->workspaceUrl($tenant)],
            );
        }

        return $subscription;
    }

    /**
     * Sweep expired trials, exhausted grace periods, and lapsed paid periods.
     *
     * Runs from the scheduler on the CENTRAL connection - it is billing state,
     * not tenant data, so it does not fan out per tenant.
     */
    public function sweepExpired(): array
    {
        $suspended = [];

        Subscription::query()
            ->where('status', Subscription::STATUS_PAST_DUE)
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '<=', now())
            ->each(function (Subscription $s) use (&$suspended) {
                $this->suspend($s, 'Grace period expired after '.$s->dunning_attempts.' failed payment(s).');
                $suspended[] = $s->tenant_id;
            });

        Subscription::query()
            ->where('status', Subscription::STATUS_TRIALING)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->each(function (Subscription $s) use (&$suspended) {
                $this->suspend($s, 'Trial ended without a payment method.');
                $suspended[] = $s->tenant_id;
            });

        /*
         * A subscription the customer asked to end, whose paid period is now up.
         *
         * Recorded as a completed cancellation rather than a suspension: they
         * did nothing wrong, activeFor() should stop returning it so they can
         * start a new plan, and the operator panel should not show them as a
         * payment problem. Closed exactly at period end, because that is the
         * date the billing page promised them.
         */
        Subscription::query()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->whereNotNull('cancel_at_period_end')
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->each(function (Subscription $s) use (&$suspended) {
                $s->forceFill([
                    'status' => Subscription::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ])->save();

                AuditLog::record('subscription.cancelled', [
                    'tenant_id' => $s->tenant_id,
                    'target_type' => Subscription::class,
                    'target_id' => (string) $s->id,
                    'description' => 'The paid period ended after the customer cancelled. '
                        .'Access is closed; no data has been deleted.',
                    'after' => ['status' => $s->status],
                ]);

                $this->syncTenantStatus($s);
                $suspended[] = $s->tenant_id;
            });

        /*
         * An ACTIVE subscription whose period lapsed with no renewal collected.
         *
         * Nothing else catches this. billing:charge-due skips a subscription
         * with no saved card and leaves the status untouched, and the sweeps
         * above only look at `past_due` and `trialing` - so the workspace kept
         * full access indefinitely without paying.
         *
         * GRACE_DAYS of slack rather than closing on the day, deliberately: a
         * charge that has not been ATTEMPTED is not the same as one that was
         * refused. A scheduler outage, a Stripe incident, or an operator
         * mid-way through fixing a card must not instantly lock out a customer
         * who is not at fault. A genuinely declined card takes the past_due
         * path above and gets the same fourteen days.
         */
        Subscription::query()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->whereNull('cancel_at_period_end')
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now()->subDays(self::GRACE_DAYS))
            ->each(function (Subscription $s) use (&$suspended) {
                $this->suspend($s, 'The paid period ended on '
                    .$s->current_period_end->toDateString()
                    .' and no renewal was collected within '.self::GRACE_DAYS.' days.');
                $suspended[] = $s->tenant_id;
            });

        return $suspended;
    }

    public function issueInvoice(Subscription $subscription): Invoice
    {
        $plan = $subscription->plan;

        return Invoice::create([
            'tenant_id' => $subscription->tenant_id,
            'subscription_id' => $subscription->id,
            'number' => 'INV-'.now()->format('Ym').'-'.strtoupper(Str::random(8)),
            'status' => 'open',
            'subtotal' => $plan->price,
            'tax' => 0,
            'total' => $plan->price,
            'currency' => $plan->currency,
            'period_start' => $subscription->current_period_start,
            'period_end' => $subscription->current_period_end,
            'due_at' => now()->addDays(7),
            // Snapshot so a later plan price change never rewrites an issued
            // invoice.
            'line_items' => [[
                'description' => $plan->name,
                'amount' => $plan->price,
                'currency' => $plan->currency,
            ]],
        ]);
    }

    public function activeFor(Tenant $tenant): ?Subscription
    {
        return Subscription::where('tenant_id', $tenant->id)
            ->whereNotIn('status', [Subscription::STATUS_CANCELLED, Subscription::STATUS_EXPIRED])
            ->latest('id')
            ->first();
    }

    /**
     * Keep the tenant record in step with its subscription, so tenancy
     * middleware can answer "is this tenant usable" without a billing lookup
     * on every request.
     */
    protected function syncTenantStatus(Subscription $subscription): void
    {
        $tenant = Tenant::find($subscription->tenant_id);

        if (! $tenant) {
            return;
        }

        $tenant->forceFill([
            'status' => $subscription->isUsable() ? Tenant::STATUS_ACTIVE : Tenant::STATUS_SUSPENDED,
        ])->save();
    }
}
