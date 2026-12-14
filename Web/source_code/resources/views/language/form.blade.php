<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar"
    method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif

    <div class="row g-y-16">
        <x-form.input column="col-md-12" name="name" value="{{ @$data->name }}" label="Name"
            required="true"></x-form.input>
        <x-form.input column="col-md-12" name="native" value="{{ @$data->native }}" label="Native"
            required="true"></x-form.input>
        <x-form.input column="col-md-12" name="code" value="{{ @$data->code }}" label="Code"
            required="true"></x-form.input>
        <x-form.select name="rtl" label="RTL" column="col-md-12">
            <option value="1" {{ old('rtl', @$data->rtl ?? true) == 1 ? 'selected' : '' }}>
                {{ _trans('common.Yes') }}
            </option>
            <option value="0" {{ old('rtl', @$data->rtl ?? true) == 0 ? 'selected' : '' }}>
                {{ _trans('common.No') }}
            </option>
        </x-form.select>
        @if (@$data->is_default != 1)
            <x-form.select name="is_default" label="Is Default" column="col-md-12">
                <option value="0" {{ old('is_default', @$data?->is_default) == 0 ? 'selected' : '' }}>
                    {{ _trans('common.No') }}
                </option>
                <option value="1" {{ old('is_default', @$data?->is_default) == 1 ? 'selected' : '' }}>
                    {{ _trans('common.Yes') }}
                </option>
            </x-form.select>
        @endif
        <x-form.status column="col-md-12" value="{{ @$data->status }}"></x-form.status>
    </div>

    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
