<link rel="shortcut icon" href="{{ @globalSetting('favicon', 'brand') }}" type="image/x-icon">

<!-- Bootstrap 5 -->
@if (isRTL())
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap/css/bootstrap.rtl.min.css') }}">
@else
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}">
@endif

<!-- Plugins -->
<link rel="stylesheet" href="{{ asset('assets/plugins/metis-menu/css/metis-menu.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/sweet-alert/css/sweet-alert.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}">
<link rel='stylesheet' href='{{ asset('assets/plugins/nprogress/nprogres.css') }}'/>
<link rel="stylesheet" href="{{ asset('assets/plugins/tostar/toastr.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/time-picker/jquery.timepicker.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/vanila-datepicker/datepicker.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/plugins/lineawesome/css/line-awesome.min.css') }}">
{{-- Editor --}}
<link rel="stylesheet" href="{{ asset('assets/plugins/quilleditor/quill.snow.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">

{{-- PWA Meta Tags --}}
@if (@globalSetting('pwa_enabled', 'integration'))
    <meta name="theme-color"
          content="{{ globalSetting('pwa_theme_color', 'integration') ?? (globalSetting('web_primary_color', 'brand') ?? '#2978E5') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style"
          content="{{ globalSetting('pwa_status_bar_style', 'integration') ?? 'default' }}">
    <meta name="apple-mobile-web-app-title"
          content="{{ globalSetting('pwa_name', 'integration') ?? 'HRM System' }}">
    <meta name="msapplication-TileColor"
          content="{{ globalSetting('pwa_theme_color', 'integration') ?? (globalSetting('web_primary_color', 'brand') ?? '#2978E5') }}">
    {{--    <meta name="msapplication-config" content="/browserconfig.xml">--}}
    <link rel="manifest" href="/manifest.json">

    {{-- iOS-specific PWA meta tags --}}
    <meta name="apple-mobile-web-app-orientations" content="portrait">
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-touch-fullscreen" content="yes">

    {{-- iOS splash screen meta tags --}}
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon"
          href="{{ globalSetting('pwa_apple_touch_icon', 'integration') ?? '/pwa-icons/icon-152x152.png' }}">
    <link rel="apple-touch-icon" sizes="152x152"
          href="{{ globalSetting('pwa_icon_152x152', 'integration') ?? '/pwa-icons/icon-152x152.png' }}">
    <link rel="apple-touch-icon" sizes="180x180"
          href="{{ globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png' }}">

    {{-- Android-specific meta tags --}}
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="{{ globalSetting('pwa_short_name', 'integration') ?? 'HRM' }}">
    {{-- Microsoft-specific meta tags --}}
    <meta name="msapplication-TileImage"
          content="{{ globalSetting('pwa_icon_144x144', 'integration') ?? '/pwa-icons/icon-144x144.png' }}">
    <meta name="msapplication-square70x70logo"
          content="{{ globalSetting('pwa_icon_72x72', 'integration') ?? '/pwa-icons/icon-72x72.png' }}">
    <meta name="msapplication-square150x150logo"
          content="{{ globalSetting('pwa_icon_144x144', 'integration') ?? '/pwa-icons/icon-144x144.png' }}">
    <meta name="msapplication-wide310x150logo"
          content="{{ globalSetting('pwa_icon_384x384', 'integration') ?? '/pwa-icons/icon-384x384.png' }}">
    <meta name="msapplication-square310x310logo"
          content="{{ globalSetting('pwa_icon_512x512', 'integration') ?? '/pwa-icons/icon-512x512.png' }}">
@endif
@if (isRTL())
    <link rel="stylesheet" href="{{ asset('assets/css/admin-rtl.css') }}">
@endif

@include('layouts.inc.brand-css-variables')
