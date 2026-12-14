<div class="row g-y-20 mb-30">
    <x-form.input name="shift" label="Shift" value="{{ @$dutySchedule->shift }}" column="col-lg-6" :required="true" />

    <x-form.input name="start_time" label="Start Time" value="{{ formatTime(@$dutySchedule->start_time, 'H:i') }}"
        type="time" column="col-lg-6" :required="true"></x-form.input>

    <x-form.input name="end_time" label="End Time" value="{{ formatTime(@$dutySchedule->end_time, 'H:i') }}"
        type="time" column="col-lg-6" :required="true"></x-form.input>

    <x-form.input name="checkin_consider_time" label="Check-in Consider Time"
        value="{{ @$dutySchedule->checkin_consider_time }}" type="number" column="col-lg-6" :required="true" />

    <x-form.input name="checkout_consider_time" label="Check-out Consider Time"
        value="{{ @$dutySchedule->checkout_consider_time }}" type="number" column="col-lg-6" :required="true" />

    <x-form.input name="max_over_time" label="{{ _trans('common.Max Over Time (Minutes)') }}"
        value="{{ @$dutySchedule->max_over_time }}" type="number" column="col-lg-6" :required="false" />

    <x-form.input name="early_checkin_buffer" label="{{ _trans('common.Early Check-in Buffer (Minutes)') }}"
        value="{{ @$dutySchedule->early_checkin_buffer }}" type="number" column="col-lg-6" :required="false" />

    <x-form.select column="col-lg-6" label="Schedule End" name="end_on_same_date" :required="true">
        <option value="1" {{ old('end_on_same_date', @$dutySchedule->end_on_same_date) == 1 ? 'selected' : '' }}>
            {{ _trans('common.Same date') }}
        </option>
        <option value="0" {{ old('end_on_same_date', @$dutySchedule->end_on_same_date) == 0 ? 'selected' : '' }}>
            {{ _trans('common.Next date') }}
        </option>
    </x-form.select>


    <x-form.select column="col-lg-6" label="Is Tardy Applicable" name="is_tardy_applicable" :required="true">
        <option value="1"
            {{ old('is_tardy_applicable', @$dutySchedule->is_tardy_applicable) == 1 ? 'selected' : '' }}>
            {{ _trans('common.Yes') }}</option>
        <option value="0"
            {{ old('is_tardy_applicable', @$dutySchedule->is_tardy_applicable) == 0 ? 'selected' : '' }}>
            {{ _trans('common.No') }}</option>
    </x-form.select>

    <x-form.select column="col-lg-6" label="Status" name="status">
        <option value="active" {{ old('status', @$dutySchedule->status) == 'active' ? 'selected' : '' }}>
            {{ _trans('common.Active') }}</option>
        <option value="inactive" {{ old('status', @$dutySchedule->status) == 'inactive' ? 'selected' : '' }}>
            {{ _trans('common.Inactive') }}</option>
    </x-form.select>
</div>
