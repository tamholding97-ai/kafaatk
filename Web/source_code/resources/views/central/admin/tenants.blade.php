@extends('central.layout')

@section('title', 'Tenants')

@section('content')

    <div class="card">
        <h2>Workspaces</h2>

        <form method="GET" action="{{ route('central.admin.ui.tenants') }}">
            <div class="row" style="margin-bottom:14px">
                <div>
                    <label class="muted" for="q">Search</label>
                    <input type="text" name="q" id="q" value="{{ request('q') }}"
                           placeholder="workspace address or company name">
                </div>
                <div>
                    <label class="muted" for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">Any</option>
                        @foreach (['pending', 'active', 'suspended', 'archived'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="tight"><button type="submit">Search</button></div>
                @if (request()->hasAny(['q', 'status']))
                    <div class="tight">
                        <a href="{{ route('central.admin.ui.tenants') }}"><button type="button" class="ghost">Clear</button></a>
                    </div>
                @endif
            </div>
        </form>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Workspace</th><th>Company</th><th>Status</th>
                        <th>Provisioning</th><th>Plan</th><th>Subscription</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tenants as $tenant)
                        @php $sub = $subs[$tenant->id] ?? null; @endphp
                        <tr>
                            <td><code>{{ $tenant->id }}</code></td>
                            <td>{{ $tenant->name }}</td>
                            <td>
                                <span class="tag {{ $tenant->isUsable() ? 'ok' : 'bad' }}">{{ $tenant->status }}</span>
                            </td>
                            <td>
                                <span class="tag {{ $tenant->provisioning_status === 'completed' ? 'ok' : ($tenant->provisioning_status === 'failed' ? 'bad' : 'warn') }}">
                                    {{ $tenant->provisioning_status }}
                                </span>
                            </td>
                            <td>{{ $sub?->plan?->name ?? '—' }}</td>
                            <td>
                                @if ($sub)
                                    <span class="tag {{ $sub->isUsable() ? 'ok' : 'bad' }}">{{ $sub->status }}</span>
                                @else
                                    <span class="muted">none</span>
                                @endif
                            </td>
                            <td><a href="{{ route('central.admin.ui.tenant', $tenant->id) }}">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No workspaces match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:14px">{{ $tenants->links() }}</div>
    </div>

@endsection
