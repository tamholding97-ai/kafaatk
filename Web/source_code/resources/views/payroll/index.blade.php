@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row ">
        <div class="col-lg-12">
            <x-container :title="$title">
                <x-table :bulkAction="false" :exportOption="false" class="border-bottom" buttonTitle="Generate Salary"
                    buttonRoute="{{ route('payrolls.create') }}" permission="payroll_create">
                    <x-slot name="filters">
                        <div class="form-group">
                            <x-form.select :plain="true" name="department_id" :value="request('department_id')">
                                <option value="">{{ _trans('common.Department') }}</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->title }}</option>
                                @endforeach
                            </x-form.select>
                        </div>
                        <div class="form-group">
                            <x-form.select :plain="true" name="payslip_type" :value="request('payslip_type')">
                                <option value="">{{ _trans('common.Select Payslip Type') }}</option>
                                <option value="weekly">{{ _trans('common.Weekly') }}</option>
                                <option value="monthly">{{ _trans('common.Monthly') }}</option>
                            </x-form.select>
                        </div>

                        <div class="form-group">
                            <x-form.select :plain="true" name="status" :value="request('status')">
                                <option value="">{{ _trans('common.Select Status') }}</option>
                                <option value="draft">{{ _trans('common.Draft') }}</option>
                                <option value="approved">{{ _trans('common.Approved') }}</option>
                                <option value="rejected">{{ _trans('common.Rejected') }}</option>
                            </x-form.select>
                        </div>
                    </x-slot>

                    <div class="table-contents">
                        @forelse (@$collections as $row)
                            <div class="list-item border-top d-block pt-6 hover-buttons hover-bg cursor-pointer">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-20 p-3">
                                    <div class="d-flex gap-6 flex-column">
                                        <div class="d-flex align-items-center gap-10 flex-wrap mb-8">
                                            <h4 class="mb-0 text-14 fw-semibold">{{ $row->title }}</h4>
                                            <x-common.tyne-badge :status="$row->status" class="fw-semibold radius-20 text-12"
                                                :data="[
                                                    'draft' => 'secondary',
                                                    'pending' => 'primary',
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    'proccessed' => 'primary',
                                                ]" />
                                            <x-common.tyne-badge :status="$row->payslip_type" class="fw-semibold radius-20 text-12"
                                                :data="[
                                                    'hourly' => 'primary',
                                                    'daily' => 'secondary',
                                                    'weekly' => 'success',
                                                    'monthly' => 'info',
                                                ]" />
                                        </div>
                                        <div class="d-flex align-items-center gap-16">
                                            <div class="d-flex align-items-center gap-6">
                                                <x-common.icons name="wallet_check" class="text-subtitle" size="16"
                                                    stroke-width="1.5" />
                                                <span class="text-12 text-subtitle">
                                                    {{ _trans('common.UUID') }}
                                                    <span class="fw-semibold text-title">{{ $row->uuid }}</span>
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-6">
                                                <x-common.icons name="users" class="text-subtitle" size="16"
                                                    stroke-width="1.5" />
                                                <span class="text-12 text-subtitle">
                                                    <span class="fw-semibold text-title">{{ $row->payslips->count() }}
                                                    </span>
                                                    {{ _trans('common.Employees') }}
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-6">
                                                <x-common.icons name="calendar" class="text-subtitle" size="16"
                                                    stroke-width="1.5" />
                                                <span class="text-12 text-subtitle">
                                                    {{ formatDate($row->start_date) }} - {{ formatDate($row->end_date) }}
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-6">
                                                <x-common.icons name="help" class="text-subtitle" size="16"
                                                    stroke-width="1.5" />
                                                <span class="text-12 text-subtitle">{{ @$row->department->title }}</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-6">
                                                <x-common.icons name="shapes" class="text-subtitle" size="16"
                                                    stroke-width="1.5" />
                                                {{ _trans('common.Force Generated : ') }}
                                                <span class="text-12 text-subtitle">
                                                    <x-common.badge :status="$row->force_generated ? 'yes' : 'no'"
                                                        class="fw-semibold radius-20 text-12" />
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="text-14 fw-semibold">
                                            {{ showAmount($row->payslips->sum('net_salary')) }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-16">
                                        <a href="{{ route('payrolls.detail', [$row->id]) }}" class="text-title">
                                            <x-common.icons name="eye" class="" size="20"
                                                stroke-width="1.5" />
                                        </a>

                                        @if ($row->status == 'draft')
                                            @if (hasPermission('payroll_update'))
                                                <a href="{{ route('payrolls.edit', ['id' => $row->id]) }}"
                                                    class="text-warning">
                                                    <x-common.icons name="edit" class="text-title" size="20"
                                                        stroke-width="1.5" />
                                                </a>
                                            @endif

                                            @if (hasPermission('payroll_delete'))
                                                <x-table.action.delete
                                                    url="{{ route('payrolls.destroy', ['id' => $row->id]) }}">
                                                </x-table.action.delete>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <x-table.empty :colspan="5" />
                        @endforelse
                    </div>
                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="@$collections['items']"></x-table.pagination>
            </x-container>
        </div>
    </div>
@endsection
