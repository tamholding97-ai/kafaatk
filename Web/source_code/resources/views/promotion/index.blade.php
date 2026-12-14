@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="{{ hasPermission('promotion_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table :searchBox="false" :bulkAction="true" :bulk-action-options="['delete']" bulk-action-model="Promotion"
                    :exportOption="false" buttonType="modal" modalId="promotionForm" permission="promotion_create">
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
                            <select class="form-select select2-input ot-input mb-3 modal_select2" name="department_id">
                                <option value="">{{ _trans('common.Select Department') }}</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}"
                                        {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group h-42 w-lg-100">
                            <x-form.tyne-datepicker type="date" name="date" column=""
                                value="{{ request('date') }}" />
                        </div>
                    </x-slot>

                    <table class="table table-bordered  " id="table">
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
                                <th>{{ _trans('common.Designation From') }}</th>
                                <th>{{ _trans('common.Designation To') }}</th>
                                <th>{{ _trans('common.Promotion Date') }}</th>
                                <th>{{ _trans('common.Type') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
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
                                    <td>{{ @$row->fromPromotion->title }}</td>
                                    <td>{{ @$row->toPromotion->title }}</td>
                                    <td>{{ @$row->date }}</td>
                                    <td>
                                        <x-common.badge :status="$row->type" :data="[
                                            'promotion' => 'success',
                                            'demotion' => 'destructive',
                                            'transfer' => 'success',
                                        ]" />
                                    </td>
                                    <td>
                                        <x-common.badge :status="$row->status" />
                                    </td>
                                    <td>
                                        <x-common.badge :status="$row->is_executed == 1 ? 'executed' : 'pending'" :data="[
                                            'executed' => 'success',
                                            'pending' => 'warning',
                                        ]" />
                                    </td>
                                    <td class="text-center">
                                        <x-table.action :permissions="['promotion_update', 'promotion_delete']">
                                            <x-table.action.item :route="['promotion.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                permission="promotion_update" />

                                            <x-table.action.delete url="{{ route('promotion.destroy', $row->id) }}"
                                                permission="promotion_delete" />
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="9" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="promotionForm" permission="promotion_create">
            @include('promotion.form', [
                'route' => @$promotion ? route('promotion.update', @$promotion->id) : route('promotion.store'),
                'type' => @$promotion ? 'PUT' : 'POST',
                'data' => @$promotion,
            ])
        </x-inner-form-layout>
    </div>

@endsection
