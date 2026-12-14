@extends('central.layout')

@section('title', $invoice->number)
@section('subtitle', 'Invoice for ' . $invoice->tenant_id)
@section('breadcrumb')
    <a href="{{ route('central.admin.invoices.index') }}">Invoices</a> &rsaquo; {{ $invoice->number }}
@endsection

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.invoices.index') }}">All invoices</a>
    <a class="btn ghost" href="{{ route('central.admin.ui.tenant', $invoice->tenant_id) }}">Workspace</a>
@endsection

@section('content')

    @php
        $tone = match ($invoice->status) {
            'paid' => 'ok',
            'open' => 'warn',
            'uncollectible' => 'bad',
            'draft' => 'info',
            default => '',
        };
        $money = fn ($amount) => number_format((float) $amount, 2) . ' ' . $invoice->currency;
    @endphp

    @if ($invoice->status === 'void')
        <div class="note warn">
            <strong>This invoice is void.</strong> The amounts below are kept exactly as issued &mdash;
            voiding changes the status and nothing else, so the document still reconciles against
            whatever the customer was sent. If money is owed, issue a new invoice.
        </div>
    @endif

    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(330px,1fr))">

        <div class="card">
            <h2>Invoice <span class="rt"><span class="tag {{ $tone }}">{{ $invoice->status }}</span></span></h2>
            <dl class="kv">
                <dt>Number</dt><dd><code>{{ $invoice->number }}</code></dd>
                <dt>Workspace</dt>
                <dd>
                    <a href="{{ route('central.admin.ui.tenant', $invoice->tenant_id) }}"><code>{{ $invoice->tenant_id }}</code></a>
                    @if ($tenant)<span class="muted">{{ $tenant->name }}</span>@endif
                </dd>
                <dt>Subscription</dt>
                <dd>
                    @if ($subscription)
                        {{ $subscription->plan?->name ?? 'plan removed' }}
                        <span class="tag {{ $subscription->isUsable() ? 'ok' : 'bad' }}">{{ $subscription->status }}</span>
                    @else
                        <span class="muted">&mdash;</span>
                    @endif
                </dd>
                <dt>Period</dt>
                <dd>
                    @if ($invoice->period_start && $invoice->period_end)
                        {{ $invoice->period_start->toDateString() }} &rarr; {{ $invoice->period_end->toDateString() }}
                    @else
                        <span class="muted">&mdash;</span>
                    @endif
                </dd>
                <dt>Issued</dt><dd>{{ $invoice->created_at?->toDayDateTimeString() ?? '—' }}</dd>
                <dt>Due</dt>
                <dd>
                    {{ $invoice->due_at?->toDateString() ?? '—' }}
                    @if ($invoice->status === 'open' && $invoice->due_at?->isPast())
                        <span class="tag bad">overdue</span>
                    @endif
                </dd>
                <dt>Settled</dt><dd>{{ $invoice->paid_at?->toDayDateTimeString() ?? '—' }}</dd>
                <dt>Gateway</dt>
                <dd>
                    {{ $invoice->gateway ?? '—' }}
                    @if ($invoice->gateway_invoice_id)<code>{{ $invoice->gateway_invoice_id }}</code>@endif
                </dd>
            </dl>
        </div>

        <div class="card">
            <h2>Amounts <span class="rt muted">{{ $invoice->currency }}</span></h2>
            <dl class="kv">
                <dt>Subtotal</dt><dd>{{ $money($invoice->subtotal) }}</dd>
                <dt>Tax</dt><dd>{{ $money($invoice->tax) }}</dd>
                <dt>Total</dt><dd><strong>{{ $money($invoice->total) }}</strong></dd>
                <dt>Paid</dt><dd>{{ $money($invoice->amount_paid) }}</dd>
                <dt>Balance</dt>
                <dd>{{ $money((float) $invoice->total - (float) $invoice->amount_paid) }}</dd>
            </dl>

            @if ($invoice->line_items)
                <div class="wrap" style="margin-top:14px">
                    <table>
                        <thead><tr><th>Line item</th><th class="num">Amount</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->line_items as $line)
                                <tr>
                                    <td>{{ data_get($line, 'description', '—') }}</td>
                                    <td class="num">
                                        {{ number_format((float) data_get($line, 'amount', 0), 2) }}
                                        <span class="faint">{{ data_get($line, 'currency', $invoice->currency) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="faint" style="margin:8px 0 0">
                    Snapshot taken when the invoice was issued &mdash; a later plan price change does not rewrite it.
                </p>
            @endif
        </div>
    </div>

    <div class="card flush">
        <h2>Payments</h2>
        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>When</th><th>Status</th><th class="num">Amount</th>
                        <th>Gateway</th><th>Method</th><th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="muted">{{ $payment->processed_at?->toDayDateTimeString() ?? $payment->created_at?->toDayDateTimeString() }}</td>
                            <td>
                                <span class="tag {{ $payment->succeeded() ? 'ok' : ($payment->status === 'failed' ? 'bad' : 'warn') }}">
                                    {{ $payment->status }}
                                </span>
                            </td>
                            <td class="num">{{ number_format((float) $payment->amount, 2) }} <span class="faint">{{ $payment->currency }}</span></td>
                            <td>
                                <code>{{ $payment->gateway }}</code>
                                {{-- Spelled out rather than left to the reader: this row is an
                                     operator's assertion that money arrived elsewhere, not a
                                     capture any processor confirmed. --}}
                                @if ($payment->gateway === $manualGateway)
                                    <span class="tag">recorded by operator</span>
                                @endif
                            </td>
                            <td class="muted">{{ $payment->method ?? '—' }}</td>
                            <td class="muted">
                                {{ $payment->gateway_payment_id ?? data_get($payment->meta, 'reference') ?? '—' }}
                                @if ($payment->failure_message)
                                    <div class="faint">{{ $payment->failure_message }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"><div class="empty">Nothing received against this invoice yet.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Operator actions</h2>

        <div class="note">
            Neither action deletes anything. Voiding moves the status and leaves every amount
            intact; marking paid records a settlement that happened outside the gateway. Both are
            written to the audit log against your account.
        </div>

        @if ($payable)
            <form method="POST" action="{{ route('central.admin.invoices.mark-paid', $invoice) }}"
                  data-confirm="Record this invoice as settled outside the gateway? A payment row will be written against it."
                  style="margin-bottom:18px">
                @csrf
                <div class="fgrid">
                    <div class="fg">
                        <label for="method">How it was settled</label>
                        <select name="method" id="method">
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="cash">Cash</option>
                            <option value="card_terminal">Card terminal</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label for="reference">Reference <span class="hint">optional</span></label>
                        <input type="text" name="reference" id="reference" value="{{ old('reference') }}"
                               placeholder="bank ref, cheque number…">
                    </div>
                    <div class="fg">
                        <label for="reason_paid">Reason <span class="hint">goes in the audit log</span></label>
                        <input type="text" name="reason" id="reason_paid" required value="{{ old('reason') }}"
                               placeholder="e.g. transfer confirmed by finance on 12 Jul">
                    </div>
                </div>
                <div class="row">
                    <div class="tight"><button type="submit">Mark paid</button></div>
                    <div class="muted">
                        Records {{ $money((float) $invoice->total - (float) $invoice->amount_paid) }} against this invoice
                        with gateway <code>{{ $manualGateway }}</code> &mdash; deliberately not a real gateway name, so
                        nobody reconciling a processor's settlement report mistakes it for a capture.
                        The subscription is not touched; extend or reactivate the workspace separately if access is due.
                    </div>
                </div>
            </form>
        @else
            <p class="muted" style="margin:0 0 18px">
                @if ($invoice->status === 'paid')
                    Already paid on {{ $invoice->paid_at?->toDateString() }}.
                @else
                    Voided invoices cannot be marked paid &mdash; issue a new invoice for any amount received.
                @endif
            </p>
        @endif

        @if ($voidable)
            <form method="POST" action="{{ route('central.admin.invoices.void', $invoice) }}"
                  data-confirm="Void this invoice? It stays on record and keeps its amounts, but it will be marked as never collectible.">
                @csrf
                <div class="row">
                    <div>
                        <label for="reason_void">Void &mdash; reason <span class="hint">goes in the audit log</span></label>
                        <input type="text" name="reason" id="reason_void" required
                               placeholder="e.g. issued in error, duplicate of INV-202607-XXXX">
                    </div>
                    <div class="tight"><button type="submit" class="danger">Void invoice</button></div>
                </div>
            </form>
        @else
            <p class="muted" style="margin:0">
                @if ($invoice->status === 'void')
                    Already void.
                @elseif ($invoice->status === 'paid')
                    A paid invoice cannot be voided. Refund it through the gateway; the refund is recorded here.
                @else
                    Payments are recorded against this invoice, so it cannot be voided. Refund or reallocate them first.
                @endif
            </p>
        @endif
    </div>

    <div class="card flush">
        {{-- Read-only. Audit rows are the tamper-evidence trail, so this console
             offers no way to create, edit or remove one. --}}
        <h2>Audit trail <span class="rt faint">read only</span></h2>
        <div class="wrap">
            <table>
                <thead><tr><th>When</th><th>Action</th><th>Operator</th><th>Note</th></tr></thead>
                <tbody>
                    @forelse ($activity as $log)
                        <tr>
                            <td class="muted">{{ $log->created_at?->toDayDateTimeString() }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="muted">{{ $log->superAdmin?->email ?? 'system' }}</td>
                            <td class="muted">{{ $log->description ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">No operator has touched this invoice.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
