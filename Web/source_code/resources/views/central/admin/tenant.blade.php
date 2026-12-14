@extends('central.layout')

@section('title', $tenant->name)

@section('content')

    <p><a href="{{ route('central.admin.ui.tenants') }}" class="muted">&larr; All workspaces</a></p>

    @if ($url = session('impersonation_url'))
        <div class="note">
            <strong>Impersonation link</strong> &mdash; single use, expires shortly, and this access is logged.<br>
            <code style="word-break:break-all">{{ $url }}</code>
        </div>
    @endif

    <div class="card">
        <h2>{{ $tenant->name }}</h2>
        <div class="wrap">
            <table>
                <tr><th>Workspace</th><td><code>{{ $tenant->id }}</code></td></tr>
                <tr>
                    <th>Address</th>
                    <td>@foreach ($domains as $d)<code>{{ $d }}</code>@if(! $loop->last), @endif @endforeach</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td><span class="tag {{ $tenant->isUsable() ? 'ok' : 'bad' }}">{{ $tenant->status }}</span></td>
                </tr>
                <tr>
                    <th>Provisioning</th>
                    <td>
                        <span class="tag {{ $tenant->provisioning_status === 'completed' ? 'ok' : 'bad' }}">
                            {{ $tenant->provisioning_status }}
                        </span>
                        @if ($tenant->provisioned_at)
                            <span class="muted">{{ $tenant->provisioned_at->diffForHumans() }}</span>
                        @endif
                    </td>
                </tr>
                <tr><th>Timezone</th><td>{{ $tenant->timezone }}</td></tr>
                <tr><th>Currency</th><td>{{ $tenant->currency }}</td></tr>
                <tr>
                    <th>Subscription</th>
                    <td>
                        @if ($subscription)
                            <span class="tag {{ $subscription->isUsable() ? 'ok' : 'bad' }}">{{ $subscription->status }}</span>
                            on <strong>{{ $subscription->plan?->name }}</strong>
                            @if ($subscription->current_period_end)
                                <span class="muted">until {{ $subscription->current_period_end->toDateString() }}</span>
                            @endif
                            @if ($subscription->suspension_reason)
                                <br><span class="muted">Reason: {{ $subscription->suspension_reason }}</span>
                            @endif
                        @else
                            <span class="muted">No subscription</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- The joining code, so support can answer "how do my staff connect?"
         without asking the customer to go and find it themselves. Built from
         the tenant id we already hold; no tenant-database read, so this stays
         inside this page's rule of never rendering tenant HR data. --}}
    <div class="card">
        <h2>Mobile joining code</h2>
        <div class="wrap" style="display:flex;gap:22px;align-items:center;flex-wrap:wrap">
            <div style="background:#fff;padding:12px;border-radius:10px;line-height:0">{!! $qrSvg !!}</div>
            <div style="flex:1;min-width:220px">
                <table>
                    <tr><th>Workspace code</th><td><code>{{ $tenant->id }}</code></td></tr>
                    <tr><th>Scans to</th><td><code>{{ $qrPayload }}</code></td></tr>
                </table>
                <p class="muted" style="font-size:13px;margin:12px 0 0">
                    Employees scan this from inside the app to point it at this workspace.
                    It is not a credential &mdash; everyone still signs in individually.
                    The customer can print it themselves from Settings &rarr; Company QR Code.
                </p>
            </div>
        </div>
    </div>

    @if ($subscription)
        <div class="card">
            <h2>Billing actions</h2>

            <form method="POST" action="{{ route('central.admin.ui.tenant.plan', $tenant->id) }}" style="margin-bottom:16px">
                @csrf
                <div class="row">
                    <div>
                        <label class="muted" for="plan_id">Change plan</label>
                        <select name="plan_id" id="plan_id">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected($subscription->plan_id === $plan->id)>
                                    {{ $plan->name }} — {{ number_format((float) $plan->price, 2) }} {{ $plan->currency }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="tight"><button type="submit">Change</button></div>
                </div>
                <p class="muted" style="margin:6px 0 0">
                    No proration and no charge &mdash; billing applies from the next cycle.
                </p>
            </form>

            <form method="POST" action="{{ route('central.admin.ui.tenant.extend', $tenant->id) }}" style="margin-bottom:16px">
                @csrf
                <div class="row">
                    <div class="tight" style="min-width:110px">
                        <label class="muted" for="days">Extend (days)</label>
                        <input type="number" name="days" id="days" value="30" min="1" max="365">
                    </div>
                    <div>
                        <label class="muted" for="reason_extend">Reason (recorded in the audit log)</label>
                        <input type="text" name="reason" id="reason_extend" required
                               placeholder="e.g. goodwill after migration, paid by bank transfer">
                    </div>
                    <div class="tight"><button type="submit" class="ghost">Extend</button></div>
                </div>
            </form>

            @if ($subscription->isUsable())
                <form method="POST" action="{{ route('central.admin.ui.tenant.suspend', $tenant->id) }}">
                    @csrf
                    <div class="row">
                        <div>
                            <label class="muted" for="reason_suspend">Suspend &mdash; reason</label>
                            <input type="text" name="reason" id="reason_suspend" required>
                        </div>
                        <div class="tight"><button type="submit" class="danger">Suspend</button></div>
                    </div>
                    <p class="muted" style="margin:6px 0 0">
                        Blocks writes only. All data is retained and reads keep working, so the
                        customer can still see and export their records.
                    </p>
                </form>
            @else
                <form method="POST" action="{{ route('central.admin.ui.tenant.reactivate', $tenant->id) }}">
                    @csrf
                    <button type="submit">Reactivate</button>
                </form>
            @endif
        </div>
    @endif

    @if ($employees)
        <div class="card">
            <h2>Support access</h2>
            <p class="muted">
                Enter the workspace as one of its users. The link is single use and short lived,
                and the reason below is written to the audit log <em>before</em> it is issued.
            </p>
            <form method="POST" action="{{ route('central.admin.ui.tenant.impersonate', $tenant->id) }}">
                @csrf
                <div class="row">
                    <div>
                        <label class="muted" for="user_id">User</label>
                        <select name="user_id" id="user_id">
                            @foreach ($employees as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="muted" for="reason_imp">Reason</label>
                        <input type="text" name="reason" id="reason_imp" required
                               placeholder="e.g. investigating payroll report discrepancy">
                    </div>
                    <div class="tight"><button type="submit" class="ghost">Create link</button></div>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <h2>Invoices</h2>
        <div class="wrap">
            <table>
                <thead><tr><th>Number</th><th>Status</th><th>Total</th><th>Issued</th><th>Paid</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr>
                            <td><code>{{ $inv->number }}</code></td>
                            <td><span class="tag {{ $inv->isPaid() ? 'ok' : 'warn' }}">{{ $inv->status }}</span></td>
                            <td>{{ number_format((float) $inv->total, 2) }} {{ $inv->currency }}</td>
                            <td class="muted">{{ $inv->created_at?->toDateString() }}</td>
                            <td class="muted">{{ $inv->paid_at?->toDateString() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No invoices.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Audit trail</h2>
        <div class="wrap">
            <table>
                <thead><tr><th>When</th><th>Action</th><th>Operator</th><th>Note</th></tr></thead>
                <tbody>
                    @forelse ($activity as $log)
                        <tr>
                            <td class="muted">{{ $log->created_at?->diffForHumans() }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="muted">{{ $log->superAdmin?->email ?? 'system' }}</td>
                            <td class="muted">{{ $log->description ? \Illuminate\Support\Str::limit($log->description, 70) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Nothing recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
