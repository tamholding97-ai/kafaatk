@extends('central.layout')

@section('title', 'Mail settings')
@section('subtitle', "Kafaat's own outbound mail account. Used for platform mail, and as the fallback for any workspace that has not set up its own SMTP.")
@section('breadcrumb', 'Platform / Mail settings')

@section('content')

    {{-- Current state, stated plainly. Silently-discarded mail is the failure
         mode this screen exists to end, so it must never be something an
         operator has to infer. --}}
    @if (! $setting->is_enabled)
        <div class="note warn">
            <strong>Platform mail is switched off.</strong> Signup confirmations, invoices,
            receipts and payment-failure warnings are not being sent. Workspaces without
            their own SMTP cannot send anything either &mdash; including password resets.
        </div>
    @elseif (! $setting->isUsable())
        <div class="note bad">
            <strong>Enabled, but not usable.</strong> Host, username, password and a from
            address are all required. Until all four are present, mail is silently
            discarded rather than sent.
        </div>
    @else
        <div class="note ok">
            <strong>Platform mail is working.</strong> Sending as
            <code>{{ $setting->from_address }}</code> via
            <code>{{ $setting->credential('host') }}</code>.
        </div>
    @endif

    <form method="POST" action="{{ route('central.admin.mail-settings.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <h2>SMTP</h2>

            <div class="fgrid">
                <div class="fg">
                    <label for="host">Host</label>
                    <input type="text" name="host" id="host" autocomplete="off"
                           value="{{ old('host', $setting->credential('host')) }}"
                           placeholder="smtp.example.com">
                </div>

                <div class="fg">
                    <label for="port">Port</label>
                    <input type="number" name="port" id="port"
                           value="{{ old('port', $setting->credential('port') ?: 587) }}">
                </div>

                <div class="fg">
                    <label for="encryption">Encryption</label>
                    @php $enc = old('encryption', $setting->credential('encryption') ?: 'tls'); @endphp
                    <select name="encryption" id="encryption">
                        <option value="tls" @selected($enc === 'tls')>TLS (usually port 587)</option>
                        <option value="ssl" @selected($enc === 'ssl')>SSL (usually port 465)</option>
                        <option value="none" @selected($enc === 'none')>None</option>
                    </select>
                </div>

                <div class="fg">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" autocomplete="off"
                           value="{{ old('username', $setting->credential('username')) }}">
                </div>

                <div class="fg">
                    <label for="password">
                        Password
                        @if ($setting->masked('password'))
                            <span class="hint">&mdash; saved ({{ $setting->masked('password') }})</span>
                        @endif
                    </label>
                    {{-- Never re-rendered. Blank on submit means "unchanged". --}}
                    <input type="password" name="password" id="password" autocomplete="new-password"
                           placeholder="{{ $setting->masked('password') ? 'Leave blank to keep the saved password' : '' }}">
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Identity</h2>

            <div class="note">
                When a workspace has <strong>no SMTP of its own</strong>, its mail goes out over
                this account. The envelope sender stays <em>this</em> address &mdash; it is the
                domain your SMTP server is authorised for, and putting the company's address
                there would fail SPF and be junked. The employee still sees their company name,
                and replies are directed back to the company.
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="from_address">From address</label>
                    <input type="email" name="from_address" id="from_address"
                           value="{{ old('from_address', $setting->from_address) }}"
                           placeholder="no-reply@kafaatk.com">
                    <p class="muted" style="margin:6px 0 0">
                        Must be a mailbox this SMTP server is allowed to send as, with SPF and
                        DKIM aligned. Anything else delivers to spam.
                    </p>
                </div>

                <div class="fg">
                    <label for="from_name">From name <span class="hint">&mdash; platform mail only</span></label>
                    <input type="text" name="from_name" id="from_name"
                           value="{{ old('from_name', $setting->from_name) }}"
                           placeholder="Kafaat">
                    <p class="muted" style="margin:6px 0 0">
                        Workspace mail overrides this with the company's own name.
                    </p>
                </div>
            </div>

            <div class="fg" style="margin-top:14px">
                <label>
                    <input type="checkbox" name="is_enabled" value="1"
                           @checked(old('is_enabled', $setting->is_enabled))>
                    Enabled
                </label>
            </div>

            <button type="submit" class="btn">Save mail settings</button>
        </div>
    </form>

    <div class="card">
        <h2>Send a test</h2>
        <p class="muted">
            Opens a real SMTP session with the saved credentials. A wrong password, a blocked
            port and a rejected sender all look identical until something actually tries to
            send &mdash; so this sends.
        </p>

        <form method="POST" action="{{ route('central.admin.mail-settings.test') }}">
            @csrf
            <div class="row">
                <div style="flex:1">
                    <label for="test_recipient">Send to</label>
                    <input type="email" name="test_recipient" id="test_recipient" required
                           value="{{ old('test_recipient') }}" placeholder="you@example.com">
                </div>
                <button type="submit" class="btn ghost">Send test</button>
            </div>
        </form>
    </div>

@endsection
