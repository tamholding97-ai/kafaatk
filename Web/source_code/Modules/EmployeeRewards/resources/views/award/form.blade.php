<div class="row g-y-16 mb-3">
    <x-form.select name="user_id" label="Employee" required column="col-xxl-3 col-xl-6 col-lg-6 col-sm-6">
        <option value="">{{ _trans('common.Select') }}</option>
        @foreach ($employees ?? [] as $employee)
            <option value="{{ @$employee->id }}"
                {{ old('user_id', @$award->user_id) == $employee->id ? 'selected' : '' }}>
                {{ $employee->name }} - {{ @$employee->designation->title ?? 'N/A' }}
            </option>
        @endforeach
    </x-form.select>

    <x-form.select name="award_type_id" label="Award Type" required column="col-xxl-3 col-xl-6 col-lg-6 col-sm-6">
        <option value="">{{ _trans('common.Select') }}</option>
        @foreach ($award_types ?? [] as $type)
            <option value="{{ @$type->id }}"
                {{ old('award_type_id', @$award->award_type_id) == $type->id ? 'selected' : '' }}>
                {{ $type->name }} @if ($type->duration)
                    ({{ $type->duration }} days)
                @endif
            </option>
        @endforeach
    </x-form.select>

    <x-form.tyne-datepicker type="date" value="{{ @$award->date?->format('Y-m-d') }}" name="date"
        label="Award Date" required column="col-xxl-3 col-xl-6 col-lg-6 col-sm-6" />

    @if (isset($award) && $award->id)
        <x-form.tyne-datepicker type="date" value="{{ @$award->expire_date?->format('Y-m-d') }}" name="expire_date"
            label="Expire Date" readonly column="col-xxl-3 col-xl-6 col-lg-6 col-sm-6" />
    @endif

    <x-form.select name="status" label="Status" required column="col-xxl-3 col-xl-6 col-lg-6 col-sm-6">
        <option value="">{{ _trans('common.Select') }}</option>
        <option value="active" {{ old('status', @$award->status) == 'active' ? 'selected' : '' }}>
            {{ _trans('common.Active') }}</option>
        <option value="hold" {{ old('status', @$award->status) == 'hold' ? 'selected' : '' }}>
            {{ _trans('common.Hold') }}</option>
        <option value="executed" {{ old('status', @$award->status) == 'executed' ? 'selected' : '' }}>
            {{ _trans('common.Executed') }}</option>
    </x-form.select>

    <x-form.textarea name="description" value="{{ old('description', @$award->description) }}" class="content"
        label="Description" required rows="4" column="col-xxl-12"></x-form.textarea>

    <div class="col-xxl-12">
        {{-- new check box design - update top check box design --}}
        <div class="check-box">
            <div class="form-check">
                <input class="form-check-input role-child rounded-pill" type="checkbox" name="show_popup" value="1"
                    id="show_popup" {{ old('show_popup', @$award->show_popup ?? true) ? 'checked' : '' }}>
                <label class="form-check-label cursor-pointer text-title fw-medium text-14" for="show_popup">
                    <i class="bi bi-check2-square text-info"></i>
                    {{ _trans('common.Show Popup Notification') }}
                </label>
            </div>
        </div>
        {{-- / --}}
    </div>

</div>
