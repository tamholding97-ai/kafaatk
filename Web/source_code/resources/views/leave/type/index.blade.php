@extends('layouts.app')
@section('title', @$title)
@section('content')

    <div class="row">
        <div class="{{ hasPermission('leave_type_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table :searchBox="true" bulk-action-model="leave.leaveType" :exportOption="false" buttonType="modal"
                         modalId="leaveTypeForm" permission="leave_type_create">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                        <tr>
                            <x-table.action.th></x-table.action.th>
                            <th class="w-90">{{ _trans('common.SL') }}</th>
                            <th>{{ _trans('common.Name') }}</th>
                            <th>{{ _trans('common.Is Paid') }}</th>
                            <th>{{ _trans('common.Primary Assign') }}</th>
                            <th>{{ _trans('common.Gender') }}</th>
                            <th>{{ _trans('common.Status') }}</th>
                            <th class="w-90">{{ _trans('common.Action') }}</th>
                        </tr>

                        </thead>
                        <tbody class="tbody">
                        @forelse ($collection ?? [] as $row)
                            <tr>
                                <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                <td>{{ @$row->name }}</td>
                                <td>{{ @$row->isPaid() }}</td>
                                <td>{{ @$row->primary_assign }}</td>
                                <td>{{ @$row->gender }}</td>
                                <td>
                                    <x-common.badge :status="$row->status"/>
                                </td>
                                <td class="text-center">
                                    <x-table.action :permissions="['leave_type_update', 'leave_type_delete']">
                                        <x-table.action.item :route="['leave.type.index', ['id' => $row->id]]"
                                                             icon="edit" title="Edit"
                                                             permission="leave_type_update"/>


                                        @if (@$row->name != 'Unpaid Leave')
                                            <x-table.action.delete url="{{ route('leave.type.destroy', $row->id) }}"
                                                                   permission="leave_type_delete"/>
                                        @endif
                                    </x-table.action>
                                </td>
                            </tr>
                        @empty
                            <x-table.empty :colspan="7"/>
                        @endforelse
                        </tbody>
                    </table>
                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="$collection"></x-table.pagination>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="leaveTypeForm" permission="leave_type_create">
            @include('leave.type.form', [
                'route' => @$leave ? route('leave.type.update', @$leave->id) : route('leave.type.store'),
                'type' => @$leave ? 'PUT' : 'POST',
                'data' => @$leave,
            ])
        </x-inner-form-layout>
    </div>
@endsection
