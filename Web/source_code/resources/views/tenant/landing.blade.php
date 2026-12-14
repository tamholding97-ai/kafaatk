<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ isRTL() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $companyName }}</title>
    <meta name="description" content="{{ $tagline ?: _trans('common.Attendance, leave and payroll for').' '.$companyName }}">
    <link rel="shortcut icon" href="{{ @globalSetting('favicon', 'brand') }}" type="image/x-icon">

    {{-- Brand variables first so the inline styles below can consume them. --}}
    @include('layouts.inc.brand-css-variables')

    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;
            background:#fff;color:#16211d;
            font:16px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        a{color:var(--primary-color);text-decoration:none}

        header{display:flex;align-items:center;gap:16px;padding:16px 22px;
            border-bottom:1px solid #e6ece9}
        header .logo{height:34px;width:auto;display:block}
        header .name{font-weight:700;font-size:17px;letter-spacing:-.01em}
        header nav{margin-left:auto}

        .btn{display:inline-block;background:var(--ot-primary-btn,var(--primary-color));
            color:var(--ot-btn-text,#fff);border:0;border-radius:9px;
            padding:11px 22px;font:inherit;font-weight:600;cursor:pointer;text-align:center}
        .btn:hover{filter:brightness(1.08)}
        .btn.lg{padding:15px 34px;font-size:17px}
        .btn.ghost{background:transparent;color:var(--primary-color);
            border:1.5px solid var(--primary-color)}

        main{flex:1;display:flex;align-items:center;justify-content:center;padding:56px 22px}
        .hero{max-width:640px;text-align:center}
        .hero .mark{width:88px;height:88px;object-fit:contain;margin:0 auto 26px;display:block}
        .hero h1{font-size:clamp(28px,5vw,42px);line-height:1.15;margin:0 0 14px;letter-spacing:-.02em}
        .hero p{color:#54655e;font-size:clamp(16px,2.2vw,18px);margin:0 auto 32px;max-width:520px}
        .hero .cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}

        .cards{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
            margin-top:46px;text-align:{{ isRTL() ? 'right' : 'left' }}}
        .card{border:1px solid #e6ece9;border-radius:12px;padding:16px 18px}
        .card h3{margin:0 0 5px;font-size:15px}
        .card p{margin:0;color:#54655e;font-size:14px}

        .contact{margin-top:40px;color:#54655e;font-size:14px;line-height:2}
        .contact a{color:#54655e}
        .contact a:hover{color:var(--primary-color)}

        .stores{display:flex;gap:10px;justify-content:center;margin-top:22px;flex-wrap:wrap}

        footer{border-top:1px solid #e6ece9;padding:20px 22px;text-align:center;
            color:#7d8c86;font-size:13px}

        @media (prefers-color-scheme: dark){
            body{background:#0d1411;color:#e8f0ec}
            header,footer{border-color:#22332c}
            .card{border-color:#22332c}
            .hero p,.contact,.contact a,footer,.card p{color:#93a89f}
        }
    </style>
</head>
<body>

<header>
    @if ($logo)
        <img class="logo" src="{{ $logo }}" alt="{{ $companyName }}">
    @endif
    <span class="name">{{ $companyName }}</span>
    <nav>
        <a class="btn" href="{{ route('login.form') }}">{{ _trans('common.Sign in') }}</a>
    </nav>
</header>

<main>
    <div class="hero">
        @if ($logo)
            <img class="mark" src="{{ $logo }}" alt="">
        @endif

        <h1>{{ $companyName }}</h1>

        <p>
            {{ $tagline ?: _trans('common.Sign in to record your attendance, request leave and see your payslips.') }}
        </p>

        <div class="cta">
            <a class="btn lg" href="{{ route('login.form') }}">{{ _trans('common.Sign in') }}</a>
            @if ($androidUrl || $iosUrl)
                <a class="btn lg ghost" href="#apps">{{ _trans('common.Get the app') }}</a>
            @endif
        </div>

        <div class="cards">
            <div class="card">
                <h3>{{ _trans('common.Attendance') }}</h3>
                <p>{{ _trans('common.Check in and out from your phone or the web.') }}</p>
            </div>
            <div class="card">
                <h3>{{ _trans('common.Leave') }}</h3>
                <p>{{ _trans('common.Request leave and track your balance.') }}</p>
            </div>
            <div class="card">
                <h3>{{ _trans('common.Payslips') }}</h3>
                <p>{{ _trans('common.See your salary details each month.') }}</p>
            </div>
        </div>

        @if ($androidUrl || $iosUrl)
            <div class="stores" id="apps">
                @if ($androidUrl)
                    <a class="btn ghost" href="{{ $androidUrl }}" rel="noopener">{{ _trans('common.Android app') }}</a>
                @endif
                @if ($iosUrl)
                    <a class="btn ghost" href="{{ $iosUrl }}" rel="noopener">{{ _trans('common.iOS app') }}</a>
                @endif
            </div>
        @endif

        @if ($email || $phone || $address)
            <div class="contact">
                @if ($email)<div><a href="mailto:{{ $email }}">{{ $email }}</a></div>@endif
                @if ($phone)<div><a href="tel:{{ $phone }}">{{ $phone }}</a></div>@endif
                @if ($address)<div>{{ $address }}</div>@endif
            </div>
        @endif
    </div>
</main>

<footer>
    &copy; {{ date('Y') }} {{ $companyName }}
</footer>

</body>
</html>
