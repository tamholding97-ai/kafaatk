<form action="{{ $route }}"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar" method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.select column="col-lg-12" label="Terminated Employee" name="employee_id" id="employee_id"
            :required="true">
            <option value="">{{ _trans('common.Select Employee') }}</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}"
                    {{ old('employee_id', @$data->employee_id) == $employee->id ? 'selected' : '' }}>
                    {{ $employee->name }}
                </option>
            @endforeach
        </x-form.select>
        <x-form.select column="col-lg-12" label="Termination Type" name="type" id="type" :required="true">
            <option value="">{{ _trans('common.Select type') }}</option>
            @foreach ($termination_types ?? [] as $key => $type)
                <option value="{{ $key }}" {{ old('type', @$data->type) == $key ? 'selected' : '' }}>
                    {{ $type }}
                </option>
            @endforeach
        </x-form.select>

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="notice_date" label="Notice Date"
            :value="@$data->notice_date" :required="true" />

        <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Terminated Date"
            :value="@$data->date" :required="true" />

        <x-form.textarea label="Reason" name="reason" :required="true" :value="@$data->reason"></x-form.textarea>

    </div>
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>

@push('script')
@endpush
