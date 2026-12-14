@extends('central.layout')

@section('title', 'Audit log')
@section('subtitle', 'Every state-changing action an operator took, in the order it happened.')
@section('breadcrumb', 'Platform / Audit log')

@section('content')

    {{-- Stated in the UI, not just in the code: an operator reading this page
         should know they cannot quietly remove a row from it. --}}
    <div class="note">
        <strong>Append-only.</strong> Entries cannot be edited, deleted or purged from this
        console &mdash; a trail the people it describes can rewrite is not evidence of anything.
        All times are UTC, as stored.
    </div>

    <div class="grid" style="margin-bottom:18px">
        <div class="stat"><div class="n">{{ number_format($total) }}</div><div class="l">Entries</div></div>
        <div class="stat accent">
            <div class="n">{{ number_format($logs->total()) }}</div>
            <div class="l">Matching filter</div>
        </div>
        <div class="stat"><div class="n">{{ number_format($last24h) }}</div><div class="l">Last 24 hours</div></div>
        <div class="stat"><div class="n">{{ number_format(count($actions)) }}</div><div class="l">Distinct actions</div></div>
    </div>

    <div class="card">
        <h2>Filters</h2>

        <form method="GET" action="{{ route('central.admin.audit.index') }}">
            <div class="row">
                <div>
                    <label class="muted" for="action">Action</label>
                    <select name="action" id="action">
                        <option value="">Any</option>
                        @foreach ($actions as $a)
                            <option value="{{ $a }}" @selected(($filters['action'] ?? null) === $a)>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="muted" for="tenant_id">Workspace</label>
                    <select name="tenant_id" id="tenant_id">
                        <option value="">Any</option>
                        @foreach ($tenantIds as $t)
                            <option value="{{ $t }}" @selected(($filters['tenant_id'] ?? null) === $t)>
                                {{ $t }}@if ($tenantNames[$t] ?? null) &mdash; {{ $tenantNames[$t] }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="muted" for="super_admin_id">Operator</label>
                    <select name="super_admin_id" id="super_admin_id">
                        <option value="">Anyone</option>
                        @foreach ($operators as $id => $op)
                            <option value="{{ $id }}" @selected((int) ($filters['super_admin_id'] ?? 0) === (int) $id)>
                                {{ $op->name }}@if ($op->trashed()) (removed) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="muted" for="from">From <span class="hint">UTC</span></label>
                    <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div>
                    <label class="muted" for="to">To <span class="hint">UTC</span></label>
                    <input type="date" name="to" id="to" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if (array_filter($filters))
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.audit.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="card flush">
        <h2>
            Entries
            <span class="rt muted">{{ number_format($logs->total()) }} matching &middot; newest first</span>
        </h2>

        @if ($logs->isEmpty())
            <div class="empty">
                <div class="big">☰</div>
                @if (array_filter($filters))
                    No entries match these filters.
                @else
                    Nothing has been recorded yet. Entries appear here the moment an
                    operator changes something.
                @endif
            </div>
        @else
            <div class="wrap">
                <table>
                    <thead>
                        <tr>
                            <th>When (UTC)</th><th>Action</th><th>Workspace</th>
                            <th>Operator</th><th>Target</th><th>Note</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>
                                    {{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}
                                    <div class="faint">{{ $log->created_at?->diffForHumans() }}</div>
                                </td>
                                <td><span class="tag {{ $tone($log->action) }}">{{ $log->action }}</span></td>
                                <td>
                                    @if ($log->tenant_id)
                                        <a href="{{ route('central.admin.ui.tenant', $log->tenant_id) }}">
                                            <code>{{ $log->tenant_id }}</code>
                                        </a>
                                    @else
                                        <span class="muted">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    {{-- Nullable by design: the FK is nulled when an operator
                                         account is hard-removed, and gateway-driven entries
                                         (webhooks) have no operator at all. --}}
                                    @if ($log->superAdmin)
                                        {{ $log->superAdmin->name }}
                                    @else
                                        <span class="muted">system</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->target_type)
                                        {{ class_basename($log->target_type) }}
                                        <span class="faint">#{{ $log->target_id ?? '?' }}</span>
                                    @else
                                        <span class="muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="muted">
                                    {{ $log->description ? \Illuminate\Support\Str::limit($log->description, 70) : '—' }}
                                </td>
                                <td class="actions">
                                    <a href="{{ route('central.admin.audit.show', $log->id) }}">Details</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Guarded: the shared paginator view renders nothing for a single
                 page, which would otherwise leave a bare bordered strip. --}}
            @if ($logs->hasPages())
                <div class="pager">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>

@endsection
