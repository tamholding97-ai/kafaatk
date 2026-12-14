<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST"
    enctype="multipart/form-data">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif

    <div class="row g-y-20 mb-30">
        {{-- Subject --}}
        <x-form.input column="col-lg-12" name="subject" label="Subject" :value="@$data->subject" :required="true" />

        {{-- attachment_file --}}
        <x-form.editor name="description" label="Description" :value="@$data->description" :required="true" />
        <x-form.file column="col-lg-12" name="attachment_file" label="Attachment File" :value="@$data->attachment_file" />

        {{-- type --}}
        <x-form.select name="type" label="Type" :value="@$data->type" :required="true" column="col-lg-6 col-sm-12">
            <option value="" disabled selected>{{ _trans('common.Choose One') }}</option>
            @foreach ($ticketType as $type)
                <option value="{{ $type }}" @selected(old('type', @$data->type) == $type)>
                    {{ _trans('common.' . formatTitleCase($type)) }}
                </option>
            @endforeach
        </x-form.select>

        {{-- priority --}}
        <x-form.select name="priority" label="Priority" :value="@$data->priority" :required="true" column="col-lg-6 col-sm-12">
            <option value="" disabled selected>{{ _trans('common.Choose One') }}</option>
            @foreach ($ticketPriority as $priority)
                <option value="{{ $priority }}" @selected(old('priority', @$data->priority) == $priority)>
                    {{ _trans('common.' . formatTitleCase($priority)) }}</option>
            @endforeach
        </x-form.select>
    </div>
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
