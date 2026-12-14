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
    <main class="auth-page">
        @yield('content')
    </main>
    <script src="{{ asset('assets/plugins/sweet-alert/js/sweetalert2@11.min.js') }}"></script>
    @yield('script')
</body>
