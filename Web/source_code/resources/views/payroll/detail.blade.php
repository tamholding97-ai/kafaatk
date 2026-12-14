@extends('layouts.app')
@section('title', $title)
@section('content')

    {{-- Salary generate info --}}
    @include('payroll.salary-info')

    <div class="row">
        <div class="col-lg-12">
            <x-container :title="_trans('common.Employee List by Department - IT')">
                <x-table :exportOption="false" :bulkAction="true" :bulk-action-options="['approved']" bulk-action-model="PaySlip">
                    <x-slot name="filters">
                        <div class="form-group">
                            <x-form.select :plain="true" name="status">
                                <option value="">{{ _trans('common.Select Status') }}</option>
                                <option value="pending" {{ request()->status == 'pending' ? 'selected' : '' }}>
                                    {{ _trans('common.Pending') }}
                                </option>
                                <option value="reviewed" {{ request()->status == 'reviewed' ? 'selected' : '' }}>
                                    {{ _trans('common.Reviewed') }}
                                </option>
                                <option value="approved" {{ request()->status == 'approved' ? 'selected' : '' }}>
                                    {{ _trans('common.Approved') }}
                                </option>
                            </x-form.select>
                        </div>
                    </x-slot>
                    <table class="table table-bordered">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Employee ID') }}</th>
                                <th>{{ _trans('common.Employee Name') }}</th>
                                <th>{{ _trans('common.Allowance') }}</th>
                                <th>{{ _trans('common.Deduction') }}</th>
                                <th>{{ _trans('common.Net Salary') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($details as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ $details->firstItem() + $loop->index }}</td>
                                    <td>{{ @$row->user->employee_id }}</td>
                                    <td>{{ @$row->user->name }}</td>
                                    <td>{{ $row->total_allowance }}</td>
                                    <td>{{ $row->total_deduction }}</td>
                                    <td>{{ $row->net_salary }}</td>
                                    <td>
                                        <x-common.tyne-badge :status="$row->status" class="fw-semibold radius-20 text-12"
                                            :data="[
                                                'reviewed' => 'primary',
                                                'approved' => 'success',
                                                'archived' => 'info',
                                            ]" />
                                    </td>

                                    <td class="text-center">
                                        <x-table.action>
                                            @if (hasPermission('payroll_update') && $row->status == 'reviewed')
                                                <a href="{{ route('payrolls.payslip-adjustment', [$row->id]) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="plus3" class="text-title" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Adjust') }}
                                                </a>
                                            @endif

                                            @if (hasPermission('payroll_read') && in_array($row->status, ['approved', 'reviewed']))
                                                <a href="{{ route('payrolls.payslip.detail', $row->id) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="print" class="text-subtitle" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Print') }}
                                                </a>
                                            @endif
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="8" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>

                {{-- Pagination --}}
                <x-table.pagination :data="@$details"></x-table.pagination>
            </x-container>
        </div>
    </div>
@endsection
