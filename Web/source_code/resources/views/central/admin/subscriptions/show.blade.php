@extends('central.layout')

@use('App\Models\Central\Subscription')

@section('title', $tenant?->name ?: $subscription->tenant_id)
@section('subtitle', ($subscription->plan?->name ?? 'No plan').' · subscription #'.$subscription->id)
@section('breadcrumb')
    <a href="{{ route('central.admin.ui.dashboard') }}">Overview</a> &rsaquo;
    <a href="{{ route('central.admin.subscriptions.index') }}">Subscriptions</a> &rsaquo;
    {{ $subscription->tenant_id }}
@endsection

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.subscriptions.index') }}">All subscriptions</a>
    <a class="btn ghost" href="{{ route('central.admin.ui.tenant', $subscription->tenant_id) }}">Open workspace</a>
@endsection

@section('content')

    {{-- What state means for the customer, in the customer's terms. An operator
         about to phone them needs this before any of the numbers below. --}}
    @if ($subscription->status === Subscription::STATUS_SUSPENDED)
        <div class="note bad">
            <strong>Access withdrawn.</strong>
            Writes are blocked. Every record this workspace has is still in its database &mdash;
            reads keep working, nothing was deleted, and reactivating restores full access
            immediately with no rebuild.
            @if ($subscription->suspension_reason)
                <br><span class="muted">Reason: {{ $subscription->suspension_reason }}</span>
            @endif
        </div>
    @elseif ($inGrace)
        <div class="note warn">
            <strong>Payment failed &mdash; still working.</strong>
            {{ $subscription->dunning_attempts }} attempt(s) so far. The workspace keeps full
            access until {{ $subscription->grace_ends_at->toDayDateTimeString() }}
            ({{ $subscription->grace_ends_at->diffForHumans() }}), then the nightly sweep suspends it.
        </div>
    @elseif ($subscription->status === Subscription::STATUS_PAST_DUE)
        <div class="note bad">
            <strong>Grace period has run out.</strong>
            The next sweep will suspend this subscription. Suspension blocks writes only &mdash;
            no data is removed.
        </div>
    @elseif ($terminal)
        <div class="note">
            <strong>Closed.</strong>
            This subscription is {{ $subscription->status }} and is kept as a historical record.
            It is never deleted, and lifecycle actions are disabled on it &mdash; a new subscription
            is the honest way to bill this workspace again.
        </div>
    @elseif ($subscription->onTrial())
        <div class="note">
            <strong>On trial</strong> until {{ $subscription->trial_ends_at->toDayDateTimeString() }}
            ({{ $subscription->trial_ends_at->diffForHumans() }}). It suspends automatically if the
            trial ends without a payment method.
        </div>
    @endif

    <div class="card">
        <h2>
            Subscription
            <span class="rt"><span class="tag {{ $tones[$subscription->status] ?? '' }}">
                {{ str_replace('_', ' ', $subscription->status) }}
            </span></span>
        </h2>

        <dl class="kv">
            <dt>Workspace</dt>
            <dd>
                <a href="{{ route('central.admin.ui.tenant', $subscription->tenant_id) }}">
                    {{ $tenant?->name ?: $subscription->tenant_id }}
                </a>
                <code>{{ $subscription->tenant_id }}</code>
                @if ($tenant)
                    <span class="tag {{ $tenant->isUsable() ? 'ok' : 'bad' }}">{{ $tenant->status }}</span>
                @else
                    <span class="tag bad">workspace record missing</span>
                @endif
            </dd>

            <dt>Plan</dt>
            <dd>
                @if ($subscription->plan)
                    <strong>{{ $subscription->plan->name }}</strong>
                    <code>{{ $subscription->plan->slug }}</code>
                    <div class="muted">
                        {{ number_format((float) $subscription->plan->price, 2) }}
                        {{ $subscription->plan->currency }} / {{ $subscription->plan->interval }}
                        @unless ($subscription->plan->is_active) &middot; retired plan @endunless
                    </div>
                @else
                    <span class="muted">None</span>
                @endif
            </dd>

            <dt>Access</dt>
            <dd>
                @if ($subscription->isUsable())
                    <span class="tag ok">reads and writes</span>
                @else
                    <span class="tag bad">writes blocked</span>
                    <span class="muted">data retained in full</span>
                @endif
            </dd>

            <dt>Current period</dt>
            <dd>
                {{ $subscription->current_period_start?->toDateString() ?? '—' }}
                &rarr;
                {{ $subscription->current_period_end?->toDateString() ?? '—' }}
                @if ($subscription->current_period_end)
                    <span class="muted">({{ $subscription->current_period_end->diffForHumans() }})</span>
                @endif
            </dd>

            <dt>Trial ends</dt>
            <dd>
                @if ($subscription->trial_ends_at)
                    {{ $subscription->trial_ends_at->toDateString() }}
                    <span class="muted">{{ $subscription->trial_ends_at->diffForHumans() }}</span>
                @else
                    <span class="faint">&mdash;</span>
                @endif
            </dd>

            <dt>Grace ends</dt>
            <dd>
                @if ($subscription->grace_ends_at)
                    {{ $subscription->grace_ends_at->toDateString() }}
                    <span class="muted">{{ $subscription->grace_ends_at->diffForHumans() }}</span>
                @else
                    <span class="faint">&mdash;</span>
                @endif
            </dd>

            <dt>Failed payments</dt>
            <dd>{{ $subscription->dunning_attempts }}</dd>

            <dt>Suspended</dt>
            <dd>
                @if ($subscription->suspended_at)
                    {{ $subscription->suspended_at->toDayDateTimeString() }}
                    <div class="muted">{{ $subscription->suspension_reason ?: 'No reason recorded.' }}</div>
                @else
                    <span class="faint">&mdash;</span>
                @endif
            </dd>

            <dt>Cancelled</dt>
            <dd>{{ $subscription->cancelled_at?->toDayDateTimeString() ?? '—' }}</dd>

            <dt>Gateway</dt>
            <dd>
                {{ $subscription->gateway ?: 'none' }}
                @if ($subscription->gateway_subscription_id)
                    <code>{{ $subscription->gateway_subscription_id }}</code>
                @endif
            </dd>

            <dt>Created</dt>
            <dd>
                {{ $subscription->created_at?->toDayDateTimeString() ?? '—' }}
                @if ($subscription->created_at)
                    <span class="muted">{{ $subscription->created_at->diffForHumans() }}</span>
                @endif
            </dd>
        </dl>
    </div>

    @unless ($terminal)
        <div class="card">
            <h2>Lifecycle</h2>

            <form method="POST" action="{{ route('central.admin.subscriptions.plan', $subscription->id) }}"
                  style="margin-bottom:18px">
                @csrf
                <div class="row">
                    <div>
                        <label for="plan_id">Change plan</label>
                        <select name="plan_id" id="plan_id">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected($subscription->plan_id === $plan->id)>
                                    {{ $plan->name }} &mdash;
                                    {{ number_format((float) $plan->price, 2) }} {{ $plan->currency }}
                                    / {{ $plan->interval }}@unless ($plan->is_active) (retired)@endunless
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tight"><button type="submit">Change plan</button></div>
                </div>
                <p class="muted" style="margin:6px 0 0">
                    No proration and no charge &mdash; billing applies from the next cycle.
                </p>
            </form>

            <form method="POST" action="{{ route('central.admin.subscriptions.extend', $subscription->id) }}"
                  style="margin-bottom:18px">
                @csrf
                <div class="row">
                    <div class="tight" style="min-width:120px">
                        <label for="days">Extend (days)</label>
                        <input type="number" name="days" id="days" value="30" min="1" max="365" required>
                    </div>
                    <div>
                        <label for="reason_extend">Reason <span class="hint">recorded in the audit log</span></label>
                        <input type="text" name="reason" id="reason_extend" maxlength="500" required
                               placeholder="e.g. goodwill after migration, paid by bank transfer">
                    </div>
                    <div class="tight"><button type="submit" class="ghost">Extend</button></div>
                </div>
                <p class="muted" style="margin:6px 0 0">
                    Moves the period end and restores access. Nothing is charged.
                </p>
            </form>

            <form method="POST" action="{{ route('central.admin.subscriptions.invoice', $subscription->id) }}"
                  data-confirm="Issue a new invoice for this subscription? Invoices are financial records — an incorrect one can only be voided, never deleted."
                  style="margin-bottom:18px">
                @csrf
                <div class="row">
                    <div class="tight"><button type="submit" class="ghost">Issue invoice</button></div>
                    <div>
                        <p class="muted" style="margin:0">
                            Raises an open invoice for the current period at the plan price.
                            Refused while an invoice is already open, so a workspace is never
                            billed twice for the same period.
                        </p>
                    </div>
                </div>
            </form>

            @if ($subscription->status === Subscription::STATUS_SUSPENDED)
                <form method="POST" action="{{ route('central.admin.subscriptions.reactivate', $subscription->id) }}">
                    @csrf
                    <button type="submit">Reactivate</button>
                    <p class="muted" style="margin:6px 0 0">
                        Restores writes immediately. Nothing has to be restored or rebuilt,
                        because suspension removed nothing.
                    </p>
                </form>
            @else
                <form method="POST" action="{{ route('central.admin.subscriptions.suspend', $subscription->id) }}"
                      data-confirm="Suspend this subscription? Access is withdrawn immediately — writes stop. No data is deleted and reads keep working.">
                    @csrf
                    <div class="row">
                        <div>
                            <label for="reason_suspend">Suspend &mdash; reason <span class="hint">recorded in the audit log</span></label>
                            <input type="text" name="reason" id="reason_suspend" maxlength="500" required
                                   placeholder="e.g. unpaid after 4 failed attempts, contract terminated">
                        </div>
                        <div class="tight"><button type="submit" class="danger">Suspend</button></div>
                    </div>
                    <p class="muted" style="margin:6px 0 0">
                        Withdraws access, never data. Reads keep working so the customer can still
                        see and export their records, writes are blocked, and nothing is deleted.
                    </p>
                </form>
            @endif
        </div>
    @endunless

    <div class="card flush">
        <h2 style="padding:16px 18px 12px">Invoices</h2>
        <div class="wrap">
            <table>
                @php
                    // Presentation only: an open invoice is a prompt, a void one is
                    // history, an uncollectible one is a problem.
                    $invoiceTones = [
                        'draft' => 'info', 'open' => 'warn', 'paid' => 'ok',
                        'void' => '', 'uncollectible' => 'bad',
                    ];
                @endphp
                <thead>
                    <tr>
                        <th>Number</th><th>Status</th><th class="num">Total</th>
                        <th>Period</th><th>Due</th><th>Paid</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr>
                            <td>
                                {{-- The invoices screen owns its own route; guarded so this
                                     page still renders if that module is not registered. --}}
                                @if (Route::has('central.admin.invoices.show'))
                                    <a href="{{ route('central.admin.invoices.show', $inv->id) }}"><code>{{ $inv->number }}</code></a>
                                @else
                                    <code>{{ $inv->number }}</code>
                                @endif
                            </td>
                            <td><span class="tag {{ $invoiceTones[$inv->status] ?? '' }}">{{ $inv->status }}</span></td>
                            <td class="num">{{ number_format((float) $inv->total, 2) }} {{ $inv->currency }}</td>
                            <td class="muted">
                                {{ $inv->period_start?->toDateString() ?? '—' }}
                                &rarr;
                                {{ $inv->period_end?->toDateString() ?? '—' }}
                            </td>
                            <td class="muted">{{ $inv->due_at?->toDateString() ?? '—' }}</td>
                            <td class="muted">{{ $inv->paid_at?->toDateString() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty"><div class="big">▦</div>No invoices raised for this subscription.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="muted" style="padding:0 18px 16px;margin:10px 0 0;font-size:12.5px">
            Invoices are financial records: they are never deleted here, only voided.
        </p>
    </div>

    <div class="card flush">
        <h2 style="padding:16px 18px 12px">
            History
            <span class="rt muted" style="font-size:12.5px">append-only, last 25</span>
        </h2>
        <div class="wrap">
            <table>
                <thead><tr><th>When</th><th>Action</th><th>Operator</th><th>Note</th></tr></thead>
                <tbody>
                    @forelse ($activity as $log)
                        <tr>
                            <td class="muted">
                                {{ $log->created_at?->toDayDateTimeString() }}
                                <div class="faint">{{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td><span class="tag">{{ $log->action }}</span></td>
                            <td class="muted">{{ $log->superAdmin?->email ?? 'system' }}</td>
                            <td class="muted">
                                {{ $log->description ? \Illuminate\Support\Str::limit($log->description, 90) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty"><div class="big">☰</div>Nothing recorded against this subscription yet.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
