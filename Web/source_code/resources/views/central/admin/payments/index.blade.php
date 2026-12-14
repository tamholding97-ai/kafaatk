@extends('central.layout')

@section('title', 'Payments')
@section('subtitle', 'Every payment attempt the platform has recorded against an invoice.')
@section('breadcrumb', 'Billing / Payments')

@php
    /* Status colours, shared by the tiles and the table so one status never
       reads as two different things on the same page. */
    $tagFor = fn (string $status) => match ($status) {
        'succeeded' => 'ok',
        'failed' => 'bad',
        'refunded' => 'warn',
        default => 'info',
    };

    $filtered = request()->hasAny(['status', 'gateway', 'currency', 'tenant']);
@endphp

@section('content')

    <div class="note">
        This ledger is <strong>read only</strong>. A payment row is our record that money did or did
        not move at the gateway, kept so it can be reconciled against the provider's own copy &mdash;
        a ledger an operator can edit reconciles with nothing. Corrections happen at the gateway
        (refund or void) and arrive back here as their own row.
    </div>

    <div class="grid" style="margin-bottom:18px">
        <div class="stat accent">
            <div class="l">Payments</div>
            <div class="n">{{ number_format($payments->total()) }}</div>
            <div class="d">{{ $filtered ? 'matching this filter' : 'all time' }}</div>
        </div>
        <div class="stat">
            <div class="l">Succeeded</div>
            <div class="n">{{ number_format($byStatus['succeeded'] ?? 0) }}</div>
        </div>
        <div class="stat">
            <div class="l">Failed</div>
            <div class="n">{{ number_format($byStatus['failed'] ?? 0) }}</div>
        </div>
        <div class="stat">
            <div class="l">Refunded</div>
            <div class="n">{{ number_format($byStatus['refunded'] ?? 0) }}</div>
        </div>
    </div>

    @if ($totals->isNotEmpty())
        <div class="card flush">
            <h2>
                Totals by currency
                {{-- Never a single grand total: adding SAR to USD produces a number
                     that looks authoritative and means nothing. --}}
                <span class="rt muted">not summed across currencies</span>
            </h2>
            <div class="wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th class="num">Payments</th>
                            <th class="num">Collected</th>
                            <th class="num">Refunded</th>
                            <th class="num">Failed</th>
                            <th class="num">Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($totals as $t)
                            <tr>
                                <td><span class="tag accent">{{ $t['currency'] }}</span></td>
                                <td class="num">{{ number_format($t['payments']) }}</td>
                                <td class="num">{{ number_format($t['collected'], 2) }}</td>
                                <td class="num muted">{{ number_format($t['refunded'], 2) }}</td>
                                <td class="num muted">{{ number_format($t['failed'], 2) }}</td>
                                <td class="num muted">{{ number_format($t['pending'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card flush">
        <h2>Ledger</h2>

        <form method="GET" action="{{ route('central.admin.payments.index') }}" style="padding:0 18px 14px">
            <div class="row">
                <div>
                    <label class="muted" for="tenant">Workspace</label>
                    <input type="text" name="tenant" id="tenant" value="{{ request('tenant') }}"
                           placeholder="workspace address">
                </div>
                <div>
                    <label class="muted" for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">Any</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="muted" for="gateway">Gateway</label>
                    <select name="gateway" id="gateway">
                        <option value="">Any</option>
                        @foreach ($gateways as $g)
                            <option value="{{ $g }}" @selected(request('gateway') === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="muted" for="currency">Currency</label>
                    <select name="currency" id="currency">
                        <option value="">Any</option>
                        @foreach ($currencies as $c)
                            <option value="{{ $c }}" @selected(request('currency') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if ($filtered)
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.payments.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>When (UTC)</th>
                        <th>Workspace</th>
                        <th>Invoice</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                        <th>Gateway</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="muted">
                                {{ ($payment->processed_at ?? $payment->created_at)?->format('Y-m-d H:i') ?? '—' }}
                            </td>
                            <td>
                                <a href="{{ route('central.admin.ui.tenant', $payment->tenant_id) }}">
                                    <code>{{ $payment->tenant_id }}</code>
                                </a>
                                @if ($name = $tenantNames[$payment->tenant_id] ?? null)
                                    <div class="faint">{{ $name }}</div>
                                @endif
                            </td>
                            <td>
                                @if (! $payment->invoice_id)
                                    <span class="muted">&mdash;</span>
                                @elseif ($hasInvoiceRoute)
                                    <a href="{{ route('central.admin.invoices.show', $payment->invoice_id) }}">
                                        #{{ $payment->invoice_id }}
                                    </a>
                                @else
                                    <span class="muted">#{{ $payment->invoice_id }}</span>
                                @endif
                            </td>
                            <td><span class="tag {{ $tagFor($payment->status) }}">{{ $payment->status }}</span></td>
                            <td class="num">
                                {{ number_format((float) $payment->amount, 2) }}
                                <span class="faint">{{ $payment->currency }}</span>
                            </td>
                            <td>
                                {{ $payment->gateway }}
                                @if ($payment->method)
                                    <div class="faint">{{ $payment->method }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($payment->gateway_payment_id)
                                    <code>{{ \Illuminate\Support\Str::limit($payment->gateway_payment_id, 28) }}</code>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                                @if ($payment->failure_message)
                                    <div class="faint">
                                        {{ $payment->failure_code ? $payment->failure_code.': ' : '' }}{{ \Illuminate\Support\Str::limit($payment->failure_message, 70) }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">
                                    <div class="big">✓</div>
                                    {{ $filtered ? 'No payments match this filter.' : 'No payments recorded yet.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">{{ $payments->links() }}</div>
    </div>

@endsection
