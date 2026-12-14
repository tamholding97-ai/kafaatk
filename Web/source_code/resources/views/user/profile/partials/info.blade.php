<div class="ot-card profile-info-card w-100">
    <div class="profile-body-form">
        @if (hasPermission('user_update'))
            <form method="POST" action="{{ route('user.update.profile', [$data['id'], $data['slug']]) }}"
                enctype="multipart/form-data">
                @csrf
                <input type="text" hidden name="user_id" value="{{ $data['id'] }}">
        @endif
        <div class="row g-y-20">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Phone') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control ot-form-control ot-input" name="phone"
                        placeholder="{{ _trans('common.Enter Phone') }}"
                        value="{{ $data['show']->original['data']['phone'] ?? 'N/A' }}">
                    @if ($errors->has('phone'))
                        <span class="text-danger">{{ $errors->first('phone') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Date of Birth') }}</label>
                    <input type="text" class="form-control ot-form-control ot-input s_date" name="birth_date"
                        placeholder="{{ _trans('common.Date of Birth') }}"
                        value="{{ date('m/d/y', strtotime(@$data['show']->original['data']['birth_date_db'])) }}">
                    @if ($errors->has('birth_date'))
                        <span class="text-danger">{{ $errors->first('birth_date') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Gender') }} <span class="text-danger">*</span></label>
                    <select name="gender" required
                        class="form-select select2 demo-select2-placeholder {{ $errors->has('gender') ? 'is-invalid' : '' }}">
                        <option disabled selected>{{ _trans('common.Choose One') }}
                        </option>
                        @foreach (['Male', 'Female'] as $gender)
                            <option value="{{ $gender }}"
                                {{ $gender == @$data['show']->original['data']['gender'] ? 'selected' : '' }}>
                                {{ $gender }}</option>
                        @endforeach
                    </select>
                    @if ($errors->has('gender'))
                        <span class="text-danger">{{ $errors->first('gender') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Address') }}</label>
                    <input type="text" class="form-control ot-form-control ot-input"
                        placeholder="{{ _trans('common.Enter Address') }}" name="address"
                        value="{{ @$data['show']->original['data']['address'] ?? 'N/A' }}">
                    @if ($errors->has('address'))
                        <span class="text-danger">{{ $errors->first('address') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Nationality') }}</label>
                    <input type="text" class="form-control ot-form-control ot-input"
                        placeholder="{{ _trans('common.Enter Nationality') }}" name="nationality"
                        value="{{ @$data['show']->original['data']['nationality'] }}">
                    @if ($errors->has('nationality'))
                        <span class="text-danger">{{ $errors->first('nationality') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Blood Group') }} <span class="text-danger">*</span></label>

                    <select name="blood_group" required
                        class="form-select select2 demo-select2-placeholder {{ $errors->has('blood_group') ? 'is-invalid' : '' }}">
                        <option disabled selected>{{ _trans('common.Choose One') }}
                        </option>
                        @foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $blood)
                            <option value="{{ $blood }}"
                                {{ $blood == @$data['show']->original['data']['blood_group'] ? 'selected' : '' }}>
                                {{ $blood }}</option>
                        @endforeach
                    </select>
                    @if ($errors->has('blood_group'))
                        <span class="text-danger">{{ $errors->first('blood_group') }}</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">

                <div class="form-group">
                    <label class="mb-10">{{ _trans('common.Avatar') }}</label>
                    <div class="ot-fileUploader left-side mb-3">
                        <input class="form-control" type="text" placeholder="{{ _trans('common.Avatar') }}"
                            name="backend_image" readonly="" id="placeholder3">
                        <button class="primary-btn-small-input p-0" type="button">
                            <label class="btn-primary-fill file-up-btn"
                                for="fileBrouse3">{{ _trans('common.Browse') }}</label>
                            <input type="file" class="d-none form-control" name="avatar" id="fileBrouse3">
                        </button>
                    </div>
                    @if ($errors->has('avatar'))
                        <span class="text-danger">{{ $errors->first('avatar') }}</span>
                    @endif
                </div>
            </div>

            <div class="col-lg-6">
                {{-- <div class="form-group">
                        <label class="mb-10">{{ _trans('common.TIN') }}
                        </label>
                        <input type="text" class="form-control ot-form-control ot-input" name="tin"
                            value="{{ $data['show']->original['data']['tin'] }}"
                            placeholder="{{ _trans('common.Enter TIN') }}">
                        @if ($errors->has('tin'))
                        <span class="text-danger">{{ $errors->first('tin') }}</span>
                        @endif
                    </div> --}}
            </div>
        </div>





        @if (hasPermission('user_update'))
            <div class="form-group d-flex justify-content-end mt-20">
                <button type="submit" class="btn-primary-fill">{{ _trans('common.Update Now') }}</button>
            </div>
            </form>
        @endif
    </div>
</div>
