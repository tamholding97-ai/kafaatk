<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92 hide-scrollbar"
    method="POST" enctype="multipart/form-data">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">

        <x-form.input column="col-lg-12" name="name" label="Name" :value="@$data->name" :required="true" />

        <x-form.input column="col-lg-12" name="duration" label="Duration (in days)" type="number" :value="@$data->duration"
            min="0" step="0.01" :required="true" />

        <x-form.textarea column="col-lg-12" name="message" label="Message" :value="@$data->message" rows="3" />

        <x-form.file name="badge_file" id="badge_file" accept="image/*" label="Badge" id="3"
            value="{{ getFilePath(@$data->badge) }}" column="col-md-12"></x-form.file>

        <x-form.status :value="@$data->status" column="col-lg-12"></x-form.status>
    </div>

    {{-- Form Buttons --}}
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
