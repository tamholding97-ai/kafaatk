@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="col-lg-9 h-calc">
            <x-container :title="@$title">
                <x-table :exportOption="false" :bulkAction="false" buttonType="modal" modalId="currencyForm">
                    <table class="table table-bordered  " id="table">
                        <thead class="thead">
                            <tr>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Name') }}</th>
                                <th>{{ _trans('common.Code') }}</th>
                                <th>{{ _trans('common.Symbol') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>

                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>{{ @$row->currency_name }}</td>
                                    <td>{{ @$row->currency_code }}</td>
                                    <td>{{ @$row->currency_symbol }}</td>
                                    <td class="text-center">
                                        <x-table.action :permissions="['currency_update', 'currency_delete']">
                                            <x-table.action.item :route="['settings.currencies.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                permission="bulletin_update" />

                                            <x-table.action.delete
                                                url="{{ route('settings.currencies.destroy', $row->id) }}"
                                                permission="bulletin_delete" />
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
        <x-inner-form-layout :title="@$formTitle" modalId="currencyForm">
            @include('backend.settings.currency.form', [
                'route' => @$currency
                    ? route('settings.currencies.update', @$currency->id)
                    : route('settings.currencies.store'),
                'type' => @$currency ? 'PUT' : 'POST',
                'data' => @$currency,
            ])
        </x-inner-form-layout>
    </div>
@endsection
