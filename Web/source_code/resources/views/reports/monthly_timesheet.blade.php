@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container>
        <x-table :bulkAction="false" :exportOption="false" :searchBox="false" :tableResponsive="false" :paginationSize="false">
            <x-slot name="filters">
                <div class="form-group min-w-50 h-42 w-lg-100">
                    <x-form.tyne-datepicker column="" name="month" label="" data-pick-level="2"
                        value="{{ request('month') ?? now()->format('Y-m') }}" />
                </div>
                {{-- Select employee --}}
                @if (hasPermission('see_others_attendance'))

                    <div class="form-group h-42 w-lg-100">
                        <select name="department_id" class="form-select select2-input ot-input mb-3 modal_select2">
                            <option value=""> {{ _trans('common.Select department') }}</option>
                            @foreach ($departments ?? [] as $department)
                                <option value="{{ $department->id }}"
                                    {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                    {{ $department->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group h-42 w-lg-100">
                        <select name="employee_id" class="form-select select2-input ot-input mb-3 modal_select2">
                            <option value=""> {{ _trans('common.Select Employee') }}</option>
                            @foreach ($employees ?? [] as $row)
                                @if (in_array(auth()->user()->role_id, [1, 2]))
                                    <option value="{{ $row->id }}"
                                        {{ request('employee_id') == $row->id ? 'selected' : '' }}>
                                        {{ $row->name }}
                                    </option>
                                @else
                                    @if (auth()->id() == $row->id)
                                        <option value="{{ $row->id }}" selected>
                                            {{ $row->name }}
                                        </option>
                                    @endif
                                @endif
                            @endforeach
                        </select>
                    </div>
                @endif
            </x-slot>

            <div class="row mt-20">
                <div class="col-xxl-10 col-xl-10 mx-auto">
                    <div class="ot-card mb-3 border">
                        <div class="bg-white p-24 rounded-lg shadow-md" id="notice-content">
                            <!-- Logo + Org -->
                            <div class="text-center">
                                <div class="d-flex justify-content-center">
                                    <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar-logo">
                                        <img class="full-logo" src="{{ @globalSetting('logo', 'brand') }}"
                                            alt="trustedhrm">
                                    </a>
                                </div>
                                <p class="text-sm text-subtitle mb-0 mt-8">{{ globalSetting('company_address', 'brand') }}
                                </p>
                                <p class="mb-0">{{ _trans('common.Call:') }}
                                    {{ globalSetting('company_phone', 'brand') }} | {{ _trans('common.Email:') }}
                                    {{ globalSetting('company_email', 'brand') }} | {{ _trans('common.Web:') }}
                                    {{ globalSetting('company_domain', 'brand') }} </p>
                            </div>

                            <div class="border-bottom border-primary mb-18 mt-32 w-full"></div>
                            <!-- Report Heading -->
                            <h3 class="text-title fs-5 fw-bold text-capitalize text-center  mb-16">
                                {{ $title }}</h3>

                            <div class="d-flex align-items-center flex-wrap gap-15 mb-20">
                                <div class="profile-img position-relative">
                                    <div
                                        class="border radius-4 wh-100 mb-6 overflow-hidden m-auto bg-primary position-relative">
                                        <img class="object-fit-cover object-p-top" src="{{ $collection['avatar'] }}"
                                            alt="{{ $collection['name'] }}" width="80" height="85">
                                    </div>
                                </div>
                                {{-- Employee Info --}}
                                <div class="d-flex flex-column gap-1">
                                    <div class="d-flex align-items-center gap-5">
                                        <span
                                            class="text-title fw-semibold text-capitalize min-w-100">{{ _trans('common.Name') }}</span>
                                        <span class="text-title  text-capitalize">: {{ $collection['name'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-5">
                                        <span
                                            class="text-title fw-semibold text-capitalize min-w-100">{{ _trans('common.Designation') }}</span>
                                        <span class="text-title  text-capitalize">:
                                            {{ $collection['designation'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-5">
                                        <span
                                            class="text-title fw-semibold text-capitalize min-w-100">{{ _trans('common.Month') }}</span>
                                        <span class="text-title  text-capitalize">: {{ $collection['month'] }}</span>
                                    </div>

                                    <div class="d-flex align-items-center gap-5">
                                        <span
                                            class="text-title fw-semibold text-capitalize min-w-100">{{ _trans('common.Schedule') }}</span>
                                        <span class="text-title  text-capitalize">:
                                            {{ $collection['duty_schedule'] }}</span>
                                    </div>
                                </div>
                                {{-- / --}}
                            </div>

                            {{-- Table --}}
                            <div class="attendance-report-container mb-30">
                                <div class="table-responsive">
                                    <table class="table table-bordered tyne-bordered-table">
                                        <thead>
                                            <tr>
                                                <th class="text- cell_bg_gray">
                                                    {{ _trans('common.Day') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Date') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Check In') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Check Out') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Late') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Early Exit') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Stay Time') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Break') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Worked Time') }}
                                                </th>
                                                <th class="cell_bg_gray">
                                                    {{ _trans('common.Reason') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($collection['data'] as $row)
                                                @if ($row['is_holiday'])
                                                    <tr>
                                                        <td class="text-title fw-semibold">
                                                            {{ $row['day'] }}
                                                        </td>
                                                        <td>{{ $row['date'] }}</td>
                                                        <td colspan="7" class="fw-semibold text-danger text-center">
                                                            {{ _trans('common.Holiday') }}
                                                        </td>
                                                    </tr>
                                                @elseif ($row['is_leave'])
                                                    <tr>
                                                        <td class="text-title fw-semibold">
                                                            {{ $row['day'] }}
                                                        </td>
                                                        <td>{{ $row['date'] }}</td>
                                                        <td colspan="7" class="fw-semibold text-warning text-center">
                                                            {{ _trans('common.Leave') }}
                                                        </td>
                                                    </tr>
                                                @else
                                                    <tr>
                                                        <td class="text-title fw-semibold">
                                                            {{ $row['day'] }}
                                                        </td>
                                                        <td>{{ $row['date'] }}</td>
                                                        <td>{{ $row['check_in'] }}</td>
                                                        <td>{{ $row['check_out'] }}</td>
                                                        <td>{{ $row['late_time'] }}</td>
                                                        <td>{{ $row['early_exit_time'] }}</td>
                                                        <td>{{ $row['stay_time'] }}</td>
                                                        <td>
                                                            {{ $row['break_time'] }}
                                                            @if ($row['break_count'] > 0)
                                                                - ({{ $row['break_count'] }})
                                                            @else
                                                                {{ '' }}
                                                            @endif
                                                        </td>
                                                        <td>{{ $row['worked_time'] }}</td>
                                                        <td>
                                                            @if ($row['late_reason'])
                                                                {{ _trans('common.Checkin: ') }}{{ $row['late_reason'] }}<br>
                                                            @endif

                                                            @if ($row['early_exit_reason'])
                                                                {{ _trans('common.Checkout: ') }}{{ $row['early_exit_reason'] }}
                                                            @endif

                                                            @if (!$row['late_reason'] && !$row['early_exit_reason'])
                                                                --
                                                            @endif
                                                        </td>

                                                    </tr>
                                                @endif
                                            @empty
                                                <x-table.empty colspan="10"></x-table.empty>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            {{-- / --}}

                            {{-- Employee Summary --}}
                            <div class="d-flex flex-column gap-1 mb-20">
                                <div class="d-flex align-items-center gap-5">
                                    <span class="text-title fw-semibold text-capitalize min-w-150">
                                        {{ _trans('common.Attendance') }}
                                    </span>
                                    <span class="text-title  text-capitalize">
                                        : {{ $collection['attendance'] }} / 100%
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-5">
                                    <span
                                        class="text-title fw-semibold text-capitalize min-w-150">{{ _trans('common.Total Working Hours') }}</span>
                                    <span class="text-title  text-capitalize">:
                                        {{ $collection['total_working_hours'] }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-5">
                                    <span
                                        class="text-title fw-semibold text-capitalize min-w-150">{{ _trans('common.Total Working Days') }}</span>
                                    <span class="text-title  text-capitalize">:
                                        {{ $collection['total_working_days'] }}</span>
                                </div>
                            </div>
                            {{-- / --}}

                            <!-- Signature -->
                            <div class="mt-50 d-flex align-items-center justify-content-between">
                                <div class="signature">
                                    <div class="border-bottom border-primary mb-10 mt-32 min-w-100"></div>
                                    <span class="fw-semibold">{{ _trans('common.Managing Director') }}</span>
                                    <p class="mb-0">{{ globalSetting('company_name', 'brand') }}</p>
                                </div>
                                <div class="signature">
                                    <div class="border-bottom border-primary mb-10 mt-32 min-w-100"></div>
                                    <span class="fw-semibold">{{ _trans('common.Employee') }}</span>
                                    <p class="mb-0">{{ globalSetting('company_name', 'brand') }}</p>
                                </div>
                            </div>
                            {{-- / --}}
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-23 align-items-center mt-32 mb-30">
                        <a href="#" onclick="printReport()" class="btn-primary-outline">
                            <span>{{ _trans('common.Print') }}</span>
                        </a>

                        <a href="{{ route('reports.monthly.timesheet.download', request()->query()) }}"
                            class="btn-primary-fill">
                            <x-common.icons name="download" class="" size="16" stroke-width="1.5" />
                            <span>{{ _trans('common.Download') }}</span>
                        </a>

                        @if ($nextEmployeeId)
                            <a href="{{ route(
                                'reports.monthly.timesheet',
                                array_merge(request()->query(), [
                                    'employee_id' => $nextEmployeeId,
                                ]),
                            ) }}"
                                class="btn-primary-fill">
                                <span>{{ _trans('common.Next') }}</span>
                            </a>
                        @endif

                    </div>
                </div>
            </div>
        </x-table>
    </x-container>


@endsection
@push('script')
    <script>
        function printReport() {
            const printContents = document.getElementById('notice-content').innerHTML;
            const originalContents = document.body.innerHTML;

            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }
    </script>
@endpush
