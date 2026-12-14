<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar"
    method="POST" enctype="multipart/form-data">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif

    <div class="row g-y-20 mb-30">
        <x-form.input type="text" column="col-lg-12" name="title" label="Title" :value="@$data->title" :required="true" />

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Date" :value="@$data->expire_date ?? now()->format('Y-m-d')"
            :required="true" />

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="expire_date" label="ExpireDate"
            :value="@$data->expire_date ?? now()->addDay(7)->format('Y-m-d')" :required="true" />

        <x-form.select column="col-lg-12" label="Status" name="status" :required="true">
            <option value="active" {{ old('status', @$data->status) == 'active' ? 'selected' : '' }}>
                {{ _trans('common.Active') }}
            </option>
            <option value="inactive" {{ old('status', @$data->status) == 'inactive' ? 'selected' : '' }}>
                {{ _trans('common.Inactive') }}
            </option>
        </x-form.select>

        <x-form.select column="col-lg-12" label="Departments" name="department_ids[]" :required="true" multiple="true">
            @foreach ($departments ?? [] as $department)
                <option value="{{ $department->id }}" @selected(old('department_ids', @$data->departments?->pluck('id')->toArray()) && in_array($department->id, old('department_ids', @$data->departments?->pluck('id')->toArray() ?? [])))>
                    {{ $department->title }}
                </option>
            @endforeach
        </x-form.select>

        <x-form.file name="attachment" id="attachment" accept="image/*" label="Attachment"
            value="{{ @$data->attachment }}" column="col-md-12">
        </x-form.file>

        <x-form.file name="signature" id="signature" accept="image/*" label="Signature" value="{{ @$data->signature }}"
            column="col-md-12">
        </x-form.file>

        <x-form.editor name="description" label="Description" value="{!! @$data->description !!}"
            :required="true"></x-form.editor>
    </div>

    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
