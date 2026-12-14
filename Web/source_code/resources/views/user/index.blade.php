@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="@$title">
        <x-table class="min-height-500" buttonTitile="Create" :bulkAction="false" buttonRoute="{{ route('user.form') }}"
            permission="user_create">

            {{-- Filters --}}
            <x-slot name="filters">

                {{-- Trash --}}
                <a href="{{ route('user.trashed') }}" class="btn-primary-fill align-items-center gap-1  d-none d-xl-block">
                    <x-common.icons name="trash" class="" size="18" stroke-width="1.5" />
                    {{ _trans('common.Trash') }}
                </a>
                {{-- /Trash --}}

                {{-- Designation --}}
                <div class="form-group w-lg-100">
                    <select name="designation_id" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value=""> {{ _trans('common.Designation') }}</option>
                        @foreach ($designations ?? [] as $designation)
                            <option {{ request('designation_id') == $designation->id ? 'selected' : '' }}
                                value="{{ $designation->id }}">{{ $designation->title }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- /Designation --}}

                {{-- Department --}}
                <div class="form-group w-lg-100">
                    <select name="department_id" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value=""> {{ _trans('common.Department') }}</option>
                        @foreach ($departments ?? [] as $department)
                            <option {{ request('department_id') == $department->id ? 'selected' : '' }}
                                value="{{ $department->id }}">{{ $department->title }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- /Department --}}

                {{-- Status --}}
                <div class="form-group w-lg-100">
                    <select name="status" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value="">{{ _trans('common.Status') }}</option>
                        @foreach ($statuses ?? [] as $stasus)
                            <option {{ request('status') == $stasus ? 'selected' : '' }} value="{{ $stasus }}">
                                {{ ucfirst($stasus) }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- /Status --}}
            </x-slot>
            {{-- /Filters --}}

            {{-- Table Summary --}}
            <div class="ot-card bg-primary-soft border mb-3 p-16 radius-4">
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                    @foreach ($employeeSummary ?? [] as $data)
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-20 {{ $data['class'] }} fw-bold mb-6">
                                    {{ $data['value'] }}</h6>
                                <p class="paragraph mb-0 text-title fw-medium">{{ $data['title'] }}</p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                    @endforeach
                </div>
            </div>
            {{-- /Table Summary --}}

            {{-- Table --}}
            <table class="table table-bordered" id="table">
                <thead class="thead">
                    <tr>
                        <th class="w-90 text-center">{{ _trans('common.ID') }}</th>
                        <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                        <th>{{ _trans('common.Work Profile') }}</th>
                        <th>{{ _trans('common.Employee Status') }}</th>
                        <th>{{ _trans('common.Other Info') }}</th>
                        <th class="no-export">{{ _trans('common.Action') }}</th>
                    </tr>

                </thead>
                <tbody class="tbody">
                    @forelse ($collection ?? [] as $row)
                        <tr>
                            <td class="max-w-110 p-0 sticky-column">
                                <div class="profile-img position-relative">
                                    <div
                                        class="border rounded-circle wh-50 mb-6 overflow-hidden m-auto bg-primary position-relative">
                                        <img class="wh-50 object-fit-cover object-p-top" src="{{ $row->avatar }}"
                                            alt="{{ $row->name }}">
                                    </div>
                                    <span
                                        class="profile-complete-status {{ @$row->personalInfo->profile_percentage == 100 ? 'bg-success' : '' }}">
                                        {{ @$row->personalInfo->profile_percentage }} %
                                    </span>
                                </div>
                                <div class="d-flex align-items-center justify-content-center gap-0">
                                    <span class="text-12 fw-semibold text-primary text-wrap">{{ $row->employee_id }}</span>
                                </div>
                            </td>
                            <td class="max-w-310 min-w-310">
                                {{-- list-widget --}}
                                <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                    <li class="list-widget-item d-flex align-items-center gap-3">

                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Name</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                                <a
                                                    href="{{ route('user.profile', ['id' => $row->id]) }}">{{ $row->name }}</a>

                                            </h4>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Desig</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <p
                                                class="position-relative text-12 fw-medium text-capitalize text-tertiary mb-0">
                                                {{ $row->designation->title ?? 'N/A' }}
                                            </p>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Email</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <p
                                                class="position-relative text-12 fw-medium text-lowercase text-subtitle mb-0">
                                                {{ $row->email }}
                                            </p>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Phone</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-medium text-lowercase text-subtitle mb-0">
                                                {{ $row->phone }}
                                            </h4>
                                        </div>
                                    </li>
                                </ul>
                            </td>
                            <td class="max-w-310 min-w-310">
                                {{-- list-widget --}}
                                <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Joining Date</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                                {{ @$row->salaryConfig->joining_date }}
                                            </h4>
                                        </div>
                                    </li>

                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Shift</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            @if (isModuleActive('MultiShift'))
                                                @foreach ($row->attendanceConfig->dutySchedules as $dutySchedule)
                                                    <p
                                                        class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0 max-w-200 text-wrap">
                                                        {{ $dutySchedule->shift }}
                                                        ({{ formatTime($dutySchedule->start_time) }}
                                                        -
                                                        {{ formatTime($dutySchedule->end_time) }})
                                                    </p>
                                                @endforeach
                                            @else
                                                <p
                                                    class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0 max-w-200 text-wrap">
                                                    {{ @$row->attendanceConfig->dutySchedules[0]->shift }}
                                                    ({{ formatTime(@$row->attendanceConfig->dutySchedules[0]->start_time) }}
                                                    -
                                                    {{ formatTime(@$row->attendanceConfig->dutySchedules[0]->end_time) }}
                                                    )
                                                </p>
                                            @endif
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Payslip type</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-subtitle mb-0">
                                                {{ @$row->salaryConfig->payslip_type }}
                                            </h4>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Department</span>
                                            <span> : </span>
                                        </div>

                                        <h4 class="active-status text-capitalize">
                                            {{ @$row->department->title ?? 'N/A' }}
                                        </h4>
                                    </li>
                                </ul>
                            </td>
                            <td>
                                {{-- list-widget --}}
                                <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Employee Status</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-title mb-0 {{ $row->status }}">
                                                {{ $row->status }}
                                            </h4>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Reporting Manager</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-subtitle mb-0">
                                                {{ @$row->manager->name ?? 'N/A' }}
                                            </h4>
                                        </div>
                                    </li>

                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Job Type</span>
                                            <span> : </span>
                                        </div>
                                        {{-- Status --}}
                                        <h4
                                            class="position-relative text-12 fw-semibold text-capitalize text-subtitle mb-0">
                                            {{ isset($row->job_type) ? str_replace('_', ' ', $row->job_type) : 'N/A' }}
                                        </h4>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Role</span>
                                            <span> : </span>
                                        </div>
                                        <p class="mb-0 p-wrapper active-status">
                                            {{ $row->role->name ?? 'N/A' }}
                                        </p>
                                    </li>

                                </ul>
                            </td>
                            <td class="min-w-300 max-w-300 over-flow-ellipsis over-flow-hidden">
                                {{-- list-widget --}}
                                <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Blood Group</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                                {{ @$row->personalInfo->blood_group }}
                                            </h4>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Date of Birth</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <p
                                                class="position-relative text-12 fw-medium text-lowercase text-subtitle mb-0">
                                                {{ @$row->personalInfo->birth_date }}
                                            </p>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Marital Status</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <h4
                                                class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0">
                                                {{ @$row->personalInfo->marital_status }}
                                            </h4>
                                        </div>
                                    </li>
                                    <li class="list-widget-item d-flex align-items-center gap-3">
                                        <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                            <span class="text-12 fw-semibold text-title flex-fill">Address</span>
                                            <span> : </span>
                                        </div>
                                        <div class="list-widget-item-right flex-fill">
                                            <p
                                                class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0 max-w-200 over-flow-ellipsis">
                                                {{ @$row->personalInfo->address ?? 'N/A' }}
                                            </p>
                                        </div>
                                    </li>
                                </ul>
                            </td>
                            <td class="text-center no-export">
                                <x-table.action class="w-30">
                                    <x-table.action.item :route="['user.profile', ['id' => $row->id]]" icon="profile-edit" title="Profile"
                                        permission="profile_read" />
                                    <x-table.action.item :route="['user.form', ['process_id' => encrypt($row->id)]]" icon="edit" title="Edit"
                                        permission="user_update" />
                                    <x-table.action.item :route="['user.registerFace', $row->id]" icon="lock" title="Register Face"
                                        permission="registerFace" module="FaceAttendance" />
                                    <x-table.action.item :route="['user.permission_edit.profile', $row->id]" icon="lock" title="Permission"
                                        permission="user_permission_update" />

                                    @if (hasPermission('user_delete') && $row->id != 1)
                                        <x-table.action.delete url="{{ route('user.delete', $row->id) }}">
                                        </x-table.action.delete>
                                    @endif

                                    @if (hasPermission('password_reset_mail'))
                                        <li>
                                            <a href="{{ route('user.sendResetMail', $row->id) }}"
                                                class="dropdown-item approve">
                                                <div class="icon text-title icon-size-16">
                                                    <x-common.icons name="external-link" class="text-subtitle"
                                                        size="16" stroke-width="1.5" />
                                                </div>
                                                {{ _trans('common.Password Reset') }}
                                            </a>
                                        </li>
                                    @endif
                                </x-table.action>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="7"></x-table.empty>
                    @endforelse
                </tbody>
            </table>
            {{-- /Table --}}

        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="$collection"></x-table.pagination>
    </x-container>
@endsection
