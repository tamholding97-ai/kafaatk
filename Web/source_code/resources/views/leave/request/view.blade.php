@extends('layouts.app')
@section('title', @$title)
@section('content')

    {{-- Summary --}}
    <div class="row g-y-16 mb-3">
        <div class="col-lg-12">
            <div class="ot-card d-flex gap-24 leave-info-widget">
                <div class="leave_img radius-8 bg-primary ">
                    <img class="radius-8 img-fluid" src="{{ getFilePath($model->applicant->avatar) }}" alt="">
                </div>
                <div class="leave_info_content flex-fill">
                    <h3 class="card-title d-flex align-items-center justify-content-start gap-10 flex-wrap">
                        <span>{{ "{$model->type->name} application for {$model->days}" . Str::plural('Day', $model->duration) }}</span>
                        <x-common.badge :status="$model->status" :data="$status" class="fw-semibold radius-20" />
                    </h3>
                    <div class="leave_info_content_body flex-wrap">
                        {{-- Leave Info --}}
                        <div class="leave_info max-w-350">
                            <div class="total-leave h-calc">
                                <div class="user-related-info d-flex flex-column justify-content-between flex-wrap gap-10">
                                    <div class="user-related-info-item separator-list">
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Employee Name') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ $model->applicant->name }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Department') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ @$model->applicant->department->title }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Shift') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ _trans('common.Morning 9am to 5pm') }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Manager') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ @$model->applicant->manager->name }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Leave From') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ formatDate(@$model->leave_from) }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Leave To') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ formatDate(@$model->leave_to) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="border-right d-none d-xl-block"></div>
                        {{-- Log History --}}
                        <div class="log_history max-w-350">
                            <h6 class="card-title text-16 d-flex align-items-center gap-10 mb-15">
                                <span>{{ _trans('common.Log History') }}</span>
                            </h6>
                            <div class="appointment-schedule">
                                <div class="timeline max-height-300 overflow-y-auto hide-scroll pt-0 pl-0 pb-0">
                                    @forelse ($model->logs() as $log)
                                        <div class="timeline-item">
                                            <div class="time">
                                                {{ formatTime($log->action_time) }}<br><span>{{ formatDate($log->action_date) }}</span>
                                            </div>
                                            <div class="circle"></div>
                                            <div class="content">
                                                <div class="user">
                                                    <div>
                                                        <strong>{{ @$log->action }}</strong><br>
                                                        <span>{!! @$log->message !!}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="paragraph text-subtitle text-14">{{ _trans('common.No log found') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- / --}}
    {{-- Form --}}
    <div class="ot-card mb-3">
        <div class="row g-y-16 ">
            <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6">
                <div class="h-calc border-right">
                    <h3 class="card-title d-flex align-items-center gap-10">
                        <span>{{ _trans('common.Reasons') }}</span>
                    </h3>
                    <p class="form-control bg-white text-area-view" rows="8" readonly>{!! $model->reason !!}</p>

                    <div class="col-md-12 text-right mt-3 mb-3 mr-5">
                        <div class="form-group d-flex justify-content-start gap-10">
                            @foreach ($model->attached_files as $file)
                                <a href="{{ $file }}" target="_blank" class="btn-regular-soft">
                                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path d="M11.0273 16.8767L17.499 10.25" stroke="currentColor" stroke-width="1.5"
                                            stroke-linecap="round" stroke-linejoin="round">
                                        </path>
                                        <path
                                            d="M13.3338 5.0001L6.32209 12.1551C6.00964 12.4676 5.83411 12.8915 5.83411 13.3334C5.83411 13.7754 6.00964 14.1992 6.32209 14.5118C6.63464 14.8242 7.05848 14.9997 7.50042 14.9997C7.94236 14.9997 8.36621 14.8242 8.67876 14.5118L15.6904 7.35677C16.3153 6.73168 16.6664 5.88398 16.6664 5.0001C16.6664 4.11622 16.3153 3.26853 15.6904 2.64344C15.0653 2.01853 14.2176 1.66748 13.3338 1.66748C12.4499 1.66748 11.6022 2.01853 10.9771 2.64344L3.96459 9.7976C3.02683 10.7354 2.5 12.0072 2.5 13.3334C2.5 14.6596 3.02683 15.9315 3.96459 16.8693C4.90235 17.807 6.17423 18.3339 7.50042 18.3339C8.82662 18.3339 10.0985 17.807 11.0363 16.8693"
                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                            stroke-linejoin="round">
                                        </path>
                                    </svg>
                                    {{ _trans('common.Preview Attachment') }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @if ($model->response != null)
                <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6">
                    <h3 class="card-title d-flex align-items-center gap-10 ">
                        <span>{{ _trans('common.Manager’s Response') }}</span>
                    </h3>
                    <p class="form-control bg-white text-area-view">
                        {!! $model->response !!}
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection
