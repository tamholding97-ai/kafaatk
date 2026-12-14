<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} &middot; HR &amp; attendance for growing teams</title>
    <meta name="description" content="Attendance, leave, payroll and employee records for your whole company - on its own private workspace.">
    <link rel="icon" type="image/png" href="/assets/images/brand/favicon.png">
    <link rel="apple-touch-icon" href="/assets/images/brand/kafaat-icon-180.png">
    <meta name="theme-color" content="#0E6E56">
    <style>
        /*
         * Kafaat brand palette, sampled from the supplied artwork in /logo:
         *   #0E6E56  primary deep green (the plate and the Arabic wordmark)
         *   #1E9E75  accent mid green   (the "kafaat" latin mark)
         *   #5DC9A4  mint               (the tall signal bar)
         *   #E0F4ED  pale mint          (the short signal bar)
         */
        :root{
            --bg:#0d1411; --panel:#14201b; --line:#22332c; --text:#e8f0ec; --muted:#93a89f;
            --accent:#1E9E75; --accent-2:#5DC9A4; --brand:#0E6E56;
            --ok:#2ea86b; --bad:#d95757; --warn:#d99a2b;
        }
        @media (prefers-color-scheme: light){
            :root{ --bg:#f5faf8; --panel:#fff; --line:#dfe9e5; --text:#0f1a16; --muted:#56675f;
                   --accent:#0E6E56; --accent-2:#1E9E75; }
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;background:var(--bg);color:var(--text);
            font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        a{color:var(--accent);text-decoration:none}
        .wrap{max-width:1080px;margin:0 auto;padding:0 20px}

        header{position:sticky;top:0;z-index:50;background:color-mix(in srgb,var(--bg) 88%,transparent);
            backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
        header .wrap{display:flex;align-items:center;gap:14px;height:62px}
        /* The wordmark ships in two colourways: a green one for light surfaces
           and a white one for the brand-green plate. Swap on colour scheme so
           the mark always has contrast. */
        .brand img{height:30px;width:auto;display:block}
        .brand .on-dark{display:block}
        .brand .on-light{display:none}
        @media (prefers-color-scheme: light){
            .brand .on-dark{display:none}
            .brand .on-light{display:block}
        }
        header nav{margin-left:auto;display:flex;align-items:center;gap:20px}
        header nav a{color:var(--muted);font-size:14px}
        header nav a:hover{color:var(--text)}
        .btn{display:inline-block;background:var(--accent);color:#fff;border:0;border-radius:8px;
            padding:10px 18px;font:inherit;font-weight:500;cursor:pointer;text-align:center}
        .btn:hover{filter:brightness(1.08)}
        .btn.ghost{background:transparent;border:1px solid var(--line);color:var(--text)}
        .btn:disabled{opacity:.55;cursor:not-allowed}
        .btn.lg{padding:13px 26px;font-size:16px;width:100%}

        .hero{padding:76px 0 60px;text-align:center}
        .hero h1{font-size:clamp(30px,5.2vw,50px);line-height:1.12;margin:0 0 18px;letter-spacing:-.025em}
        .hero h1 span{background:linear-gradient(90deg,var(--accent),var(--accent-2));
            -webkit-background-clip:text;background-clip:text;color:transparent}
        .hero p{font-size:clamp(16px,2.2vw,19px);color:var(--muted);max-width:620px;margin:0 auto 30px}
        .hero .cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}

        .feats{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
            padding:20px 0 70px}
        .feat{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:20px}
        .feat h3{margin:0 0 7px;font-size:15px}
        .feat p{margin:0;color:var(--muted);font-size:14px}
        .feat .ico{font-size:21px;margin-bottom:10px;display:block}

        section h2{font-size:clamp(23px,3.4vw,31px);letter-spacing:-.02em;margin:0 0 10px;text-align:center}
        section .sub{text-align:center;color:var(--muted);margin:0 auto 34px;max-width:560px}

        .plans{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
            padding-bottom:70px}
        .plan{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:22px;
            display:flex;flex-direction:column}
        .plan.hot{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent)}
        .plan .nm{font-weight:600;font-size:16px}
        .plan .pr{font-size:31px;font-weight:700;margin:12px 0 2px;letter-spacing:-.02em}
        .plan .pr small{font-size:13px;font-weight:400;color:var(--muted)}
        .plan ul{list-style:none;padding:0;margin:16px 0 0;font-size:14px;color:var(--muted)}
        .plan li{padding:5px 0 5px 22px;position:relative}
        .plan li::before{content:"✓";position:absolute;left:0;color:var(--ok);font-weight:700}
        .badge{display:inline-block;font-size:11px;text-transform:uppercase;letter-spacing:.05em;
            color:var(--accent);border:1px solid var(--accent);border-radius:20px;padding:1px 9px;margin-left:8px}

        /* --- signup wizard: details -> plan -> payment --- */
        .steps{display:flex;align-items:center;justify-content:center;gap:8px;
            margin:0 auto 26px;flex-wrap:wrap}
        .steps .s{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:13px}
        .steps .n{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;
            border:1.5px solid var(--line);font-size:12px;font-weight:600}
        .steps .s.on{color:var(--text)}
        .steps .s.on .n{background:var(--accent);border-color:var(--accent);color:#fff}
        .steps .s.done .n{background:var(--ok);border-color:var(--ok);color:#fff}
        .steps .bar{width:26px;height:1.5px;background:var(--line)}

        .planpick{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(190px,1fr))}
        .planpick label{display:block;cursor:pointer;position:relative}
        .planpick input{position:absolute;opacity:0;pointer-events:none}
        .planpick .box{border:1.5px solid var(--line);border-radius:12px;padding:16px;height:100%;
            transition:border-color .12s,box-shadow .12s}
        .planpick input:checked + .box{border-color:var(--accent);
            box-shadow:0 0 0 1px var(--accent)}
        .planpick input:focus-visible + .box{outline:2px solid var(--accent);outline-offset:2px}
        .planpick .pn{font-weight:600}
        .planpick .pp{font-size:23px;font-weight:700;margin:6px 0 2px;letter-spacing:-.02em}
        .planpick .pp small{font-size:12px;font-weight:400;color:var(--muted)}
        .planpick ul{list-style:none;padding:0;margin:10px 0 0;font-size:13px;color:var(--muted)}
        .planpick li{padding:2px 0 2px 18px;position:relative}
        .planpick li::before{content:"✓";position:absolute;left:0;color:var(--ok)}

        .signup{padding:12px 0 80px}
        .card{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:26px;
            max-width:620px;margin:0 auto}
        .fg{margin-bottom:15px}
        .fg label{display:block;font-size:13px;font-weight:500;margin-bottom:6px}
        .fg .hint{color:var(--muted);font-weight:400}
        input,select{background:var(--bg);color:var(--text);border:1px solid var(--line);
            border-radius:8px;padding:11px 12px;font:inherit;width:100%}
        input:focus,select:focus{outline:0;border-color:var(--accent)}
        .two{display:grid;gap:15px;grid-template-columns:1fr 1fr}
        @media(max-width:560px){.two{grid-template-columns:1fr}}
        .sub-in{display:flex;align-items:stretch}
        .sub-in input{border-radius:8px 0 0 8px;border-right:0}
        .sub-in .suffix{display:flex;align-items:center;padding:0 12px;background:var(--bg);
            border:1px solid var(--line);border-left:0;border-radius:0 8px 8px 0;
            color:var(--muted);font-size:14px;white-space:nowrap}
        .msg{font-size:13px;margin-top:6px;min-height:18px}
        .msg.ok{color:var(--ok)} .msg.bad{color:var(--bad)} .msg.muted{color:var(--muted)}
        .err{background:color-mix(in srgb,var(--bad) 12%,transparent);border:1px solid var(--bad);
            color:var(--bad);border-radius:8px;padding:11px 13px;font-size:14px;margin-bottom:16px}
        .err ul{margin:6px 0 0;padding-left:18px}
        .done{text-align:center;padding:14px 0}
        .done .tick{width:54px;height:54px;border-radius:50%;background:var(--ok);color:#fff;
            display:flex;align-items:center;justify-content:center;font-size:27px;margin:0 auto 16px}
        .done code{background:var(--bg);border:1px solid var(--line);border-radius:6px;
            padding:3px 8px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px}

        footer{border-top:1px solid var(--line);padding:26px 0;color:var(--muted);font-size:13px}
        footer .wrap{display:flex;gap:14px;flex-wrap:wrap;align-items:center}
        footer nav{margin-left:auto;display:flex;gap:18px}
        .hidden{display:none !important}
    </style>
</head>
<body>

<header>
    <div class="wrap">
        <a class="brand" href="/" aria-label="{{ config('app.name') }}">
            <img class="on-dark"  src="/assets/images/brand/kafaat-logo-white.png" alt="{{ config('app.name') }}">
            <img class="on-light" src="/assets/images/brand/kafaat-logo.png"       alt="{{ config('app.name') }}">
        </a>
        <nav>
            <a href="#features">Features</a>
            <a href="#plans">Pricing</a>
            <a href="#signin">Sign in</a>
            <a href="#signup" class="btn">Get started</a>
        </nav>
    </div>
</header>

<div class="wrap">

    <div class="hero">
        <img src="/assets/images/brand/kafaat-icon.png" alt=""
             style="width:74px;height:74px;border-radius:18px;margin:0 auto 24px;display:block">
        <h1>HR and attendance,<br><span>one workspace per company.</span></h1>
        <p>
            Track attendance, manage leave, run payroll and keep employee records
            &mdash; on a private workspace at your own address, with your data in
            its own database.
        </p>
        <div class="cta">
            <a href="#signup" class="btn">Create your workspace</a>
            <a href="#signin" class="btn ghost">I already have one</a>
        </div>
    </div>

    <div class="feats" id="features">
        <div class="feat">
            <span class="ico">🕒</span>
            <h3>Attendance that holds up</h3>
            <p>Check-in and check-out with GPS, selfie verification and shift rules. Works offline and syncs when the phone reconnects.</p>
        </div>
        <div class="feat">
            <span class="ico">🌴</span>
            <h3>Leave &amp; holidays</h3>
            <p>Leave types, balances, approval chains and a shared holiday calendar per branch.</p>
        </div>
        <div class="feat">
            <span class="ico">💷</span>
            <h3>Payroll</h3>
            <p>Salary structures, allowances, deductions and payslips generated from real attendance.</p>
        </div>
        <div class="feat">
            <span class="ico">👥</span>
            <h3>Employee records</h3>
            <p>Documents, contracts, performance and rewards, with role-based permissions over who sees what.</p>
        </div>
        <div class="feat">
            <span class="ico">📱</span>
            <h3>Mobile app</h3>
            <p>Your team clocks in from Android and iOS. They scan your company code once and are connected.</p>
        </div>
        <div class="feat">
            <span class="ico">🔒</span>
            <h3>Isolated by design</h3>
            <p>Every company gets a separate database. Your records are never in the same tables as anyone else's.</p>
        </div>
    </div>

    @if ($plans->isNotEmpty())
        <section id="plans">
            <h2>Simple pricing</h2>
            <p class="sub">Start free. Move up when your team grows.</p>
            <div class="plans">
                @foreach ($plans as $plan)
                    <div class="plan {{ $loop->index === 1 ? 'hot' : '' }}">
                        <div class="nm">
                            {{ $plan->name }}
                            @if ($loop->index === 1)<span class="badge">Popular</span>@endif
                        </div>
                        <div class="pr">
                            @if ((float) $plan->price === 0.0)
                                Free
                            @else
                                {{ $plan->currency }} {{ number_format((float) $plan->price, 0) }}
                                <small>/ {{ $plan->interval }}</small>
                            @endif
                        </div>
                        @if ($plan->trial_days)
                            <div class="msg muted">{{ $plan->trial_days }}-day free trial</div>
                        @endif
                        <ul>
                            <li>{{ $plan->max_employees ? number_format($plan->max_employees).' employees' : 'Unlimited employees' }}</li>
                            <li>{{ $plan->max_branches ? number_format($plan->max_branches).' branches' : 'Unlimited branches' }}</li>
                            @if ($plan->max_storage_mb)
                                <li>{{ number_format($plan->max_storage_mb) }} MB storage</li>
                            @endif
                            <li>Attendance, leave &amp; payroll</li>
                            <li>Mobile app included</li>
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="signup" id="signup">
        <h2>Create your workspace</h2>
        <p class="sub">Takes about a minute. You get an address and an admin account.</p>

        <div class="steps" id="steps">
            <div class="s on" data-step="1"><span class="n">1</span> Your details</div>
            <span class="bar"></span>
            <div class="s" data-step="2"><span class="n">2</span> Choose a plan</div>
            <span class="bar"></span>
            <div class="s" data-step="3"><span class="n">3</span> Payment</div>
        </div>

        <div class="card">
            <form id="form" novalidate>
                <div id="errors" class="err hidden"></div>

                <div id="pane1">
                <div class="fg">
                    <label for="company_name">Company name</label>
                    <input id="company_name" name="company_name" required autocomplete="organization"
                           placeholder="Acme Trading Co.">
                </div>

                <div class="fg">
                    <label for="subdomain">
                        Workspace address
                        <span class="hint">&mdash; lowercase letters, numbers and underscores</span>
                    </label>
                    <div class="sub-in">
                        <input id="subdomain" name="subdomain" required autocomplete="off"
                               autocapitalize="none" spellcheck="false" placeholder="acme"
                               minlength="2" maxlength="40">
                        <span class="suffix">.{{ $rootDomain }}</span>
                    </div>
                    <div class="msg muted" id="sub-msg">This is where your team will sign in.</div>
                </div>

                <div class="two">
                    <div class="fg">
                        <label for="admin_name">Your name</label>
                        <input id="admin_name" name="admin_name" required autocomplete="name"
                               placeholder="Sara Ahmed">
                    </div>
                    <div class="fg">
                        <label for="phone">Phone <span class="hint">&mdash; optional</span></label>
                        <input id="phone" name="phone" autocomplete="tel" placeholder="+966 5x xxx xxxx">
                    </div>
                </div>

                <div class="fg">
                    <label for="admin_email">Work email <span class="hint">&mdash; this is your admin login</span></label>
                    <input id="admin_email" name="admin_email" type="email" required
                           autocomplete="email" placeholder="you@company.com">
                </div>

                <div class="two">
                    <div class="fg">
                        <label for="admin_password">Password <span class="hint">&mdash; min 8</span></label>
                        <input id="admin_password" name="admin_password" type="password" required
                               autocomplete="new-password" minlength="8">
                    </div>
                    <div class="fg">
                        <label for="admin_password_confirmation">Confirm password</label>
                        <input id="admin_password_confirmation" name="admin_password_confirmation"
                               type="password" required autocomplete="new-password" minlength="8">
                    </div>
                </div>

                <div class="two">
                    <div class="fg">
                        <label for="timezone">Time zone</label>
                        <select id="timezone" name="timezone">
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected($tz === $defaultTimezone)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label for="currency">Currency</label>
                        <select id="currency" name="currency">
                            @foreach ($currencies as $code)
                                <option value="{{ $code }}" @selected($code === $defaultCurrency)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                    <button type="button" class="btn lg" id="to-plan">Continue to plans</button>
                </div>{{-- /pane1 --}}

                <div id="pane2" class="hidden">
                    @if ($plans->isNotEmpty())
                        <div class="fg">
                            <label>Choose a plan <span class="hint">&mdash; every plan starts with a free trial</span></label>
                            <div class="planpick">
                                @foreach ($plans as $plan)
                                    <label>
                                        <input type="radio" name="plan" value="{{ $plan->slug }}"
                                               @checked($loop->first)>
                                        <div class="box">
                                            <div class="pn">{{ $plan->name }}</div>
                                            <div class="pp">
                                                @if ((float) $plan->price === 0.0)
                                                    Free
                                                @else
                                                    {{ $plan->currency }} {{ number_format((float) $plan->price, 0) }}
                                                    <small>/ {{ $plan->interval }}</small>
                                                @endif
                                            </div>
                                            @if ($plan->trial_days)
                                                <div class="msg muted" style="margin:0">
                                                    {{ $plan->trial_days }}-day free trial
                                                </div>
                                            @endif
                                            <ul>
                                                <li>{{ $plan->max_employees ? number_format($plan->max_employees).' employees' : 'Unlimited employees' }}</li>
                                                <li>{{ $plan->max_branches ? number_format($plan->max_branches).' branches' : 'Unlimited branches' }}</li>
                                            </ul>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="note" style="border-left:3px solid var(--warn);padding:10px 13px">
                            No plans are on sale right now, so your workspace will be created
                            without a subscription. An operator can assign one later.
                        </div>
                    @endif

                    <div class="row" style="margin-top:6px">
                        <button type="button" class="btn ghost tight" id="back-to-details">&larr; Back</button>
                        <button type="submit" class="btn" id="submit" style="flex:1">Create workspace</button>
                    </div>
                </div>{{-- /pane2 --}}

                <p class="msg muted" style="text-align:center">
                    Your workspace gets its own database. We never mix it with another company's.
                </p>
            </form>

            <div id="done" class="done hidden">
                <div class="tick">✓</div>
                <h3 style="margin:0 0 8px">Your workspace is ready</h3>
                <p class="msg muted" style="font-size:14px">
                    Sign in with <code id="done-email"></code>
                </p>
                <p style="margin:18px 0 0"><a id="done-url" class="btn" href="#">Go to your workspace</a></p>
            </div>

            <div id="pending" class="done hidden">
                <div class="tick" style="background:var(--warn)">…</div>
                <h3 style="margin:0 0 8px">We're still preparing your workspace</h3>
                <p class="msg muted" style="font-size:14px" id="pending-msg"></p>
            </div>
        </div>
    </section>

    <section class="signup" id="signin">
        <h2>Sign in</h2>
        <p class="sub">Enter your workspace address and we'll take you there.</p>
        <div class="card" style="max-width:480px">
            <form id="signin-form">
                <div class="fg">
                    <label for="signin-sub">Workspace address</label>
                    <div class="sub-in">
                        <input id="signin-sub" autocomplete="off" autocapitalize="none"
                               spellcheck="false" placeholder="acme">
                        <span class="suffix">.{{ $rootDomain }}</span>
                    </div>
                    <div class="msg bad hidden" id="signin-msg"></div>
                </div>
                <button type="submit" class="btn lg">Continue</button>
            </form>
        </div>
    </section>

</div>

<footer>
    <div class="wrap">
        <img src="/assets/images/brand/kafaat-icon.png" alt=""
             style="width:22px;height:22px;border-radius:6px">
        <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
        <nav>
            <a href="#features">Features</a>
            <a href="#plans">Pricing</a>
            <a href="#signup">Get started</a>
        </nav>
    </div>
</footer>

<script>
(function () {
    var ROOT = @json($rootDomain);
    // Mirrors config('tenancy_domains.pattern') and App\Rules\AvailableSubdomain.
    // Client-side only for feedback while typing; the server rule is the authority.
    var PATTERN = /^[a-z][a-z0-9_]{1,39}$/;

    var form     = document.getElementById('form');
    var subInput = document.getElementById('subdomain');
    var subMsg   = document.getElementById('sub-msg');
    var errBox   = document.getElementById('errors');
    var submit   = document.getElementById('submit');
    var subOk    = false;
    var timer    = null;

    function setMsg(el, text, cls) {
        el.textContent = text;
        el.className = 'msg ' + (cls || 'muted');
    }

    // Live availability check, debounced so typing doesn't hammer the endpoint
    // (it is rate limited at 10/min alongside signup).
    subInput.addEventListener('input', function () {
        var v = subInput.value.trim().toLowerCase();
        subInput.value = v;
        subOk = false;
        clearTimeout(timer);

        if (!v) { setMsg(subMsg, 'This is where your team will sign in.'); return; }
        if (!PATTERN.test(v)) {
            setMsg(subMsg, '2-40 characters, start with a letter, only lowercase letters, numbers and underscores.', 'bad');
            return;
        }

        setMsg(subMsg, 'Checking ' + v + '.' + ROOT + ' …');
        timer = setTimeout(function () {
            fetch('/signup/check/' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (subInput.value.trim().toLowerCase() !== v) return; // stale
                    if (d.available) { subOk = true; setMsg(subMsg, v + '.' + ROOT + ' is available', 'ok'); }
                    else { subOk = false; setMsg(subMsg, d.reason || 'That address is not available.', 'bad'); }
                })
                .catch(function () { setMsg(subMsg, 'Could not check that address right now.', 'bad'); });
        }, 350);
    });

    // --- wizard: step 1 details -> step 2 plan -> step 3 payment ---
    var pane1 = document.getElementById('pane1');
    var pane2 = document.getElementById('pane2');
    var stepEls = document.querySelectorAll('#steps .s');

    function setStep(n) {
        stepEls.forEach(function (el) {
            var s = Number(el.getAttribute('data-step'));
            el.classList.toggle('on', s === n);
            el.classList.toggle('done', s < n);
        });
        pane1.classList.toggle('hidden', n !== 1);
        pane2.classList.toggle('hidden', n !== 2);
        document.getElementById('signup').scrollIntoView({ block: 'start', behavior: 'smooth' });
    }

    // Step 1 is validated before moving on, so someone does not pick a plan and
    // only then discover their workspace address is taken.
    document.getElementById('to-plan').addEventListener('click', function () {
        errBox.classList.add('hidden');

        var required = [
            ['company_name', 'Enter your company name.'],
            ['subdomain', 'Choose a workspace address.'],
            ['admin_name', 'Enter your name.'],
            ['admin_email', 'Enter your work email.'],
            ['admin_password', 'Choose a password.']
        ];
        var problems = [];

        required.forEach(function (pair) {
            if (!document.getElementById(pair[0]).value.trim()) problems.push(pair[1]);
        });

        var pw = document.getElementById('admin_password').value;
        var pw2 = document.getElementById('admin_password_confirmation').value;
        if (pw && pw.length < 8) problems.push('Your password must be at least 8 characters.');
        if (pw !== pw2) problems.push('The two passwords do not match.');
        if (!PATTERN.test(document.getElementById('subdomain').value.trim())) {
            problems.push('That workspace address is not valid.');
        }

        if (problems.length) { showErrors(problems); return; }

        setStep(2);
    });

    document.getElementById('back-to-details').addEventListener('click', function () {
        errBox.classList.add('hidden');
        setStep(1);
    });

    function showErrors(list) {
        errBox.innerHTML = '<strong>Please fix the following:</strong><ul>' +
            list.map(function (m) { return '<li>' + m.replace(/</g, '&lt;') + '</li>'; }).join('') + '</ul>';
        errBox.classList.remove('hidden');
        errBox.scrollIntoView({ block: 'center' });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errBox.classList.add('hidden');

        var body = {};
        new FormData(form).forEach(function (v, k) { body[k] = v; });

        if (body.admin_password !== body.admin_password_confirmation) {
            showErrors(['The two passwords do not match.']);
            return;
        }
        if (!subOk && !PATTERN.test(body.subdomain || '')) {
            showErrors(['Choose a valid workspace address.']);
            return;
        }

        submit.disabled = true;
        submit.textContent = 'Creating your workspace…';

        fetch('/signup', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        })
        .then(function (r) { return r.json().then(function (d) { return { status: r.status, body: d }; }); })
        .then(function (res) {
            if (res.status === 201) {
                // Step 3: hand the customer to the payment page. If billing is
                // unavailable the API returns no checkout_url, and we show the
                // workspace instead - a built workspace must never be withheld
                // because the payment step could not run.
                if (res.body.checkout_url) {
                    setStep(3);
                    submit.textContent = 'Taking you to payment…';
                    window.location.href = res.body.checkout_url;
                    return;
                }

                document.getElementById('done-email').textContent = res.body.admin_email;
                var a = document.getElementById('done-url');
                a.href = res.body.url;
                a.textContent = 'Go to ' + res.body.subdomain + '.' + ROOT;
                form.classList.add('hidden');
                document.getElementById('done').classList.remove('hidden');
                return;
            }
            if (res.status === 202) {
                document.getElementById('pending-msg').textContent = res.body.message || '';
                form.classList.add('hidden');
                document.getElementById('pending').classList.remove('hidden');
                return;
            }
            if (res.status === 422 && res.body.errors) {
                var msgs = [];
                Object.keys(res.body.errors).forEach(function (k) {
                    (res.body.errors[k] || []).forEach(function (m) { msgs.push(m); });
                });
                showErrors(msgs.length ? msgs : [res.body.message || 'Please check your details.']);
            } else if (res.status === 429) {
                showErrors(['Too many attempts. Please wait a minute and try again.']);
            } else {
                showErrors([res.body.message || 'Something went wrong. Please try again.']);
            }
            submit.disabled = false;
            submit.textContent = 'Create workspace';
        })
        .catch(function () {
            showErrors(['We could not reach the server. Check your connection and try again.']);
            submit.disabled = false;
            submit.textContent = 'Create workspace';
        });
    });

    // Sign-in: send the visitor to their own workspace host.
    var siForm = document.getElementById('signin-form');
    var siSub  = document.getElementById('signin-sub');
    var siMsg  = document.getElementById('signin-msg');

    siForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var v = siSub.value.trim().toLowerCase();
        siMsg.classList.add('hidden');

        if (!PATTERN.test(v)) {
            siMsg.textContent = 'That is not a valid workspace address.';
            siMsg.classList.remove('hidden');
            return;
        }
        // Built from the pinned root domain, never from user-supplied host input.
        window.location.href = 'https://' + v + '.' + ROOT + '/login';
    });
})();
</script>
</body>
</html>
