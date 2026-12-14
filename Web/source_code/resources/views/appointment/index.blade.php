@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row g-y-16 mb-16">
        <div class="col-lg-12">
            <div class="ot-card">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    {{ _trans('common.Appointment Management') }}
                </h3>
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                    <div class="meeting-summery-widget d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-primary text-20">{{ $stats['today'] ?? 0 }}</h6>
                            <p class="paragraph mb-0 text-14 text-subtitle fw-semibold text-capitalize">
                                {{ _trans('common.Today Scheduled') }}</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="meeting-summery-widget d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-warning text-20">{{ $stats['upcoming'] ?? 0 }}</h6>
                            <p class="paragraph mb-0 text-14 text-subtitle fw-semibold text-capitalize">
                                {{ _trans('common.Upcoming') }}</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="meeting-summery-widget d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-success text-20">{{ $stats['completed'] ?? 0 }}</h6>
                            <p class="paragraph mb-0 text-14 text-subtitle fw-semibold text-capitalize">
                                {{ _trans('common.Completed') }}</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="meeting-summery-widget d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-warning text-20">{{ $stats['ongoing'] ?? 0 }}</h6>
                            <p class="paragraph mb-0 text-14 text-subtitle fw-semibold text-capitalize">
                                {{ _trans('common.Ongoing') }}</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="meeting-summery-widget d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-bold mb-6 text-danger text-20">{{ $stats['cancelled'] ?? 0 }}</h6>
                            <p class="paragraph mb-0 text-14 text-subtitle fw-semibold text-capitalize">
                                {{ _trans('common.Cancelled') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <x-container :title="@$title">
        <x-table buttonTitile="Add New" :bulkAction="false" :exportOption="false" buttonRoute="{{ route('appointment.create') }}"
            permission="appointment_create" :tableResponsive="false" paginationSize="" :searchBox="false" :searchButton="false">

            <div class="row">
                <div class="col-lg-4 mb-16">
                    <x-form.tyne-datepicker-inline column="" class="border radius-8 overflow-hidden"
                        name="meeting_date" data-title="Calendar" data-date-format="dd-mm-yyyy"
                        value="{{ $selectedDate ?? '' }}" :highlighted-dates="$highlightedDates ?? []" />
                </div>
                <div class="col-xl-8 col-lg-8 mb-16">
                    <div class="appointment-list-grid  max-height-800 overflow-y-auto d-grid gap-16">
                        @forelse ($collection as $appointment)
                            <div class="ot-card border radius-8 p-22 d-flex flex-column">
                                <h3 class="text-16 text-title fw-semibold mb-16">{{ $appointment->title }}</h3>

                                <div class="d-flex align-items-center gap-24 mb-16 flex-wrap">
                                    <div class="d-flex align-items-center gap-8">
                                        <div class="profile-image rounded-circle wh-32px flex-shrink-0">
                                            <img src="{{ getFilePath($appointment->createdBy->image) }}"
                                                alt="{{ $appointment->createdBy->name }}"
                                                class="w-32px h-32px rounded-circle img-fluid">
                                        </div>
                                        <div class="d-flex flex-column">
                                            <span
                                                class="text-12 fw-semibold text-title">{{ $appointment->createdBy->name }}</span>
                                            <span
                                                class="text-12 text-subtitle font-normal">{{ _trans('common.Staff') }}</span>
                                        </div>
                                    </div>

                                    <span class="text-14 text-title fw-medium mx-12 d-none d-lg-block">to</span>

                                    <div class="d-flex align-items-center gap-8">
                                        <div class="profile-image rounded-circle wh-32px flex-shrink-0">
                                            <img src="{{ getFilePath($appointment->appointmentWith->image) }}"
                                                alt="{{ $appointment->appointmentWith->name }}"
                                                class="w-32px h-32px rounded-circle img-fluid">
                                        </div>
                                        <div class="d-flex flex-column">
                                            <span
                                                class="text-12 fw-semibold text-title">{{ $appointment->appointmentWith->name }}</span>
                                            <span
                                                class="text-12 text-subtitle font-normal">{{ _trans('common.HR') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-16">
                                    @php
                                        $status = $appointment->status ?? 'pending';
                                        $variantMap = [
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'completed' => 'success',
                                            'rejected' => 'destructive',
                                            'cancelled' => 'destructive',
                                        ];
                                        $variant = $variantMap[$status] ?? 'primary';
                                    @endphp
                                    <x-common.tyne-badge variant="{{ $variant }}" class="radius-20 fw-semibold">
                                        <span class="text-capitalize">{{ ucfirst($status) }}</span>
                                    </x-common.tyne-badge>
                                </div>

                                <div class="d-flex gap-12 mb-16 flex-wrap">
                                    <div class="d-flex align-items-center gap-8 bg-light rounded-8 p-10 flex-fill radius-4">
                                        <x-common.icons name="calendar" class="text-title" size="16"
                                            stroke-width="1.5" />
                                        <span
                                            class="text-14 text-title font-medium">{{ formatDate($appointment->date, 'l, d F Y') }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-8 bg-light rounded-8 p-12 radius-4">
                                        <x-common.icons name="time" class="text-title" size="16"
                                            stroke-width="1.5" />
                                        <span
                                            class="text-14 text-title font-medium">{{ formatTime($appointment->start_time) }}</span>
                                    </div>
                                </div>
                                <div class="w-full bg-light d-block mb-16 border-top"></div>
                                <div class="d-flex gap-12 d-flex align-items-center flex-wrap">
                                    <div class="d-flex gap-12 flex-fill">
                                        <a href="{{ route('appointment.show', $appointment->id) }}">
                                            <x-common.tyne-badge variant="success" class="radius-6 fw-semibold">
                                                <x-common.icons name="eye" class="" size="16"
                                                    stroke-width="1.5" />
                                                <span class="text-capitalize">{{ _trans('common.Details') }}</span>
                                            </x-common.tyne-badge>
                                        </a>
                                        @if (
                                            $appointment->status === 'pending' &&
                                                in_array(auth()->id(), [optional($appointment)->created_by, optional($appointment)->appointment_with]))
                                            <a href="{{ route('appointment.edit', $appointment->id) }}">
                                                <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold">
                                                    <x-common.icons name="edit" class="" size="16"
                                                        stroke-width="1.5" />
                                                    <span class="text-capitalize">{{ _trans('common.Edit') }}</span>
                                                </x-common.tyne-badge>
                                            </a>
                                        @endif
                                    </div>
                                    <a href="{{ route('appointment.delete', $appointment->id) }}"
                                        onclick="return confirm('{{ _trans('common.Are you sure?') }}')">
                                        <x-common.tyne-badge variant="destructive" class="radius-6 fw-semibold">
                                            <x-common.icons name="trash" class="" size="16"
                                                stroke-width="1.5" />
                                            <span class="text-capitalize">{{ _trans('common.Delete') }}</span>
                                        </x-common.tyne-badge>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <x-table.empty :colspan="10" />
                        @endforelse
                    </div>
                </div>
            </div>
        </x-table>
        <x-table.pagination :data="$collection"></x-table.pagination>
    </x-container>
@endsection
