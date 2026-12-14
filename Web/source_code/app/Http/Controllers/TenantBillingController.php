<?php

namespace App\Http\Controllers;

use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\PlanLimitEnforcer;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * A workspace managing its own subscription. TENANT-facing.
 *
 * Reads and writes CENTRAL billing tables while running inside a tenant
 * request, which is the unusual part of this controller and the thing to be
 * careful about: every model here extends CentralModel, so the connection is
 * pinned by name and none of it follows the tenant connection. Every query is
 * additionally constrained to `tenant()` - a workspace must never be able to
 * see, let alone change, another company's subscription.
 *
 * What it deliberately cannot do:
 *
 *  - Take a payment. That happens on the central checkout, where Stripe's
 *    hosted page and the verified webhook live. A form submit inside a tenant
 *    app is not a place money should move.
 *  - Reach itself when the workspace is suspended. EnsureTenantIsActive blocks
 *    the whole app first, which is why recovery is an operator action or a
 *    payment through the central link, not a page in here.
 */
class TenantBillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionManager $subscriptions,
        private readonly PlanLimitEnforcer $limits,
    ) {}

    public function index()
    {
        $tenant = $this->tenantOrFail();
        $subscription = $this->subscriptions->activeFor($tenant)?->load('plan');

        return view('billing.index', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'plans' => Plan::where('is_active', true)->where('is_public', true)
                ->orderBy('sort_order')->orderBy('price')->get(),
            'invoices' => Invoice::where('tenant_id', $tenant->id)
                ->latest('id')->limit(12)->get(),
            'usage' => [
                'employees' => $this->limits->usage('employees'),
                'branches' => $this->limits->usage('branches'),
            ],
            'checkoutUrl' => 'https://'.config('tenancy_domains.root').'/checkout/'.$tenant->id,
        ]);
    }

    /**
     * Move to a different plan.
     *
     * Takes effect from the next cycle and charges nothing now: money movement
     * belongs to the gateway, not to a form submit. That also means an upgrade
     * does not unlock a higher limit until it is paid for - stated plainly in
     * the UI rather than left to be discovered.
     */
    public function changePlan(Request $request)
    {
        $tenant = $this->tenantOrFail();

        $data = $request->validate([
            'plan' => ['required', 'string', 'exists:central.plans,slug'],
        ]);

        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return back()->with('error', _trans('common.This workspace has no subscription.'));
        }

        $target = Plan::where('slug', $data['plan'])
            ->where('is_active', true)->where('is_public', true)->first();

        if (! $target) {
            return back()->with('error', _trans('common.That plan is not available.'));
        }

        if ($target->id === $subscription->plan_id) {
            return back()->with('error', _trans('common.You are already on that plan.'));
        }

        /*
         * A downgrade that the workspace has already outgrown is refused, with
         * the numbers.
         *
         * Allowing it would leave a company instantly over its cap: every
         * subsequent attempt to add an employee refused, and no explanation
         * connecting that to a plan change made days earlier. Better to refuse
         * now and say why.
         */
        if ($breach = $this->wouldBreachLimits($target)) {
            return back()->with('error', $breach);
        }

        $from = $subscription->plan;

        $subscription->forceFill(['plan_id' => $target->id])->save();

        AuditLog::record('subscription.plan_changed', [
            'tenant_id' => $tenant->id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['plan' => $from?->slug],
            'after' => ['plan' => $target->slug],
            'description' => 'Changed by the workspace itself ('
                .(Auth::user()->email ?? 'unknown').').',
        ]);

        return back()->with('success', _trans('common.Your plan has been changed to').' '
            .$target->name.'. '._trans('common.It applies from your next billing cycle; nothing has been charged now.'));
    }

    /**
     * Stop at the end of the paid period.
     *
     * Not an immediate cancellation: the period is already paid for, so access
     * continues to its end and the card is simply not charged again. Reversible
     * until it lapses, which is why it is a flag rather than a state change.
     */
    public function cancel(Request $request)
    {
        $tenant = $this->tenantOrFail();

        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return back()->with('error', _trans('common.This workspace has no subscription.'));
        }

        if ($subscription->cancel_at_period_end) {
            return back()->with('error', _trans('common.Your subscription is already set to cancel.'));
        }

        DB::connection('central')->transaction(function () use ($subscription, $tenant, $request) {
            $subscription->forceFill(['cancel_at_period_end' => now()])->save();

            AuditLog::record('subscription.cancel_requested', [
                'tenant_id' => $tenant->id,
                'target_type' => Subscription::class,
                'target_id' => (string) $subscription->id,
                'description' => $request->string('reason')->toString()
                    ?: 'Cancelled by the workspace itself.',
                'after' => ['ends_at' => $subscription->current_period_end?->toIso8601String()],
            ]);
        });

        /*
         * Confirm in writing. A cancellation the customer cannot find a record
         * of is one they call support about, and the end date is the single
         * fact they will want to check later.
         */
        app(\App\Services\Platform\PlatformMailer::class)->toTenant(
            $tenant,
            'Your Kafaat subscription is scheduled to end',
            [
                'We have scheduled your subscription to end on '
                    .$subscription->current_period_end?->toFormattedDateString().'.',
                'You keep full access until that date and nothing further will be charged.',
                'After it ends the workspace locks, but nothing is deleted - resubscribing restores everything.',
                'Changed your mind? You can withdraw the cancellation any time before that date.',
            ],
            ['text' => 'Manage your subscription', 'url' => 'https://'.$tenant->primaryDomain().'/admin/settings/billing'],
        );

        return back()->with('success', _trans('common.Your subscription will end on').' '
            .$subscription->current_period_end?->toFormattedDateString().'. '
            ._trans('common.You keep full access until then, and nothing will be charged again.'));
    }

    /**
     * Undo a pending cancellation, while the period is still running.
     */
    public function resume()
    {
        $tenant = $this->tenantOrFail();
        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription?->cancel_at_period_end) {
            return back()->with('error', _trans('common.Your subscription is not scheduled to cancel.'));
        }

        $subscription->forceFill(['cancel_at_period_end' => null])->save();

        AuditLog::record('subscription.cancel_revoked', [
            'tenant_id' => $tenant->id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'description' => 'Cancellation withdrawn by the workspace.',
        ]);

        app(\App\Services\Platform\PlatformMailer::class)->toTenant(
            $tenant,
            'Your Kafaat subscription will continue',
            [
                'The cancellation has been withdrawn. Your subscription continues as normal and will renew on '
                    .$subscription->current_period_end?->toFormattedDateString().'.',
            ],
            ['text' => 'Open your workspace', 'url' => 'https://'.$tenant->primaryDomain()],
        );

        return back()->with('success', _trans('common.Your subscription will continue as normal.'));
    }

    /**
     * Current usage against a candidate plan's caps.
     *
     * Returns a human sentence naming the numbers, or null when the move is
     * safe. NULL limits mean unlimited and never breach.
     */
    private function wouldBreachLimits(Plan $target): ?string
    {
        foreach ([
            'employees' => $target->max_employees,
            'branches' => $target->max_branches,
        ] as $resource => $limit) {
            if ($limit === null) {
                continue;
            }

            $used = $this->limits->usage($resource)['used'];

            if ($used > $limit) {
                return _trans('common.You are using').' '.$used.' '.$resource.', '
                    ._trans('common.but the').' '.$target->name.' '
                    ._trans('common.plan allows').' '.$limit.'. '
                    ._trans('common.Reduce them first, or choose a larger plan.');
            }
        }

        return null;
    }

    /**
     * The central record for the workspace serving this request.
     *
     * Resolved from tenant(), never from user input, so no amount of parameter
     * tampering can reach another company's subscription.
     */
    private function tenantOrFail(): Tenant
    {
        $tenant = tenant();

        abort_unless($tenant instanceof Tenant, 404);

        return $tenant;
    }
}
