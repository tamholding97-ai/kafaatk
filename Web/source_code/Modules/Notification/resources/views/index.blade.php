@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title">
        <x-table :export-option="false" :bulk-action="true" :bulk-action-options="['delete']" bulk-action-model="notification">
            <table class="table table-bordered  " id="table">
                <thead class="thead">
                    <tr>
                        <th class="sorting-asc w-60">
                            <div class="check-box">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="all_check" />
                                </div>
                            </div>
                        </th>
                        <th>{{ _trans('common.Message') }}</th>
                        <th>{{ _trans('common.Created By') }}</th>
                        <th>{{ _trans('common.Is Seen') }}</th>
                        <th>{{ _trans('common.Seen At') }}</th>
                    </tr>

                </thead>
                <tbody class="tbody">
                    @forelse ($collection ?? [] as $row)
                        <tr>
                            <td>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input column_id" id="column_{{ $row->id }}"
                                            onclick="columnID({{ $row->id }})" type="checkbox" name="column_id[]"
                                            value="{{ $row->id }}">
                                    </div>
                                </div>
                            </td>
                            <td class="{{ $row->is_seen ? 'seen' : 'unseen' }} text-wrap max-w-200">
                                <div class="d-flex gap-6">
                                    <a href="{{ route('notification.show', $row->id) }}"
                                        class="d-block {{ $row->is_seen ? '' : 'fw-bold' }} ">
                                        {!! $row->message !!}
                                    </a>
                                    @if ($row->web_redirect_url)
                                        <a href="{{ $row->web_redirect_url ? url($row->web_redirect_url) : '#' }}"
                                            class="text-primary">
                                            <x-common.icons name="external_link" class="text-primary" size="16"
                                                stroke-width="1.5" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td>{{ formatDate($row->created_at) }}</td>
                            <td>
                                <x-common.badge status="{{ $row->is_seen ? 'yes' : 'no' }}"></x-common.badge>
                            </td>
                            <td> {{ formatTime($row->seen_at) }} {{ formatDate($row->seen_at) }}</td>
                        </tr>
                    @empty
                        <x-table.empty :colspan="5" />
                    @endforelse
                </tbody>
            </table>

        </x-table>
        {{-- Pagination --}}
        <x-table.pagination :data="@$collection"></x-table.pagination>
    </x-container>
@endsection
