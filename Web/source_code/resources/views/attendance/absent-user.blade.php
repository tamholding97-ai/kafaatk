@extends('layouts.app')
@section('title', @$data['title'])

@section('content')

    <x-container :title="@$data['title']">
        <x-table :tableResponsive="true" :bulkAction="false" :exportOption="request()->view != 'block'" :searchBox="true">
            <x-slot name="filters">
                <div class="form-group w-lg-100">
                    <select name="department_id" class="form-select select2-input ot-input mb-3 modal_select2">
                        <option value=""> {{ _trans('common.Select Department') }}</option>
                        @foreach ($data['departments'] ?? [] as $department)
                            <option {{ request('department_id') == $department->id ? 'selected' : '' }}
                                value="{{ $department->id }}">{{ $department->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group w-lg-100">
                    <x-form.tyne-datepicker type="date" column="col-lg-12" name="from" :value="request('from')" />
                </div>

                <div class="form-group w-lg-100">
                    <x-form.tyne-datepicker type="date" column="col-lg-12" name="to" :value="request('to')" />
                </div>
            </x-slot>

            <table class="table table-bordered" id="table">
                <thead class="thead">
                    <tr>
                        <th class="w-40">{{ _trans('common.ID') }}</th>
                        <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                        <th>{{ _trans('common.Date') }}</th>
                        <th>{{ _trans('common.Shift') }}</th>
                        <th>{{ _trans('common.Time') }}</th>
                        <th>{{ _trans('common.Department') }}</th>
                    </tr>
                </thead>
                <tbody class="tbody">
                    @forelse ($data['collections'] ?? [] as $row)
                        <tr>
                            <td>{{ @$data['collections']->firstItem() + $loop->index }}</td>
                            <td class="sticky-column">
                                <x-form.user-info :id="$row->id" :image="@$row->avatar" :name="@$row->name" :employeeId="$row->employee_id"
                                    :designation="$row->designation" />
                            </td>
                            <td>
                                {{ formatDate(@$row->date) }}
                            </td>
                            <td>
                                <div class="d-flex flex-column align-items-start gap-1">
                                    <span class="info-status ">{{ $row->duty_schedule }}</span>
                                </div>
                            </td>
                            <td>
                                {{ formatTime(@$row->duty_schedule_start) }} - {{ formatTime(@$row->duty_schedule_end) }}
                            </td>
                            <td>
                                {{ @$row->department }}
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :colspan="6" />
                    @endforelse
                </tbody>
            </table>
        </x-table>
        <x-table.pagination :data="$data['collections']"></x-table.pagination>
    </x-container>
@endsection
