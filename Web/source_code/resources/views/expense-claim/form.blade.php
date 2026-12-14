<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST"
    enctype="multipart/form-data">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif

    <div class="row g-y-20 mb-30">
        {{-- Claim Title --}}
        <x-form.input column="col-lg-12" name="title" label="Claim Title" :value="@$data->title" :required="true" />

        {{-- Category --}}
        <x-form.select name="category" label="Claim Category" :value="@$data->category" :required="true" column="col-lg-12">
            <option value="" disabled>{{ _trans('common.Choose One') }}</option>
            <option value="travel" {{ @$data->category == 'travel' ? 'selected' : '' }}>{{ _trans('common.Travel') }}
            </option>
            <option value="accommodation" {{ @$data->category == 'accommodation' ? 'selected' : '' }}>
                {{ _trans('common.Accommodation') }}</option>
            <option value="food" {{ @$data->category == 'food' ? 'selected' : '' }}>{{ _trans('common.Food') }}
            </option>
            <option value="meals" {{ @$data->category == 'meals' ? 'selected' : '' }}>{{ _trans('common.Meals') }}
            </option>
            <option value="lodging" {{ @$data->category == 'lodging' ? 'selected' : '' }}>
                {{ _trans('common.Lodging') }}</option>
            <option value="office_supplies" {{ @$data->category == 'office_supplies' ? 'selected' : '' }}>
                {{ _trans('common.Office Supplies') }}</option>
        </x-form.select>

        {{-- Date --}}
        <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Claim Date" :value="@$data->date"
            :required="true" />

        {{-- Amount --}}
        <x-form.input type="number" column="col-lg-12" name="amount" label="Claim Amount" :value="@$data->amount"
            :required="true" />

        {{-- Payment Method --}}
        <x-form.select name="payment_method" label="Payment Method" :value="@$data->payment_method" :required="true"
            column="col-lg-12">
            <option value="" disabled>{{ _trans('common.Choose One') }}</option>
            <option value="credit_card" {{ @$data->payment_method == 'credit_card' ? 'selected' : '' }}>
                {{ _trans('common.Credit Card') }}</option>
            <option value="bank_transfer" {{ @$data->payment_method == 'bank_transfer' ? 'selected' : '' }}>
                {{ _trans('common.Bank Transfer') }}</option>
            <option value="cash" {{ @$data->payment_method == 'cash' ? 'selected' : '' }}>
                {{ _trans('common.Cash') }}</option>
        </x-form.select>

        {{-- Attachment File --}}
        <x-form.file column="col-lg-12" name="attachment_file" label="Upload Receipt / Attachment" :value="@$data->attachment_file" />

        {{-- Description --}}
        <x-form.editor name="description" label="Description" :value="@$data->description" :required="true" />
    </div>

    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
