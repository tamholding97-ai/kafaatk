@extends('central.layout')

@section('title', 'Edit '.($tenant->name ?: $tenant->id))
@section('subtitle', 'Central record only — this never touches the workspace’s own data.')
@section('breadcrumb')
    <a href="{{ route('central.admin.ui.tenants') }}">Workspaces</a> /
    <a href="{{ route('central.admin.ui.tenant', $tenant->id) }}">{{ $tenant->id }}</a> / Edit
@endsection

@section('actions')
    <a class="btn ghost" href="{{ route('central.admin.ui.tenant', $tenant->id) }}">Cancel</a>
@endsection

@section('content')

    <div class="card" style="max-width:720px">
        <h2>Workspace details</h2>

        <form method="POST" action="{{ route('central.admin.tenants.update', $tenant->id) }}">
            @csrf
            @method('PUT')

            <div class="fg">
                <label for="name">Company name</label>
                <input id="name" name="name" value="{{ old('name', $tenant->name) }}" required>
            </div>

            <div class="fg">
                <label for="admin_email">Account contact <span class="hint">— who we email about billing</span></label>
                <input id="admin_email" name="admin_email" type="email"
                       value="{{ old('admin_email', $tenant->admin_email) }}">
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="timezone">Time zone</label>
                    <select id="timezone" name="timezone">
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $tenant->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="fg">
                    <label for="currency">Currency</label>
                    <input id="currency" name="currency" maxlength="3"
                           value="{{ old('currency', $tenant->currency) }}">
                </div>
            </div>

            <button type="submit">Save changes</button>
        </form>
    </div>

    {{-- The address is load-bearing, so it is shown but not editable. --}}
    <div class="card" style="max-width:720px">
        <h2>Address</h2>
        <dl class="kv">
            <dt>Workspace id</dt><dd><code>{{ $tenant->id }}</code></dd>
            <dt>Hostname</dt><dd><code>{{ $tenant->primaryDomain() }}</code></dd>
            <dt>Database</dt><dd><code>tenant_{{ $tenant->id }}</code></dd>
        </dl>
        <p class="muted" style="margin-bottom:0;font-size:12.5px">
            The id cannot be changed here. It is the database name, the hostname and the
            key every central record references &mdash; renaming it is a migration, not a
            form field.
        </p>
    </div>

    {{-- ---------- archive / restore ---------- --}}
    <div class="card" style="max-width:720px">
        <h2>Archive</h2>

        @if ($tenant->status === \App\Models\Central\Tenant::STATUS_ARCHIVED)
            <div class="note warn">
                This workspace is archived. Its data was retained in full &mdash; restoring
                is only a state change.
                @if ($archive = $tenant->archive)
                    <br><span class="muted">
                        {{ data_get($archive, 'tables') }} tables,
                        {{ data_get($archive, 'size_mb') }} MB, archived
                        {{ data_get($archive, 'archived_at') }}.
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('central.admin.tenants.restore', $tenant->id) }}"
                  data-confirm="Restore this workspace and make it reachable again?">
                @csrf
                <button type="submit">Restore workspace</button>
            </form>
        @else
            <p class="muted">
                Archiving revokes access and records the fact. It does <strong>not</strong>
                delete anything: employment, attendance and payroll records carry retention
                obligations, and a cancelled customer routinely returns or asks for an
                export. Dropping a database is a deliberate, manual act against a verified
                backup &mdash; never something this console does.
            </p>

            <form method="POST" action="{{ route('central.admin.tenants.archive', $tenant->id) }}"
                  data-confirm="Archive this workspace? Access is revoked immediately. No data is deleted.">
                @csrf
                <div class="row">
                    <div>
                        <label for="reason">Reason <span class="hint">— recorded in the audit log</span></label>
                        <input id="reason" name="reason" required
                               placeholder="e.g. Customer cancelled, contract ended 2026-08-31">
                    </div>
                    <div class="tight">
                        <button type="submit" class="danger">Archive</button>
                    </div>
                </div>
            </form>
        @endif
    </div>

@endsection
