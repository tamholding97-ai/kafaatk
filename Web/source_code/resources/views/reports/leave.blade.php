@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <x-container :title="$title">
                <x-table :searchBox="true" :searchPlaceholder="'Search By Employee Name'" :bulkAction="false" :exportOption="true">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                                <th>{{ _trans('common.Leave Type') }}</th>
                                <th>{{ _trans('common.Leave From') }}</th>
                                <th>{{ _trans('common.Leave To') }}</th>
                                <th>{{ _trans('common.Days') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Referred To') }}</th>
                            </tr>

                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td class="sticky-column">
                                        <x-form.user-info :id="$row->applicant->id" :name="@$row->applicant->name ?? '-'" :designation="$row->applicant->designation->title ?? '-'" :showImage="false"
                                            :showEmployeeId="false" />
                                    </td>
                                    <td>{{ @$row->type->name ?? '-' }}</td>
                                    <td>{{ formatDate(@$row->leave_from) }}</td>
                                    <td>{{ formatDate(@$row->leave_to) }}</td>
                                    <td>{{ @$row->days ?? '-' }}</td>
                                    <td>
                                        <x-common.badge :status="$row->status" />
                                    </td>
                                    <td>{{ @$row->referredTo->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="10" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="@$collection"></x-table.pagination>
            </x-container>
        </div>
    </div>
@endsection
