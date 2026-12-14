@extends('central.layout')

@section('title', 'Webhook events')
@section('subtitle', 'Every gateway delivery the platform accepted, and what it did with it.')
@section('breadcrumb', 'Platform / Webhooks')

@php
    $tagFor = fn (?string $status) => match ($status) {
        'processed' => 'ok',
        'failed' => 'bad',
        'received' => 'info',
        default => '',
    };

    $filtered = request()->hasAny(['status', 'gateway', 'type']);
    $stuck = (int) ($counts['failed'] ?? 0);
@endphp

@section('content')

    @if ($stuck > 0)
        <div class="note bad">
            <strong>{{ $stuck }} event(s) failed to process.</strong>
            Each one is claimed, so the gateway's retries are correctly rejected as duplicates and the
            effect was never applied &mdash; which also means they will not resolve on their own.
            Open one, fix the cause, then replay it.
        </div>
    @else
        <div class="note">
            One row per delivery, claimed by <code>(gateway, event id)</code> so a redelivery can never
            charge or extend twice. Rows are never deleted and payloads are never rewritten: removing a
            claim would let the provider's next retry be accepted as new and applied a second time.
        </div>
    @endif

    <div class="grid" style="margin-bottom:18px">
        <div class="stat accent">
            <div class="l">Events</div>
            <div class="n">{{ number_format($counts->sum()) }}</div>
            <div class="d">all gateways</div>
        </div>
        <div class="stat">
            <div class="l">Processed</div>
            <div class="n">{{ number_format($counts['processed'] ?? 0) }}</div>
        </div>
        <div class="stat">
            <div class="l">Failed</div>
            <div class="n">{{ number_format($counts['failed'] ?? 0) }}</div>
            <div class="d">awaiting a replay</div>
        </div>
        <div class="stat">
            <div class="l">Received</div>
            <div class="n">{{ number_format($counts['received'] ?? 0) }}</div>
            <div class="d">claimed, not finished</div>
        </div>
    </div>

    <div class="card flush">
        <h2>
            Deliveries
            <span class="rt muted">{{ number_format($events->total()) }} record(s)</span>
        </h2>

        <form method="GET" action="{{ route('central.admin.webhooks.index') }}" style="padding:0 18px 14px">
            <div class="row">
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
                    <label class="muted" for="type">Event type</label>
                    <select name="type" id="type">
                        <option value="">Any</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if ($filtered)
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.webhooks.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Received (UTC)</th>
                        <th>Gateway</th>
                        <th>Event id</th>
                        <th>Type</th>
                        <th>Workspace</th>
                        <th>Status</th>
                        <th class="num">Attempts</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td class="muted">{{ $event->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $event->gateway }}</td>
                            <td><code>{{ \Illuminate\Support\Str::limit($event->event_id, 30) }}</code></td>
                            <td>{{ $event->event_type ?? '—' }}</td>
                            <td>
                                @if ($event->tenant_id)
                                    <a href="{{ route('central.admin.ui.tenant', $event->tenant_id) }}">
                                        <code>{{ $event->tenant_id }}</code>
                                    </a>
                                    @if ($name = $tenantNames[$event->tenant_id] ?? null)
                                        <div class="faint">{{ $name }}</div>
                                    @endif
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                            <td><span class="tag {{ $tagFor($event->status) }}">{{ $event->status }}</span></td>
                            <td class="num {{ $event->attempts > 0 ? '' : 'faint' }}">{{ $event->attempts }}</td>
                            <td class="actions">
                                <a href="{{ route('central.admin.webhooks.show', $event) }}">Inspect</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty">
                                    <div class="big">⇄</div>
                                    {{ $filtered ? 'No events match this filter.' : 'No webhook deliveries yet.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">{{ $events->links() }}</div>
    </div>

@endsection
