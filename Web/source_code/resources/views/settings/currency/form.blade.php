<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.input column="col-md-12" name="country_code" value="{{ @$currency->country_code }}" label="Country Code"
            required="true"></x-form.input>
        <x-form.input column="col-md-12" name="name" value="{{ @$currency->name }}" label="Country Name"
            required="true"></x-form.input>
        <x-form.input column="col-md-12" name="currency_name" value="{{ @$currency->currency_name }}"
            label="Currency Name" required="true"></x-form.input>
        <x-form.input column="col-md-12" name="currency_code" value="{{ @$currency->currency_code }}"
            label="Currency Code" required="true"></x-form.input>
        <x-form.input column="col-md-12" name="currency_symbol" value="{{ @$currency->currency_symbol }}"
            label="Currency Symbol" required="true"></x-form.input>
    </div>

    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
