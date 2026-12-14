@extends('layouts.app')

@section('title', _trans('common.Billing'))

@section('content')
<div class="container-fluid">

    @if (! $subscription)
        <div class="alert alert-warning">
            {{ _trans('common.This workspace has no subscription yet. Please contact support.') }}
        </div>
    @else

        @php
            $pendingCancel = $subscription->cancel_at_period_end !== null;
        @endphp

        {{-- Pending cancellation is the most important thing on the page when
             it is true: the workspace is about to stop working. --}}
        @if ($pendingCancel)
            <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
                <div class="flex-grow-1">
                    <strong>{{ _trans('common.Your subscription is scheduled to end on') }}
                        {{ $subscription->current_period_end?->toFormattedDateString() }}.</strong>
                    <br>
                    {{ _trans('common.You keep full access until then. After that the workspace is locked, but no data is deleted.') }}
                </div>
                <form method="POST" action="{{ route('billing.resume') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        {{ _trans('common.Keep my subscription') }}
                    </button>
                </form>
            </div>
        @endif

        <div class="row">
            {{-- ---------- current plan ---------- --}}
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">{{ _trans('common.Current plan') }}</h5>

                        <table class="table table-borderless mb-0">
                            <tr>
                                <th class="ps-0">{{ _trans('common.Plan') }}</th>
                                <td class="text-end"><strong>{{ $subscription->plan?->name ?? '—' }}</strong></td>
                            </tr>
                            <tr>
                                <th class="ps-0">{{ _trans('common.Price') }}</th>
                                <td class="text-end">
                                    @if ((float) ($subscription->plan?->price ?? 0) === 0.0)
                                        {{ _trans('common.Free') }}
                                    @else
                                        {{ number_format((float) $subscription->plan->price, 2) }}
                                        {{ $subscription->plan->currency }}
                                        / {{ $subscription->plan->interval }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="ps-0">{{ _trans('common.Status') }}</th>
                                <td class="text-end">{{ $subscription->status }}</td>
                            </tr>
                            @if ($subscription->trial_ends_at?->isFuture())
                                <tr>
                                    <th class="ps-0">{{ _trans('common.Trial ends') }}</th>
                                    <td class="text-end">{{ $subscription->trial_ends_at->toFormattedDateString() }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th class="ps-0">{{ _trans('common.Renews on') }}</th>
                                <td class="text-end">
                                    {{ $pendingCancel
                                        ? _trans('common.Will not renew')
                                        : $subscription->current_period_end?->toFormattedDateString() }}
                                </td>
                            </tr>
                        </table>

                        <a href="{{ $checkoutUrl }}" class="btn btn-primary mt-3">
                            {{ _trans('common.Manage payment') }}
                        </a>
                        <p class="text-muted small mt-2 mb-0">
                            {{ _trans('common.Payments are handled securely by our payment provider. Card details never reach this system.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- ---------- usage against the caps ---------- --}}
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">{{ _trans('common.Your usage') }}</h5>

                        @foreach ($usage as $resource => $u)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>{{ _trans('common.'.ucfirst($resource)) }}</span>
                                    <span>
                                        {{ number_format($u['used']) }}
                                        {{-- A null limit is unlimited, never zero. --}}
                                        @if ($u['limit'] !== null)
                                            / {{ number_format($u['limit']) }}
                                        @else
                                            <span class="text-muted">/ {{ _trans('common.Unlimited') }}</span>
                                        @endif
                                    </span>
                                </div>
                                @if ($u['limit'])
                                    @php $pct = min(100, round($u['used'] / max($u['limit'], 1) * 100)); @endphp
                                    <div class="progress mt-1" style="height:6px">
                                        <div class="progress-bar {{ $pct >= 100 ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : '') }}"
                                             style="width: {{ $pct }}%"></div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ---------- change plan ---------- --}}
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="mb-1">{{ _trans('common.Change plan') }}</h5>
                <p class="text-muted small">
                    {{ _trans('common.A change applies from your next billing cycle. Nothing is charged now.') }}
                </p>

                <div class="row">
                    @foreach ($plans as $plan)
                        @php $isCurrent = $plan->id === $subscription->plan_id; @endphp
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 {{ $isCurrent ? 'border-primary' : '' }}">
                                <div class="card-body">
                                    <h6 class="mb-1">
                                        {{ $plan->name }}
                                        @if ($isCurrent)
                                            <span class="badge bg-primary">{{ _trans('common.Current') }}</span>
                                        @endif
                                    </h6>
                                    <div class="h4 mb-2">
                                        @if ((float) $plan->price === 0.0)
                                            {{ _trans('common.Free') }}
                                        @else
                                            {{ number_format((float) $plan->price, 0) }} {{ $plan->currency }}
                                            <small class="text-muted">/ {{ $plan->interval }}</small>
                                        @endif
                                    </div>
                                    <ul class="list-unstyled small text-muted mb-3">
                                        <li>{{ $plan->max_employees
                                            ? number_format($plan->max_employees).' '._trans('common.employees')
                                            : _trans('common.Unlimited employees') }}</li>
                                        <li>{{ $plan->max_branches
                                            ? number_format($plan->max_branches).' '._trans('common.branches')
                                            : _trans('common.Unlimited branches') }}</li>
                                    </ul>

                                    @unless ($isCurrent)
                                        <form method="POST" action="{{ route('billing.plan') }}">
                                            @csrf
                                            <input type="hidden" name="plan" value="{{ $plan->slug }}">
                                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                                                {{ _trans('common.Switch to this plan') }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ---------- invoices ---------- --}}
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="mb-3">{{ _trans('common.Invoices') }}</h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ _trans('common.Invoice') }}</th>
                                <th>{{ _trans('common.Date') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="text-end">{{ _trans('common.Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr>
                                    <td><code>{{ $invoice->number }}</code></td>
                                    <td>{{ $invoice->created_at?->toFormattedDateString() }}</td>
                                    <td>
                                        <span class="badge {{ $invoice->status === 'paid' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $invoice->status }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        {{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-muted">{{ _trans('common.No invoices yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ---------- cancel ---------- --}}
        @unless ($pendingCancel)
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="mb-1">{{ _trans('common.Cancel subscription') }}</h5>
                    <p class="text-muted small">
                        {{ _trans('common.You keep full access until the end of the period you have already paid for. Nothing is deleted, and you can restart at any time.') }}
                    </p>

                    <form method="POST" action="{{ route('billing.cancel') }}"
                          onsubmit="return confirm('{{ _trans('common.End your subscription at the end of the current period?') }}')">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label small">
                                    {{ _trans('common.Reason') }}
                                    <span class="text-muted">({{ _trans('common.optional') }})</span>
                                </label>
                                <input type="text" name="reason" class="form-control"
                                       placeholder="{{ _trans('common.Helps us improve') }}">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    {{ _trans('common.Cancel at period end') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endunless

    @endif
</div>
@endsection
