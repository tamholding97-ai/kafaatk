<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">

        <x-form.select column="col-lg-12" label="Leave Type" name="type_id" :required="true" id="type_id">
            <option value="">{{ _trans('common.Select') }}</option>
            @foreach ($leaveTypes as $leaveType)
                <option value="{{ $leaveType->id }}" data-primary_assign="{{ $leaveType->primary_assign }}"
                    @selected(old('type_id', @$data->type_id) == $leaveType->id)>
                    {{ $leaveType->name }}</option>
            @endforeach
        </x-form.select>

        <x-form.input type="number" column="col-lg-12" name="days" label="Days" :value="@$data->days"
                      :required="true"/>

        <x-form.select column="col-lg-12" label="Department" name="department_id" :required="true">
            <option value="">{{ _trans('common.Select') }}</option>
            @foreach ($departments as $department)
                <option
                    value="{{ $department->id }}" @selected(old('department_id', @$data->department_id) == $department->id)>{{ $department->title }}</option>
            @endforeach
        </x-form.select>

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
        $(document).ready(function () {
            $('#type_id').on('change', function () {
                const primaryAssign = $(this).find('option:selected').data('primary_assign');
                $('input[name="days"]').val(primaryAssign ?? '');
            });
        });
    </script>
@endpush
