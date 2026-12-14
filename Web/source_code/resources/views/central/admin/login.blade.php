<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Operator sign in &middot; {{ config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="/assets/images/brand/favicon.png">
    <meta name="theme-color" content="#0E6E56">
    <style>
        /* Kafaat brand palette - see resources/views/central/landing.blade.php */
        :root{
            --bg:#0d1411; --panel:#14201b; --line:#22332c; --text:#e8f0ec;
            --muted:#93a89f; --accent:#1E9E75; --brand:#0E6E56; --bad:#d95757;
        }
        @media (prefers-color-scheme: light){
            :root{ --bg:#f5faf8; --panel:#fff; --line:#dfe9e5; --text:#0f1a16; --muted:#56675f;
                   --accent:#0E6E56; }
        }
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--text);min-height:100vh;
            display:flex;align-items:center;justify-content:center;padding:20px;
            font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
        .box{background:var(--panel);border:1px solid var(--line);border-radius:12px;
            padding:28px;width:100%;max-width:390px}
        h1{font-size:17px;margin:0 0 4px}
        .sub{color:var(--muted);font-size:13px;margin:0 0 22px}
        label{display:block;font-size:13px;font-weight:500;margin-bottom:6px}
        input[type=email],input[type=password]{background:var(--bg);color:var(--text);
            border:1px solid var(--line);border-radius:8px;padding:11px 12px;font:inherit;width:100%}
        input:focus{outline:0;border-color:var(--accent)}
        .fg{margin-bottom:15px}
        button{background:var(--accent);color:#fff;border:0;border-radius:8px;
            padding:12px 16px;font:inherit;font-weight:500;cursor:pointer;width:100%}
        button:hover{filter:brightness(1.08)}
        .err{background:color-mix(in srgb,var(--bad) 12%,transparent);border:1px solid var(--bad);
            color:var(--bad);border-radius:8px;padding:10px 12px;font-size:13px;margin-bottom:16px}
        .err ul{margin:0;padding-left:17px}
        .chk{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);margin-bottom:18px}
        .chk input{width:auto}
        .foot{color:var(--muted);font-size:12px;margin:18px 0 0;text-align:center}
    </style>
</head>
<body>
    <div class="box">
        <img src="/assets/images/brand/kafaat-icon.png" alt=""
             style="width:52px;height:52px;border-radius:13px;margin-bottom:16px">
        <h1>{{ config('app.name') }} operator</h1>
        <p class="sub">Platform administration. Not a company workspace.</p>

        @if ($errors->any())
            <div class="err">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('central.admin.login.attempt') }}">
            @csrf

            <div class="fg">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required autofocus
                       autocomplete="username" value="{{ old('email') }}">
            </div>

            <div class="fg">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required
                       autocomplete="current-password">
            </div>

            <label class="chk">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>

            <button type="submit">Sign in</button>
        </form>

        <p class="foot">Access to this panel is logged.</p>
    </div>
</body>
</html>
