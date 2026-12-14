<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Subscriptions: the billing state of every workspace, and the operator
 * actions that change it.
 *
 * CENTRAL ONLY. Everything here is a Subscription, Plan, Invoice, Tenant or
 * AuditLog - all of which extend CentralModel and are pinned to the `central`
 * connection. No tenant database is opened, so no employee, attendance or
 * payroll record can surface on this screen.
 *
 * Two rules shape the actions below, and both are about not lying to the
 * customer or to the next operator:
 *
 * 1. STATE TRANSITIONS ARE NOT REIMPLEMENTED HERE. suspend() and reactivate()
 *    delegate to SubscriptionManager, which owns the state machine, writes the
 *    audit entry and syncs the tenant row that tenancy middleware reads. A
 *    second copy of that logic in a controller would drift, and the drift shows
 *    up as a workspace that is suspended in billing but still writable - or
 *    worse, blocked while its billing says it paid.
 *
 * 2. NOTHING IS DESTROYED. There is no delete action on this screen at all. A
 *    subscription is ended by status, an invoice by voiding; suspension
 *    withdraws access and leaves every byte of tenant data where it is, which
 *    is why a customer who pays is fully restored by a status change alone.
 *
 * Plan changes and extensions reuse the shape - and the audit action names -
 * already used by AdminUiController::changePlan/extend, so the history of a
 * subscription reads the same whether the operator started from the workspace
 * page or from here.
 */
class SubscriptionController extends Controller
{
    /** Every status the enum column accepts; also the filter whitelist. */
    private const STATUSES = [
        Subscription::STATUS_TRIALING,
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_PAST_DUE,
        Subscription::STATUS_SUSPENDED,
        Subscription::STATUS_CANCELLED,
        Subscription::STATUS_EXPIRED,
    ];

    /**
     * Status to pill tone.
     *
     * Defined once and handed to both views: the list and the detail page must
     * never disagree about whether a state is fine or alarming, because an
     * operator who reads "warn" in one place and "bad" in the other stops
     * trusting either.
     */
    private const TONES = [
        Subscription::STATUS_TRIALING => 'info',
        Subscription::STATUS_ACTIVE => 'ok',
        Subscription::STATUS_PAST_DUE => 'warn',
        Subscription::STATUS_SUSPENDED => 'bad',
        Subscription::STATUS_CANCELLED => 'bad',
        Subscription::STATUS_EXPIRED => '',
    ];

    /** Closed states. See refuseIfTerminal(). */
    private const TERMINAL = [
        Subscription::STATUS_CANCELLED,
        Subscription::STATUS_EXPIRED,
    ];

