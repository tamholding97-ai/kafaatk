<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\PushSetting;
use App\Services\Push\FcmSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * The platform's Firebase service account. OPERATOR-facing, central.
 *
 * One shared Firebase project for the whole platform - see the push_settings
 * migration for why per-tenant projects are not expressible, and where the
 * isolation guarantee actually lives (token ownership, in each tenant's own
 * user_devices table).
 *
 * The pasted JSON contains a private key that can send push to every installed
 * copy of the app, so it is stored encrypted and never rendered back.
 */
class PushSettingsController extends Controller
{
    public function edit(): View
    {
        return view('central.admin.push-settings.form', [
            'setting' => $this->setting(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = $this->setting();

        $data = $request->validate([
            // The whole service-account file, pasted. Blank = leave as-is.
            'service_account' => ['nullable', 'string'],
            'project_id' => ['nullable', 'string', 'max:255'],
        ]);

        $before = $setting->summary();

        if (filled($data['service_account'] ?? null)) {
            $decoded = json_decode($data['service_account'], true);

            if (! is_array($decoded)) {
                return back()->with('error',
                    'That does not parse as JSON. Paste the whole service-account file, braces included.');
            }

            /*
             * Named explicitly rather than accepted wholesale. A file missing
             * any of these produces an OAuth error from Google that says only
             * "invalid_grant", which is a miserable thing to debug months later.
             */
            foreach (['project_id', 'client_email', 'private_key'] as $required) {
                if (blank($decoded[$required] ?? null)) {
                    return back()->with('error',
                        "The service-account JSON is missing `{$required}`. "
                        .'Download it from Firebase Console -> Project settings -> Service accounts.');
                }
            }

            $setting->credentials = $decoded;
            $setting->project_id = $decoded['project_id'];
        }

        if (filled($data['project_id'] ?? null)) {
            $setting->project_id = $data['project_id'];
        }

        $setting->is_enabled = $request->boolean('is_enabled');
        $setting->updated_by = Auth::guard('super_admin')->id();
        $setting->save();

        AuditLog::record('push_settings.updated', [
            'target_type' => PushSetting::class,
            'target_id' => (string) $setting->id,
            'before' => $before,
            // Identity and state only - never the key.
            'after' => $setting->summary(),
            'description' => 'Push settings saved ('.($setting->is_enabled ? 'enabled' : 'disabled').').',
        ]);

        return redirect()->route('central.admin.push-settings.edit')
            ->with('status', $setting->isUsable()
                ? 'Saved. Push notifications can now be sent.'
                : 'Saved, but not usable yet - a valid service account and the enabled switch are both required.');
    }

    /**
     * Exchange the service-account assertion for a real Google access token.
     *
     * Proves the key is valid and the clock is right without sending anything to
     * a device. A malformed key, a disabled service account and a revoked key
     * are indistinguishable until something actually tries to authenticate.
     */
    public function test(): RedirectResponse
    {
        $setting = $this->setting();

        if (! $setting->isUsable()) {
            return back()->with('error', 'Paste a service account and switch it on first.');
        }

        try {
            // An empty token list short-circuits before any send, so this
            // exercises only the credential exchange.
            app(FcmSender::class)->send([], 'probe', 'probe');

            $reflection = new \ReflectionMethod(FcmSender::class, 'accessToken');
            $reflection->setAccessible(true);
            $token = $reflection->invoke(app(FcmSender::class), $setting);
        } catch (Throwable $e) {
            return back()->with('error', 'Google rejected the credentials: '.$e->getMessage());
        }

        AuditLog::record('push_settings.tested', [
            'target_type' => PushSetting::class,
            'target_id' => (string) $setting->id,
            'after' => ['project_id' => $setting->projectId()],
            'description' => 'Firebase credentials verified for project '.$setting->projectId().'.',
        ]);

        return back()->with('status', 'Authenticated with Firebase project '
            .$setting->projectId().' as '.$setting->clientEmail().'. '
            .'Access token obtained ('.strlen((string) $token).' chars).');
    }

    private function setting(): PushSetting
    {
        return PushSetting::current() ?? PushSetting::create(['is_enabled' => false]);
    }
}
