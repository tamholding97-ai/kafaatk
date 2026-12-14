<form action="{{ $route }}" method="{{ $type ?? 'post' }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar">
    @csrf
    <div class="row g-y-20 mb-30">
        <x-form.input column="col-md-12" name="title" label="Title" value="{{ @$data->title }}" required></x-form.input>

        <x-form.status column="col-md-12" name="status" label="Status"
            value="{{ old('status', @$data->status) }}"></x-form.status>
    </div>
    {{-- Form Buttons --}}
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
