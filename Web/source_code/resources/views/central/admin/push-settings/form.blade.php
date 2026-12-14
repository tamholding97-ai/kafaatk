@extends('central.layout')

@section('title', 'Push notifications')
@section('subtitle', 'The Firebase service account used to send push to the mobile app. Stored encrypted; never shown again once saved.')
@section('breadcrumb', 'Platform / Push notifications')

@section('content')

    @if (! $setting->is_enabled)
        <div class="note warn">
            <strong>Push is switched off.</strong> Employees still see notifications inside the
            app when they open it, but nothing reaches a closed app.
        </div>
    @elseif (! $setting->isUsable())
        <div class="note bad">
            <strong>Enabled, but not usable.</strong> A valid service account with
            <code>project_id</code>, <code>client_email</code> and <code>private_key</code> is required.
        </div>
    @else
        <div class="note ok">
            <strong>Push is configured.</strong> Firebase project
            <code>{{ $setting->projectId() }}</code>, sending as
            <code>{{ $setting->clientEmail() }}</code>.
        </div>
    @endif

    <div class="note">
        One Firebase project serves the whole platform &mdash; there is a single published app
        build, so per-workspace projects are not possible. Workspaces stay separated because
        each device token is stored in <em>that workspace's own database</em>, and a
        notification is only ever sent to tokens read from the workspace that raised it.
    </div>

    <form method="POST" action="{{ route('central.admin.push-settings.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <h2>Service account</h2>

            <div class="fg">
                <label for="service_account">
                    Service-account JSON
                    @if ($setting->clientEmail())
                        <span class="hint">&mdash; saved ({{ $setting->clientEmail() }})</span>
                    @endif
                </label>
                <textarea name="service_account" id="service_account" rows="10"
                          style="width:100%;font-family:ui-monospace,monospace;font-size:12px"
                          placeholder="{{ $setting->clientEmail()
                              ? 'Leave blank to keep the saved credentials'
                              : '{ "type": "service_account", "project_id": "...", "client_email": "...", "private_key": "-----BEGIN PRIVATE KEY-----\n..." }' }}"></textarea>
                <p class="muted" style="margin:6px 0 0">
                    Firebase Console &rarr; Project settings &rarr; Service accounts &rarr;
                    Generate new private key. Paste the whole file. It is stored encrypted and
                    never displayed again.
                </p>
            </div>

            <div class="fg">
                <label for="project_id">Project ID <span class="hint">&mdash; read from the JSON if blank</span></label>
                <input type="text" name="project_id" id="project_id"
                       value="{{ old('project_id', $setting->project_id) }}" placeholder="kafaat-hrm">
            </div>

            <div class="fg" style="margin-top:14px">
                <label>
                    <input type="checkbox" name="is_enabled" value="1"
                           @checked(old('is_enabled', $setting->is_enabled))>
                    Enabled
                </label>
            </div>

            <button type="submit" class="btn">Save push settings</button>
        </div>
    </form>

    <div class="card">
        <h2>Verify credentials</h2>
        <p class="muted">
            Exchanges the service-account key for a real Google access token. A malformed key, a
            deleted service account and a revoked key all look identical until something tries to
            authenticate. Sends nothing to any device.
        </p>

        <form method="POST" action="{{ route('central.admin.push-settings.test') }}">
            @csrf
            <button type="submit" class="btn ghost">Verify with Google</button>
        </form>
    </div>

@endsection
