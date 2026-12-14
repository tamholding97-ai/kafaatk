{{--
    Operator console shell: sidebar + topbar + design system.

    Every admin page extends this and fills @section('title') and
    @section('content'). Optional: @section('subtitle'), @section('actions')
    (buttons in the page header), and @section('breadcrumb').

    The class vocabulary (card, stat, grid, tag, note, row, muted, wrap) is kept
    from the previous flat layout deliberately, so existing views keep rendering
    while gaining the new chrome.
--}}
<!DOCTYPE html>
<html lang="en" data-theme="">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{--
        Title and subtitle are ESCAPED here, not yielded raw.

        @yield emits its section verbatim, and these sections are routinely fed
        customer-controlled strings - a workspace's company name, typed into the
        public signup form by anyone. A name containing markup would therefore
        execute in the OPERATOR's session, which is the highest-privilege
        session on the platform. Escaping once here covers every page instead of
        relying on each view to remember e().

        @yield is still used for `breadcrumb`, `actions` and `content`, which are
        authored markup rather than data.
    --}}
    <title>{{ $__env->yieldContent('title', 'Operator') }} &middot; {{ config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="/assets/images/brand/favicon.png">
    <meta name="theme-color" content="#0E6E56">
    <style>
        /* ---------- Kafaat palette ---------- */
        :root{
            --brand:#0E6E56; --brand-2:#1E9E75; --mint:#5DC9A4; --pale:#E0F4ED;

            --bg:#f4f7f6; --panel:#ffffff; --panel-2:#f9fbfa; --line:#e2eae7;
            --text:#111a17; --muted:#5d6f68; --faint:#8a9a94;
            --accent:#0E6E56; --accent-soft:#e8f4f0;
            --ok:#1f8b5c; --ok-soft:#e6f5ee;
            --warn:#b57500; --warn-soft:#fdf3e2;
            --bad:#c1443f; --bad-soft:#fbeceb;
            --info:#2563c9; --info-soft:#e9f0fc;

            --sidebar:#0E6E56; --sidebar-2:#0a5a46; --sidebar-text:#d8ece4;
            --shadow:0 1px 2px rgba(16,32,26,.05), 0 8px 24px -12px rgba(16,32,26,.14);
            --radius:12px;
        }
        html[data-theme="dark"]{
            --bg:#0b120f; --panel:#131d19; --panel-2:#18241f; --line:#25332d;
            --text:#e9f1ee; --muted:#93a89f; --faint:#6f8279;
            --accent:#3fb98c; --accent-soft:#14241d;
            --ok:#43c48c; --ok-soft:#12251c;
            --warn:#d99a2b; --warn-soft:#251d10;
            --bad:#e06a63; --bad-soft:#281615;
            --info:#6ea3f5; --info-soft:#111c2c;
            --sidebar:#0a1713; --sidebar-2:#08120f; --sidebar-text:#a9c6bb;
            --shadow:0 1px 2px rgba(0,0,0,.4), 0 10px 28px -14px rgba(0,0,0,.7);
        }
        @media (prefers-color-scheme: dark){
            html:not([data-theme="light"]){
                --bg:#0b120f; --panel:#131d19; --panel-2:#18241f; --line:#25332d;
                --text:#e9f1ee; --muted:#93a89f; --faint:#6f8279;
                --accent:#3fb98c; --accent-soft:#14241d;
                --ok:#43c48c; --ok-soft:#12251c;
                --warn:#d99a2b; --warn-soft:#251d10;
                --bad:#e06a63; --bad-soft:#281615;
                --info:#6ea3f5; --info-soft:#111c2c;
                --sidebar:#0a1713; --sidebar-2:#08120f; --sidebar-text:#a9c6bb;
                --shadow:0 1px 2px rgba(0,0,0,.4), 0 10px 28px -14px rgba(0,0,0,.7);
            }
        }

        *{box-sizing:border-box}
        html,body{height:100%}
        body{margin:0;background:var(--bg);color:var(--text);
            font:14px/1.55 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        a{color:var(--accent);text-decoration:none}
        a:hover{text-decoration:underline}

        /* ---------- shell ---------- */
        .shell{display:flex;min-height:100vh}

        aside{width:246px;flex:0 0 246px;background:var(--sidebar);color:var(--sidebar-text);
            display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
        aside .brand{padding:18px 18px 14px;display:flex;align-items:center;gap:10px}
        aside .brand img{height:26px;width:auto}
        aside .env{font-size:10px;text-transform:uppercase;letter-spacing:.08em;
            padding:2px 7px;border-radius:20px;background:rgba(255,255,255,.14);color:#fff}
        aside nav{padding:6px 10px 18px;flex:1}
        aside .grp{font-size:10.5px;text-transform:uppercase;letter-spacing:.09em;
            color:rgba(255,255,255,.42);padding:15px 10px 6px;font-weight:600}
        aside a.nav{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:9px;
            color:var(--sidebar-text);font-size:13.5px;margin-bottom:1px;text-decoration:none}
        aside a.nav:hover{background:rgba(255,255,255,.08);color:#fff;text-decoration:none}
        aside a.nav.on{background:rgba(255,255,255,.16);color:#fff;font-weight:600}
        aside a.nav .ic{width:17px;text-align:center;opacity:.9;font-size:14px}
        aside a.nav .count{margin-left:auto;background:rgba(255,255,255,.16);color:#fff;
            border-radius:20px;padding:0 7px;font-size:11px;font-weight:600}
        aside a.nav .count.bad{background:var(--bad);color:#fff}
        aside .foot{padding:12px 16px;border-top:1px solid rgba(255,255,255,.1);font-size:12px;
            color:rgba(255,255,255,.5)}

        main{flex:1;min-width:0;display:flex;flex-direction:column}
        header.top{position:sticky;top:0;z-index:30;background:var(--panel);
            border-bottom:1px solid var(--line);padding:11px 22px;display:flex;
            align-items:center;gap:14px}
        header.top .burger{display:none;background:transparent;border:1px solid var(--line);
            color:var(--text);border-radius:8px;padding:6px 10px;cursor:pointer}
        header.top .crumb{color:var(--muted);font-size:12.5px}
        header.top .crumb a{color:var(--muted)}
        header.top .spacer{flex:1}
        .iconbtn{background:transparent;border:1px solid var(--line);color:var(--text);
            border-radius:9px;padding:6px 10px;cursor:pointer;font:inherit;font-size:13px}
        .iconbtn:hover{background:var(--panel-2)}
        .who{display:flex;align-items:center;gap:9px;font-size:13px}
        .who .av{width:29px;height:29px;border-radius:50%;background:var(--brand);color:#fff;
            display:grid;place-items:center;font-weight:700;font-size:12px}
        .who .nm{font-weight:600;line-height:1.2}
        .who .rl{color:var(--muted);font-size:11.5px;line-height:1.2}

        .page{padding:22px;max-width:1240px;width:100%;margin:0 auto;flex:1}
        .pagehead{display:flex;align-items:flex-start;gap:14px;margin-bottom:18px;flex-wrap:wrap}
        .pagehead h1{font-size:21px;margin:0 0 3px;letter-spacing:-.02em}
        .pagehead .sub{color:var(--muted);font-size:13.5px}
        .pagehead .acts{margin-left:auto;display:flex;gap:9px;flex-wrap:wrap}

        /* ---------- components ---------- */
        .card{background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);
            padding:18px;margin-bottom:16px;box-shadow:var(--shadow)}
        .card h2{margin:0 0 14px;font-size:14.5px;font-weight:600;display:flex;
            align-items:center;gap:9px}
        .card h2 .rt{margin-left:auto;font-weight:400}
        .card.flush{padding:0}
        .card.flush h2{padding:16px 18px 0}

        .grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
        .stat{background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);
            padding:15px 16px;box-shadow:var(--shadow)}
        .stat .l{color:var(--muted);font-size:11.5px;text-transform:uppercase;
            letter-spacing:.05em;font-weight:600;margin-bottom:6px}
        .stat .n{font-size:26px;font-weight:700;letter-spacing:-.025em;line-height:1.1}
        .stat .d{color:var(--faint);font-size:12px;margin-top:3px}
        .stat.accent{border-left:3px solid var(--accent)}

        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:10px 14px;border-bottom:1px solid var(--line);
            vertical-align:middle}
        th{color:var(--muted);font-weight:600;font-size:11px;text-transform:uppercase;
            letter-spacing:.05em;background:var(--panel-2);white-space:nowrap}
        tbody tr:hover{background:var(--panel-2)}
        tbody tr:last-child td{border-bottom:0}
        .wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
        td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
        td.actions{text-align:right;white-space:nowrap}

        .tag{display:inline-block;padding:2px 9px;border-radius:20px;font-size:11.5px;
            font-weight:600;border:1px solid var(--line);color:var(--muted);
            background:var(--panel-2);white-space:nowrap}
        .tag.ok{color:var(--ok);border-color:transparent;background:var(--ok-soft)}
        .tag.warn{color:var(--warn);border-color:transparent;background:var(--warn-soft)}
        .tag.bad{color:var(--bad);border-color:transparent;background:var(--bad-soft)}
        .tag.info{color:var(--info);border-color:transparent;background:var(--info-soft)}
        .tag.accent{color:var(--accent);border-color:transparent;background:var(--accent-soft)}

        input,select,textarea{background:var(--panel);color:var(--text);
            border:1px solid var(--line);border-radius:9px;padding:9px 11px;font:inherit;
            width:100%;font-size:13.5px}
        input:focus,select:focus,textarea:focus{outline:0;border-color:var(--accent);
            box-shadow:0 0 0 3px var(--accent-soft)}
        input[type=checkbox]{width:auto}
        label{display:block;font-size:12.5px;font-weight:600;margin-bottom:5px}
        label .hint{font-weight:400;color:var(--muted)}
        .fg{margin-bottom:14px}
        .fgrid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(210px,1fr))}
        .err{color:var(--bad);font-size:12px;margin-top:4px}

        button,.btn{background:var(--accent);color:#fff;border:0;border-radius:9px;
            padding:9px 15px;font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;
            display:inline-block;text-align:center;text-decoration:none;white-space:nowrap}
        button:hover,.btn:hover{filter:brightness(1.07);text-decoration:none}
        button:disabled{opacity:.5;cursor:not-allowed}
        .btn.ghost,button.ghost{background:transparent;border:1px solid var(--line);
            color:var(--text)}
        .btn.ghost:hover,button.ghost:hover{background:var(--panel-2)}
        .btn.danger,button.danger{background:var(--bad)}
        .btn.sm,button.sm{padding:5px 11px;font-size:12.5px}

        .row{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
        .row>*{flex:1;min-width:130px}
        .row>.tight{flex:0 0 auto;min-width:0}

        .muted{color:var(--muted)}
        .faint{color:var(--faint)}
        .note{border-left:3px solid var(--accent);padding:11px 14px;background:var(--accent-soft);
            border-radius:0 9px 9px 0;margin-bottom:16px;font-size:13.5px}
        .note.ok{border-color:var(--ok);background:var(--ok-soft)}
        .note.bad{border-color:var(--bad);background:var(--bad-soft)}
        .note.warn{border-color:var(--warn);background:var(--warn-soft)}

        .empty{text-align:center;padding:38px 20px;color:var(--muted)}
        .empty .big{font-size:30px;margin-bottom:8px;opacity:.5}

        code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;
            background:var(--panel-2);padding:2px 6px;border-radius:5px;border:1px solid var(--line)}
        pre{background:var(--panel-2);border:1px solid var(--line);border-radius:9px;
            padding:12px;overflow:auto;font-size:12px;margin:0}

        .pager{display:flex;align-items:center;gap:8px;padding:13px 16px;flex-wrap:wrap;
            border-top:1px solid var(--line);color:var(--muted);font-size:13px}
        /* The paginator view renders nothing at all on a single page of results,
           which would otherwise leave an empty bordered strip under every short
           table. :empty will not match (Blade leaves whitespace), so this keys
           off having no element children. */
        .pager:not(:has(*)){display:none}
        .pager .sp{flex:1}
        .pager a,.pager span[aria-current]{padding:5px 10px;border-radius:8px;
            border:1px solid var(--line);font-size:12.5px}
        .pager span[aria-current]{background:var(--accent);color:#fff;border-color:transparent}

        .kv{display:grid;grid-template-columns:150px 1fr;gap:9px 14px;font-size:13.5px}
        .kv dt{color:var(--muted);font-weight:600}
        .kv dd{margin:0;min-width:0;word-break:break-word}

        .bar{height:7px;background:var(--panel-2);border-radius:20px;overflow:hidden;
            border:1px solid var(--line)}
        .bar i{display:block;height:100%;background:var(--accent)}

        .scrim{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:39}

        @media (max-width: 900px){
            aside{position:fixed;left:0;top:0;z-index:40;transform:translateX(-100%);
                transition:transform .18s ease}
            body.nav-open aside{transform:none}
            body.nav-open .scrim{display:block}
            header.top .burger{display:block}
            .page{padding:16px}
            .kv{grid-template-columns:1fr}
        }
    </style>
</head>
<body>
@php
    $me = auth()->guard('super_admin')->user();
    /* Sidebar counters. Guarded: a broken counter must not take the console down. */
    try {
        $navFailedJobs = \Illuminate\Support\Facades\DB::connection('central')->table('failed_jobs')->count();
        $navTenants = \App\Models\Central\Tenant::count();
    } catch (\Throwable) {
        $navFailedJobs = 0; $navTenants = 0;
    }
    $nav = fn (string $pattern) => request()->routeIs($pattern) ? 'on' : '';
@endphp

<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>

<div class="shell">
    <aside>
        <div class="brand">
            <a href="{{ route('central.admin.ui.dashboard') }}">
                <img src="/assets/images/brand/kafaat-logo-white.png" alt="{{ config('app.name') }}">
            </a>
            <span class="env">{{ app()->environment() === 'production' ? 'live' : app()->environment() }}</span>
        </div>

        <nav>
            <a class="nav {{ $nav('central.admin.ui.dashboard') }}" href="{{ route('central.admin.ui.dashboard') }}">
                <span class="ic">◧</span> Overview
            </a>

            <div class="grp">Customers</div>
            <a class="nav {{ $nav('central.admin.ui.tenant*') }}" href="{{ route('central.admin.ui.tenants') }}">
                <span class="ic">▤</span> Workspaces <span class="count">{{ $navTenants }}</span>
            </a>

            <div class="grp">Billing</div>
            <a class="nav {{ $nav('central.admin.plans*') }}" href="{{ route('central.admin.plans.index') }}">
                <span class="ic">◈</span> Plans
            </a>
            <a class="nav {{ $nav('central.admin.subscriptions*') }}" href="{{ route('central.admin.subscriptions.index') }}">
                <span class="ic">↻</span> Subscriptions
            </a>
            <a class="nav {{ $nav('central.admin.invoices*') }}" href="{{ route('central.admin.invoices.index') }}">
                <span class="ic">▦</span> Invoices
            </a>
            <a class="nav {{ $nav('central.admin.payments*') }}" href="{{ route('central.admin.payments.index') }}">
                <span class="ic">✓</span> Payments
            </a>
            <a class="nav {{ $nav('central.admin.payment-settings*') }}" href="{{ route('central.admin.payment-settings.edit') }}">
                <span class="ic">⚿</span> Payment settings
            </a>

            <div class="grp">Platform</div>
            <a class="nav {{ $nav('central.admin.mail-settings*') }}" href="{{ route('central.admin.mail-settings.edit') }}">
                <span class="ic">✉</span> Mail settings
            </a>
            <a class="nav {{ $nav('central.admin.push-settings*') }}" href="{{ route('central.admin.push-settings.edit') }}">
                <span class="ic">◈</span> Push notifications
            </a>
            <a class="nav {{ $nav('central.admin.operators*') }}" href="{{ route('central.admin.operators.index') }}">
                <span class="ic">⚇</span> Operators
            </a>
            <a class="nav {{ $nav('central.admin.audit*') }}" href="{{ route('central.admin.audit.index') }}">
                <span class="ic">☰</span> Audit log
            </a>
            <a class="nav {{ $nav('central.admin.webhooks*') }}" href="{{ route('central.admin.webhooks.index') }}">
                <span class="ic">⇄</span> Webhooks
            </a>
            <a class="nav {{ $nav('central.admin.ui.jobs') }}" href="{{ route('central.admin.ui.jobs') }}">
                <span class="ic">⚠</span> Failed jobs
                @if ($navFailedJobs > 0)<span class="count bad">{{ $navFailedJobs }}</span>@endif
            </a>
            <a class="nav {{ $nav('central.admin.ui.database*') }}" href="{{ route('central.admin.ui.database') }}">
                <span class="ic">▥</span> Database
            </a>
        </nav>

        <div class="foot">{{ config('app.name') }} operator console</div>
    </aside>

    <main>
        <header class="top">
            <button class="burger" onclick="document.body.classList.toggle('nav-open')" aria-label="Menu">☰</button>
            <div class="crumb">@yield('breadcrumb', 'Operator')</div>
            <div class="spacer"></div>

            <button class="iconbtn" id="theme-toggle" title="Switch theme" aria-label="Switch theme">◐</button>

            <div class="who">
                <div class="av">{{ strtoupper(mb_substr($me->name ?? 'O', 0, 1)) }}</div>
                <div>
                    <div class="nm">{{ $me->name ?? 'Operator' }}</div>
                    <div class="rl">{{ $me->role ?? '' }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('central.admin.logout') }}">
                @csrf
                <button type="submit" class="ghost sm">Sign out</button>
            </form>
        </header>

        <div class="page">
            <div class="pagehead">
                <div>
                    <h1>{{ $__env->yieldContent('title', 'Operator') }}</h1>
                    @hasSection('subtitle')<div class="sub">{{ $__env->yieldContent('subtitle') }}</div>@endif
                </div>
                @hasSection('actions')<div class="acts">@yield('actions')</div>@endif
            </div>

            @if (session('status'))
                <div class="note ok">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="note bad">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="note bad">
                    <strong>Please fix the following:</strong>
                    <ul style="margin:6px 0 0;padding-left:18px">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script>
// Theme: explicit choice wins, otherwise follow the OS. Stored so the console
// does not flip back on every navigation.
(function () {
    var KEY = 'kafaat-operator-theme';
    var root = document.documentElement;
    var saved = localStorage.getItem(KEY);
    if (saved) root.setAttribute('data-theme', saved);

    document.getElementById('theme-toggle').addEventListener('click', function () {
        var current = root.getAttribute('data-theme');
        if (!current) {
            current = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        var next = current === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        localStorage.setItem(KEY, next);
    });
})();

// Any control marked data-confirm asks before submitting. Used for the
// irreversible-looking actions (archive, delete, suspend).
document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
}, true);
</script>
</body>
</html>
