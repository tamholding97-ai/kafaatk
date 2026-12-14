@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="@$data['title']">
        <x-table buttonTitle="{{ _trans('common.Create') }}" :bulkAction="true" bulk-action-model="Bulletin"
            buttonRoute="{{ route('bulletins.create') }}" permission="bulletin_create">
            <table class="table table-bordered  " id="table ">
                <thead class="thead">
                    <tr>
                        <th class="sorting-asc w-60 no-export">
                            <div class="check-box">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="all_check" />
                                </div>
                            </div>
                        </th>
                        <th class="w-90">{{ _trans('common.SL') }}</th>
                        <th>{{ _trans('common.Title') }}</th>
                        <th>{{ _trans('common.Date & Time') }}</th>
                        <th>{{ _trans('common.Target Type') }}</th>
                        <th>{{ _trans('common.Status') }}</th>
                        <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                    </tr>

                </thead>
                <tbody class="tbody">
                    @forelse (@$data['collections'] ?? [] as $row)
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
                            <td>{{ @$data['collections']->firstItem() + $loop->index }}</td>
                            <td class="text-wrap min-w-200 max-w-600">{{ @$row->title }}</td>
                            <td>
                                <span>{{ _trans('common.Start At:') . ' ' . formatDate($row->start_at) }}</span><br>
                                <span>{{ _trans('common.End At:') . ' ' . formatDate($row->end_at) }}</span>
                            </td>
                            <td>
                                <x-common.badge :data="[
                                    'department_wise' => 'info',
                                    'all' => 'info',
                                ]" :status="@$row->target_type" :title="$row->target_type == 'all' ? 'All' : 'Department Wise'" />
                            </td>
                            <td>
                                <x-common.badge :data="[
                                    'active' => 'success',
                                    'cancelled' => 'warning',
                                    'completed' => 'info',
                                    'inactive' => 'destructive',
                                ]" :status="@$row->status" />
                            </td>
                            <td class="text-center no-export">
                                <x-table.action :permissions="['bulletin_update', 'bulletin_delete']">
                                    <x-table.action.item :route="['bulletins.edit', ['id' => $row->id]]" icon="edit" title="Edit"
                                        permission="bulletin_update" />

                                    <x-table.action.delete url="{{ route('bulletins.destroy', $row->id) }}"
                                        permission="bulletin_delete" />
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
        <x-table.pagination :data="$data['collections']"></x-table.pagination>
    </x-container>
@endsection
