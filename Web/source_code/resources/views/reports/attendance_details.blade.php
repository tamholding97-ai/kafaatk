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
                                {{ $employee->name }}
                                {{ @$employee->designation->title ? ' - ' . @$employee->designation->title : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group h-42 w-lg-100">
                    <x-form.tyne-datepicker column="" name="month" label="" data-pick-level="2"
                        value="{{ request('month') ?? now()->format('Y-m') }}" />
                </div>
            </x-slot>

            <div class="ot-card">
                <div class="d-flex flex-column gap-10 align-items-center justify-content-center mb-20">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-2">
                        {{ @$reportTitle }}
                    </h3>
                    <p class="text-14 fw-normal text-muted mb-2">{{ @$generate }}</p>
                    <div class="d-flex gap-10 flex-wrap mb-10 align-items-center">
                        <span class="tag-variant"> <span class="badge" variant="success"></span> P =
                            {{ _trans('common.Present') }}</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="danger"></span> A =
                            {{ _trans('common.Absent') }}</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="secondary"></span> W =
                            {{ _trans('common.Weekend') }}</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="info"></span> H =
                            {{ _trans('common.Holiday') }}</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="warning"></span> L =
                            {{ _trans('common.Leave') }}</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered tyne-bordered-table attendance-details-table">
                        <thead>
                            <tr>
                                <th class="sticky-column">Employee List</th>
                                @foreach ($chronologicalDays as $dayInfo)
                                    @if ($dayInfo['type'] === 'weekend')
                                        <th class="text-center" rowspan="1">
                                            <span class="tag-variant">
                                                <span class="badge" variant="secondary"></span> W =
                                                {{ _trans('common.Weekend') }}</span>
                                        </th>
                                    @elseif ($dayInfo['type'] === 'holiday')
                                        <th class="text-center" rowspan="1">
                                            <span class="tag-variant">
                                                <span class="badge" variant="info"></span> H =
                                                {{ _trans('common.Holiday') }}</span>
                                        </th>
                                    @else
                                        <th colspan="8" class="text-center">{{ $dayInfo['formatted_date'] }}</th>
                                    @endif
                                @endforeach

                                {{-- absent-cell  --}}
                                <th colspan="1" class="text-center" rowspan="1">
                                    <span class="tag-variant"> <span class="badge" variant="danger"></span> A =
                                        {{ _trans('common.Absent') }}</span>
                                </th>
                                {{-- present-cell  --}}
                                <th colspan="1" class="text-center" rowspan="1">
                                    <span class="tag-variant"> <span class="badge" variant="success"></span> P =
                                        {{ _trans('common.Present') }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th rowspan="2" valign="middle" class="sticky-column">{{ _trans('common.Employee') }}
                                </th>
                                @foreach ($chronologicalDays as $dayInfo)
                                    @if ($dayInfo['type'] === 'weekend')
                                        <th rowspan="{{ $weekendRowspan }}" class="text-center weekend-cell">
                                            <span class="d-block text-14 fw-normal">W</span>
                                            <span class="d-block text-14 fw-normal">{{ $dayInfo['formatted_date'] }}</span>
                                        </th>
                                    @elseif ($dayInfo['type'] === 'holiday')
                                        <th rowspan="{{ $weekendRowspan }}" class="text-center holiday-cell">
                                            <span class="d-block text-14 fw-normal">H</span>
                                            <span class="d-block text-14 fw-normal">{{ $dayInfo['formatted_date'] }}</span>
                                        </th>
                                    @else
                                        {!! $tableHeaders !!}
                                    @endif
                                @endforeach
                                <th class="text-center cell_bg_gray" colspan="1" rowspan="2">
                                    {{ _trans('common.Total Absent') }}</th>
                                <th class="text-center cell_bg_gray" colspan="1" rowspan="2">
                                    {{ _trans('common.Total Present') }}</th>
                            </tr>
                            <tr>
                                @foreach ($chronologicalDays as $dayInfo)
                                    @if ($dayInfo['type'] === 'regular')
                                        {!! $tableBodyTh !!}
                                    @endif
                                @endforeach
                            </tr>
                            @foreach ($collection as $employee)
                                @php
                                    $employeeStats = $employeeStats[$employee['user_id']] ?? [];
                                    $totalAbsent = $employeeStats['totalAbsent'] ?? 0;
                                    $totalPresent = $employeeStats['totalPresent'] ?? 0;
                                    $employeeDays = $employee['days'];
                                @endphp
                                <tr>
                                    <td class="sticky-column">
                                        <x-form.user-info :id="$employee['user_id']" :image="getFilePath($employee['image'])" :name="$employee['name']"
                                            :employeeId="$employee['employee_id']" :showDesignation="false" />
                                    </td>
                                    @foreach ($chronologicalDays as $dayInfo)
                                        @if ($dayInfo['type'] === 'regular')
                                            @php
                                                $dayData = $employeeDays[$dayInfo['date']] ?? null;
                                                $checkIn = $dayData['check_in'] ?? null;
                                                $checkOut = $dayData['check_out'] ?? null;
                                                $stayTime = $dayData['stay_time'] ?? null;
                                                $lateDuration = $dayData['late_duration'] ?? null;
                                                $earlyExitDuration = $dayData['early_exit_duration'] ?? null;
                                                $workedTime = $dayData['worked_time'] ?? null;
                                                $status = $dayData['status'] ?? null;
                                            @endphp
                                            @if ($status === 'Present' || $checkIn)
                                                <td class="text-center">
                                                    {{ $checkIn ? formatTime($checkIn) : '--' }}
                                                </td>
                                                <td class="text-center">
                                                    {{ $checkOut ? formatTime($checkOut) : '--' }}
                                                </td>
                                                <td class="text-center">{{ $stayTime ?: '--' }}</td>
                                                <td
                                                    class="text-center {{ $earlyExitDuration && $earlyExitDuration !== '00:00:00' ? 'text-success' : '' }}">
                                                    {{ $earlyExitDuration && $earlyExitDuration !== '00:00:00' ? '+' . $earlyExitDuration : '--' }}
                                                </td>
                                                <td class="text-center">
                                                    {{ $lateDuration && $lateDuration !== '00:00:00' ? $lateDuration : '--' }}
                                                </td>
                                                <td
                                                    class="text-center {{ $earlyExitDuration && $earlyExitDuration !== '00:00:00' ? 'text-danger' : '' }}">
                                                    {{ $earlyExitDuration && $earlyExitDuration !== '00:00:00' ? $earlyExitDuration : '--' }}
                                                </td>
                                                <td class="text-center">
                                                    {{ $lateDuration && $lateDuration !== '00:00:00' ? '--' : '' }}</td>
                                                <td
                                                    class="text-center {{ $workedTime && $workedTime !== '00:00:00' ? 'text-success' : '' }}">
                                                    {{ $workedTime && $workedTime !== '00:00:00' ? '+' . $workedTime : '--' }}
                                                </td>
                                            @elseif ($status === 'Absent')
                                                <td colspan="8" class="text-center">
                                                    <span class="tag-variant"> <span class="badge" variant="danger"></span>
                                                        A
                                                        = Absent</span>
                                                </td>
                                            @elseif ($status === 'Leave')
                                                <td colspan="8" class="text-center">
                                                    <span class="tag-variant"> <span class="badge"
                                                            variant="warning"></span>
                                                        L = Leave</span>
                                                </td>
                                            @else
                                                <td colspan="8" class="text-center">--</td>
                                            @endif
                                        @elseif ($dayInfo['type'] === 'weekend')
                                            {{-- Weekend header spans all rows, no data cell needed --}}
                                        @elseif ($dayInfo['type'] === 'holiday')
                                            {{-- Holiday header spans all rows, no data cell needed --}}
                                        @endif
                                    @endforeach
                                    <td class="text-center text-danger cell_bg_gray">
                                        <div class="d-block">
                                            <span
                                                class="text-14 fw-normal d-block font-semibold">{{ $totalAbsent }}</span>
                                            <span class="text-14 fw-normal text-muted">Days</span>
                                        </div>
                                    </td>
                                    <td class="text-center text-success cell_bg_gray">
                                        <div class="d-block">
                                            <span
                                                class="text-14 fw-normal d-block font-semibold">{{ $totalPresent }}</span>
                                            <span class="text-14 fw-normal text-muted">Days</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>
            </div>

            </div>
            {{-- Pagination --}}
            <x-table.pagination :data="@$collection"></x-table.pagination>
        </x-table>
    </x-container>
@endsection
