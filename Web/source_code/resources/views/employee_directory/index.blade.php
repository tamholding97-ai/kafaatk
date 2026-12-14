@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="@$title">
        <x-table :tableResponsive="false" :bulkAction="false" :exportOption="false" :paginationSize="[20, 50, 100, 500, 1000]">
            <x-slot name="filters">
                <div class="form-group w-lg-100">
                    <select name="department_id" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value=""> {{ _trans('common.Select Department') }}</option>
                        @foreach ($departments ?? [] as $department)
                            <option {{ request('department_id') == $department->id ? 'selected' : '' }}
                                value="{{ $department->id }}">{{ $department->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group w-lg-100">
                    <select name="designation_id" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value=""> {{ _trans('common.Select Designation') }}</option>
                        @foreach ($designations ?? [] as $designation)
                            <option {{ request('designation_id') == $designation->id ? 'selected' : '' }}
                                value="{{ $designation->id }}">{{ $designation->title }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot>

            <div class="row">
                @foreach (@$collection as $user)
                    <div class="col-xxl-3 col-xl-4 col-lg-6 col-md-6 mb-3">
                        <div
                            class="phone-book-card {{ in_array($user->status, ['not_checked', 'on_leave']) ? 'leave-status-employee' : '' }} {{ $user->status == 'break' ? 'inactive-status-employee' : '' }} {{ $user->status == 'check_in' ? 'active-status-employee' : '' }} {{ $user->status == 'check_out' ? 'break-status-employee' : '' }} p-24 rounded-3 border h-100">

                            <div class="card-header d-flex align-items-center gap-14 mb-22">
                                <div class="profile-image rounded-circle ">
                                    <img src="{{ $user->avatar }}" alt="image"
                                        class="w-70 h-70 d-block overflow-hidden rounded-circle object-fit-cover object-p-top">
                                </div>
                                <div class="card-header-info d-flex flex-column gap-6 align-items-start">
                                    <h5 class="text-16 fw-bold text-capitalize mb-0">{{ @$user->name }}</h5>
                                    <div class="d-flex align-items-center flex-wrap gap-6 user-time">
                                        <p class="text-14 mb-0 fw-normal line-height-1 text-">{{ @$user->employee_id }}</p>
                                        <div class="horizontal-separator"></div>
                                        <p class="text-14 mb-0 fw-normal line-height-1 text-title">
                                            {{ @$user->department }}
                                        </p>
                                        <div class="horizontal-separator"></div>
                                        <p class="text-14 mb-0 fw-normal line-height-1 text-title">
                                            {{ @$user->designation }}
                                        </p>
                                    </div>

                                    <x-common.badge :data="[
                                        'break' => 'warning',
                                        'check_out' => 'primary',
                                        'on_leave' => 'destructive',
                                        'not_checked' => 'destructive',
                                    ]" :status="@$user->status" :title="@$user->status_title" />
                                </div>
                            </div>
                            <div class="card-details d-flex flex-column gap-8">
                                <div class="d-flex align-items-center gap-10">
                                    <x-common.icons name="call" class="text-subtitle flex-shrink-0" size="18"
                                        stroke-width="1.5" />
                                    <p class="text-14 mb-0 fw-normal line-height-1">{{ @$user->phone }}</p>
                                </div>
                                <div class="d-flex align-items-center gap-10">
                                    <x-common.icons name="chat" class="text-subtitle flex-shrink-0" size="20"
                                        stroke-width="1.5" />
                                    <p class="text-14 mb-0 fw-normal line-height-1 text-break">{{ @$user->email }}</p>
                                </div>
                                <div class="d-flex align-items-center gap-10">
                                    <x-common.icons name="clock" class="text-subtitle flex-shrink-0" size="20"
                                        stroke-width="1.5" />
                                    <p class="text-14 mb-0 fw-normal line-height-1 text-break">
                                        {{ formatDate(now(), null, $user->time_zone) . ' - ' . formatTime(now(), null, $user->time_zone) }}
                                        | {{ $user->time_zone }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="$collection"></x-table.pagination>
    </x-container>
@endsection
