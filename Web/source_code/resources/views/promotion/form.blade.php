<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.select column="col-lg-12" label="Promotion For" name="employee_id" id="employee_id" :required="true">
            <option value="">{{ _trans('common.Select Employee') }}</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}"
                    {{ old('employee_id', @$data->employee_id) == $employee->id ? 'selected' : '' }}>
                    {{ $employee->name . ' (' . @$employee->designation->title . ')' }}
                </option>
            @endforeach
        </x-form.select>

        <input type="hidden" name="promotion_from_id" id="promotion_from_id">
        <x-form.select column="col-lg-12" label="Type" name="type" :required="true">
            <option value="promotion">{{ _trans('common.Promotion') }}</option>
            <option value="demotion">{{ _trans('common.Demotion') }}</option>
            <option value="transfer">{{ _trans('common.Transfer') }}</option>
        </x-form.select>

        <x-form.select column="col-lg-12" label="To" name="promotion_to_id" :required="true">
            <option value="">{{ _trans('common.Select') }}</option>
            @foreach ($designations as $designation)
                <option value="{{ $designation->id }}"
                    {{ old('promotion_to_id', @$data->promotion_to_id) == $designation->id ? 'selected' : '' }}>
                    {{ $designation->title }}
                </option>
            @endforeach
        </x-form.select>

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Promotion Date"
            :value="@$data->date" :required="true" />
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
            function setPromotionFrom(employeeId) {
                if (!employeeId) return;

                $.ajax({
                    url: "{{ route('promotion.getEmployeeDesignation') }}",
                    type: "GET",
                    data: {
                        employee_id: employeeId
                    },
                    success: function(response) {
                        var designation = response.data;

                        // Set the selected value
                        $('#promotion_from_id').val(designation.id);
                        $('#promotion_from_name').val(designation.title);
                    }
                });
            }

            // When employee changes
            $('#employee_id').on('change', function() {
                var employeeId = $(this).val();
                setPromotionFrom(employeeId);
            });

            // When editing (on page load)
            var initialEmployeeId = $('#employee_id').val();
            if (initialEmployeeId) {
                setPromotionFrom(initialEmployeeId);
            }
        });
    </script>
@endpush
