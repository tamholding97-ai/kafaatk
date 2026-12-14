{{--
    Shared chrome for every error page, on BOTH the central app and the tenant
    workspaces.

    Two things it must survive, because an error page that itself errors gives
    the visitor a blank white screen:

    1. NO TENANT CONTEXT. The most important error this renders is
       "workspace not found", which by definition happens when tenancy could
       not be initialised. globalSetting() would then query a database that is
       not there, so every brand lookup is guarded and falls back to the Kafaat
       platform brand.

    2. NO DATABASE AT ALL. A 500 caused by the database being down must still
       render. Nothing here is required; the page degrades to plain text on the
       platform palette.
--}}
@php
    /**
     * Brand value or null - never throws.
     *
     * Tenancy may not be initialised (workspace-not-found), or the tenant
     * database may be unreachable (that being the reason for the error page in
     * the first place).
     */
    $brand = function (string $key) {
        try {
            if (! function_exists('tenancy') || ! tenancy()->initialized) {
                return null;
            }

            $value = globalSetting($key, 'brand');

            return is_string($value) && $value !== '' ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    };

    $primary  = $brand('web_primary_color') ?? '#0E6E56';
    $logo     = $brand('logo') ?? '/assets/images/brand/kafaat-logo.png';
    $favicon  = $brand('favicon') ?? '/assets/images/brand/favicon.png';
    $siteName = $brand('company_name') ?? config('app.name');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') &middot; {{ $siteName }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="shortcut icon" href="{{ $favicon }}" type="image/x-icon">
    <style>
        :root{ --primary:{{ $primary }}; --text:#16211d; --muted:#54655e;
               --bg:#fff; --line:#e6ece9; }
        @media (prefers-color-scheme: dark){
            :root{ --text:#e8f0ec; --muted:#93a89f; --bg:#0d1411; --line:#22332c; }
        }
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;
            align-items:center;justify-content:center;padding:32px 22px;
            background:var(--bg);color:var(--text);text-align:center;
            font:16px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        .logo{height:38px;width:auto;margin-bottom:36px}
        .code{font-size:clamp(64px,16vw,116px);font-weight:800;line-height:1;
            letter-spacing:-.04em;color:var(--primary);margin:0}
        h1{font-size:clamp(20px,3.6vw,27px);margin:14px 0 10px;letter-spacing:-.015em}
        p{color:var(--muted);max-width:460px;margin:0 auto 30px}
        .cta{display:flex;gap:11px;justify-content:center;flex-wrap:wrap}
        .btn{display:inline-block;background:var(--primary);color:#fff;border:0;
            border-radius:9px;padding:12px 24px;font:inherit;font-weight:600;
            text-decoration:none;cursor:pointer}
        .btn:hover{filter:brightness(1.08)}
        .btn.ghost{background:transparent;color:var(--primary);
            border:1.5px solid var(--primary)}
        code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:14px;
            background:color-mix(in srgb,var(--primary) 10%,transparent);
            padding:3px 9px;border-radius:6px;color:var(--primary)}
        .foot{margin-top:40px;color:var(--muted);font-size:13px}
    </style>
</head>
<body>
    <img class="logo" src="{{ $logo }}" alt="{{ $siteName }}"
         onerror="this.style.display='none'">

    <p class="code">@yield('code')</p>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>

    <div class="cta">@yield('actions')</div>

    <div class="foot">{{ $siteName }}</div>
</body>
</html>
