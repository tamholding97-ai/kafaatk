<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.input column="col-md-12" name="title" label="Title" value="{{ @$data->title }}"></x-form.input>
        <x-form.select column="col-md-12" name="priority" label="Priority" :required="true">
            <option value="1" {{ old('priority', @$data->priority) == 1 ? 'selected' : '' }}>
                {{ _trans('common.Low') }}
            </option>
            <option value="2" {{ old('priority', @$data->priority) == 2 ? 'selected' : '' }}>
                {{ _trans('common.Medium') }}</option>
            <option value="3" {{ old('priority', @$data->priority) == 3 ? 'selected' : '' }}>
                {{ _trans('common.High') }}</option>
        </x-form.select>

        <x-form.textarea label="Description" name="content" required :value="@$data->content"></x-form.textarea>
    </div>

    {{-- Form Buttons --}}
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>

@push('script')
@endpush
