@extends('central.layout')

@section('title', 'Overview')
@section('subtitle', 'Platform health, revenue and anything needing attention.')
@section('breadcrumb', 'Overview')

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.ui.tenants') }}">All workspaces</a>
    <a class="btn" href="{{ route('central.admin.plans.index') }}">Manage plans</a>
@endsection

@section('content')

    {{-- ---------- headline numbers ---------- --}}
    <div class="grid" style="margin-bottom:16px">
        <div class="stat accent">
            <div class="l">Workspaces</div>
            <div class="n">{{ number_format($total) }}</div>
            <div class="d">{{ $newThisMonth }} new this month</div>
        </div>
        <div class="stat">
            <div class="l">Active</div>
            <div class="n" style="color:var(--ok)">{{ number_format($byStatus['active'] ?? 0) }}</div>
            <div class="d">{{ $subsByStatus['trialing'] ?? 0 }} on trial</div>
        </div>
        <div class="stat">
            <div class="l">Suspended</div>
            <div class="n" style="{{ ($byStatus['suspended'] ?? 0) ? 'color:var(--warn)' : '' }}">
                {{ number_format($byStatus['suspended'] ?? 0) }}
            </div>
            <div class="d">data retained, writes blocked</div>
        </div>
        <div class="stat">
            <div class="l">Open invoices</div>
            <div class="n">{{ number_format($openInvoices) }}</div>
            <div class="d">
                @forelse ($openInvoiceValue as $v)
                    {{ number_format((float) $v->total, 0) }} {{ $v->currency }}@if (! $loop->last) &middot; @endif
                @empty
                    nothing outstanding
                @endforelse
            </div>
        </div>
        <div class="stat">
            <div class="l">Failed jobs</div>
            <div class="n" style="{{ $failedJobs ? 'color:var(--bad)' : '' }}">{{ number_format($failedJobs) }}</div>
            <div class="d">
                @if ($failedJobs)
                    <a href="{{ route('central.admin.ui.jobs') }}">needs attention</a>
                @else
                    queue healthy
                @endif
            </div>
        </div>

        {{-- Backup age, not a success flag.
             A backup that quietly stopped looks exactly like one that is
             working until a restore is needed, so what is shown is how OLD the
             newest dump is. --}}
        <div class="stat">
            <div class="l">Last backup</div>
            <div class="n" style="{{ $backup['ok'] ? '' : 'color:var(--bad)' }}">
                @if ($backup['newest'])
                    {{ $backup['age'] < 1 ? '<1h' : $backup['age'].'h' }}
                @else
                    none
                @endif
            </div>
            <div class="d">
                @if (! $backup['newest'])
                    <strong>no backup exists</strong>
                @elseif (! $backup['ok'])
                    <strong>stale &mdash; a run has been missed</strong>
                @else
                    {{ $backup['count'] }} dumps,
                    {{ number_format($backup['size'] / 1048576, 1) }} MB
                @endif
            </div>
        </div>
    </div>

    {{-- ---------- things that need attention ---------- --}}
    @if ($failedProvisioning->isNotEmpty())
        {{-- A half-built workspace is otherwise invisible until the customer
             reports that nothing works. --}}
        <div class="note bad">
            <strong>{{ $failedProvisioning->count() }} workspace(s) failed to provision.</strong>
            Their databases were deliberately left in place for inspection.
            @foreach ($failedProvisioning as $t)
                <a href="{{ route('central.admin.ui.tenant', $t->id) }}"><code>{{ $t->id }}</code></a>@if (! $loop->last), @endif
            @endforeach
        </div>
    @endif

    @if ($inGrace->isNotEmpty())
        <div class="note warn">
            <strong>{{ $inGrace->count() }} workspace(s) in grace after a failed payment.</strong>
            They still work; they suspend when grace expires.
            @foreach ($inGrace as $s)
                <a href="{{ route('central.admin.ui.tenant', $s->tenant_id) }}">{{ $s->tenant_id }}</a>
                <span class="muted">({{ $s->grace_ends_at?->diffForHumans() }})</span>@if (! $loop->last), @endif
            @endforeach
        </div>
    @endif

    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(330px,1fr))">

        {{-- ---------- revenue ---------- --}}
        <div class="card flush">
            <h2 style="padding:16px 18px 12px">Revenue</h2>
            <div class="wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th class="num">Collected</th>
                            <th class="num">Payments</th>
                            <th class="num">MRR</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($revenue as $r)
                            <tr>
                                <td><code>{{ $r->currency }}</code></td>
                                <td class="num"><strong>{{ number_format((float) $r->total, 2) }}</strong></td>
                                <td class="num">{{ $r->payments }}</td>
                                <td class="num">
                                    {{ number_format((float) ($mrr->firstWhere('currency', $r->currency)->total ?? 0), 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty"><div class="big">◔</div>No successful payments yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- Deliberately never a single combined figure. --}}
            <p class="muted" style="padding:0 18px 16px;margin:10px 0 0;font-size:12.5px">
                Grouped by currency, never summed &mdash; tenants do not share a currency,
                so one total would be meaningless.
            </p>
        </div>

        {{-- ---------- plan mix ---------- --}}
        <div class="card flush">
            <h2 style="padding:16px 18px 12px">Plan mix</h2>
            <div class="wrap">
                <table>
                    <thead><tr><th>Plan</th><th class="num">Workspaces</th><th style="width:38%">Share</th></tr></thead>
                    <tbody>
                        @php $planTotal = $planMix->sum('total') ?: 1; @endphp
                        @forelse ($planMix as $p)
                            <tr>
                                <td><a href="{{ route('central.admin.subscriptions.index', ['plan' => $p->slug]) }}">{{ $p->name }}</a></td>
                                <td class="num">{{ $p->total }}</td>
                                <td>
                                    <div class="bar"><i style="width:{{ round($p->total / $planTotal * 100) }}%"></i></div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty"><div class="big">◈</div>No subscriptions yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ---------- trials ending ---------- --}}
        <div class="card flush">
            <h2 style="padding:16px 18px 12px">
                Trials ending soon
                <span class="rt muted" style="font-size:12.5px">next 7 days</span>
            </h2>
            <div class="wrap">
                <table>
                    <thead><tr><th>Workspace</th><th>Plan</th><th>Ends</th></tr></thead>
                    <tbody>
                        @forelse ($trialsEnding as $s)
                            <tr>
                                <td><a href="{{ route('central.admin.ui.tenant', $s->tenant_id) }}">{{ $s->tenant?->name ?? $s->tenant_id }}</a></td>
                                <td class="muted">{{ $s->plan?->name ?? '—' }}</td>
                                <td><span class="tag warn">{{ $s->trial_ends_at?->diffForHumans() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty"><div class="big">✓</div>No trials lapsing this week.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ---------- provisioning health ---------- --}}
        <div class="card flush">
            <h2 style="padding:16px 18px 12px">Provisioning</h2>
            <div class="wrap">
                <table>
                    <thead><tr><th>State</th><th class="num">Workspaces</th></tr></thead>
                    <tbody>
                        @forelse ($byProvisioning as $state => $count)
                            <tr>
                                <td>
                                    <span class="tag {{ $state === 'completed' ? 'ok' : ($state === 'failed' ? 'bad' : 'warn') }}">
                                        {{ $state ?: 'unknown' }}
                                    </span>
                                </td>
                                <td class="num">{{ $count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="muted" style="padding:16px">No workspaces yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ---------- newest workspaces ---------- --}}
    <div class="card flush" style="margin-top:16px">
        <h2 style="padding:16px 18px 12px">
            Newest workspaces
            <span class="rt"><a href="{{ route('central.admin.ui.tenants') }}">View all</a></span>
        </h2>
        <div class="wrap">
            <table>
                <thead><tr><th>Workspace</th><th>Address</th><th>Status</th><th>Created</th></tr></thead>
                <tbody>
                    @forelse ($recentTenants as $t)
                        <tr>
                            <td><a href="{{ route('central.admin.ui.tenant', $t->id) }}">{{ $t->name ?: $t->id }}</a></td>
                            <td><code>{{ $t->primaryDomain() }}</code></td>
                            <td>
                                <span class="tag {{ $t->isActive() ? 'ok' : ($t->status === 'suspended' ? 'warn' : '') }}">
                                    {{ $t->status }}
                                </span>
                            </td>
                            <td class="muted">{{ $t->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty"><div class="big">▤</div>No workspaces yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ---------- audit trail ---------- --}}
    <div class="card flush" style="margin-top:16px">
        <h2 style="padding:16px 18px 12px">
            Recent operator activity
            <span class="rt"><a href="{{ route('central.admin.audit.index') }}">Full audit log</a></span>
        </h2>
        <div class="wrap">
            <table>
                <thead><tr><th>When</th><th>Action</th><th>Workspace</th><th>Note</th></tr></thead>
                <tbody>
                    @forelse ($recentActivity as $log)
                        <tr>
                            <td class="muted">{{ $log->created_at?->diffForHumans() }}</td>
                            <td><span class="tag">{{ $log->action }}</span></td>
                            <td>
                                @if ($log->tenant_id)
                                    <a href="{{ route('central.admin.ui.tenant', $log->tenant_id) }}">{{ $log->tenant_id }}</a>
                                @else
                                    <span class="muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="muted">{{ $log->description ? \Illuminate\Support\Str::limit($log->description, 70) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty"><div class="big">☰</div>Nothing recorded yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
