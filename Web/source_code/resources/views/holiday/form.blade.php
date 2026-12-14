<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar"
    method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.input type="text" column="col-lg-12" name="title" label="Title" :value="@$data->title" :required="true" />

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Date" :value="@$data->date?->format('Y-m-d')"
            :required="true" />

        <x-form.textarea column="col-lg-12" name="short_description" label="Short Description" :value="@$data->short_description" />

        <x-form.select column="col-lg-12" label="Status" name="status" :required="true">
            <option value="">{{ _trans('common.Select') }}</option>
            <option value="active" @selected(old('status', @$data->status) == 'active')>{{ _trans('common.Active') }}</option>
            <option value="inactive" @selected(old('status', @$data->status) == 'inactive')>{{ _trans('common.Inactive') }}</option>
        </x-form.select>

        <x-form.select column="col-lg-12" label="Departments" name="departments[]" :required="true" multiple="true">
            @php
                $selectedDepartments = old('departments', $data?->departments?->pluck('id')->toArray() ?? []);
            @endphp

            @foreach ($departments ?? [] as $department)
                <option value="{{ $department->id }}" @selected(in_array($department->id, $selectedDepartments))>
                    {{ $department->title }}
                </option>
            @endforeach
        </x-form.select>
    </div>

    {{-- Form Buttons --}}
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>

@push('script')
    <script>
        $(document).ready(function() {
            //
        });
    </script>
@endpush
