<?php

namespace App\Http\Controllers\Central\Admin;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Models\Central\WebhookEvent;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Inbound gateway webhooks, as seen from the operator console. CENTRAL only.
 *
 * `webhook_events` is the idempotency ledger: one row per delivery the platform
 * accepted, claimed by a unique (gateway, event_id) so a redelivery can never
 * charge or extend twice. That guarantee is the reason this screen is shaped
 * the way it is.
 *
 * The stored payload is EVIDENCE of what the provider actually sent, so nothing
 * here writes it back - not on replay, not anywhere. There is no delete either:
 * removing a row would remove the claim, and the provider's next retry of that
 * same event id would then be accepted as new and applied a second time. A
 * "tidy up old webhooks" button is a double-charge button.
 *
 * What an operator does get is REPLAY, for the one case the intake path leaves
 * behind: WebhookController answers a processing failure with a 500 so the
 * provider retries, but the claim row already exists, so every retry is
 * correctly rejected as a duplicate and the effect is never applied. That event
 * is stuck until someone re-applies it by hand once the cause is fixed. Replay
 * is that hand, with guard rails - see replayability().
 */
class WebhookEventController extends Controller
{
    /** Mirrors the `status` enum on the webhook_events table. */
    private const STATUSES = ['received', 'processed', 'failed', 'ignored'];

    /** Statuses whose processing never completed, and so may be re-applied. */
    private const REPLAYABLE = ['failed', 'received'];

