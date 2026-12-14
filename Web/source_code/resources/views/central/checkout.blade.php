@php
    /*
     * Step 3 of signup, so this is CUSTOMER-facing and deliberately does not
     * extend central.layout - that layout is the operator console, complete
     * with a Tenants/Database nav and a Sign out button, which is the wrong
     * (and confusing) chrome for someone who has just created a workspace.
     *
     * The operator-only tools (webhook replay) are still here, but only render
     * for a signed-in operator.
     */

    /*
     * "Settled" means there is nothing outstanding: the controller hands over a
     * null $invoice when the subscription is active and no open invoice exists.
     * Keyed off that rather than off an invoice's own status, because the page
     * must not tell someone they still owe money when they do not.
     */
    $settled = $invoice === null;
    $shown = $invoice ?? $lastPaid;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment &middot; {{ config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="/assets/images/brand/favicon.png">
    <meta name="theme-color" content="#0E6E56">
    <style>
        :root{
            --bg:#0d1411; --panel:#14201b; --line:#22332c; --text:#e8f0ec; --muted:#93a89f;
            --accent:#1E9E75; --brand:#0E6E56; --ok:#2ea86b; --bad:#d95757; --warn:#d99a2b;
        }
        @media (prefers-color-scheme: light){
            :root{ --bg:#f5faf8; --panel:#fff; --line:#dfe9e5; --text:#0f1a16; --muted:#56675f;
                   --accent:#0E6E56; }
        }
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:var(--bg);color:var(--text);
            font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            -webkit-font-smoothing:antialiased}
        a{color:var(--accent)}
        .wrap{max-width:620px;margin:0 auto;padding:34px 20px 70px}
        .brandbar{text-align:center;margin-bottom:26px}
        .brandbar img{height:30px;width:auto}

        .steps{display:flex;align-items:center;justify-content:center;gap:8px;
            margin:0 auto 26px;flex-wrap:wrap;color:var(--muted);font-size:13px}
        .steps .s{display:flex;align-items:center;gap:8px}
        .steps .n{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;
            border:1.5px solid var(--line);font-size:12px;font-weight:600}
        .steps .done .n{background:var(--ok);border-color:var(--ok);color:#fff}
        .steps .on{color:var(--text)}
        .steps .on .n{background:var(--accent);border-color:var(--accent);color:#fff}
        .steps .bar{width:26px;height:1.5px;background:var(--line)}

        .card{background:var(--panel);border:1px solid var(--line);border-radius:13px;
            padding:22px;margin-bottom:16px}
        .card h2{margin:0 0 14px;font-size:15px;font-weight:600}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:9px 0;border-bottom:1px solid var(--line);font-size:14px}
        th{color:var(--muted);font-weight:500;width:42%}
        tr:last-child th,tr:last-child td{border-bottom:0}
        .total{font-size:21px;font-weight:700;letter-spacing:-.02em}
        label{display:block;font-size:13px;font-weight:500;margin-bottom:6px}
        select,input{background:var(--bg);color:var(--text);border:1px solid var(--line);
            border-radius:8px;padding:11px 12px;font:inherit;width:100%}
        select:focus,input:focus{outline:0;border-color:var(--accent)}
        .btn{display:inline-block;background:var(--accent);color:#fff;border:0;border-radius:9px;
            padding:12px 22px;font:inherit;font-weight:600;cursor:pointer;text-align:center;
            text-decoration:none}
        .btn:hover{filter:brightness(1.08)}
        .btn.ghost{background:transparent;border:1.5px solid var(--line);color:var(--text)}
        .btn.lg{width:100%;padding:14px;font-size:16px}
        .row{display:flex;gap:10px;align-items:flex-end}
        .muted{color:var(--muted)}
        .note{border-left:3px solid var(--accent);padding:11px 14px;background:var(--bg);
            border-radius:0 8px 8px 0;margin-bottom:16px;font-size:14px}
        .note.ok{border-color:var(--ok)} .note.bad{border-color:var(--bad)}
        .note.warn{border-color:var(--warn)}
        .tag{display:inline-block;padding:2px 9px;border-radius:20px;font-size:12px;
            border:1px solid var(--line)}
        .tag.ok{color:var(--ok);border-color:var(--ok)}
        .tag.bad{color:var(--bad);border-color:var(--bad)}
        code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px}
        .done{text-align:center;padding:8px 0}
        .done .tick{width:54px;height:54px;border-radius:50%;background:var(--ok);color:#fff;
            display:flex;align-items:center;justify-content:center;font-size:27px;margin:0 auto 14px}
    </style>
</head>
<body>
<div class="wrap">

    <div class="brandbar">
        <a href="/"><img src="/assets/images/brand/kafaat-logo-white.png"
             onerror="this.src='/assets/images/brand/kafaat-logo.png'"
             alt="{{ config('app.name') }}"></a>
    </div>

    <div class="steps">
        <div class="s done"><span class="n">✓</span> Your details</div>
        <span class="bar"></span>
        <div class="s done"><span class="n">✓</span> Plan</div>
        <span class="bar"></span>
        <div class="s on"><span class="n">3</span> Payment</div>
    </div>

    @if ($settled)
        <div class="card done">
            <div class="tick">✓</div>
            <h2 style="font-size:18px;margin-bottom:6px">Your workspace is ready</h2>
            <p class="muted" style="margin:0 0 18px">
                Sign in as <code>{{ $tenant->admin_email ?? $tenant->name }}</code>
            </p>
            <a class="btn lg" href="https://{{ $tenant->primaryDomain() }}">
                Go to {{ $tenant->primaryDomain() }}
            </a>
        </div>
    @endif

    <div class="card">
        <h2>Order summary</h2>
        <table>
            <tr><th>Company</th><td>{{ $tenant->name }}</td></tr>
            <tr><th>Workspace</th><td><code>{{ $tenant->primaryDomain() }}</code></td></tr>
            <tr><th>Plan</th><td>{{ $subscription->plan?->name ?? '—' }}</td></tr>
            <tr>
                <th>Status</th>
                <td><span class="tag {{ $subscription->isUsable() ? 'ok' : 'bad' }}">{{ $subscription->status }}</span></td>
            </tr>
            @if ($subscription->trial_ends_at)
                <tr><th>Trial ends</th><td>{{ $subscription->trial_ends_at->toFormattedDateString() }}</td></tr>
            @endif
            @if ($shown)
                <tr><th>Invoice</th><td><code>{{ $shown->number }}</code></td></tr>
                <tr>
                    <th>{{ $settled ? 'Amount paid' : 'Amount due' }}</th>
                    {{-- Currency per invoice; never assume one across tenants. --}}
                    <td class="total">{{ number_format((float) $shown->total, 2) }} {{ $shown->currency }}</td>
                </tr>
            @endif
        </table>
    </div>

    @unless ($settled)
    @if ($stripeReady)
        {{-- Real card payment. Stripe hosts the form; nothing sensitive reaches
             this server, and the subscription only changes when the verified
             webhook arrives - never because the customer came back to the
             success URL, which anyone could visit. --}}
        <div class="card">
            <h2>Pay by card</h2>

            @if ($stripeMode === 'test')
                <div class="note warn">
                    <strong>Test mode.</strong> Use card <code>4242 4242 4242 4242</code>, any
                    future expiry, any CVC. No real money moves.
                </div>
            @endif

            <p class="muted">
                You'll be taken to Stripe to enter your card, then brought straight back.
                Your card details never touch our servers.
            </p>

            <form method="POST" action="{{ route('central.checkout.stripe', ['tenant' => $tenant->id]) }}">
                @csrf
                <button type="submit" class="btn lg">
                    Pay {{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }} by card
                </button>
            </form>

            <p class="muted" style="margin-bottom:0;font-size:13px">
                Your card is saved so the next period renews automatically. You can cancel any
                time; access continues to the end of the period you have paid for.
            </p>
        </div>
    @endif

    {{-- No usable gateway. Says so plainly rather than showing a dead button:
         the customer cannot fix this, and the operator needs to know they are
         losing payments. --}}
    @unless ($stripeReady)
    <div class="card">
        <h2>Payment is not available yet</h2>
        <div class="note warn">
            Card payments have not been switched on for this platform yet. Your workspace
            keeps working and nothing has been deleted &mdash; please contact support and
            we will sort it out.
        </div>
    </div>
    @endunless
    @endunless

    <p style="text-align:center">
        <a class="btn ghost" href="https://{{ $tenant->primaryDomain() }}">Skip for now &mdash; go to my workspace</a>
    </p>


</div>
</body>
</html>
