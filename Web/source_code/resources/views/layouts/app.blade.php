<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRTL() ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ @globalSetting('company_name', 'brand') }} - @yield('title')</title>
    <link rel="icon" type="image/png" href="{{ @globalSetting('favicon', 'brand') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="keywords" content="{{ @globalSetting('meta_keywords', 'brand') }}">
    <meta name="description" content="{{ @globalSetting('meta_description', 'brand') }}">
    <meta name="timezone" content="{{ auth()->user()?->time_zone }}">

    @if (isSecureConn())
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    @endif

    @include('layouts.inc.stylesheet')
    @stack('css')
</head>

<body class="{{ isModuleActive('Bulletin') && count($bulletins ?? []) ? 'marquee-bar-show' : 'marquee-bar-hide' }}">
    @if (isModuleActive('Bulletin'))
        @include('bulletin::inc.bulletin-marquee')
    @endif
    
    <div id="layout-wrapper">
        @include('layouts.navbar.navbar_menus')

        @include('layouts.sidebar.sidebar_menus')

        <main class="main-content" id="__index_ltn">
            <div class="page-content">
                @yield('content')
            </div>
        </main>
    </div>

    @include('layouts.inc.scripts')

    @if (isModuleActive('Bulletin'))
        @include('bulletin::inc.bulletin-marquee-script')
    @endif

    <script>
        window.defaultLatitude = {{ globalSetting('default_latitude', 'base') ?? 23.7947653 }};
        window.defaultLongitude = {{ globalSetting('default_longitude', 'base') ?? 90.4013282 }};
        window.defaultMapZoom = {{ globalSetting('default_map_zoom', 'base') ?? 12 }};
    </script>

    @stack('script')
</body>

</html>
