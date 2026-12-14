@extends('central.layout')

@section('title', 'Invoices')
@section('subtitle', 'Billing documents issued to workspaces. Nothing here is ever deleted.')
@section('breadcrumb', 'Billing &rsaquo; Invoices')

@section('content')

    @php
        /* Status colour. `void` stays neutral on purpose: it is a retired
           document, not a failure. */
        $tone = fn (string $status) => match ($status) {
            'paid' => 'ok',
            'open' => 'warn',
            'uncollectible' => 'bad',
            'draft' => 'info',
            default => '',
        };
    @endphp

    {{--
        One tile per currency, never a combined figure. Tenants are billed in
        their own currency, so adding SAR to EGP would produce a number that
        looks authoritative and means nothing.
    --}}
    <div class="grid" style="margin-bottom:16px">
        @forelse ($totals as $t)
            <div class="stat accent">
                <div class="l">Billed &middot; {{ $t->currency }}</div>
                <div class="n">{{ number_format((float) $t->billed, 2) }}</div>
                <div class="d">
                    {{ number_format((float) $t->collected, 2) }} collected &middot;
                    {{ number_format((float) $t->outstanding, 2) }} outstanding
                    <span class="faint">({{ number_format($t->invoices) }} invoices)</span>
                </div>
            </div>
        @empty
            <div class="stat">
                <div class="l">Billed</div>
                <div class="n">&mdash;</div>
                <div class="d">no invoices match</div>
            </div>
        @endforelse
    </div>

    <div class="card">
        <form method="GET" action="{{ route('central.admin.invoices.index') }}">
            <div class="row">
                <div>
                    <label class="muted" for="q">Invoice number</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}" placeholder="INV-202607-…">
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
                    <label class="muted" for="tenant_id">Workspace</label>
                    <select name="tenant_id" id="tenant_id">
                        <option value="">Any</option>
                        @foreach ($tenantOptions as $id)
                            <option value="{{ $id }}" @selected(request('tenant_id') === $id)>{{ $id }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if (request()->hasAny(['q', 'status', 'tenant_id']))
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.invoices.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="card flush">
        <h2>
            Invoices
            <span class="rt muted">{{ number_format($invoices->total()) }} matching</span>
        </h2>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Workspace</th>
                        <th>Status</th>
                        <th class="num">Total</th>
                        <th class="num">Paid</th>
                        <th>Period</th>
                        <th>Due</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td><code>{{ $invoice->number }}</code></td>
                            <td>
                                <a href="{{ route('central.admin.ui.tenant', $invoice->tenant_id) }}">{{ $invoice->tenant_id }}</a>
                                @if ($name = $tenants[$invoice->tenant_id] ?? null)
                                    <div class="faint">{{ $name }}</div>
                                @endif
                            </td>
                            <td><span class="tag {{ $tone($invoice->status) }}">{{ $invoice->status }}</span></td>
                            {{-- Currency travels with every amount; there is no page-wide currency. --}}
                            <td class="num">{{ number_format((float) $invoice->total, 2) }} <span class="faint">{{ $invoice->currency }}</span></td>
                            <td class="num">{{ number_format((float) $invoice->amount_paid, 2) }}</td>
                            <td class="muted">
                                @if ($invoice->period_start && $invoice->period_end)
                                    {{ $invoice->period_start->toDateString() }} &rarr; {{ $invoice->period_end->toDateString() }}
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td class="muted">
                                {{ $invoice->due_at?->toDateString() ?? '—' }}
                                @if ($invoice->status === 'open' && $invoice->due_at?->isPast())
                                    <span class="tag bad">overdue</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('central.admin.invoices.show', $invoice) }}">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty">
                                    <div class="big">▦</div>
                                    No invoices match these filters.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">{{ $invoices->links() }}</div>
    </div>

@endsection
