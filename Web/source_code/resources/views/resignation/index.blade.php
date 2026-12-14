@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="{{ hasPermission('resignation_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table :searchBox="false" :bulkAction="true" :bulk-action-options="['delete']" bulk-action-model="Resignation"
                    :exportOption="false" buttonType="modal" modalId="resignationForm" permission="resignation_create">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <select class="form-select select2-input ot-input mb-3 modal_select2" name="employee_id">
                                <option value="">{{ _trans('common.Select Employee') }}</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}"
                                        {{ request('employee_id') == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group h-42 w-lg-100">
                            <x-form.tyne-datepicker type="date" name="date" column=""
                                value="{{ request('date') }}" />
                        </div>
                    </x-slot>

                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <th class="sorting-asc w-60">
                                    <div class="check-box">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="all_check" />
                                        </div>
                                    </div>
                                </th>
                                <th>{{ _trans('common.Employee') }}</th>
                                <th>{{ _trans('common.Reason') }}</th>
                                <th>{{ _trans('common.Notice Date') }}</th>
                                <th>{{ _trans('common.Resignation Date') }}</th>
                                <th>{{ _trans('common.Is Executed') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <td>
                                        <div class="check-box">
                                            <div class="form-check">
                                                <input class="form-check-input column_id" id="column_{{ $row->id }}"
                                                    onclick="columnID({{ $row->id }})" type="checkbox"
                                                    name="column_id[]" value="{{ $row->id }}">
                                            </div>
                                        </div>
                                    </td>
                                    <td class="sticky-column">
                                        <x-form.user-info :id="$row->employee->id" :image="@$row->employee->avatar" :name="@$row->employee->name"
                                            :employeeId="@$row->employee->id" :designation="@$row->employee->designation->title" />
                                    </td>
                                    <td>{{ @$row->reason }}</td>
                                    <td>{{ @$row->notice_date }}</td>
                                    <td>{{ @$row->date }}</td>
                                    <td>
                                        <x-common.badge :status="$row->is_executed == 1 ? 'executed' : 'pending'" :data="[
                                            'executed' => 'success',
                                            'pending' => 'warning',
                                        ]" />
                                    </td>
                                    <td class="text-center">
                                        <x-table.action :permissions="['resignation_update', 'resignation_delete']">
                                            <x-table.action.item :route="['resignation.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                permission="resignation_update" />

                                            <x-table.action.delete url="{{ route('resignation.destroy', $row->id) }}"
                                                permission="resignation_delete" />
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty colspan="8" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="resignationForm" permission="resignation_create">
            @include('resignation.form', [
                'route' => @$resignation
                    ? route('resignation.update', @$resignation->id)
                    : route('resignation.store'),
                'type' => @$resignation ? 'PUT' : 'POST',
                'data' => @$resignation,
            ])
        </x-inner-form-layout>
    </div>

@endsection
