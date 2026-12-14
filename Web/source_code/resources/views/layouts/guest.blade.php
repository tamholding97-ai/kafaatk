<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRTL() ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ @globalSetting('company_name', 'brand') }} - @yield('title')</title>

    <link rel="shortcut icon" href="{{ @globalSetting('favicon', 'brand') }}" type="image/x-icon">
    @if (isRTL())
        <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap/css/bootstrap.rtl.min.css') }}">
    @else
        <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweet-alert/css/sweet-alert.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/lineawesome/css/line-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    @if (isRTL())
        <link rel="stylesheet" href="{{ asset('assets/css/admin-rtl.css') }}">
    @endif
    @include('layouts.inc.brand-css-variables')
    @stack('css')
</head>


<body>
    <main class="auth-page h-100 bg-lg-theme">
        <section class="auth-wrapper overflow-hidden">
            <div class="row align-items-center justify-content-center">
                <div class="col-xxl-4 col-xl-6 col-lg-5 col-md-7 col-sm-9">
                    <div class="auth-container bg-theme position-relative ">
                        <div class="form-wrapper d-flex justify-content-center align-items-center flex-column">
                            <div
                                class="form-container d-flex justify-content-center align-items-center flex-column w-100">
                                <div class="form-logo mb-40">
                                    <div class="sidebar-top-side ">
                                        <a href="{{ url('/') }}" class="img-tag">
                                            <img src="{{ @globalSetting('logo_white', 'brand') }}"
                                                alt="{{ @globalSetting('company_name', 'brand') }}">
                                        </a>
                                    </div>
                                </div>
                                @yield('content')
                            </div>
                        </div>

                        {{-- Show Desktop Device - Privacy Policy, Terms & Conditions, 24/7 Support --}}
                        <div class="auth-menu px-3 d-none d-md-block">
                            <div class="d-flex justify-content-between gap-2s w-100 flex-wrap">
                                <a href="{{ route('page.privacyPolicy') }}" target="_blank"
                                    class="fw-medium text-secondary-soft">{{ _trans('common.Privacy Policy') }}</a>
                                <span class="border-color">|</span>
                                <a href="{{ route('page.termsAndConditions') }}" target="_blank"
                                    class="fw-medium text-secondary-soft">{{ _trans('common.Terms & Conditions') }}</a>
                                <span class="border-color">|</span>
                                <a href="{{ route('page.support24') }}" target="_blank"
                                    class="fw-medium text-secondary-soft">{{ _trans('common.24/7 Support') }}</a>
                            </div>
                        </div>
                        {{-- /Show Desktop Device - Privacy Policy, Terms & Conditions, 24/7 Support --}}

                    </div>
                </div>
                <div class="col-xxl-8 col-xl-6 col-lg-7 d-none d-lg-block">
                    <div class="auth-right-content">
                        <h2 class="title">{{ _trans('common.Welcome') }}, <span
                                class="fw-light text-capitalize">{{ @globalSetting('company_name', 'brand') }}</span>
                        </h2>
                        <p class="para">{{ _trans('common.Please login to your account') }}</p>
                        <span class="feature">{{ _trans('common.Highlights') }}</span>
                        <p class="mb-10">
                            {{ _trans('common.Free knowledge sharing and collaboration business platform') }}</p>
                        <ul class="feature-list">
                            <li class="list-items">
                                <div class="icon"><i class="las la-check"></i></div>
                                {{ _trans('common.Employee Management') }}
                            </li>
                            <li class="list-items">
                                <div class="icon"><i class="las la-check"></i></div>
                                {{ _trans('common.Credentials Management') }}
                            </li>
                            <li class="list-items">
                                <div class="icon"><i class="las la-check"></i></div>
                                {{ _trans('common.Employee Performance') }}
                            </li>
                            <li class="list-items">
                                <div class="icon"><i class="las la-check"></i></div>
                                {{ _trans('common.Leave and Attendance Tracking') }}
                            </li>
                            <li class="list-items">
                                <div class="icon"><i class="las la-check"></i></div>
                                {{ _trans('common.Reporting and Analytics') }}
                            </li>
                        </ul>
                        <div class="feature-image">
                            <img src="{{ asset('assets/images/gallery/feature_login.png') }}" alt="feature"
                                class="img-fluid">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Show Mobile Device - Privacy Policy, Terms & Conditions, 24/7 Support --}}
            <div class="show-mobile-terms-conditions p-3 d-block d-md-none bg-theme z-index-100 position-relative">
                <div class="d-flex justify-content-between gap-2 w-100 flex-wrap">
                    <a href="{{ route('page.privacyPolicy') }}" target="_blank"
                        class="fw-medium text-12 text-white">{{ _trans('common.Privacy Policy') }}</a>
                    <span class="border-color">|</span>
                    <a href="{{ route('page.termsAndConditions') }}" target="_blank"
                        class="fw-medium text-12 text-white">{{ _trans('common.Terms & Conditions') }}</a>
                    <span class="border-color">|</span>
                    <a href="{{ route('page.support24') }}" target="_blank"
                        class="fw-medium text-12 text-white">{{ _trans('common.Support') }}</a>
                </div>
            </div>
            {{-- /Privacy Policy, Terms & Conditions, 24/7 Support --}}

        </section>
    </main>

    <script src="{{ asset('assets/plugins/sweet-alert/js/sweetalert2@11.min.js') }}"></script>

    {{-- Alert Messages --}}
    @include('layouts.inc.global-script')

    @stack('script')
</body>
