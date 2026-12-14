<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">

        <x-form.input type="text" column="col-lg-12" name="name" label="Name" :value="@$data->name" :required="true" />

        <x-form.select column="col-lg-12" label="Gender" name="gender" :required="true">
            {{-- ['Male', 'Female', 'Unisex', 'Others'] --}}
            <option value="">{{ _trans('common.Select') }}</option>
            <option value="Male" @selected(old('gender', @$data->gender) == 'Male')>{{ _trans('common.Male') }}</option>
            <option value="Female" @selected(old('gender', @$data->gender) == 'Female')>{{ _trans('common.Female') }}</option>
            <option value="Unisex" @selected(old('gender', @$data->gender) == 'Unisex')>{{ _trans('common.Unisex') }}</option>
            <option value="Others" @selected(old('gender', @$data->gender) == 'Others')>{{ _trans('common.Others') }}</option>
            <option value="All" @selected(old('gender', @$data->gender) == 'All')>{{ _trans('common.All') }}</option>
        </x-form.select>

        <x-form.input type="number" column="col-lg-12" name="primary_assign" label="Primary Assign Days"
            :value="@$data->primary_assign" :required="true" />

        <x-form.status :value="@$data->status" column="col-lg-12"></x-form.status>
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
