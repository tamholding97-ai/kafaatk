@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row g-y-20 mb-3">
        <div class="{{ hasPermission('expense_claim_read') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container title="{{ @$title }}">
                <x-table :searchBox="true" :exportOption="false" buttonType="modal" modalId="expenseForm"
                    permission="expense_claim_create" searchPlaceholder="Enter Title" :bulkAction="true" :bulk-action-options="['delete']"
                    bulk-action-model="ExpenseClaim">
                    <x-slot name="filters">
                        <x-form.select name="category" :plain="true">
                            <option value="">{{ _trans('common.Select Category') }}</option>
                            <option value="travel" @selected(request('category') == 'travel')>{{ _trans('common.Travel') }}</option>
                            <option value="accommodation" @selected(request('category') == 'accommodation')>{{ _trans('common.Accommodation') }}
                            </option>
                            <option value="food" @selected(request('category') == 'food')>{{ _trans('common.Food') }}</option>
                            <option value="meals" @selected(request('category') == 'meals')>{{ _trans('common.Meals') }}</option>
                            <option value="lodging" @selected(request('category') == 'lodging')>{{ _trans('common.Lodging') }}</option>
                            <option value="office_supplies" @selected(request('category') == 'office_supplies')>
                                {{ _trans('common.Office Supplies') }}</option>
                        </x-form.select>

                        <x-form.select name="payment_method" :plain="true">
                            <option value="">{{ _trans('common.Select Payment Method') }}</option>
                            <option value="credit_card" @selected(request('payment_method') == 'credit_card')>{{ _trans('common.Credit Card') }}
                            </option>
                            <option value="bank_transfer" @selected(request('payment_method') == 'bank_transfer')>{{ _trans('common.Bank Transfer') }}
                            </option>
                            <option value="cash" @selected(request('payment_method') == 'cash')>{{ _trans('common.Cash') }}</option>
                        </x-form.select>
                    </x-slot>
                    <table class="table table-bordered  " id="table">
                        <thead class="thead">
                            <tr>
                                <x-table.action.th></x-table.action.th>
                                <th class="w-90">{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Title') }}</th>
                                <th>{{ _trans('common.Category') }}</th>
                                <th>{{ _trans('common.Date') }}</th>
                                <th>{{ _trans('common.Amount') }}</th>
                                <th>{{ _trans('common.Attachment') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Payment Method') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($collection ?? [] as $row)
                                <tr>
                                    <x-table.action.td id="{{ $row->id }}"></x-table.action.td>
                                    <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                    <td>{{ @$row->title }}</td>
                                    <td>{{ Str::ucfirst(@$row->category) }}</td>
                                    <td>{{ formatDate($row->date) }}</td>
                                    <td>{{ showAmount(@$row->amount) }}</td>
                                    <td>
                                        @if ($row->attachments)
                                            <a href="{{ $row->attachments }}" target="_blank">
                                                <img class="img-fluid rounded-circle" src="{{ $row->attachments }}"
                                                    alt="{{ _trans('common.Attachment') }}" width="40" height="40">
                                            </a>
                                        @else
                                            <span>{{ _trans('common.N/A') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <x-common.badge :status="@$row->status" />
                                    </td>
                                    <td>{{ Str::headline($row->payment_method) }}</td>
                                    <td class="text-center">
                                        @if ($row->status == 'pending')
                                            <x-table.action :permissions="['expense_claim_update', 'expense_claim_delete']">
                                                <x-table.action.item :route="['expense-claim.index', ['id' => $row->id]]" icon="edit" title="Edit"
                                                    permission="expense_claim_update" />

                                                <x-table.action.delete url="{{ route('expense-claim.delete', $row->id) }}"
                                                    permission="expense_claim_delete" />
                                            </x-table.action>
                                        @else
                                            <x-common.icons name="user_minus" class="text-subtitle" size="20"
                                                stroke-width="1.5" />
                                        @endif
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
        <x-inner-form-layout :title="$formTitle" permission="expense_claim_create" modal-id="expenseForm">
            @include('expense-claim.form', [
                'route' => @$expenseClaim
                    ? route('expense-claim.update', @$expenseClaim->id)
                    : route('expense-claim.store'),
                'type' => @$expenseClaim ? 'PUT' : 'POST',
                'data' => @$expenseClaim,
            ])
        </x-inner-form-layout>
    </div>

@endsection
