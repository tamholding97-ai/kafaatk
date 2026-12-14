@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="{{ hasPermission('notice_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table bulk-action-model="notice" :exportOption="false" buttonType="modal" modalId="noticeForm"
                    permission="notice_create">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <select class="form-select ot-input select2" name="department_id">
                                <option value="">{{ _trans('common.Select Department') }}</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}"
                                        {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group h-42 w-lg-100">
                            <x-form.tyne-datepicker type="date" name="date" column=""
                                class="form-control ot-form-control ot-input" value="{{ request('date') }}" />
                        </div>
                    </x-slot>

                    <table class="table table-bordered  " id="table">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Title') }}</th>
                                <th>{{ _trans('common.Date') }}</th>
                                <th>{{ _trans('common.Expire Date') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Attachemnt') }}</th>
                                <th>{{ _trans('common.Created By') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>{{ $row->title }}</td>
                                    <td>{{ formatDate($row->date) }}</td>
                                    <td>{{ formatDate($row->expire_date) }}</td>
                                    <td>
                                        <x-common.badge :status="$row->status" />
                                    </td>
                                    <td class="text-center">
                                        @if (!blank($row->attachment))
                                            <a target="_blank" href="{{ @$row->attachment }}">
                                                <x-common.icons name="qr-code" class="text-subtitle" size="16"
                                                    stroke-width="1.5" /> {{ _trans('common.Attachment') }}
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ @$row->createdBy->name }}</td>
                                    <td class="text-center">
                                        <x-table.action :permissions="['notice_read', 'notice_update', 'notice_delete']">
                                            <x-table.action.item :route="['notice.show', ['id' => $row->id]]" icon="eye" title="Show"
                                                permission="notice_read" />

                                            <x-table.action.item :route="['notice.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                permission="notice_update" />

                                            <x-table.action.delete url="{{ route('notice.delete', $row->id) }}"
                                                permission="notice_delete" />
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="9" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
                <x-table.pagination :data="$collection"></x-table.pagination>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="noticeForm" permission="notice_create">
            @include('notice.form', [
                'route' => @$notice ? route('notice.update', @$notice->id) : route('notice.store'),
                'type' => @$notice ? 'PUT' : 'POST',
                'data' => @$notice,
            ])
        </x-inner-form-layout>
    </div>
@endsection
