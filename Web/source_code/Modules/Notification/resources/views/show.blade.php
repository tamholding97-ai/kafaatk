@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" button-title="Back" button-route="{{ route('notification.index') }}">
        <div class="notification-content mb-24">
            <div class="notification-header mb-20">
                <h4 class="text-16 fw-semibold text-title mb-8">{{ $notification->title }}</h4>
                <div class="notification-meta d-flex gap-16 flex-wrap">
                    <span class="text-12 text-subtitle">
                        <x-common.icons name="calendar" size="14" stroke-width="1.5" />
                        {{ formatDate($notification->created_at) }} {{ formatTime($notification->created_at) }}
                    </span>
                    @if ($notification->web_redirect_url)
                        <a href="{{ url($notification->web_redirect_url) }}" target="_blank">
                            <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold p-2">
                                <x-common.icons name="external_link" class="" size="16" stroke-width="1.5" />
                                <span class="text-capitalize">{{ _trans('common.Open Link') }}</span>
                            </x-common.tyne-badge>
                        </a>
                    @endif
                </div>

            </div>

            {{-- Message Content --}}
            <div class="notification-message mb-20">
                <h5 class="text-14 fw-semibold text-subtitle mb-8 text-uppercase">{{ _trans('common.Message') }}</h5>
                <div class="message-content p-16 bg-light rounded border">
                    {!! $notification->message !!}
                </div>
            </div>
        </div>

        <div class="ot-card mb-20">
            <h3 class="card-title text-16 fw-bold text-capitalize mb-16">{{ _trans('common.Additional Information') }}</h3>
            <div class="border-top mb-16 mt-16"></div>

            <div class="row">
                <div class="col-md-6">
                    <div class="info-item mb-16">
                        <span
                            class="text-12 fw-normal text-subtitle d-block mb-4 text-uppercase">{{ _trans('common.Notification ID') }}</span>
                        <h6 class="text-14 fw-semibold text-title mb-0">#{{ $notification->id }}</h6>
                    </div>

                    <div class="info-item mb-16">
                        <span
                            class="text-12 fw-normal text-subtitle d-block mb-4 text-uppercase">{{ _trans('common.Is Seen') }}</span>
                        <div class="d-flex align-items-center gap-8">
                            <x-common.badge status="{{ $notification->is_seen ? 'yes' : 'no' }}"></x-common.badge>
                        </div>
                    </div>

                    <div class="info-item mb-16">
                        <span
                            class="text-12 fw-normal text-subtitle d-block mb-4 text-uppercase">{{ _trans('common.Seen at') }}</span>
                        <h6 class="text-14 fw-semibold text-title mb-0">
                            {{ formatTime($notification->seen_at) }} {{ formatDate($notification->seen_at) }}
                        </h6>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-item mb-16">
                        <span
                            class="text-12 fw-normal text-subtitle d-block mb-4 text-uppercase">{{ _trans('common.Created At') }}</span>
                        <h6 class="text-14 fw-semibold text-title mb-0">
                            {{ formatDate($notification->created_at) }} {{ formatTime($notification->created_at) }}
                        </h6>
                    </div>

                    <div class="info-item mb-16">
                        <span
                            class="text-12 fw-normal text-subtitle d-block mb-4 text-uppercase">{{ _trans('common.Updated At') }}</span>
                        <h6 class="text-14 fw-semibold text-title mb-0">
                            {{ formatDate($notification->updated_at) }} {{ formatTime($notification->updated_at) }}
                        </h6>
                    </div>
                </div>
            </div>
        </div>
    </x-container>
@endsection