    public function __construct(
        private readonly SubscriptionManager $subscriptions,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'plan' => ['nullable', 'string', 'max:120'],
        ]);

        $planSlug = $request->filled('plan') ? (string) $request->string('plan') : null;

        $subscriptions = Subscription::query()
            ->with('plan')
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->string('status')))
            // Filtered by slug rather than id because the overview links here
            // with ?plan=<slug>, and a slug survives a plan being re-seeded.
            // An unknown slug matches nothing, which the empty state explains -
            // better than silently ignoring the filter and showing everything.
            ->when($planSlug !== null, fn ($q) => $q->whereIn('plan_id', Plan::where('slug', $planSlug)->pluck('id')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('central.admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            // One keyed lookup for the whole page instead of a query per row.
            // Subscription declares no tenant relation - the key is a subdomain
            // string, not a foreign id - so the join is done here.
            'tenants' => Tenant::whereIn('id', $subscriptions->pluck('tenant_id'))->get()->keyBy('id'),
            'plans' => Plan::orderBy('sort_order')->get(),
            'statuses' => self::STATUSES,
            'tones' => self::TONES,
            'planSlug' => $planSlug,
            'counts' => Subscription::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')->pluck('total', 'status'),
            // "In grace" is not a status. It is past_due with time left on the
            // clock, and it is the whole difference between a customer who is
            // still working and one who is locked out - so it gets counted and
            // shown separately from the raw status tally.
            'inGraceCount' => Subscription::where('status', Subscription::STATUS_PAST_DUE)
                ->whereNotNull('grace_ends_at')
                ->where('grace_ends_at', '>', now())
                ->count(),
        ]);
    }

    public function show(string $subscriptionId): View
    {
        $subscription = Subscription::with('plan')->findOrFail($subscriptionId);

        return view('central.admin.subscriptions.show', [
            'subscription' => $subscription,
            'tenant' => Tenant::find($subscription->tenant_id),
            'plans' => $this->assignablePlans($subscription),
            'invoices' => $subscription->invoices()->latest('id')->limit(50)->get(),
            // This subscription's own slice of the tamper-evidence trail, read
            // only. Nothing on this screen may write to it except through
            // AuditLog::record().
            'activity' => AuditLog::where('target_type', Subscription::class)
                ->where('target_id', (string) $subscription->id)
                ->latest('id')->limit(25)->get(),
            'tones' => self::TONES,
            'terminal' => in_array($subscription->status, self::TERMINAL, true),
            'inGrace' => $subscription->status === Subscription::STATUS_PAST_DUE
                && $subscription->grace_ends_at?->isFuture(),
        ]);
    }

    // ------------------------------------------------------------------
    // Lifecycle actions. Each validates, refuses out loud when the action
    // makes no sense for the current state, delegates, and redirects back
    // with plain language about what actually happened.
    // ------------------------------------------------------------------

    public function changePlan(Request $request, string $subscriptionId): RedirectResponse
    {
        $request->validate(['plan_id' => ['required', 'integer']]);

        $subscription = Subscription::findOrFail($subscriptionId);

        if ($refusal = $this->refuseIfTerminal($subscription)) {
            return $refusal;
        }

        /*
         * Resolved through the model rather than an `exists` validation rule.
         * Validation runs against the DEFAULT connection, which under
         * database-per-tenant is whatever tenant is resolved; `plans` lives
         * only in central. Plan extends CentralModel, so this lookup is pinned
         * to the right database by construction.
         */
        $to = Plan::find($request->integer('plan_id'));

        if (! $to) {
            return back()->with('error', 'That plan no longer exists.');
        }

        $from = $subscription->plan;

        if ($from?->id === $to->id) {
            return back()->with('error', "This subscription is already on {$to->name}.");
        }

        $subscription->forceFill(['plan_id' => $to->id])->save();

        AuditLog::record('subscription.plan_changed', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['plan' => $from?->slug],
            'after' => ['plan' => $to->slug],
        ]);

        // No proration and no charge: money movement belongs to the gateway,
        // not to an operator panel acting implicitly.
        return back()->with('status', "Plan changed to {$to->name}. Billing applies from the next cycle.");
    }

    public function extend(Request $request, string $subscriptionId): RedirectResponse
    {
        $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $subscription = Subscription::findOrFail($subscriptionId);

        if ($refusal = $this->refuseIfTerminal($subscription)) {
            return $refusal;
        }

        $days = $request->integer('days');
        $before = $subscription->current_period_end;

        // Same arithmetic as AdminUiController::extend: extend from the end of
        // the current period when there is one left, otherwise from now, so
        // granting 30 days to a lapsed workspace never silently backdates.
        $subscription->forceFill([
            'current_period_end' => ($before?->isFuture() ? $before : now())->addDays($days),
            'status' => Subscription::STATUS_ACTIVE,
            'grace_ends_at' => null,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();

        // The tenant row is what tenancy middleware reads on every request, so
        // it has to follow the subscription or the workspace stays blocked
        // despite being paid up.
        Tenant::find($subscription->tenant_id)?->forceFill(['status' => Tenant::STATUS_ACTIVE])->save();

        AuditLog::record('subscription.extended', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'description' => (string) $request->string('reason'),
            'before' => ['period_end' => $before?->toIso8601String()],
            'after' => ['period_end' => $subscription->current_period_end?->toIso8601String()],
        ]);

        return back()->with('status', "Extended by {$days} day(s). Access restored to ".
            $subscription->current_period_end->toDateString().'.');
    }

    public function suspend(Request $request, string $subscriptionId): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $subscription = Subscription::findOrFail($subscriptionId);

        if ($refusal = $this->refuseIfTerminal($subscription)) {
            return $refusal;
        }

        if ($subscription->status === Subscription::STATUS_SUSPENDED) {
            return back()->with('error', 'This subscription is already suspended.');
        }

        // Delegated, never re-implemented: SubscriptionManager::suspend() also
        // writes the audit entry and syncs the tenant status. See rule 1 in the
        // class docblock.
        $this->subscriptions->suspend($subscription, (string) $request->string('reason'));

        return back()->with('status', 'Suspended. Access is withdrawn; all data is retained, reads keep working and writes are blocked.');
    }

    public function reactivate(string $subscriptionId): RedirectResponse
    {
        $subscription = Subscription::findOrFail($subscriptionId);

        if ($refusal = $this->refuseIfTerminal($subscription)) {
            return $refusal;
        }

        if ($subscription->status === Subscription::STATUS_ACTIVE) {
            return back()->with('error', 'This subscription is already active.');
        }

        $this->subscriptions->reactivate($subscription);

        return back()->with('status', 'Reactivated. Full access is restored immediately - nothing had to be rebuilt, because nothing was removed.');
    }

    public function issueInvoice(string $subscriptionId): RedirectResponse
    {
        $subscription = Subscription::with('plan')->findOrFail($subscriptionId);

        if ($refusal = $this->refuseIfTerminal($subscription)) {
            return $refusal;
        }

        if (! $subscription->plan) {
            return back()->with('error', 'This subscription has no plan, so there is no price to bill.');
        }

        /*
         * One open invoice at a time.
         *
         * The checkout page used to mint a fresh invoice on every visit, so a
         * customer who had already paid was asked to pay again and the invoice
         * table grew a row per page view. A button that raises invoices is the
         * same trap with a human finger on it - and the only way back is to
         * void, because invoices are financial records and are never deleted.
         * Cheaper to refuse.
         */
        /*
         * The check and the write run in one transaction with the subscription
         * row locked. Read-then-write here is not a theoretical race: a
         * double-clicked button is enough for both requests to see no open
         * invoice and both to raise one, and the only way back is to void -
         * invoices are financial records and are never deleted.
         */
        $result = DB::connection('central')->transaction(function () use ($subscription) {
            $subscription = Subscription::whereKey($subscription->getKey())
                ->lockForUpdate()->firstOrFail();

            $open = $subscription->invoices()->where('status', 'open')->latest('id')->first();

            if ($open) {
                return "Invoice {$open->number} is still open. Collect or void it before issuing another.";
            }

            return $this->subscriptions->issueInvoice($subscription);
        });

        if (is_string($result)) {
            return back()->with('error', $result);
        }

        $invoice = $result;

        // issueInvoice() is a plain factory with no audit call of its own -
        // its usual caller is the checkout flow, where the webhook records the
        // money movement. Raising a billing document by hand is an operator
        // action, so it gets its own entry.
        AuditLog::record('invoice.issued', [
            'tenant_id' => $subscription->tenant_id,
            'target_type' => Invoice::class,
            'target_id' => (string) $invoice->id,
            'description' => 'Issued manually from the operator console.',
            'after' => [
                'number' => $invoice->number,
                'subscription_id' => $subscription->id,
                'total' => (string) $invoice->total,
                'currency' => $invoice->currency,
                'due_at' => $invoice->due_at?->toIso8601String(),
            ],
        ]);

        return back()->with('status', "Invoice {$invoice->number} issued for ".
            number_format((float) $invoice->total, 2).' '.$invoice->currency.'. Nothing has been charged.');
    }

    /**
     * Plans an operator may move this subscription onto.
     *
     * Active plans, plus the subscription's own plan even when that plan has
     * been retired. Without the second part a grandfathered customer's plan is
     * simply absent from the select, so the browser renders the FIRST option as
     * though it were current - and one careless submit migrates them off the
     * price they were sold.
     */
    private function assignablePlans(Subscription $subscription)
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        if ($subscription->plan && ! $plans->contains('id', $subscription->plan_id)) {
            $plans->prepend($subscription->plan);
        }

        return $plans;
    }

    /**
     * Refuse to mutate a cancelled or expired subscription.
     *
     * Those are closed history, not live billing state. Extending or
     * reactivating one by side effect would leave an audit trail reading as
     * though the subscription had never ended, which is exactly the kind of
     * quiet rewrite the trail exists to prevent. The honest record is a new
     * subscription; either way the old row - and the tenant's data - stays.
     */
    private function refuseIfTerminal(Subscription $subscription): ?RedirectResponse
    {
        if (! in_array($subscription->status, self::TERMINAL, true)) {
            return null;
        }

        return back()->with('error', "This subscription is {$subscription->status} and is kept as a historical record. "
            .'Start a new subscription for this workspace instead.');
    }
}
