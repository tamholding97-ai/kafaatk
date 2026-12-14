@extends('central.layout')

@section('title', 'Audit entry #'.$log->id)
@section('subtitle', $log->action)
@section('breadcrumb')
    <a href="{{ route('central.admin.audit.index') }}">Audit log</a> / #{{ $log->id }}
@endsection

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.audit.index') }}">Back to log</a>
    @if ($log->tenant_id)
        <a class="btn ghost"
           href="{{ route('central.admin.audit.index', ['tenant_id' => $log->tenant_id]) }}">
            This workspace's history
        </a>
    @endif
    <a class="btn ghost" href="{{ route('central.admin.audit.index', ['action' => $log->action]) }}">
        Same action
    </a>
@endsection

@section('content')

    {{-- No forms on this page, and there never will be: the record is the
         evidence, so nothing here may offer to change it. --}}
    <div class="note">
        Read-only record. Nothing on this page can alter or remove the entry.
    </div>

    <div class="card">
        <h2>
            Entry
            <span class="rt"><span class="tag {{ $tone($log->action) }}">{{ $log->action }}</span></span>
        </h2>

        <dl class="kv">
            <dt>Recorded</dt>
            <dd>
                {{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }} <span class="muted">UTC</span>
                <span class="faint">({{ $log->created_at?->diffForHumans() }})</span>
            </dd>

            <dt>Operator</dt>
            <dd>
                @if ($log->superAdmin)
                    {{ $log->superAdmin->name }}
                    <span class="muted">{{ $log->superAdmin->email }}</span>
                    @if ($log->superAdmin->trashed())
                        <span class="tag warn">account removed</span>
                    @endif
                @else
                    {{-- Either a gateway-driven entry (webhook, scheduler) or an
                         operator account that was hard-removed, which nulls the FK.
                         The entry itself survives either way. --}}
                    <span class="muted">system &mdash; no operator attached</span>
                @endif
            </dd>

            <dt>Workspace</dt>
            <dd>
                @if ($log->tenant_id)
                    <a href="{{ route('central.admin.ui.tenant', $log->tenant_id) }}">
                        <code>{{ $log->tenant_id }}</code>
                    </a>
                    @if ($tenant)
                        {{ $tenant->name }}
                    @else
                        <span class="muted">(no matching workspace record)</span>
                    @endif
                @else
                    <span class="muted">&mdash; platform-wide</span>
                @endif
            </dd>

            <dt>Target</dt>
            <dd>
                @if ($log->target_type)
                    {{ class_basename($log->target_type) }}
                    <span class="faint">#{{ $log->target_id ?? '?' }}</span>
                    <div class="faint"><code>{{ $log->target_type }}</code></div>
                @else
                    <span class="muted">&mdash;</span>
                @endif
            </dd>

            <dt>Description</dt>
            <dd>{{ $log->description ?: '—' }}</dd>

            <dt>IP address</dt>
            <dd>
                @if ($log->ip_address)
                    <code>{{ $log->ip_address }}</code>
                @else
                    <span class="muted">&mdash;</span>
                @endif
            </dd>

            <dt>User agent</dt>
            <dd class="muted">{{ $log->user_agent ?: '—' }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>
            Before &amp; after
            @if ($changed)
                <span class="rt">
                    @foreach ($changed as $key)
                        <span class="tag accent">{{ $key }}</span>
                    @endforeach
                </span>
            @endif
        </h2>

        @if ($before === null && $after === null)
            <div class="empty">
                <div class="big">◌</div>
                This action recorded no state snapshot.
            </div>
        @else
            {{-- Side by side so a change reads at a glance; .fgrid drops to a
                 single column on narrow screens, where stacked panes are the
                 only readable option anyway. --}}
            <div class="fgrid">
                <div>
                    <label class="muted">Before</label>
                    @if ($before === null)
                        <p class="faint" style="margin:0">Nothing recorded &mdash; this action created the record.</p>
                    @else
                        <pre>{{ $before }}</pre>
                    @endif
                </div>
                <div>
                    <label class="muted">After</label>
                    @if ($after === null)
                        <p class="faint" style="margin:0">Nothing recorded &mdash; this action removed or ended the record.</p>
                    @else
                        <pre>{{ $after }}</pre>
                    @endif
                </div>
            </div>

            @if ($before !== null && $after !== null && ! $changed)
                <p class="muted" style="margin:14px 0 0">
                    The two snapshots are identical &mdash; the action was recorded but changed nothing.
                </p>
            @endif
        @endif
    </div>

@endsection
