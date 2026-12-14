@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
            <x-container :title="$title">
                <x-table :bulkAction="true" buttonTitle="create" buttonRoute="{{ route('dutySchedule.create') }}"
                         permission="schedule_create">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                        <tr>
                            <x-table.action.th></x-table.action.th>
                            <th class="w-90">{{ _trans('common.SL') }}</th>
                            <th>{{ _trans('common.Shift') }}</th>
                            <th>{{ _trans('common.Start Time') }}</th>
                            <th>{{ _trans('common.End Time') }}</th>
                            <th>{{ _trans('common.Hours') }}</th>
                            <th>{{ _trans('common.Checkin Consider') }}</th>
                            <th>{{ _trans('common.Checkout Consider') }}</th>
                            <th>{{ _trans('common.Max Over Time') }}</th>
                            <th>{{ _trans('common.Early Check-in Buffer') }}</th>
                            <th>{{ _trans('common.Is Tardy Applicable') }}</th>
                            <th>{{ _trans('common.Status') }}</th>
                            <th class="w-90">{{ _trans('common.Action') }}</th>
                        </tr>
                        </thead>
                        <tbody class="tbody">
                        @forelse ($collection ?? [] as $row)
                            <tr>
                                <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                <td class="text-capitalize">{{ @$row->shift }}</td>
                                <td>
                                    {{ formatTime($row->start_time) }}
                                </td>
                                <td>
                                    {{ formatTime($row->end_time) }}
                                </td>
                                <td>
                                    {{ @$row->hour }}
                                </td>
                                <td>
                                    {{ @$row->checkin_consider_time . ' min' }}
                                </td>
                                <td>
                                    {{ @$row->checkout_consider_time . ' min' }}
                                </td>
                                <td>
                                    {{ @$row->max_over_time ? $row->max_over_time . ' min' : '-' }}
                                </td>
                                <td>
                                    {{ @$row->early_checkin_buffer ? $row->early_checkin_buffer . ' min' : '-' }}
                                </td>
                                <td>
                                    <x-common.badge :status="$row->is_tardy_applicable ? 'yes' : 'no'"/>
                                </td>
                                <td>
                                    <x-common.badge :status="$row->status"/>
                                </td>
                                <td class="text-center">
                                    <x-table.action :permissions="['schedule_update', 'schedule_delete']">
                                        <x-table.action.item :route="['dutySchedule.edit', ['id' => $row->id]]"
                                                             icon="edit" title="Edit"
                                                             permission="schedule_update"/>

                                        <x-table.action.delete url="{{ route('dutySchedule.delete', $row->id) }}"
                                                               permission="schedule_delete"/>
                                    </x-table.action>
                                </td>
                            </tr>
                        @empty
                            <x-table.empty :colspan="11"/>
                        @endforelse
                        </tbody>
                    </table>

                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="@$collection"/>
            </x-container>
        </div>
    </div>
@endsection