    /**
     * How long a `received` event is assumed to still be in flight.
     *
     * `received` means claimed but not finished, which covers both "the handler
     * died" and "the handler is running right now". Replaying the second case
     * applies the effect twice, and the two are indistinguishable from a row.
     * Age is the only signal available, so recent ones are left alone.
     */
    private const IN_FLIGHT_MINUTES = 5;

    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SubscriptionManager $subscriptions,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'gateway' => ['nullable', 'string', 'max:64'],
            'type' => ['nullable', 'string', 'max:128'],
        ]);

        $events = WebhookEvent::query()
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['gateway'] ?? null, fn ($q, $v) => $q->where('gateway', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('event_type', $v))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('central.admin.webhooks.index', [
            'events' => $events,

            // Counted across the whole table, not the current filter. The number
            // that matters is the failure backlog, and a filter that hides it
            // would defeat the reason for putting counts on the page at all.
            'counts' => WebhookEvent::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')->pluck('total', 'status'),

            'tenantNames' => Tenant::whereIn('id', $events->pluck('tenant_id')->filter()->unique())
                ->pluck('name', 'id'),

            'statuses' => self::STATUSES,
            'gateways' => WebhookEvent::query()->select('gateway')->distinct()->orderBy('gateway')->pluck('gateway'),
            'types' => WebhookEvent::query()->select('event_type')->whereNotNull('event_type')
                ->distinct()->orderBy('event_type')->pluck('event_type'),
        ]);
    }

    public function show(WebhookEvent $event): View
    {
        [$canReplay, $refusal] = $this->replayability($event);

        return view('central.admin.webhooks.show', [
            'event' => $event,
            'payload' => $this->readablePayload($event),
            'tenant' => $event->tenant_id ? Tenant::find($event->tenant_id) : null,
            'canReplay' => $canReplay,
            'refusal' => $refusal,

            /*
             * The delivery history. `attempts` and `processed_at` say what the
             * intake path did; these entries say what an operator did. Together
             * they are the whole story of how this event reached its state, and
             * the audit half of it cannot be edited from anywhere in the app.
             */
            'activity' => AuditLog::where('target_type', WebhookEvent::class)
                ->where('target_id', (string) $event->id)
                ->latest('id')->limit(50)->get(),
        ]);
    }

    /**
     * Re-apply a stored event whose processing never completed.
     *
     * The payload is read, never written. Everything that changes - the
     * subscription period, the invoice, the payment row - is changed by
     * SubscriptionManager, exactly as it would be by a live delivery.
     */
    public function replay(Request $request, WebhookEvent $event): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        [$canReplay, $refusal] = $this->replayability($event);

        if (! $canReplay) {
            return back()->with('error', $refusal);
        }

        $reason = $request->string('reason')->toString();
        $before = [
            'status' => $event->status,
            'attempts' => $event->attempts,
            'error' => $event->error,
        ];

        /*
         * Rebuilt from the STORED payload, never from anything the operator can
         * type: the gateway's signature was verified when this event was first
         * accepted, and it cannot be verified again here because the raw body
         * and headers were not kept. Confining replay to bytes we already
         * accepted is what stops this screen from becoming a way to hand-write
         * a payment event.
         */
        $delivery = Request::create('/', 'POST', $event->payload ?? []);
        $tenantId = $event->tenant_id ?: $this->gateway->tenantIdFor($delivery);

        /*
         * A payload can name a workspace that does not exist - a typo, or one
         * archived before the event was ever retried. It is dropped here rather
         * than carried forward because both webhook_events.tenant_id and
         * audit_logs.tenant_id are foreign keys onto `tenants`: recording the
         * replay against an unknown id fails the INSERT, and losing the audit
         * entry to a constraint error is a far worse outcome than losing the id.
         * With it null, apply() reports `ignored:no-tenant` and nothing is done.
         */
        if ($tenantId !== null && ! Tenant::whereKey($tenantId)->exists()) {
            $tenantId = null;
        }

        try {
            $outcome = DB::connection('central')->transaction(function () use ($event, $tenantId, $delivery) {
                /*
                 * Re-read the row under a lock and re-check inside the same
                 * transaction that applies the effect and records the result.
                 *
                 * The check above happened against a row read before this
                 * request did anything, so on its own it does not stop a
                 * double-submit - or two operators on the same screen - from
                 * both passing it and both crediting the customer. This is the
                 * replay path's version of the unique index the intake path
                 * relies on, and the status write has to be inside the
                 * transaction too: committing the effect first and marking the
                 * row afterwards leaves exactly the same window open.
                 */
                $locked = WebhookEvent::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

                if (! in_array($locked->status, self::REPLAYABLE, true)) {
                    return 'ignored:already-applied';
                }

                $result = $this->apply($locked, $tenantId, $delivery);

                if (! str_starts_with($result, 'ignored:')) {
                    $locked->markProcessed($tenantId);
                }

                return $result;
            });

            // The status was written on the locked copy inside the transaction.
            $event->refresh();
        } catch (Throwable $e) {
            $event->markFailed($e->getMessage());

            AuditLog::record('webhook.replay_failed', [
                'tenant_id' => $tenantId,
                'target_type' => WebhookEvent::class,
                'target_id' => (string) $event->id,
                'description' => $reason,
                'before' => $before,
                'after' => ['status' => $event->status, 'error' => $e->getMessage()],
            ]);

            return back()->with('error', 'Replay failed: '.$e->getMessage());
        }

        /*
         * An `ignored:*` outcome means nothing was applied - no tenant on the
         * payload, no live subscription, or no handler for the type. The status
         * is deliberately left alone: marking it processed would claim an effect
         * that did not happen, and would lock the event out of a later replay
         * once the missing piece exists.
         */
        if (str_starts_with($outcome, 'ignored:')) {
            AuditLog::record('webhook.replay_ignored', [
                'tenant_id' => $tenantId,
                'target_type' => WebhookEvent::class,
                'target_id' => (string) $event->id,
                'description' => $reason,
                'before' => $before,
                'after' => ['status' => $event->status, 'outcome' => $outcome],
            ]);

            return back()->with('error', "Nothing to apply ({$outcome}). The event was left unchanged.");
        }

        AuditLog::record('webhook.replayed', [
            'tenant_id' => $tenantId,
            'target_type' => WebhookEvent::class,
            'target_id' => (string) $event->id,
            'description' => $reason,
            'before' => $before,
            'after' => ['status' => $event->status, 'outcome' => $outcome],
        ]);

        return back()->with('status', "Replayed. Outcome: {$outcome}.");
    }

    /**
     * Whether this event may be applied again, and in plain language why not.
     *
     * Used both to decide the POST and to decide whether the button is drawn,
     * so the page can never offer an action the controller would refuse.
     *
     * @return array{0: bool, 1: ?string}
     */
    private function replayability(WebhookEvent $event): array
    {
        if (! in_array($event->status, self::REPLAYABLE, true)) {
            return [false, match ($event->status) {
                // recordPaymentSucceeded() extends the period and writes a
                // payment row. Running it twice credits the customer twice for
                // money that only moved once.
                'processed' => 'This event has already been applied. Replaying it would extend the '
                    .'subscription again and write a second payment row for money that only moved once.',
                'ignored' => 'This event was deliberately not applied — there was nothing for it to '
                    .'act on. Replaying it would not change that.',
                default => 'Only an event whose processing never completed can be replayed.',
            }];
        }

        if ($event->gateway !== $this->gateway->name()) {
            return [false, "This event was delivered by the “{$event->gateway}” gateway, but "
                ."“{$this->gateway->name()}” is the one configured. Another provider's payload would be "
                .'read with the wrong rules, so it is not replayed.'];
        }

        if (blank($event->payload)) {
            return [false, 'No payload was stored with this event, so there is nothing to apply.'];
        }

        if ($event->status === 'received' && $event->created_at?->gt(now()->subMinutes(self::IN_FLIGHT_MINUTES))) {
            return [false, 'The original delivery may still be in flight. Replaying now risks applying '
                .'it twice — try again in a few minutes.'];
        }

        return [true, null];
    }

    /**
     * Translate a stored event into the one domain call it stands for.
     *
     * Intentionally the same thin mapping as WebhookController::apply(): all of
     * the real work - period maths, grace, payment rows, tenant status - lives
     * in SubscriptionManager, which audits itself. The two mappings have to grow
     * together whenever the event vocabulary does.
     *
     * Returns a short outcome string; anything prefixed `ignored:` means the
     * event was understood but had nothing to act on.
     */
    private function apply(WebhookEvent $event, ?string $tenantId, Request $delivery): string
    {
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
         * Asked of the GATEWAY, exactly as the intake path does.
         *
         * This used to read a top-level `invoice_id` off the payload - a shape
         * only the old simulated gateway ever sent. Stripe puts it in
         * `data.object.metadata`, so every replayed Stripe payment fell through
         * to "newest open invoice" and could settle the wrong one.
         */
        $invoiceId = $this->gateway->invoiceIdFor($delivery);

        // Scoped to the tenant the event names, so a payload pointing at another
        // tenant's invoice number cannot settle that tenant's invoice.
        $invoice = $invoiceId
            ? Invoice::where('tenant_id', $tenantId)->find($invoiceId)
            : Invoice::where('tenant_id', $tenantId)->where('status', 'open')->latest('id')->first();

        return match ($event->event_type) {
            PaymentGateway::EVENT_PAYMENT_SUCCEEDED => $this->paid($event, $subscription, $invoice),
            PaymentGateway::EVENT_PAYMENT_FAILED => $this->failed($event, $subscription, $invoice),
            PaymentGateway::EVENT_SUBSCRIPTION_CANCELLED => $this->cancelled($subscription),
            default => 'ignored:unknown-type',
        };
    }

    private function paid(WebhookEvent $event, Subscription $subscription, ?Invoice $invoice): string
    {
        $this->subscriptions->recordPaymentSucceeded($subscription, $invoice, [
            'gateway' => $event->gateway,
        ]);

        return 'payment.succeeded';
    }

    private function failed(WebhookEvent $event, Subscription $subscription, ?Invoice $invoice): string
    {
        $this->subscriptions->recordPaymentFailed($subscription, [
            'gateway' => $event->gateway,
            'invoice_id' => $invoice?->id,
            'amount' => $invoice?->total ?? 0,
            'currency' => $invoice?->currency ?? config('billing.default_currency'),
        ]);

        // Not an immediate suspension, same as the live path: the grace period
        // and the retry budget decide that, swept by sweepExpired().
        return 'payment.failed';
    }

    private function cancelled(Subscription $subscription): string
    {
        $this->subscriptions->suspend($subscription, 'Cancelled at the payment provider.');

        return 'subscription.cancelled';
    }

    /**
     * The payload, pretty-printed for reading.
     *
     * Credential-shaped keys are masked on the way out. The stored row is
     * untouched - this only decides what the page renders - but gateway
     * payloads carry signatures, tokens and card metadata, and a browsable dump
     * of those on an admin page is a quiet credential leak.
     */
    private function readablePayload(WebhookEvent $event): string
    {
        $payload = $event->payload;

        if (blank($payload)) {
            return '';
        }

        return json_encode(
            $this->mask((array) $payload),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        ) ?: '';
    }

    /** Recursively mask credential-shaped keys, matched as substrings. */
    private function mask(array $payload): array
    {
        $needles = ['password', 'secret', 'token', 'signature', 'api_key', 'apikey', 'cvv', 'card_number'];

        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->mask($value);

                continue;
            }

            foreach ($needles as $needle) {
                if (str_contains(strtolower((string) $key), $needle)) {
                    $payload[$key] = '••••••••';

                    break;
                }
            }
        }

        return $payload;
    }
}
