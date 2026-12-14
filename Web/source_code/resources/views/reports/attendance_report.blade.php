@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container>
        <x-table :bulkAction="false" :exportOption="false" :searchBox="false">
            <x-slot name="filters">
                <div class="form-group h-42 w-lg-100">
                    <select class="form-select ot-input select2" name="user_id">
                        <option value="">{{ _trans('common.Select Employee') }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ request('user_id') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }} - {{ @$employee->designation->title ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group h-42 w-lg-100">
                    <x-form.tyne-datepicker column="" name="month" label="" data-pick-level="2"
                        value="{{ request('month') ?? now()->format('Y-m') }}" />
                </div>

                <button class="btn-primary-fill d-none d-xl-block" name="excel_export" value="1">
                    {{ _trans('common.Export to Excel') }}
                </button>
            </x-slot>

            <div class="ot-card">
                <div class="d-flex flex-column gap-10 align-items-center justify-content-center mb-20">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-2">
                        {{ @$reportTitle }}
                    </h3>
                    <p class="text-14 fw-normal text-muted mb-2">{{ @$generate }}</p>
                    <div class="d-flex gap-10 flex-wrap mb-10 align-items-center">
                        <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="secondary"></span> W = Weekend</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="warning"></span> L = Leave</span>
                    </div>
                </div>

                <div class="table-responsive">
                    @if (!empty($collection))
                        <table class="table table-bordered tyne-bordered-table td-th-w-20">
                            <thead>
                                <tr>
                                    <th class="sticky-column">Employee List</th>
                                    @for ($i = 1; $i <= (int) date('t'); $i++)
                                        <th class="text-center">{{ $i }}</th>
                                    @endfor
                                    <th class="text-center cell_bg_gray">TA</th>
                                    <th class="text-center cell_bg_gray">TP</th>
                                    <th class="text-center cell_bg_gray">TL</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($collection as $user)
                                    <tr>
                                        <td class="sticky-column">
                                            <x-form.user-info :id="$user['user_id']" :image="getFilePath($user['image'])" :name="$user['name']"
                                                :employeeId="$user['employee_id']" :showDesignation="false" />
                                        </td>

                                        @if ($user['not_joined_days'] > 0)
                                            <td colspan="{{ $user['not_joined_days'] }}"
                                                class="text-center text-muted fw-semibold">
                                                {{ _trans('common.Not Joined') }}
                                            </td>
                                        @endif

                                        @foreach ($user['days'] as $day)
                                            <td class="text-center {{ $day['class'] }}">
                                                <span class="fw-semibold">{{ $day['status'] }}</span>
                                            </td>
                                        @endforeach

                                        <td class="text-center cell_bg_gray text-danger fw-semibold">
                                            {{ $user['total_absent'] }}
                                        </td>
                                        <td class="text-center cell_bg_gray text-success fw-semibold">
                                            {{ $user['total_present'] }}
                                        </td>
                                        <td class="text-center cell_bg_gray text-success fw-semibold">
                                            {{ $user['total_leave'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <x-table.empty :colspan="10" />
                    @endif
                </div>
            </div>
        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="@$collection"></x-table.pagination>
    </x-container>
@endsection
