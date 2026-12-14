@extends('layouts.app')
@section('title', 'ProjectNote')
@section('content')
    <div class="row">
        <div class="{{ hasPermission('note_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container title="Sticky Note">
                <x-table :exportOption="false" :bulkAction="false" buttonType="modal" modal-id="stickynoteForm" :tableResponsive="false"
                    permission="note_create">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <x-form.tyne-datepicker type="date" column="col-lg-12" :plain="true" name="date"
                                value="{{ request('date') }}" />
                        </div>
                        <div class="form-group h-42 w-lg-100">
                            <x-form.select name="priority" column="col-lg-12" :plain="true">
                                <option value="">{{ _trans('common.Select Priority') }}</option>
                                <option value="1" {{ request('priority') == 1 ? 'selected' : '' }}>
                                    {{ _trans('common.Low') }}</option>
                                <option value="2" {{ request('priority') == 2 ? 'selected' : '' }}>
                                    {{ _trans('common.Medium') }}</option>
                                <option value="3" {{ request('priority') == 3 ? 'selected' : '' }}>
                                    {{ _trans('common.High') }}</option>
                            </x-form.select>
                        </div>
                    </x-slot>

                    {{-- need a wehen empty collection nee a class add column1 --}}
                    <div class=" {{ !count($collection) ? 'column-count-1' : ' note-column-count-3' }}">
                        @forelse($collection ?? [] as $row)
                            <div class="ot-card border d-flex flex-column mb-3">
                                <div class="d-flex justify-content-between align-items-center gap-10 flex-wrap">
                                    <h3 class="text-16 fw-semibold">{{ $row->title }}</h3>
                                    <p class="note-widget-date text-12 text-subtitle font-normal mb-14">
                                        {{ formatDate($row->created_at) }}
                                    </p>
                                </div>
                                <div class="border-top mt-0 mb-10"></div>
                                <div class="note_body flex-grow-1">
                                    <p
                                        class="note-widget-content text-14 font-normal mb-15 text-subtitle lh-base min-height-80">
                                        {{ $row->content }}
                                    </p>
                                </div>
                                <div class="note-widget-footer d-flex align-items-center gap-10 flex-wrap">
                                    <div class="flex-fill">
                                        <x-common.tyne-badge
                                            variant="{{ $row->priority == 1 ? 'warning' : ($row->priority == 2 ? 'primary' : 'destructive') }}">
                                            @if ($row->priority == 1)
                                                <x-common.icons name="arrow_down" size="12" stroke-width="2" />
                                            @elseif($row->priority == 2)
                                                <x-common.icons name="arrow_right" size="12" stroke-width="2" />
                                            @else
                                                <x-common.icons name="arrow_up" size="12" stroke-width="2" />
                                            @endif
                                            {{ $row->priority_label }}
                                        </x-common.tyne-badge>
                                    </div>
                                    <div class="action-button">
                                        @if (hasPermission('note_update'))
                                            <a href="{{ route('sticky-note.index', ['id' => $row->id]) }}">
                                                <x-common.tyne-badge variant="primary" size="icon"
                                                    class="rounded-circle">
                                                    <x-common.icons name="edit" class="text-primary" size="14"
                                                        stroke-width="2" />
                                                </x-common.tyne-badge>
                                            </a>
                                        @endif
                                        @if (hasPermission('note_delete'))
                                            <a href="javascript:void(0)"
                                                onclick="__globalDelete(`{{ route('sticky-note.destroy', $row->id) }}`)">
                                                <x-common.tyne-badge variant="destructive" class="rounded-circle"
                                                    size="icon">
                                                    <x-common.icons name="trash" class="" size="14"
                                                        stroke-width="1.5" />
                                                </x-common.tyne-badge>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="no-data-found-wrapper text-center mt-40">
                                <img src="{{ asset('assets/images/empty.png') }}" alt="trustedhrm"
                                    class="mb-primary empty-table">
                            </div>
                        @endforelse
                    </div>
                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="$collection"></x-table.pagination>
            </x-container>
        </div>

        <x-inner-form-layout :title="$formTitle" modal-id="stickynoteForm" permission="note_create">
            @include('sticky-note.form', [
                'route' => @$note ? route('sticky-note.update', @$note->id) : route('sticky-note.store'),
                'type' => @$note ? 'PUT' : 'POST',
                'data' => @$note,
            ])
        </x-inner-form-layout>
    </div>
@endsection
