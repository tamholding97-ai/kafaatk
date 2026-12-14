@extends('central.layout')

@section('title', 'Payment settings')
@section('subtitle', 'Stripe credentials for the platform. Stored encrypted; never shown again once saved.')
@section('breadcrumb', 'Billing / Payment settings')

@section('content')

    @php
        $test = $setting->configuredFields(\App\Models\Central\PaymentGatewaySetting::MODE_TEST);
        $live = $setting->configuredFields(\App\Models\Central\PaymentGatewaySetting::MODE_LIVE);
        $isLive = $setting->mode === \App\Models\Central\PaymentGatewaySetting::MODE_LIVE;
    @endphp

    {{-- Current state, stated plainly. An operator should never have to infer
         whether the platform can actually take money. --}}
    @if (! $setting->is_enabled)
        <div class="note warn">
            <strong>Stripe is switched off.</strong> No payment can be taken. Signup still
            creates workspaces; they simply have nothing to pay with.
        </div>
    @elseif (! $setting->isUsable())
        <div class="note bad">
            <strong>Stripe is enabled but not usable.</strong> Both the
            <code>{{ $setting->mode }}</code> secret key and the webhook signing secret are
            required &mdash; without the signing secret every delivery fails verification, so a
            customer would be charged and the subscription would never activate.
        </div>
    @elseif ($isLive)
        <div class="note bad">
            <strong>Stripe is LIVE.</strong> Real cards are being charged.
        </div>
    @else
        <div class="note ok">
            <strong>Stripe is enabled in test mode.</strong> Use card
            <code>4242 4242 4242 4242</code>, any future expiry and any CVC. No real money moves.
        </div>
    @endif

    <form method="POST" action="{{ route('central.admin.payment-settings.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <h2>Mode</h2>

            <div class="fgrid">
                <div class="fg">
                    <label for="mode">Active mode <span class="hint">&mdash; which key set is used</span></label>
                    <select name="mode" id="mode">
                        <option value="test" @selected(old('mode', $setting->mode) === 'test')>Test</option>
                        <option value="live" @selected(old('mode', $setting->mode) === 'live')>Live</option>
                    </select>
                    <p class="muted" style="margin:6px 0 0">
                        There is no fallback between the two. If the selected mode's keys are
                        missing, payments refuse rather than quietly using the other set.
                    </p>
                </div>

                <div class="fg">
                    <label>Enabled</label>
                    {{-- Hidden 0 first, so an unticked box is still posted. --}}
                    <input type="hidden" name="is_enabled" value="0">
                    <label for="is_enabled" style="font-weight:400">
                        <input type="checkbox" name="is_enabled" id="is_enabled" value="1"
                               @checked((bool) old('is_enabled', $setting->is_enabled))>
                        Stripe may take payments
                    </label>
                </div>
            </div>
        </div>

        {{-- ---------------- test keys ---------------- --}}
        <div class="card">
            <h2>
                Test keys
                <span class="rt">
                    @if ($test['secret_key'] && $test['webhook_secret'])
                        <span class="tag ok">configured</span>
                    @else
                        <span class="tag warn">incomplete</span>
                    @endif
                </span>
            </h2>

            <div class="fg">
                <label for="test_publishable_key">
                    Publishable key
                    <span class="hint">&mdash; {{ $test['publishable_key'] ? 'saved as '.$setting->masked('publishable_key', 'test') : 'pk_test_…' }}</span>
                </label>
                <input type="text" name="test_publishable_key" id="test_publishable_key"
                       autocomplete="off" placeholder="{{ $test['publishable_key'] ? 'leave blank to keep' : 'pk_test_...' }}">
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="test_secret_key">
                        Secret key
                        <span class="hint">&mdash; {{ $test['secret_key'] ? 'saved as '.$setting->masked('secret_key', 'test') : 'sk_test_…' }}</span>
                    </label>
                    <input type="password" name="test_secret_key" id="test_secret_key"
                           autocomplete="new-password"
                           placeholder="{{ $test['secret_key'] ? 'leave blank to keep' : 'sk_test_...' }}">
                </div>

                <div class="fg">
                    <label for="test_webhook_secret">
                        Webhook signing secret
                        <span class="hint">&mdash; {{ $test['webhook_secret'] ? 'saved as '.$setting->masked('webhook_secret', 'test') : 'whsec_…' }}</span>
                    </label>
                    <input type="password" name="test_webhook_secret" id="test_webhook_secret"
                           autocomplete="new-password"
                           placeholder="{{ $test['webhook_secret'] ? 'leave blank to keep' : 'whsec_...' }}">
                </div>
            </div>
        </div>

        {{-- ---------------- live keys ---------------- --}}
        <div class="card">
            <h2>
                Live keys
                <span class="rt">
                    @if ($live['secret_key'] && $live['webhook_secret'])
                        <span class="tag ok">configured</span>
                    @else
                        <span class="tag">not set</span>
                    @endif
                </span>
            </h2>

            <div class="fg">
                <label for="live_publishable_key">
                    Publishable key
                    <span class="hint">&mdash; {{ $live['publishable_key'] ? 'saved as '.$setting->masked('publishable_key', 'live') : 'pk_live_…' }}</span>
                </label>
                <input type="text" name="live_publishable_key" id="live_publishable_key"
                       autocomplete="off" placeholder="{{ $live['publishable_key'] ? 'leave blank to keep' : 'pk_live_...' }}">
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="live_secret_key">
                        Secret key
                        <span class="hint">&mdash; {{ $live['secret_key'] ? 'saved as '.$setting->masked('secret_key', 'live') : 'sk_live_…' }}</span>
                    </label>
                    <input type="password" name="live_secret_key" id="live_secret_key"
                           autocomplete="new-password"
                           placeholder="{{ $live['secret_key'] ? 'leave blank to keep' : 'sk_live_...' }}">
                </div>

                <div class="fg">
                    <label for="live_webhook_secret">
                        Webhook signing secret
                        <span class="hint">&mdash; {{ $live['webhook_secret'] ? 'saved as '.$setting->masked('webhook_secret', 'live') : 'whsec_…' }}</span>
                    </label>
                    <input type="password" name="live_webhook_secret" id="live_webhook_secret"
                           autocomplete="new-password"
                           placeholder="{{ $live['webhook_secret'] ? 'leave blank to keep' : 'whsec_...' }}">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="tight"><button type="submit">Save settings</button></div>
            <div></div>
        </div>
    </form>

    {{-- ---------------- access enforcement ---------------- --}}
    <div class="card">
        <h2>
            When a subscription lapses
            <span class="rt">
                <span class="tag {{ $enforcement === 'off' ? 'bad' : ($enforcement === 'writes' ? 'warn' : 'ok') }}">
                    {{ $enforcement }}
                </span>
            </span>
        </h2>

        <p class="muted">
            What happens to a workspace once its grace period has run out. No option
            deletes anything &mdash; every record stays and comes back the moment the
            account is settled.
        </p>

        <form method="POST" action="{{ route('central.admin.payment-settings.enforcement') }}">
            @csrf

            <div class="fg">
                <label for="enforcement">Enforcement</label>
                <select name="enforcement" id="enforcement">
                    <option value="full" @selected($enforcement === 'full')>
                        Full lockout &mdash; nobody can use the workspace, web or app
                    </option>
                    <option value="writes" @selected($enforcement === 'writes')>
                        Read only &mdash; nothing can be changed, records can still be viewed and exported
                    </option>
                    <option value="off" @selected($enforcement === 'off')>
                        Off &mdash; a lapsed workspace keeps working normally
                    </option>
                </select>
            </div>

            <dl class="kv" style="margin-bottom:14px">
                <dt>Full lockout</dt>
                <dd>
                    Employees and administrators are both blocked, including the login page
                    itself. The mobile app shows a "workspace suspended" screen. Only an
                    operator &mdash; or a payment through the checkout link &mdash; restores it.
                </dd>
                <dt>Read only</dt>
                <dd>
                    Nobody can clock in, edit or create anything, but existing attendance and
                    payroll records stay viewable and exportable. Useful where retention
                    obligations mean a customer must be able to produce their own records.
                </dd>
                <dt>Off</dt>
                <dd class="muted">
                    Nothing is enforced. Lapsed workspaces keep full access, so this is for
                    testing rather than for running a business on.
                </dd>
            </dl>

            <button type="submit">Save enforcement</button>
        </form>
    </div>

    {{-- ---------------- selfie enforcement ---------------- --}}
    <div class="card">
        <h2>
            Selfie check-in
            <span class="rt">
                <span class="tag {{ $requireSelfie ? 'ok' : 'warn' }}">
                    {{ $requireSelfie ? 'enforced' : 'not enforced' }}
                </span>
            </span>
        </h2>

        <p class="muted">
            Whether the server <strong>refuses</strong> a check-in that carries no photo, for an
            employee whose attendance method is selfie-based. It does not control whether the app
            asks for one &mdash; the app asks whenever that employee is set to selfie attendance.
        </p>

        @unless ($requireSelfie)
            <div class="note warn">
                <strong>Not enforced.</strong> A client that simply omits the photo still checks in
                successfully. Leave it off until the selfie-capable app build has been distributed
                &mdash; older builds send no photo, so enforcing now would stop those employees
                clocking in at all.
            </div>
        @else
            <div class="note ok">
                <strong>Enforced.</strong> A check-in or check-out with no photo is rejected for
                selfie-based employees.
            </div>
        @endunless

        <form method="POST" action="{{ route('central.admin.payment-settings.selfie') }}">
            @csrf
            <div class="fg">
                <label for="require_selfie">Require a photo</label>
                <select name="require_selfie" id="require_selfie">
                    <option value="0" @selected(! $requireSelfie)>
                        No &mdash; accept a check-in without a photo
                    </option>
                    <option value="1" @selected($requireSelfie)>
                        Yes &mdash; reject a check-in with no photo
                    </option>
                </select>
            </div>
            <button type="submit" class="btn">Save</button>
        </form>
    </div>

    {{-- Separate form: verifying must not require saving first. --}}
    <div class="card" style="margin-top:16px">
        <h2>Check the connection</h2>
        <p class="muted">
            Asks Stripe which account the saved <code>{{ $setting->mode }}</code> secret key
            belongs to. Nothing is charged and nothing is stored &mdash; it just proves the key
            works before a customer finds out at the checkout.
        </p>
        <form method="POST" action="{{ route('central.admin.payment-settings.test') }}">
            @csrf
            <button type="submit" class="ghost">Test {{ $setting->mode }} connection</button>
        </form>
    </div>

    <div class="card">
        <h2>Where to find these</h2>
        <dl class="kv">
            <dt>Publishable / secret</dt>
            <dd>Stripe Dashboard &rarr; Developers &rarr; API keys.</dd>
            <dt>Webhook signing secret</dt>
            <dd>
                Stripe Dashboard &rarr; Developers &rarr; Webhooks &rarr; add an endpoint for
                <code>{{ url('/webhooks/stripe') }}</code>, then copy its signing secret.
            </dd>
        </dl>
        <p class="muted" style="margin-bottom:0">
            Keys are encrypted before they are written to the database and are never displayed
            again &mdash; only their last four characters. If you lose one, roll it in Stripe and
            paste the new one here.
        </p>
    </div>

@endsection
