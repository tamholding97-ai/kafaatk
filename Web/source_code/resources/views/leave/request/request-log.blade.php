@extends('layouts.app')
@section('title', @$title)

@section('content')
    {{-- Card Summary --}}
    <div class="row g-24 mb-3">
        @include('leave.request.leave-count-section')
    </div>
    <div class="row">
        <div class="col-lg-12">
            <x-container :title="$title">

                <x-slot name="tableButtons">
                    <a href="{{ url()->current() }}" class="btn-primary-fill backBtn d-none">{{ _trans('common.Back') }}</a>
                </x-slot>

                <x-table :searchBox="false" buttonTitle="Apply Leave" buttonRoute="{{ route('leave.request.create') }}"
                    permission="leave_request_create" :bulkAction="false">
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
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Leave Type') }}</th>
                                <th>{{ _trans('common.Created At') }}</th>
                                <th>{{ _trans('common.Leave Duration') }}</th>
                                <th>{{ _trans('common.Days') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Referred To') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>

                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>{{ @$row->type->name }}</td>
                                    <td>{{ formatDate(@$row->created_at) }}</td>
                                    <td>{{ formatDate(@$row->leave_from) }} - {{ formatDate(@$row->leave_to) }}</td>
                                    <td>{{ @$row->days }}
                                    </td>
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

                                            @if ($row->status == 'pending' && $row->user_id == auth()->user()->id)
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
    </div>
@endsection
