@extends('central.layout')

@use('App\Models\Central\Subscription')

@section('title', 'Subscriptions')
@section('subtitle', 'Billing state for every workspace. Nothing on this screen deletes anything.')
@section('breadcrumb')
    <a href="{{ route('central.admin.ui.dashboard') }}">Overview</a> &rsaquo; Subscriptions
@endsection

@section('content')

    <div class="grid" style="margin-bottom:16px">
        <div class="stat accent">
            <div class="l">Subscriptions</div>
            <div class="n">{{ number_format($counts->sum()) }}</div>
            <div class="d">across all workspaces</div>
        </div>
        <div class="stat">
            <div class="l">Active</div>
            <div class="n" style="color:var(--ok)">{{ number_format($counts[Subscription::STATUS_ACTIVE] ?? 0) }}</div>
            <div class="d">{{ number_format($counts[Subscription::STATUS_TRIALING] ?? 0) }} on trial</div>
        </div>
        <div class="stat">
            <div class="l">In grace</div>
            <div class="n" style="{{ $inGraceCount ? 'color:var(--warn)' : '' }}">{{ number_format($inGraceCount) }}</div>
            {{-- Past due but still working: the window where a phone call still saves the account. --}}
            <div class="d">payment failed, still working</div>
        </div>
        <div class="stat">
            <div class="l">Suspended</div>
            <div class="n" style="{{ ($counts[Subscription::STATUS_SUSPENDED] ?? 0) ? 'color:var(--bad)' : '' }}">
                {{ number_format($counts[Subscription::STATUS_SUSPENDED] ?? 0) }}
            </div>
            <div class="d">data retained, writes blocked</div>
        </div>
        <div class="stat">
            <div class="l">Closed</div>
            <div class="n">
                {{ number_format(($counts[Subscription::STATUS_CANCELLED] ?? 0) + ($counts[Subscription::STATUS_EXPIRED] ?? 0)) }}
            </div>
            <div class="d">cancelled or expired</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('central.admin.subscriptions.index') }}">
            <div class="row">
                <div>
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="">Any status</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="plan">Plan</label>
                    <select name="plan" id="plan">
                        <option value="">Any plan</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->slug }}" @selected($planSlug === $plan->slug)>
                                {{ $plan->name }}@unless ($plan->is_active) (retired)@endunless
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if (request()->hasAny(['status', 'plan']))
                    <div class="tight">
                        <a class="btn ghost" href="{{ route('central.admin.subscriptions.index') }}">Clear</a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="card flush">
        <h2 style="padding:16px 18px 12px">
            Subscriptions
            <span class="rt muted" style="font-size:12.5px">{{ number_format($subscriptions->total()) }} matching</span>
        </h2>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Workspace</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th>Period ends</th>
                        <th>Grace</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $sub)
                        @php $tenant = $tenants[$sub->tenant_id] ?? null; @endphp
                        <tr>
                            <td>
                                <a href="{{ route('central.admin.subscriptions.show', $sub->id) }}">
                                    {{ $tenant?->name ?: $sub->tenant_id }}
                                </a>
                                <div class="faint"><code>{{ $sub->tenant_id }}</code></div>
                            </td>
                            <td>
                                {{ $sub->plan?->name ?? '—' }}
                                @if ($sub->plan)
                                    <div class="faint">
                                        {{ number_format((float) $sub->plan->price, 2) }} {{ $sub->plan->currency }}
                                        / {{ $sub->plan->interval }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="tag {{ $tones[$sub->status] ?? '' }}">{{ str_replace('_', ' ', $sub->status) }}</span>
                            </td>
                            <td>
                                @if ($sub->current_period_end)
                                    {{ $sub->current_period_end->toDateString() }}
                                    <div class="faint">{{ $sub->current_period_end->diffForHumans() }}</div>
                                @else
                                    <span class="faint">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                {{-- Grace is the difference between "still working" and
                                     "locked out", so it is shown as its own column rather
                                     than hidden inside the past_due pill. --}}
                                @if ($sub->status === Subscription::STATUS_PAST_DUE && $sub->grace_ends_at)
                                    @if ($sub->grace_ends_at->isFuture())
                                        <span class="tag warn">ends {{ $sub->grace_ends_at->diffForHumans() }}</span>
                                    @else
                                        <span class="tag bad">grace expired</span>
                                    @endif
                                @else
                                    <span class="faint">&mdash;</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('central.admin.subscriptions.show', $sub->id) }}">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty">
                                    <div class="big">↻</div>
                                    @if (request()->hasAny(['status', 'plan']))
                                        No subscriptions match these filters.
                                    @else
                                        No subscriptions yet.
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Guarded: the shared paginator renders nothing on a single page, and
             an unguarded .pager would leave a bare bordered strip under the table. --}}
        @if ($subscriptions->hasPages())
            <div class="pager">{{ $subscriptions->links() }}</div>
        @endif
    </div>

@endsection
