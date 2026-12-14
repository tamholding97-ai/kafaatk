@extends('layouts.app')
@section('title', @$data['title'])

@section('content')
    <div class="row g-y-20 mb-20">
        <div class="col-xl-4 col-lg-6 col-sm-6">
            <div class="ot-card h-calc">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    {{ _trans('common.Manual Check In') }}
                </h3>
                <form action="{{ route('attendance.manual.checkin') }}" method="POST">
                    @csrf
                    <div class="row g-y-16">
                        <div class="col-lg-12">
                            <label class="form-label">{{ _trans('common.Employee Select') }} <span
                                    class="text-danger">*</span></label>
                            <select name="user_id" id="in_time_user_id"
                                class="form-select demo-select2-placeholder {{ $errors->has('user_id') ? 'is-invalid' : '' }} select2"
                                data-placeholder="{{ _trans('common.Choose One') }}" required>
                                <option value="">{{ _trans('common.Choose One') }}</option>
                                @foreach ($data['employees'] as $employee)
                                    <option value="{{ $employee->id }}" @selected(old('user_id') == $employee->id)>
                                        {{ $employee->name }} ({{ $employee->employee_id }}) -
                                        {{ $employee->department->title ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('user_id'))
                                <span class="error text-danger">{{ $errors->first('user_id') }}</span>
                            @endif
                        </div>
                        <div class="col-lg-12">
                            <x-form.tyne-datepicker type="date" name="checkin_date" label="{{ _trans('common.Date') }}"
                                value="{{ old('checkin_date') }}" column="col-lg-12 col-md-12" />
                        </div>
                        <div class="col-lg-12">
                            <x-form.input type="time" label="{{ _trans('common.In Time') }}" name="check_in_time"
                                id="in_time_check_in_time" value="{{ old('check_in_time') }}"
                                column="col-lg-12 col-md-12"></x-form.input>
                        </div>

                        {{-- Buttons --}}
                        <div class="col-md-12 text-right">
                            <div class="form-group d-flex justify-content-end gap-10">
                                <button type="submit" class="btn-primary-fill">{{ _trans('common.Check In') }}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-4 col-lg-6 col-sm-6">
            <div class="ot-card h-calc">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    {{ _trans('common.Manual Check Out') }}
                </h3>
                <form action="{{ route('attendance.manual.checkout') }}" method="POST">
                    @csrf
                    <div class="row g-y-16">
                        <div class="col-lg-12">
                            <label class="form-label">{{ _trans('common.Employee Select') }} <span
                                    class="text-danger">*</span></label>
                            <select name="user_id" id="out_time_user_id"
                                class="form-select demo-select2-placeholder {{ $errors->has('user_id') ? 'is-invalid' : '' }} select2"
                                data-placeholder="{{ _trans('common.Choose One') }}" required>
                                <option value="">{{ _trans('common.Choose One') }}</option>
                                @foreach ($data['employees'] as $employee)
                                    <option value="{{ $employee->id }}"
                                        {{ old('user_id') == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }} ({{ $employee->employee_id }}) -
                                        {{ $employee->department->title ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('user_id'))
                                <span class="error text-danger">{{ $errors->first('user_id') }}</span>
                            @endif
                        </div>
                        <div class="col-lg-12">
                            <x-form.tyne-datepicker type="date" name="checkout_date" label="{{ _trans('common.Date') }}"
                                value="{{ old('checkout_date') }}" column="col-lg-12 col-md-12" />
                        </div>
                        <div class="col-lg-12">
                            <x-form.input type="time" label="{{ _trans('common.Out Time') }}" name="check_out_time"
                                id="out_time_check_out_time" value="{{ old('check_out_time') }}"
                                column="col-lg-12 col-md-12"></x-form.input>
                        </div>

                        {{-- Buttons --}}
                        <div class="col-md-12 text-right">
                            <div class="form-group d-flex justify-content-end gap-10">
                                <button type="submit" class="btn-primary-fill">{{ _trans('common.Check Out') }}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-4 col-lg-6 col-sm-12">
            <div class="ot-card h-calc">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    {{ _trans('common.Manual Break') }}
                </h3>
                <form action="{{ route('attendance.manual.break') }}" method="POST">
                    @csrf
                    <div class="row g-y-16">
                        <div class=" col-lg-12">
                            <label class="form-label">{{ _trans('common.Employee Select') }} <span
                                    class="text-danger">*</span></label>
                            <select name="user_id"
                                class="form-select demo-select2-placeholder {{ $errors->has('user_id') ? 'is-invalid' : '' }} select2"
                                data-placeholder="{{ _trans('common.Choose One') }}" required>
                                <option value="">{{ _trans('common.Choose One') }}</option>
                                @foreach ($data['employees'] as $employee)
                                    <option value="{{ $employee->id }}"
                                        {{ old('user_id') == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->name }} ({{ $employee->employee_id }}) -
                                        {{ $employee->department->title ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('user_id'))
                                <span class="error text-danger">{{ $errors->first('user_id') }}</span>
                            @endif
                        </div>
                        <x-form.tyne-datepicker type="date" name="date" label="{{ _trans('common.Date') }}"
                            value="{{ old('date') }}" column="col-lg-12 col-md-12" />

                        <div class="col-xl-6">
                            <x-form.input type="time" label="{{ _trans('common.Break In Time') }}" name="break_in_time"
                                value="{{ old('break_in_time') }}" column="col-lg-12 col-md-12"></x-form.input>
                        </div>
                        <div class="col-xl-6">
                            <x-form.input type="time" label="{{ _trans('common.Break Out Time') }}"
                                name="break_out_time" value="{{ old('break_out_time') }}"
                                column="col-lg-12 col-md-12"></x-form.input>
                        </div>

                        {{-- Buttons --}}
                        <div class="col-md-12 text-right">
                            <div class="form-group d-flex justify-content-end gap-10">
                                <button type="submit"
                                    class="btn-primary-fill">{{ _trans('common.Submit Break Time') }}</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="quick-tips-bg p-16 radius-8">
            <h4 class="text-title text-16 font-weight-600">{{ _trans('common.Note') }}</h4>

            <p>{{ _trans('common.Date and time will be stored in your local timezone.') }}</p>
        </div>
    </div>
@endsection
