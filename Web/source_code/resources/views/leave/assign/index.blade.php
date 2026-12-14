@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row">
        <div class="{{ hasPermission('leave_assign_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table
                    :searchBox="false"
                    :buttonTitle="'create'"
                    bulk-action-model="leave.leaveAssign"
                    :exportOption="false"
                    buttonType="modal"
                    modalId="leaveAssignForm"
                    permission="leave_assign_create">

                    {{-- Filters --}}
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <x-form.select :plain="true" name="type" value="{{ request('type') }}">
                                <option value="">{{ _trans('common.Filter With Type') }}</option>
                                @foreach ($leaveTypes as $types)
                                    <option value="{{ $types->id }}" @selected(request()->type == $types->id)>
                                        {{ $types->name }}
                                    </option>
                                @endforeach
                            </x-form.select>
                        </div>
                        <div class="form-group h-42">
                            <x-form.select :plain="true" name="department" value="{{ request('department') }}">
                                <option value="">{{ _trans('common.Select Department') }}</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(request()->department == $department->id)>
                                        {{ $department->title }}
                                    </option>
                                @endforeach
                            </x-form.select>
                        </div>
                    </x-slot>

                    {{-- Table --}}
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th>{{ _trans('common.Department') }}</th>
                                <th>{{ _trans('common.Assigned Days') }}</th>
                                <th>{{ _trans('common.Type') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ @$row->department->title }}</td>
                                    <td>{{ @$row->days }}</td>
                                    <td>{{ @$row->type->name }}</td>
                                    <td>
                                        <x-common.badge :status="$row->status" />
                                    </td>
                                    <td class="text-center">
                                        <x-table.action :permissions="['leave_assign_update', 'leave_assign_delete']">
                                            <x-table.action.item
                                                :route="['leave.assign.index', ['id' => $row->id]]"
                                                icon="edit"
                                                title="Edit"
                                                permission="leave_assign_update"
                                            />
                                            @if (@$row->type->name != 'Unpaid Leave')
                                                <x-table.action.delete
                                                    url="{{ route('leave.assign.destroy', $row->id) }}"
                                                    permission="leave_assign_delete"
                                                />
                                            @endif
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="7" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>

                {{-- Pagination --}}
                <x-table.pagination :data="$collection" />
            </x-container>
        </div>

        {{-- Inner Form Layout --}}
        <x-inner-form-layout :title="@$formTitle" modalId="leaveAssignForm" permission="leave_assign_create">
            @include('leave.assign.form', [
                'route' => @$leave ? route('leave.assign.update', @$leave->id) : route('leave.assign.store'),
                'type' => @$leave ? 'PUT' : 'POST',
                'data' => @$leave,
            ])
        </x-inner-form-layout>
    </div>
@endsection
