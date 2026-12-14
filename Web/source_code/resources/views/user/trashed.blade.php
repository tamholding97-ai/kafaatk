@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('user.index') }}">
        <x-table :bulkAction="false" :exportOption="false">
            <x-slot name="filters">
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

            <table class="table table-bordered" id="table">
                <thead class="thead">
                <tr>
                    <th class="w-90 text-center">{{ _trans('common.ID') }}</th>
                    <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                    <th>{{ _trans('common.Work Profile') }}</th>
                    <th>{{ _trans('common.Employee Status') }}</th>
                    <th>{{ _trans('common.Other Info') }}</th>
                    <th>{{ _trans('common.Action') }}</th>
                </tr>

                </thead>
                <tbody class="tbody">
                @forelse ($collection ?? [] as $row)
                    <tr>
                        <td class="w-40 sticky-column">
                            <div class="text-center">
                                <div class="border rounded-circle wh-40 mb-6 overflow-hidden m-auto bg-primary">
                                    <img class="img-fluid" src="{{ $row->avatar }}" alt="{{ $row->name }}">
                                </div>
                                <div class="d-flex align-items-center justify-content-center gap-0">
                                    <span class="text-12 fw-semibold text-primary">{{ $row->employee_id }}</span>
                                    @if ($row->is_admin)
                                        <x-common.badge status="Admin"/>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="max-w-240">
                            {{-- list-widget --}}
                            <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Name') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <h4
                                            class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                            {{ $row->name }}
                                            <sup
                                                class="position-relative text-12 fw-medium text-capitalize text-tertiary mb-0">
                                                {{ @$row->designation->title ?? 'N/A' }}
                                            </sup>
                                        </h4>
                                    </div>
                                </li>
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-70 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Email') }}</span>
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
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Phone') }}</span>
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
                        <td>
                            {{-- list-widget --}}
                            <ul class="list-widget mb-0 d-flex flex-column gap-2">
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Joining Date') }}</span>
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
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Shift') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <p
                                            class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0">
                                            {{ @$row->attendanceConfig->dutySchedule->shift }}
                                            ({{ formatTime(@$row->attendanceConfig->dutySchedule->start_time) }} -
                                            {{ formatTime(@$row->attendanceConfig->dutySchedule->end_time) }})
                                        </p>
                                    </div>
                                </li>
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Payslip type') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <h4 class="active-floor text-capitalize">
                                            {{ @$row->salaryConfig->payslip_type }}
                                        </h4>
                                    </div>
                                </li>
                            </ul>
                        </td>
                        <td>
                            {{-- list-widget --}}
                            <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Employee Status') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <h4
                                            class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                            {{ $row->status }}
                                        </h4>
                                    </div>
                                </li>
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Reporting Manager') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <h4
                                            class="position-relative text-12 fw-semibold text-capitalize text-title mb-0">
                                            {{ @$row->manager->name ?? 'N/A' }}
                                        </h4>
                                    </div>
                                </li>

                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Job Type') }}</span>
                                        <span> : </span>
                                    </div>
                                    {{-- Status --}}
                                    <p class="mb-0 p-wrapper active-status">
                                        {{ isset($row->job_type) ? str_replace('_', ' ', $row->job_type) : 'N/A' }}
                                    </p>
                                </li>

                            </ul>
                        </td>
                        <td>
                            {{-- list-widget --}}
                            <ul class="list-widget mb-0 d-flex flex-column gap-0">
                                <li class="list-widget-item d-flex align-items-center gap-3">
                                    <div class="list-widget-item-left d-flex flex-shrink-0 max-w-120 w-100 gap-0">
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Blood Group') }}</span>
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
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Date of Birth') }}</span>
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
                                        <span
                                            class="text-12 fw-semibold text-title flex-fill">{{ _trans('common.Marital Status') }}</span>
                                        <span> : </span>
                                    </div>
                                    <div class="list-widget-item-right flex-fill">
                                        <h4
                                            class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0">
                                            {{ @$row->personalInfo->marital_status }}
                                        </h4>
                                    </div>
                                </li>
                            </ul>
                        </td>
                        <td class="text-center">
                            <x-table.action>
                                @if (hasPermission('user_restore'))
                                    <a href="javascript:void(0)"
                                       onclick="RestoreEmployee('{{ route('user.restore', $row->id) }}')"
                                       class="dropdown-item">
                                        <x-common.icons name="bag" class="text-subtitle" size="16"
                                                        stroke-width="1.5"/>
                                        {{ _trans('common.Restore') }}
                                    </a>
                                @endif

                                <x-table.action.delete url="{{ route('user.delete-permanently', $row->id) }}"
                                                       permission="user_permanent_delete"></x-table.action.delete>
                            </x-table.action>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6"></x-table.empty>
                @endforelse
                </tbody>
            </table>
        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="$collection"></x-table.pagination>
    </x-container>

@endsection
