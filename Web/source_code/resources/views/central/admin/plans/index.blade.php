@extends('central.layout')

@section('title', 'Plans')
@section('subtitle', 'The price list. Changing it never re-prices an existing subscriber.')
@section('breadcrumb', 'Billing / Plans')

@section('actions')
    <a href="{{ route('central.admin.plans.create') }}" class="btn">New plan</a>
@endsection

@section('content')

    <div class="grid" style="margin-bottom:18px">
        <div class="stat"><div class="l">Plans</div><div class="n">{{ number_format($total) }}</div></div>
        <div class="stat"><div class="l">Active</div><div class="n">{{ number_format($activeCount) }}</div>
            <div class="d">sellable right now</div></div>
        <div class="stat"><div class="l">Listed publicly</div><div class="n">{{ number_format($publicCount) }}</div>
            <div class="d">visible on the pricing page</div></div>
        <div class="stat accent"><div class="l">Default signup plan</div>
            <div class="n" style="font-size:18px">{{ $defaultSlug ?: '—' }}</div>
            <div class="d">what a self-service signup starts on</div></div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('central.admin.plans.index') }}">
            <div class="row">
                <div>
                    <label class="muted" for="active">Status</label>
                    <select name="active" id="active">
                        <option value="">Any</option>
                        <option value="yes" @selected(request('active') === 'yes')>Active</option>
                        <option value="no" @selected(request('active') === 'no')>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="muted" for="public">Visibility</label>
                    <select name="public" id="public">
                        <option value="">Any</option>
                        <option value="yes" @selected(request('public') === 'yes')>Listed publicly</option>
                        <option value="no" @selected(request('public') === 'no')>Private</option>
                    </select>
                </div>
                <div class="tight"><button type="submit">Filter</button></div>
                @if (request()->hasAny(['active', 'public']))
                    <div class="tight">
                        <a href="{{ route('central.admin.plans.index') }}" class="btn ghost">Clear</a>
                    </div>
                @endif
            </div>
        </form>
    </div>

    <div class="card flush">
        <h2>Catalogue <span class="rt muted">{{ number_format($plans->total()) }} plan(s)</span></h2>

        <div class="wrap">
            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Price</th>
                        <th>Trial</th>
                        <th class="num">Employees</th>
                        <th class="num">Branches</th>
                        <th class="num">Storage</th>
                        <th class="num">Subscribers</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        @php
                            /*
                             * Two independent reasons a plan cannot be deleted, both
                             * enforced again server-side in PlanController::destroy().
                             * The button is shown-but-disabled rather than hidden so the
                             * reason is discoverable instead of the action just missing.
                             */
                            $blockedBySubscribers = $plan->subscriptions_count > 0;
                            $isDefault = $plan->slug === $defaultSlug;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $plan->name }}</strong>
                                @if ($isDefault)<span class="tag accent">default</span>@endif
                                <div><code>{{ $plan->slug }}</code></div>
                            </td>

                            <td>
                                {{ number_format((float) $plan->price, 2) }} {{ $plan->currency }}
                                <div class="faint">per {{ $plan->interval === 'yearly' ? 'year' : 'month' }}</div>
                            </td>

                            <td>
                                @if ($plan->trial_days > 0)
                                    {{ $plan->trial_days }} days
                                @else
                                    <span class="muted">none</span>
                                @endif
                            </td>

                            {{-- A null limit means unlimited. It is never rendered as 0. --}}
                            <td class="num">
                                @if ($plan->max_employees === null)
                                    <span class="tag">Unlimited</span>
                                @else
                                    {{ number_format($plan->max_employees) }}
                                @endif
                            </td>
                            <td class="num">
                                @if ($plan->max_branches === null)
                                    <span class="tag">Unlimited</span>
                                @else
                                    {{ number_format($plan->max_branches) }}
                                @endif
                            </td>
                            <td class="num">
                                @if ($plan->max_storage_mb === null)
                                    <span class="tag">Unlimited</span>
                                @elseif ($plan->max_storage_mb >= 1024)
                                    {{ rtrim(rtrim(number_format($plan->max_storage_mb / 1024, 1), '0'), '.') }} GB
                                @else
                                    {{ number_format($plan->max_storage_mb) }} MB
                                @endif
                            </td>

                            <td class="num">
                                {{ number_format($plan->subscriptions_count) }}
                                @if ($plan->live_subscriptions_count > 0)
                                    <div class="faint">{{ number_format($plan->live_subscriptions_count) }} live</div>
                                @endif
                            </td>

                            <td>
                                <span class="tag {{ $plan->is_active ? 'ok' : 'bad' }}">
                                    {{ $plan->is_active ? 'active' : 'inactive' }}
                                </span>
                                <span class="tag {{ $plan->is_public ? 'info' : '' }}">
                                    {{ $plan->is_public ? 'listed' : 'private' }}
                                </span>
                            </td>

                            <td class="actions">
                                <a href="{{ route('central.admin.plans.edit', $plan) }}" class="btn ghost sm">Edit</a>

                                <form method="POST" action="{{ route('central.admin.plans.toggle', $plan) }}"
                                      style="display:inline-block"
                                      data-confirm="{{ $plan->is_active
                                          ? 'Deactivate ' . $plan->name . '? It disappears from signup. Existing subscribers keep it and keep being billed.'
                                          : 'Activate ' . $plan->name . '? It becomes sellable again.' }}">
                                    @csrf
                                    <button type="submit" class="ghost sm">
                                        {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>

                                @if ($blockedBySubscribers)
                                    <button type="button" class="danger sm" disabled
                                            title="{{ $plan->subscriptions_count }} subscription(s) reference this plan. Deleting it would break their billing history - deactivate it instead.">
                                        Delete
                                    </button>
                                @elseif ($isDefault)
                                    <button type="button" class="danger sm" disabled
                                            title="This is the default signup plan. Repoint BILLING_DEFAULT_PLAN before deleting it.">
                                        Delete
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('central.admin.plans.destroy', $plan) }}"
                                          style="display:inline-block"
                                          data-confirm="Delete {{ $plan->name }}? No subscription has ever used it, so nothing breaks - but this cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger sm">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="empty">
                                    <div class="big">◈</div>
                                    @if (request()->hasAny(['active', 'public']))
                                        No plan matches this filter.
                                    @else
                                        No plans yet. Until one exists, a signup creates a workspace with no subscription.
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">{{ $plans->links() }}</div>
    </div>

    <div class="note">
        <strong>Retiring a plan:</strong> deactivate it, do not delete it. Deactivating removes it
        from signup and from the pricing page while every existing subscriber keeps the plan they
        bought. A plan that any subscription has ever referenced cannot be deleted at all &mdash;
        <code>subscriptions.plan_id</code> is a real foreign key and their billing history points at it.
    </div>

@endsection
