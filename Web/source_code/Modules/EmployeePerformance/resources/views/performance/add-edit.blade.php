@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <div class="ot-card">
        <form action="{{ $data['url'] }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if (isset($data['edit']))
                @method('PUT')
            @endif

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="date">{{ _trans('common.Date') }} <span
                                class="text-danger">*</span></label>
                        <input required class="form-control ot-form-control ot-input s_date" placeholder="" id="date"
                            name="date" required
                            value="{{ old('date', isset($data['edit']->date) ? date('m/d/Y', strtotime($data['edit']->date)) : '') }}">

                        @error('date')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="document_type">{{ _trans('common.Choose A Employee') }}</label>
                        <select name="user_id" class="form-control ot-form-control ot-input select2" required>
                            <option value="">{{ _trans('common.Choose A Employee') }}</option>
                            @foreach ($data['users'] as $key => $user)
                                <option value="{{ $user->id }}"
                                    {{ old('tardy_type', $data['edit']->user_id ?? '') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>


                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="team_leader_or_rep">{{ _trans('common.Team Leader') }} /
                            {{ _trans('common.Rep') }}<span class="text-danger">*</span></label>
                        <input type="text" required class="form-control ot-form-control ot-input" placeholder=""
                            id="team_leader_or_rep" name="team_leader_or_rep" required
                            value="{{ old('team_leader_or_rep', $data['edit']->team_leader_or_rep ?? '') }}">
                        @error('team_leader_or_rep')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- tardy_at -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="shift">{{ _trans('common.Shift') }} <span
                                class="text-danger">*</span></label>
                        <input type="text" required class="form-control ot-form-control ot-input" placeholder=""
                            id="shift" name="shift" required value="{{ old('shift', $data['edit']->shift ?? '') }}">
                        @error('shift')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end  tardy_at -->

                <!-- employment_status -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="employment_status">{{ _trans('common.Employment Status') }}
                            <span class="text-danger">*</span></label>
                        <select name="employment_status" required
                            class="form-select demo-select2-placeholder {{ $errors->has('employment_status') ? 'is-invalid' : '' }} select2">
                            <option value="Permanent"
                                {{ (old('employment_status') ?? ($data['edit']->employment_status ?? '')) == 'Permanent' ? 'selected' : '' }}>
                                {{ _trans('common.Permanent') }}</option>
                            <option value="On Probation"
                                {{ (old('employment_status') ?? ($data['edit']->employment_status ?? '')) == 'On Probation' ? 'selected' : '' }}>
                                {{ _trans('common.On Probation') }}</option>
                        </select>
                        @error('employment_status')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end employment_status-->

                <!-- overall_performance -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="overall_performance">{{ _trans('common.Overall Performance') }}
                            <span class="text-danger">*</span></label>
                        <select name="overall_performance" required
                            class="form-select demo-select2-placeholder {{ $errors->has('overall_performance') ? 'is-invalid' : '' }} select2">
                            <option value="Below Average"
                                {{ (old('overall_performance') ?? ($data['edit']->overall_performance ?? '')) == 'Below Average'
                                    ? 'selected'
                                    : '' }}>
                                {{ _trans('common.Below Average') }}</option>
                            <option value="Average"
                                {{ (old('overall_performance') ?? ($data['edit']->overall_performance ?? '')) == 'Average' ? 'selected' : '' }}>
                                {{ _trans('common.Average') }}</option>
                            <option value="Good"
                                {{ (old('overall_performance') ?? ($data['edit']->overall_performance ?? '')) == 'Good' ? 'selected' : '' }}>
                                {{ _trans('common.Good') }}</option>
                        </select>
                        @error('overall_performance')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end overall_performance-->

                <!-- leave_status -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="leave_status">{{ _trans('common.Leave Status') }}
                            <span class="text-danger">*</span></label>
                        <select name="leave_status" required
                            class="form-select demo-select2-placeholder {{ $errors->has('leave_status') ? 'is-invalid' : '' }} select2">
                            <option value="Less"
                                {{ (old('leave_status') ?? ($data['edit']->leave_status ?? '')) == 'Less' ? 'selected' : '' }}>
                                {{ _trans('common.Less') }}</option>
                            <option value="Moderate"
                                {{ (old('leave_status') ?? ($data['edit']->leave_status ?? '')) == 'Moderate' ? 'selected' : '' }}>
                                {{ _trans('common.Moderate') }}</option>
                            <option value="High"
                                {{ (old('leave_status') ?? ($data['edit']->leave_status ?? '')) == 'High' ? 'selected' : '' }}>
                                {{ _trans('common.High') }}</option>
                            <option value="Excessive"
                                {{ (old('leave_status') ?? ($data['edit']->leave_status ?? '')) == 'Excessive' ? 'selected' : '' }}>
                                {{ _trans('common.Excessive') }}</option>
                        </select>
                        @error('leave_status')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end leave_status-->

                <!-- leaves_on_monday_or_friday -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label"
                            for="leaves_on_monday_or_friday">{{ _trans('common.Leaves on Monday or
                                                                                                            Friday') }}
                            <span class="text-danger">*</span></label>
                        <select name="leaves_on_monday_or_friday" required
                            class="form-select demo-select2-placeholder {{ $errors->has('leaves_on_monday_or_friday') ? 'is-invalid' : '' }} select2">
                            <option value="0"
                                {{ (old('leaves_on_monday_or_friday') ?? ($data['edit']->leaves_on_monday_or_friday ?? '')) == '0'
                                    ? 'selected'
                                    : '' }}>
                                {{ _trans('common.No') }}</option>
                            <option value="1"
                                {{ (old('leaves_on_monday_or_friday') ?? ($data['edit']->leaves_on_monday_or_friday ?? '')) == '1'
                                    ? 'selected'
                                    : '' }}>
                                {{ _trans('common.Yes') }}</option>
                        </select>
                        @error('leaves_on_monday_or_friday')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end leaves_on_monday_or_friday-->

                <!-- verbal_warning_count -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="verbal_warning_count">{{ _trans('common.Verbal Warning Count') }}
                            <span class="text-danger">*</span></label>
                        <input type="number" min="0" required class="form-control ot-form-control ot-input"
                            placeholder="" id="verbal_warning_count" name="verbal_warning_count" required
                            value="{{ old('verbal_warning_count', $data['edit']->verbal_warning_count ?? '') }}">
                        @error('verbal_warning_count')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- write_up_count -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="write_up_count">{{ _trans('common.Write Up Count') }}
                            <span class="text-danger">*</span></label>
                        <input type="number" min="0" required class="form-control ot-form-control ot-input"
                            placeholder="" id="write_up_count" name="write_up_count" required
                            value="{{ old('write_up_count', $data['edit']->write_up_count ?? '') }}">
                        @error('write_up_count')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- tl_ranking -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="tl_ranking">{{ _trans('common.TL Ranking') }}
                            <span class="text-danger">*</span></label>
                        <select name="tl_ranking" required
                            class="form-select demo-select2-placeholder {{ $errors->has('tl_ranking') ? 'is-invalid' : '' }} select2">
                            <option value="Below Average"
                                {{ (old('tl_ranking') ?? ($data['edit']->tl_ranking ?? '')) == 'Below Average' ? 'selected' : '' }}>
                                {{ _trans('common.Below Average') }}</option>
                            <option value="Average"
                                {{ (old('tl_ranking') ?? ($data['edit']->tl_ranking ?? '')) == 'Average' ? 'selected' : '' }}>
                                {{ _trans('common.Average') }}</option>
                            <option value="Good"
                                {{ (old('tl_ranking') ?? ($data['edit']->tl_ranking ?? '')) == 'Good' ? 'selected' : '' }}>
                                {{ _trans('common.Good') }}</option>
                        </select>
                        @error('tl_ranking')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end tl_ranking-->

                <!-- hr_ranking -->
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="hr_ranking">{{ _trans('common.HR Ranking') }}
                            <span class="text-danger">*</span></label>
                        <select name="hr_ranking" required
                            class="form-select demo-select2-placeholder {{ $errors->has('hr_ranking') ? 'is-invalid' : '' }} select2">
                            <option value="Below Average"
                                {{ (old('hr_ranking') ?? ($data['edit']->hr_ranking ?? '')) == 'Below Average' ? 'selected' : '' }}>
                                {{ _trans('common.Below Average') }}</option>
                            <option value="Average"
                                {{ (old('hr_ranking') ?? ($data['edit']->hr_ranking ?? '')) == 'Average' ? 'selected' : '' }}>
                                {{ _trans('common.Average') }}</option>
                            <option value="Good"
                                {{ (old('hr_ranking') ?? ($data['edit']->hr_ranking ?? '')) == 'Good' ? 'selected' : '' }}>
                                {{ _trans('common.Good') }}</option>
                        </select>
                        @error('hr_ranking')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end hr_ranking-->

                <!-- tl_review -->
                <div class="col-md-12">
                    <div class="form-group mb-3">
                        <label class="form-label" for="tl_review">{{ _trans('common.TL Review') }}</label>
                        <textarea name="tl_review" cols="10" rows="3" class="form-control text-area-height-unset">{{ old('tl_review', $data['edit']->tl_review ?? '') }}</textarea>
                        @error('tl_review')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end tl_review -->

                <!-- hr_review -->
                <div class="col-md-12">
                    <div class="form-group mb-3">
                        <label class="form-label" for="hr_review">{{ _trans('common.HR Review') }}</label>
                        <textarea name="hr_review" cols="10" rows="3" class="form-control text-area-height-unset">{{ old('hr_review', $data['edit']->hr_review ?? '') }}</textarea>
                        @error('hr_review')
                            <span class="text-danger fs-10">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- end hr_review -->

            </div>
            <button type="submit" class="btn-primary-fill mr-3">{{ _trans('common.Submit Now') }}</button>
        </form>
    </div>
@endsection

@push('script')
@endpush
