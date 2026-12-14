@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="$data['title']">
        <x-table :bulkAction="true" :bulk-action-options="['delete']" bulk-action-model="UserDocumentRequest" buttonTitle="create"
            buttonRoute="{{ route('document-request.create') }}" permission="official_document_request_create">
            <!--  table start -->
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
                        <th>{{ _trans('common.SL') }}</th>
                        <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                        <th>{{ _trans('common.Request Type') }}</th>
                        <th>{{ _trans('common.Request Date') }}</th>
                        <th>{{ _trans('common.File') }}</th>
                        <th class="text-center">{{ _trans('common.Informed') }}</th>
                        <th class="text-center">{{ _trans('common.Status') }}</th>
                        <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                    </tr>
                </thead>
                <tbody class="tbody">
                    @forelse ($data['items'] as $key => $row)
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
                            <td>{{ $key + 1 }}</td>
                            <td class="sticky-column">{{ $row->user->name ?? 'N/A' }}</td>
                            <td>{{ @$row->userDocumentType->name ?? 'N/A' }}</td>
                            <td>{{ $row->request_date ?? 'N/A' }}</td>
                            <td>
                                @if ($row->request_file)
                                    <a href="{{ getFilePath($row->request_file) }}" target="_blank" class="text-success">
                                        <i class="las la-cloud-download-alt"></i>
                                        {{ _trans('common.View') }}
                                    </a>
                                @else
                                    <span class="text-success">
                                        <i class="las la-meh-blank"></i>
                                        {{ _trans('common.No File') }}
                                    </span>
                                @endif
                            </td>
                            <td>{{ @$row->informedTo->name }}</td>
                            <td class="text-center">
                                <x-common.badge :status="$row->status" />
                            </td>
                            <td class="text-center no-export">
                                <x-table.action :permissions="[
                                    'official_document_request_read',
                                    'official_document_request_show',
                                    'official_document_request_update',
                                    'official_document_request_delete',
                                ]">
                                    <x-table.action.item :route="['document-request.approve.form', ['id' => $row->id]]" icon="eye" title="Show"
                                        permission="official_document_request_show" />

                                    @if (is_null($row->approved_by) && is_null($row->rejected_by))
                                        <x-table.action.item :route="['document-request.edit', ['id' => $row->id]]" icon="edit" title="Edit"
                                            permission="official_document_request_update" />
                                        <x-table.action.delete url="{{ route('document-request.destroy', $row->id) }}"
                                            permission="official_document_request_delete" />
                                    @else
                                        <x-table.action.item :route="['document-request.download', ['id' => $row->id]]" icon="download" title="Download"
                                            permission="official_document_request_read" />
                                    @endif
                                </x-table.action>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty colspan="9"></x-table.empty>
                    @endforelse
                </tbody>
            </table>
        </x-table>
        <!--  table end -->
        <x-table.pagination :data="$data['items']" />
    </x-container>
@endsection
