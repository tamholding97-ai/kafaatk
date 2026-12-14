@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row">
        <div class="{{ hasPermission('department_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="$title">
                <x-table bulk-action-model="department" buttonType="modal" modalId="departmentForm"
                    permission="department_create">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <x-form.status :plain="true" value="{{ request('status') }}"></x-form.status>
                        </div>
                    </x-slot>

                    <!--  Table start -->
                    <table class="table table-bordered  " id="table">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th>{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Title') }}</th>
                                <th>{{ _trans('common.Reason reequired') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>{{ $row->title }}</td>
                                    <td>
                                        <x-common.badge :status="@$row->is_reason_required ? 'Yes' : 'No'" />
                                    </td>
                                    <td>
                                        <x-common.badge :status="@$row->status" />
                                    </td>
                                    <td class="text-center no-export">
                                        <x-table.action :permissions="['department_update', 'department_delete']">
                                            <x-table.action.item :route="['department.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                permission="department_update" />

                                            <x-table.action.delete url="{{ route('department.delete', $row->id) }}"
                                                permission="department_delete" />
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="4" />
                            @endforelse
                        </tbody>
                    </table>

                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="@$collection"></x-table.pagination>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="departmentForm" permission="department_create">
            @include('department.form', [
                'type' => 'post',
                'route' => @$department->id
                    ? route('department.update', @$department->id)
                    : route('department.store'),
                'data' => @$department,
            ])
        </x-inner-form-layout>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            $('#statusFilter').on('change', function() {
                var status = $(this).val();
                var url = "{{ url()->current() }}";
                if (status) {
                    url += "?status_id=" + status;
                }
                window.location.href = url;
            });
        });
    </script>
@endpush
