@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="{{ hasPermission('holiday_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table :searchBox="true" bulk-action-model="holiday" :exportOption="false" buttonType="modal"
                         modalId="holidayForm" permission="holiday_create">
                    <table class="table table-bordered  " id="table">
                        <thead class="thead">
                        <tr>
                            <x-table.action.th></x-table.action.th>
                            <th class="w-90">{{ _trans('common.SL') }}</th>
                            <th>{{ _trans('common.Title') }}</th>
                            <th>{{ _trans('common.Date') }}</th>
                            <th>{{ _trans('common.Departments') }}</th>
                            <th>{{ _trans('common.Status') }}</th>
                            <th class="w-90">{{ _trans('common.Action') }}</th>
                        </tr>
                        </thead>
                        <tbody class="tbody">
                        @forelse ($collection ?? [] as $row)
                            <tr>
                                <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                <td>{{ @$row->title }}</td>
                                <td>{{ @$row->date->format('d M, Y') }}</td>
                                <td>
                                    @foreach ($row->departments as $department)
                                        <x-common.badge status="info" :title="$department->title"/>
                                    @endforeach
                                </td>
                                <td>
                                    <x-common.badge :status="$row->status"/>
                                </td>
                                <td class="text-center">
                                    <x-table.action :permissions="['holiday_update', 'holiday_delete']">
                                        <x-table.action.item :route="['holiday.index', ['id' => $row->id]]" icon="edit"
                                                             title="Edit"
                                                             permission="holiday_update"/>

                                        <x-table.action.delete url="{{ route('holiday.destroy', $row->id) }}"
                                                               permission="holiday_delete"/>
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
        <x-inner-form-layout :title="@$formTitle" modalId="holidayForm" permission="holiday_create">
            @include('holiday.form', [
                'route' => @$holiday ? route('holiday.update', @$holiday->id) : route('holiday.store'),
                'type' => @$holiday ? 'PUT' : 'POST',
                'data' => @$holiday,
                'departments' => $departments,
            ])
        </x-inner-form-layout>
    </div>
@endsection
