@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row g-y-16 mb-16">
        <div class="col-xxl-9 col-xl-8 col-lg-12 ">

            <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('award.index') }}">

                <div class="ot-card bg-primary border mb-30">
                    <div class="d-flex align-items-start flex-wrap flex-md-nowrap  gap-20">
                        <div class="award-profile">
                            @if (@$award->user->avatar)
                                <img class="w-200 h-200 radius-8 object-fit-cover" src="{{ @$award->user->avatar }}"
                                    alt="{{ @$award->user->name }}">
                            @else
                                <img class="w-200 h-200 radius-8 object-fit-cover" src="{{ @$award->user->avatar }}"
                                    alt="{{ @$award->user->name }}">
                            @endif
                        </div>
                        <div class="w-100">
                            <div
                                class="d-flex align-items-start gap-20 justify-content-between flex-wrap w-100 border-bottom pb-20 mb-20">
                                <div class="award-info flex-shrink-0">
                                    <h3 class="card-title mb-0 fw-bold">{{ @$award->user->name }}</h3>
                                    <p class="text-muted mb-6">{{ @$award->user->designation->title ?? 'N/A' }}</p>
                                    <p class="text-muted mb-6">{{ @$award->user->phone }}</p>
                                    <x-common.tyne-badge :status="@$award->status" variant="success" class="fw-bold" />
                                </div>
                                <div class="achievement">
                                    <h3 class="text-14 mb-10 fw-semibold">{{ _trans('common.Achievement') }}</h3>
                                    @if (@$award->type->badge_icon)
                                        <img src="{{ @$award->type->badge_icon }}" alt="Badge"
                                            class="w-60 h-60 object-fit-cover radius-8 p-1 border">
                                    @endif
                                </div>
                            </div>

                            {{-- Award Details --}}
                            <div class="row g-y-10 w-100">
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Award Type') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ @$award->type->name ?? 'N/A' }}
                                            @if (@$award->type->duration)
                                                <span class="badge bg-light text-dark ms-2">({{ @$award->type->duration }}
                                                    days)</span>
                                            @endif
                                        </h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Status') }}</p>
                                        <h6
                                            class="title text-{{ $award->status == 'active' ? 'success' : ($award->status == 'hold' ? 'warning' : 'info') }} text-16 fw-bold mb-8 d-block">
                                            {{ ucfirst($award->status) }}
                                        </h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Created Date') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ formatDate($award->created_at) }}
                                        </h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Award Date') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ $award->date ? $award->date->format('d M Y') : 'N/A' }}</h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Show Popup') }}</p>
                                        <h6
                                            class="title text-{{ $award->show_popup ? 'success' : 'secondary' }} text-16 fw-bold mb-8 d-block">
                                            {{ $award->show_popup ? _trans('common.Yes') : _trans('common.No') }}
                                        </h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Update By') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ @$award->updatedBy->name ?? 'N/A' }}</h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Expire Date') }}</p>
                                        <h6
                                            class="title text-{{ $award->isExpired() ? 'danger' : 'success' }} text-16 fw-bold mb-8 d-block">
                                            @if (@$award->expire_date)
                                                {{ $award->expire_date->format('d M Y') }}
                                                @if ($award->isExpired())
                                                    <small class="text-danger d-block">({{ _trans('common.Expired') }}
                                                        )</small>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </h6>
                                    </div>
                                </div>
                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Created By') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ @$award->createdBy->name ?? 'N/A' }}</h6>
                                    </div>
                                </div>

                                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
                                    <div class="single-item">
                                        <p class="paragraph mb-6 text-subtitle text-uppercase fw-semibold d-block">
                                            {{ _trans('common.Update Date') }}</p>
                                        <h6 class="title text-16 fw-bold mb-8 d-block">
                                            {{ formatDate($award->updated_at) }}
                                        </h6>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                {{-- Description --}}
                <div class="description mb-30">
                    <h3 class="card-title mb-6">{{ _trans('common.Description') }}</h3>
                    <p>
                        {{ $award->description }}
                    </p>
                </div>

                {{-- Award Type Message --}}
                @if (@$award->type->message)
                    <div class="description">
                        <h3 class="card-title mb-6">{{ _trans('common.Award Type Message') }}</h3>
                        <p class="text-muted mb-6"><span class="fw-bold text-title">{{ _trans('common.Subject :') }}</span>
                            {{ _trans('common.Congratulations on Your Outstanding Achievement!') }}</p>
                        <p>Dear “{{ @$award->user->name }}”,</p>
                        <p class="min-height-100 mt-30">
                            {{ $award->type->message }}
                        </p>
                        <p class="fw-bold text-title text-capitalize mb-6 mt-30">{{ @$award->user->department->title }}</p>
                        <p class="text-muted">
                            {{ @$award->user->company->name }}
                        </p>
                    </div>
                @endif

            </x-container>

        </div>
        <div class="col-xxl-3 col-xl-4 col-lg-12">
            <div class="ot-card">
                <h3 class="card-title mb-10">{{ _trans('common.Available Awards') }}</h3>
                <p class="text-muted mb-20 ">{{ _trans('common.Awards not yet achieved by') }} {{ @$award->user->name }}
                </p>

                @if ($availableAwardTypes->count() > 0)
                    <div class="available-awards-list max-height-600 overflow-y-auto">
                        @foreach ($availableAwardTypes as $awardType)
                            <div class="available-award-item">
                                <div class="award-badge">
                                    @if ($awardType->badge_icon)
                                        <img src="{{ $awardType->badge_icon }}" alt="{{ $awardType->name }}"
                                            class="w-50 height-50 object-fit-cover radius-4">
                                    @else
                                        <div
                                            class="w-50 height-50 bg-light d-flex align-items-center justify-content-center radius-4">
                                            <i class="las la-trophy text-warning"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="award-info">
                                    <h6 class="award-name">{{ $awardType->name }}</h6>
                                    @if ($awardType->duration)
                                        <small class="text-muted">{{ $awardType->duration }}
                                            {{ _trans('common.days') }}</small>
                                    @endif
                                    @if ($awardType->message)
                                        <p class="award-message">{{ Str::limit($awardType->message, 50) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-30">
                        <i class="las la-trophy text-muted mb-10" style="font-size: 48px;"></i>
                        <p class="text-muted">{{ _trans('common.No available awards') }}</p>
                        <small class="text-muted">{{ _trans('common.User has achieved all available awards') }}</small>
                    </div>
                @endif
            </div>
        </div>
    </div>

@endsection
