@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <x-container :title="$title">
                <x-table :searchBox="true" :searchPlaceholder="'Search By Employee Name'" :bulkAction="true" :bulk-action-options="['delete']" bulk-action-model=""
                    :exportOption="true">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <select class="form-select ot-input select2" name="status">
                                <option value="">{{ _trans('common.Filter With Type') }}</option>
                                @foreach ($status as $key => $value)
                                    <option value="{{ $key }}" @selected(request()->status == $key)>
                                        {{ $key }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot>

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
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                                <th>{{ _trans('common.Leave Type') }}</th>
                                <th>{{ _trans('common.Created At') }}</th>
                                <th>{{ _trans('common.Leave Duration') }}</th>
                                <th>{{ _trans('common.Days') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Referred To') }}</th>
                                <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                            </tr>

                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                            {{-- @dump($row->toArray()) --}}
                                <tr>
                                    <td class="no-export">
                                        <div class="check-box">
                                            <div class="form-check">
                                                <input class="form-check-input column_id" id="column_{{ $row->id }}"
                                                    onclick="columnID({{ $row->id }})" type="checkbox"
                                                    name="column_id[]" value="{{ $row->id }}">
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td class="sticky-column">
                                        <x-form.user-info :id="$row->applicant->id" :name="@$row->applicant->name ?? '-'" :designation="$row->applicant->designation->title ?? '-'"
                                            :showImage="false" :showEmployeeId="false" />
                                    </td>
                                    <td>{{ @$row->type->name ?? '-' }}</td>
                                    <td>{{ formatDate(@$row->created_at) }}</td>
                                    <td>{{ formatDate(@$row->leave_from) }} - {{ formatDate(@$row->leave_to) }}</td>
                                    <td>{{ @$row->days ?? '-' }}</td>
                                    <td>
                                        <x-common.badge :status="$row->status" :data="$status" />
                                    </td>
                                    <td>{{ @$row->referredTo->name ?? '-' }}</td>
                                    <td class="text-center no-export">
                                        <x-table.action>
                                            @if (hasPermission('leave_request_read'))
                                                <a href="{{ route('leave.request.view', $row->id) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="gift" class="text-title me-1" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.View Application') }}
                                                </a>
                                            @endif
                                            @if (hasPermission('leave_request_update') && ($row->manager_id == auth()->id() || $row->referred_to == auth()->id()))
                                                <a href="{{ route('leave.request.action', $row->id) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="settings" class="text-title" size="16"
                                                        stroke-width="2" />
                                                    {{ _trans('common.Take Action') }}
                                                </a>
                                            @endif
                                            @if ($row->status == 'pending' && $row->user_id == auth()->id())
                                                <x-table.action.delete
                                                    url="{{ route('leave.request.destroy', $row->id) }}">
                                                </x-table.action.delete>
                                            @endif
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
                <x-table.pagination :data="$collection"></x-table.pagination>
            </x-container>
        </div>
    </div>
@endsection
