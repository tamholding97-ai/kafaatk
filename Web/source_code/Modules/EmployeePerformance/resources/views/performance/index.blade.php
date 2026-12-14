@extends('layouts.app')
@section('title', @$title)
@section('content')

    <x-container :title="@$title">
        <x-table :bulkAction="true" :bulk-action-options="['delete']" bulk-action-model="Performance" buttonTitle="Create"
            buttonRoute="{{ route('employee-performance.create') }}" permission="performance_create">
            <table class="table table-bordered" id="table">
                <thead class="thead">
                    <tr>
                        <th class="sorting-asc w-60 no-export">
                            <div class="check-box">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="all_check" />
                                </div>
                            </div>
                        </th>
                        <th class="w-60">{{ _trans('common.SL') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Date') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Employee') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Team Leader / Rep') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Employment Status') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Leave Status') }}</th>
                        <th class="sorting-asc mxw-100">{{ _trans('common.Overall Performance') }}</th>
                        <th class="sorting-asc">{{ _trans('common.Count') }}</th>
                        <th class="sorting-asc no-export">{{ _trans('common.Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="tbody ">
                    @forelse ($collection as $key => $row)
                        <tr>
                            <td class="no-export">
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input column_id" id="column_{{ $row->id }}"
                                            onclick="columnID({{ $row->id }})" type="checkbox" name="column_id[]"
                                            value="{{ $row->id }}">
                                    </div>
                                </div>
                            </td>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ date('m/d/Y', strtotime($row->date)) }}</td>
                            <td>
                                <x-form.user-info :id="@$row->user->id" :name="@$row->user->name" :image="getFilePath(@$row->user->image)" :showEmployeeId="false"
                                    :showDesignation="false" />
                            </td>
                            <td>{{ $row->team_leader_or_rep }}</td>
                            <td>{{ $row->employment_status }}</td>
                            <td>{{ $row->leave_status }}</td>
                            <td>{{ $row->overall_performance }}</td>
                            <td>
                                <p class="mb-0">Verbal Warning : {{ $row->verbal_warning_count }}</p>
                                <p class="mb-0">Write Up Warning : {{ $row->write_up_count }}</p>
                            </td>
                            <td class="text-center no-export">
                                <x-table.action :permissions="['performance_update', 'performance_delete']">
                                    <x-table.action.item :route="['employee-performance.edit', ['id' => $row->id]]" icon="edit" title="Edit"
                                        permission="performance_update" />

                                    <x-table.action.delete url="{{ route('employee-performance.destroy', $row->id) }}"
                                        permission="performance_delete" />
                                </x-table.action>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :colspan="10" />
                    @endforelse
                </tbody>
            </table>
        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="@$collection"></x-table.pagination>
    </x-container>
@endsection
