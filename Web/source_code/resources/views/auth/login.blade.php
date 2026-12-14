@extends('layouts.guest')
@section('title', _trans('common.Sign In'))

@section('content')
    <form action="{{ route('login') }}" method="post" id="login"
        class="auth-form d-flex justify-content-center align-items-start flex-column __login_form w-100 gap-15">
        @csrf
        <div class="row g-y-16">
            <div class="col-md-12">
                <input type="hidden" hidden name="is_email" value="1">
                {{-- Email --}}
                <div class="input-field-group dark-screen">
                    <label for="username">{{ _trans('common.Email') }}</label>
                    <div class="custom-input-field login__field">
                        <input type="email" name="email" class="login__input " value="{{ old('email') }}"
                            id="username" placeholder="{{ _trans('common.Enter email') }}">
                    </div>
                    @error('email')
                        <p class="text-danger cus-error __email text-12">{{ $message }}</p>
                    @enderror
                </div>
                {{-- /Email --}}
            </div>
            <div class="col-md-12">
                <!-- Password  -->
                <div class="input-field-group dark-screen">
                    <div class="d-flex gap-2 justify-content-between">
                        <label for="passwordLoginInput">{{ _trans('common.Password') }} </label>
                    </div>

                    <div class="custom-input-field password-input login__field ">
                        <input type="hidden" class="device_uuid" name="device_uuid" value="">
                        <input type="password" name="password" class="login__input " id="passwordLoginInput"
                            placeholder="{{ _trans('common.Enter password') }}">
                        <i class="lar la-eye text-black"></i>
                    </div>

                    @error('password')
                        <p class="text-danger cus-error __password text-12">{{ $message }}</p>
                    @enderror

                    <div class="check-box mt-3 dark-screen">
                        <div class="form-check">
                            <input class="form-check-input role-child rounded-pill" type="checkbox" name="remember"
                                value="1" id="remember">
                            <label class="form-check-label cursor-pointer text-title fw-medium mb-0" for="remember">
                                <i class="bi bi-check2-square text-info"></i>
                                {{ _trans('common.Remember me') }}
                            </label>
                        </div>
                    </div>
                </div>
                {{-- /Password --}}

                @error('login_form_error')
                    <div class="text-danger text-12 mt-10">
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="col-md-12">
                <button type="submit"
                    class="btn-primary-fill  w-100 __login_btn  mt-6 d-flex align-items-center justify-content-center gap-8">
                    <i class="las la-check-circle"></i>
                    <span> {{ _trans('common.Sign In') }}</span>
                </button>
            </div>
        </div>
    </form>

    @if (config('app.app_demo'))
        {{-- Demo Link --}}
        <div class="row w-100 g-y-16">
            <div class="col-lg-12">
                <h6 class="text-center my-4">Role wise Demo login</h6>
            </div>
            @foreach ($users as $user)
                <div class="col-sm-6">
                    <form action="{{ route('login') }}" class="form justify-content-center align-items-start flex-column"
                        method="post">
                        @csrf
                        <input type="hidden" name="email" value="{{ $user->email }}">
                        <input type="hidden" class="device_uuid" name="device_uuid" value="">
                        <input type="hidden" name="password" value="12345678">
                        <button type="submit"
                            class="btn-primary-outline text-white border-color-soft-dark bg-transparent hover-bg-primary hover-border-transparent w-100 __demo_login_btn ">
                            {{ $user->name }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@push('script')
    <script src="{{ asset('assets/plugins/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/device-uuid.min.js') }}"></script>
    <script>
        (function() {
            function generateUUID() {
                if (window.crypto && crypto.randomUUID) {
                    return crypto.randomUUID();
                }
                if (window.crypto && crypto.getRandomValues) {
                    const arr = new Uint8Array(16);
                    crypto.getRandomValues(arr);
                    arr[6] = (arr[6] & 0x0f) | 0x40;
                    arr[8] = (arr[8] & 0x3f) | 0x80;
                    return [...arr].map((b, i) => [4, 6, 8, 10].includes(i) ? '-' + b.toString(16).padStart(2, '0') : b
                        .toString(16).padStart(2, '0')
                    ).join('');
                }
                return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
                    const r = Math.random() * 16 | 0;
                    const v = c === 'x' ? r : (r & 0x3 | 0x8);
                    return v.toString(16);
                });
            }

            let deviceUUID = localStorage.getItem('device_uuid');
            if (!deviceUUID) {
                deviceUUID = generateUUID();
                localStorage.setItem('device_uuid', deviceUUID);
            }

            $('.device_uuid').val(deviceUUID);
        })();
    </script>

    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/js/show-hide-password.js') }}"></script>
@endpush
