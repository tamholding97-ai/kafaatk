@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="col-lg-9">
            <x-container :title="@$title">
                <x-table :exportOption="false" bulk-action-model="language"
                    buttonType="modal" modalId="languageForm">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Name') }}</th>
                                <th>{{ _trans('common.Native') }}</th>
                                <th>{{ _trans('common.Code') }}</th>
                                <th>{{ _trans('common.RTL') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>
                                        {{ @$row->name }}
                                        @if ($row->is_default)
                                            <x-common.badge class="text-12" status="active"
                                                title="Default"></x-common.badge>
                                        @endif
                                    </td>
                                    <td>{{ @$row->native }}</td>
                                    <td>{{ @$row->code }}</td>
                                    <td>
                                        @if ($row->rtl)
                                            <div class="icon text-16 text-success">
                                                <i class="las la-check"></i>
                                            </div>
                                        @else
                                            <div class="icon text-16 text-danger">
                                                <i class="las la-times"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <x-common.badge status="{{ @$row->status }}"></x-common.badge>
                                    </td>
                                    <td class="text-center">
                                        <x-table.action>
                                            @if (hasPermission('language_update'))
                                                <a href="{{ route('language.index', ['id' => $row->id]) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="edit" class="text-title" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Edit') }}
                                                </a>
                                            @endif
                                            @if (hasPermission('language_setup'))
                                                <a href="{{ route('language.setup', $row->id) }}" class="dropdown-item">
                                                    <x-common.icons name="settings" class="text-subtitle" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Setup') }}
                                                </a>
                                            @endif
                                            @if (hasPermission('language_make_default') && @$row->is_default == 0 && @$row->status == 1)
                                                <a href="{{ route('language.makeDefault', $row->id) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="text-document" class="text-subtitle"
                                                        size="16" stroke-width="1.5" />
                                                    {{ _trans('common.Make Default') }}
                                                </a>
                                            @endif
                                            @if ($row->is_default == 0)
                                                <a href="{{ route('language.makeActive', $row->id) }}"
                                                    class="dropdown-item">
                                                    <x-common.icons name="refresh_right" class="text-subtitle"
                                                        size="16" stroke-width="1.5" />
                                                    {{ _trans('common.Change Status') }}
                                                </a>
                                            @endif
                                            @if ($row->is_default == 0)
                                                <x-table.action.delete url="{{ route('language.destroy', $row->id) }}">
                                                    <x-common.icons name="trash" class="text-title" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Delete') }}
                                                </x-table.action.delete>
                                            @endif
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
                <x-table.pagination :data="@$collection"></x-table.pagination>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="languageForm" permission="language_create">
            @include('language.form', [
                'route' => @$language ? route('language.update', @$language->id) : route('language.store'),
                'type' => @$language ? 'PUT' : 'POST',
                'data' => @$language,
            ])
        </x-inner-form-layout>
    </div>
@endsection
