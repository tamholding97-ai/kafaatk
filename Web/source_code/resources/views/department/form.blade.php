<form action="{{ $route }}" method="{{ $type ?? 'post' }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar">
    @csrf
    <div class="row g-y-20 mb-30">
        <x-form.input column="col-md-12" name="title" label="Title" value="{{ @$data->title }}" required></x-form.input>

        <x-form.select column="col-lg-12" label="Late/Early reason required" name="is_reason_required" :required="true">
            <option value="0" {{ old('is_reason_required', @$data->is_reason_required) == 0 ? 'selected' : '' }}>
                {{ _trans('common.No') }}
            </option>

            <option value="1" {{ old('is_reason_required', @$data->is_reason_required) == 1 ? 'selected' : '' }}>
                {{ _trans('common.Yes') }}
            </option>
        </x-form.select>

        <x-form.status column="col-md-12" name="status" label="Status"
            value="{{ old('status', @$data->status) }}"></x-form.status>

    </div>
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
