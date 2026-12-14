<div class="ot-card w-100">
    <div class="profile-body-form">
        @if (hasPermission('password_update'))
            <form method="POST" action="{{ route('user.profile.security', [$data['id']]) }}"
                  enctype="multipart/form-data">
                @csrf
                <input type="text" hidden name="user_id" value="{{ $data['id'] }}">
                <div class="row g-y-20">
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="mb-10">{{ _trans('common.E-mail') }} <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control ot-form-control ot-input" name="email"
                                   value="{{ @$data['email'] }}" placeholder="{{ _trans('common.E-mail') }}">
                            @if ($errors->has('email'))
                                <span class="text-danger">{{ $errors->first('email') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="mb-10">{{ _trans('common.Old Password') }} <span class="text-danger">*</span></label>
                            <input type="password" class="form-control ot-form-control ot-input" name="old_password"
                                   placeholder="{{ _trans('common.Enter Old Password') }}">
                            @if ($errors->has('old_password'))
                                <span class="text-danger">{{ $errors->first('old_password') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="mb-10">{{ _trans('common.New Password') }} <span class="text-danger">*</span></label>
                            <input type="password" class="form-control ot-form-control ot-input" name="password"
                                   placeholder="{{ _trans('common.Enter New Password') }}">
                            @if ($errors->has('password'))
                                <span class="text-danger">{{ $errors->first('password') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="mb-10">{{ _trans('common.Confirm Password') }} <span
                                    class="text-danger">*</span></label>
                            <input type="password" class="form-control ot-form-control ot-input"
                                   name="password_confirmation"
                                   placeholder="{{ _trans('common.Enter Confirm Password') }}">
                            @if ($errors->has('password_confirmation'))
                                <span class="text-danger">{{ $errors->first('password_confirmation') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-12">
                        @if (hasPermission('password_update'))
                            <div class="form-group d-flex justify-content-end mt-20">
                                <button type="submit"
                                        class="btn-primary-fill">{{ _trans('common.Update Now') }}</button>
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
