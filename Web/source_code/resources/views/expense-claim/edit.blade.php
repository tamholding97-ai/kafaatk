@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$formTitle" buttonTitle="Back" buttonRoute="{{ route('expense-claim.allClaims') }}">
        <form method="POST" action="{{ route('expense-claim.updateAdmin', @$expenseClaim->id) }}" class="">
            @csrf
            @method('PUT')
            <div class="row g-y-20 mb-30">
                {{-- Claim Title --}}
                <x-form.input column="col-lg-6" name="title" label="Claim Title" :value="@$expenseClaim->title" :required="true" />

                {{-- Category --}}
                <x-form.select name="category" label="Claim Category" :value="@$expenseClaim->category" :required="true" column="col-lg-6">
                    <option value="" disabled>{{ _trans('common.Choose One') }}</option>
                    <option value="travel" {{ @$expenseClaim->category == 'travel' ? 'selected' : '' }}>
                        {{ _trans('common.Travel') }}
                    </option>
                    <option value="accommodation" {{ @$expenseClaim->category == 'accommodation' ? 'selected' : '' }}>
                        {{ _trans('common.Accommodation') }}</option>
                    <option value="food" {{ @$expenseClaim->category == 'food' ? 'selected' : '' }}>
                        {{ _trans('common.Food') }}
                    </option>
                    <option value="meals" {{ @$expenseClaim->category == 'meals' ? 'selected' : '' }}>
                        {{ _trans('common.Meals') }}
                    </option>
                    <option value="lodging" {{ @$expenseClaim->category == 'lodging' ? 'selected' : '' }}>
                        {{ _trans('common.Lodging') }}</option>
                    <option value="office_supplies" {{ @$expenseClaim->category == 'office_supplies' ? 'selected' : '' }}>
                        {{ _trans('common.Office Supplies') }}</option>
                </x-form.select>

                {{-- Date --}}
                <x-form.tyne-datepicker type="date" column="col-lg-6" name="date" label="Claim Date" :value="@$expenseClaim->date"
                    :required="true" />

                {{-- Amount --}}
                <x-form.input type="number" column="col-lg-6" name="amount" label="Claim Amount" :value="@$expenseClaim->amount"
                    :required="true" />

                {{-- Payment Method --}}
                <x-form.select name="payment_method" label="Payment Method" :value="@$expenseClaim->payment_method" :required="true"
                    column="col-lg-6">
                    <option value="" disabled>{{ _trans('common.Choose One') }}</option>
                    <option value="credit_card" {{ @$expenseClaim->payment_method == 'credit_card' ? 'selected' : '' }}>
                        {{ _trans('common.Credit Card') }}</option>
                    <option value="bank_transfer"
                        {{ @$expenseClaim->payment_method == 'bank_transfer' ? 'selected' : '' }}>
                        {{ _trans('common.Bank Transfer') }}</option>
                    <option value="cash" {{ @$expenseClaim->payment_method == 'cash' ? 'selected' : '' }}>
                        {{ _trans('common.Cash') }}</option>
                </x-form.select>

                {{-- Attachment File --}}
                <x-form.file column="col-lg-6" name="attachment_file" label="Upload Receipt / Attachment"
                    :value="@$expenseClaim->attachment_file" />

                {{-- Status --}}
                <x-form.select name="status" label="Status" :value="@$expenseClaim->status" column="col-lg-12">
                    <option value="">{{ _trans('common.Select Status') }}</option>
                    <option value="pending" @selected(@$expenseClaim->status == 'pending')>{{ _trans('common.Pending') }}</option>
                    <option value="approved" @selected(@$expenseClaim->status == 'approved')>{{ _trans('common.Approved') }}</option>
                    <option value="collected" @selected(@$expenseClaim->status == 'collected')>{{ _trans('common.Collected') }}</option>
                    <option value="rejected" @selected(@$expenseClaim->status == 'rejected')>{{ _trans('common.Rejected') }}</option>
                </x-form.select>

                {{-- Description --}}
                <x-form.editor name="description" label="Description" :value="@$expenseClaim->description" :required="true" />
            </div>

            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
