@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title">
        <x-table buttonTitle="Create" buttonRoute="{{ route('award.create') }}" permission="award_create">
            <x-slot name="filters">
                <div class="form-group h-42 w-lg-100">
                    <select class="form-select ot-input select2" name="user_id">
                        <option value="">{{ _trans('common.Select Employee') }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" {{ request('user_id') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }} - {{ @$employee->designation->title ?? 'N/A' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group h-42 w-lg-100">
                    <select class="form-select ot-input select2" name="award_type_id">
                        <option value="">{{ _trans('common.Select Award Type') }}</option>
                        @foreach ($award_types as $type)
                            <option value="{{ $type->id }}"
                                {{ request('award_type_id') == $type->id ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group h-42 w-lg-100">
                    <select class="form-select ot-input select2" name="status">
                        <option value="">{{ _trans('common.Select Status') }}</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                            {{ _trans('common.Active') }}</option>
                        <option value="hold" {{ request('status') == 'hold' ? 'selected' : '' }}>
                            {{ _trans('common.Hold') }}</option>
                        <option value="executed" {{ request('status') == 'executed' ? 'selected' : '' }}>
                            {{ _trans('common.Executed') }}</option>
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
                        <th>{{ _trans('common.Award Type') }}</th>
                        <th>{{ _trans('common.Description') }}</th>
                        <th>{{ _trans('common.Date') }}</th>
                        <th>{{ _trans('common.Expire Date') }}</th>
                        <th>{{ _trans('common.Status') }}</th>
                        <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                    </tr>

                </thead>
                <tbody class="tbody">
                    @forelse ($collection ?? [] as $row)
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
                            <td>{{ @$collection->firstItem() + $loop->index }}</td>
                            <td class="sticky-column">
                                <x-form.user-info :id="$row->user->id" :image="@$row->user->avatar" :name="@$row->user->name" :employeeId="$row->user->employee_id"
                                    :designation="@$row->user->designation->title" />
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if (@$row->type->badge_icon)
                                        <img src="{{ @$row->type->badge_icon }}" alt="Badge" class="me-2"
                                            width="24" height="24">
                                    @endif
                                    <span>{{ @$row->type->name }}</span>
                                </div>
                            </td>
                            <td>
                                @if (@$row->description)
                                    {{ Str::limit(@$row->description, 50) }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>{{ formatDate($row->date->format('Y-m-d')) }}</td>
                            <td>
                                @if (@$row->expire_date)
                                    <span class="{{ $row->isExpired() ? 'text-danger' : 'text-success' }}">
                                        {{ formatDate($row->expire_date->format('Y-m-d')) }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <x-common.badge :status="$row->status" :data="['active' => 'info', 'hold' => 'warning', 'executed' => 'success']" />
                            </td>
                            <td class="text-center no-export">
                                <x-table.action :permissions="['award_read', 'award_update', 'award_delete']">
                                    <x-table.action.item :route="['award.view', ['id' => $row->id]]" icon="eye" title="View"
                                        permission="award_read" />

                                    <x-table.action.item :route="['award.edit', ['id' => $row->id]]" icon="edit" title="Edit"
                                        permission="award_update" />

                                    <x-table.action.delete url="{{ route('award.delete', $row->id) }}"
                                        permission="award_delete" />
                                </x-table.action>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty :colspan="9" />
                    @endforelse
                </tbody>
            </table>

        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="$collection" />
    </x-container>
@endsection
