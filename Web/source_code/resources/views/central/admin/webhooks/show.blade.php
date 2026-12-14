@extends('central.layout')

@section('title', 'Webhook event #'.$event->id)
{{-- e() because @yield echoes section content raw, and these two carry values
     that came off a gateway payload rather than out of our own config. --}}
@section('subtitle', e($event->gateway).' · '.e($event->event_type ?? 'unknown type'))
@section('breadcrumb', 'Platform / Webhooks / #'.$event->id)

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.webhooks.index') }}">Back to events</a>
@endsection

@php
    $tagFor = fn (?string $status) => match ($status) {
        'processed' => 'ok',
        'failed' => 'bad',
        'received' => 'info',
        default => '',
    };
@endphp

@section('content')

    <div class="card">
        <h2>
            Event
            <span class="rt"><span class="tag {{ $tagFor($event->status) }}">{{ $event->status }}</span></span>
        </h2>
        <dl class="kv">
            <dt>Gateway</dt>
            <dd>{{ $event->gateway }}</dd>

            <dt>Event id</dt>
            <dd><code>{{ $event->event_id }}</code></dd>

            <dt>Type</dt>
            <dd>{{ $event->event_type ?? '—' }}</dd>

            <dt>Workspace</dt>
            <dd>
                @if ($event->tenant_id)
                    <a href="{{ route('central.admin.ui.tenant', $event->tenant_id) }}">
                        <code>{{ $event->tenant_id }}</code>
                    </a>
                    @if ($tenant)
                        <span class="muted">{{ $tenant->name }}</span>
                    @endif
                @else
                    <span class="muted">not determined</span>
                @endif
            </dd>

            <dt>Received</dt>
            <dd>{{ $event->created_at?->format('Y-m-d H:i:s') ?? '—' }} <span class="faint">UTC</span></dd>

            <dt>Processed</dt>
            <dd>
                @if ($event->processed_at)
                    {{ $event->processed_at->format('Y-m-d H:i:s') }} <span class="faint">UTC</span>
                @else
                    <span class="muted">never</span>
                @endif
            </dd>

            <dt>Failed attempts</dt>
            <dd>{{ $event->attempts }}</dd>
        </dl>
    </div>

    @if ($event->error)
        <div class="card">
            <h2>Last error</h2>
            <pre>{{ $event->error }}</pre>
            <p class="muted" style="margin-bottom:0">
                The gateway was answered with a 500 so it would retry, but this event id is already
                claimed &mdash; every retry is rejected as a duplicate. Nothing was applied, and nothing
                will be until the cause is fixed and the event is replayed below.
            </p>
        </div>
    @endif

    <div class="card">
        <h2>Replay</h2>

        @if ($canReplay)
            <p class="muted" style="margin-top:0">
                Re-applies the stored payload through the same billing code a live delivery uses:
                the subscription period, the invoice and the payment row are written by
                <code>SubscriptionManager</code>, not by this screen. The payload itself is read
                only &mdash; a replay never rewrites what the gateway sent.
            </p>

            <form method="POST" action="{{ route('central.admin.webhooks.replay', $event) }}"
                  data-confirm="Replay this event? It will apply the payment or cancellation it describes, exactly as a live delivery would.">
                @csrf
                <div class="fg">
                    <label for="reason">
                        Reason <span class="hint">recorded against your name in the audit log</span>
                    </label>
                    <input type="text" name="reason" id="reason" maxlength="500" required
                           placeholder="e.g. handler timed out on first delivery, cause fixed">
                </div>
                <button type="submit">Replay this event</button>
            </form>
        @else
            <div class="note warn" style="margin-bottom:0">{{ $refusal }}</div>
        @endif
    </div>

    <div class="card">
        <h2>
            Payload
            <span class="rt faint">as received &mdash; stored bytes are never rewritten</span>
        </h2>

        @if ($payload === '')
            <div class="empty"><div class="big">{ }</div>No payload was stored with this event.</div>
        @else
            <pre>{{ $payload }}</pre>
            <p class="faint" style="margin-bottom:0">
                Credential-shaped fields (tokens, signatures, card details) are masked in this view
                only. The stored row is untouched.
            </p>
        @endif
    </div>

    <div class="card flush">
        <h2>Delivery history</h2>
        <div class="wrap">
            <table>
                <thead>
                    <tr><th>When (UTC)</th><th>Entry</th><th>By</th><th>Detail</th></tr>
                </thead>
                <tbody>
                    {{-- The intake itself leaves no audit entry - it is not an operator
                         action - so the first row is reconstructed from the claim. --}}
                    <tr>
                        <td class="muted">{{ $event->created_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        <td><span class="tag info">delivered</span></td>
                        <td class="muted">{{ $event->gateway }}</td>
                        <td class="muted">Signature verified, event id claimed.</td>
                    </tr>

                    @foreach ($activity->sortBy('id') as $log)
                        <tr>
                            <td class="muted">{{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="muted">{{ $log->superAdmin?->email ?? 'system' }}</td>
                            <td class="muted">
                                {{ $log->description ?: '—' }}
                                @if ($outcome = data_get($log->after, 'outcome'))
                                    <div class="faint">outcome: {{ $outcome }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@endsection
