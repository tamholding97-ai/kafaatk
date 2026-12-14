<div class="row g-y-20">
    <x-form.select column="col-md-6" name="user_document_type_id" id="document_type" label="Document Type"
        onchange="updateContent()" :required="true">
        <option value="">{{ _trans('common.Select') }}
            {{ _trans('common.Document Type') }}
        </option>
        @foreach ($data['types'] ?? [] as $type)
            <option {{ @$data['edit']->user_document_type_id == $type->id ? 'selected' : '' }}
                value="{{ $type->id }}">
                {{ $type->name }}
            </option>
        @endforeach
    </x-form.select>

    <x-form.file column="col-md-6" label="File" id="1" name="request_file"></x-form.file>

    <x-form.editor name="request_description" id="quill-editor-description"
        label="{{ _trans('common.Request Application') }}" :value="@$data['edit']->request_description" />
</div>
