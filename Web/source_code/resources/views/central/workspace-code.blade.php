{{--
    Where a company QR code lands when scanned with the phone's own camera.

    CUSTOMER-facing, so it deliberately does not extend central.layout - that is
    the operator console, complete with a Tenants nav and a Sign out button.
    Styling matches central/checkout.blade.php, the other public page here.

    This page renders IDENTICALLY for a workspace that does not exist. Do not add
    an "unknown workspace" branch: the URL travels in photos and chat threads,
    and confirming which company names are customers here leaks the customer list
    to anyone willing to guess.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ _trans('common.Connect the app') }} &middot; {{ config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="/assets/images/brand/favicon.png">
    <meta name="theme-color" content="#0E6E56">
    <style>
        :root{
            --bg:#0d1411; --panel:#14201b; --line:#22332c; --text:#e8f0ec; --muted:#93a89f;
            --accent:#1E9E75; --brand:#0E6E56;
        }
        @media (prefers-color-scheme: light){
            :root{ --bg:#f5faf8; --panel:#fff; --line:#dfe9e5; --text:#0f1a16; --muted:#56675f;
                   --accent:#0E6E56; }
        }
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:var(--bg);color:var(--text);
            font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        .wrap{max-width:520px;margin:0 auto;padding:44px 20px 70px}
        .card{background:var(--panel);border:1px solid var(--line);border-radius:13px;
            padding:26px;text-align:center}
        h1{font-size:19px;margin:0 0 6px}
        .muted{color:var(--muted);font-size:14px}
        .code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:27px;
            font-weight:700;letter-spacing:.04em;margin:20px 0 4px;word-break:break-all}
        ol{text-align:start;margin:24px 0 0;padding-inline-start:20px;color:var(--muted);
            font-size:14px;line-height:1.85}
        ol strong{color:var(--text)}
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>{{ $workspaceName ?? _trans('common.Workspace') }}</h1>
        <p class="muted">{{ _trans('common.To connect the app, scan this code from inside it.') }}</p>

        <div class="code">{{ $label }}</div>
        <div class="muted">{{ _trans('common.Workspace code') }}</div>

        <ol>
            <li>{{ _trans('common.Open the app on your phone.') }}</li>
            <li>{{ _trans('common.On the first screen, choose to scan the company code.') }}</li>
            <li>
                {{ _trans('common.Scan the printed code, or type') }}
                <strong>{{ $label }}</strong>
                {{ _trans('common.by hand.') }}
            </li>
            <li>{{ _trans('common.Then sign in with your own email and password.') }}</li>
        </ol>
    </div>
</div>
</body>
</html>
