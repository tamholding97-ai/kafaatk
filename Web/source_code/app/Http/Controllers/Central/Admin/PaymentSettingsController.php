<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\PlatformSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Stripe credentials, entered by an operator. CENTRAL database only.
 *
 * Four rules govern everything in here, and each exists because of a specific
 * way secret handling goes wrong:
 *
 *  1. A STORED SECRET IS NEVER RENDERED BACK. The form shows whether a key is
 *     configured and its last four characters, never the value. A page that
 *     re-displays a secret leaks it into browser history, screenshots, and the
 *     shoulder of anyone walking past.
 *  2. A BLANK FIELD MEANS "UNCHANGED". An operator editing the mode must not
 *     have to retype three keys, and an untouched password field posts an empty
 *     string - writing that would wipe a working key.
 *  3. THE AUDIT LOG RECORDS THAT KEYS CHANGED, NEVER WHAT THEY CHANGED TO. The
 *     audit log is readable by every operator; a secret sitting in it defeats
 *     the point of encrypting the column.
 *  4. TEST AND LIVE NEVER MIX. The two credential sets are stored separately and
 *     the active one is chosen by `mode` with no fallback, so a missing test key
 *     can never quietly resolve to a live key and charge a real card.
 *
 * Access control is the EnsureSuperAdmin middleware on the route group; there is
 * deliberately none in here.
 */
class PaymentSettingsController extends Controller
{
    /** The only provider this screen configures today. */
    private const GATEWAY = 'stripe';

    public function edit(): View
    {
        return view('central.admin.payment-settings.form', [
            'setting' => $this->setting(),
            'enforcement' => PlatformSetting::enforcement(),
            'requireSelfie' => PlatformSetting::requiresSelfie(),
        ]);
    }

    /**
     * How hard to enforce a lapsed subscription.
     *
     * Its own action rather than part of the credentials form: an operator
     * changing enforcement in an incident should not have to re-submit a page
     * full of key fields, and a validation error on a key must not silently
     * leave enforcement unchanged.
     */
    public function enforcement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enforcement' => ['required', Rule::in(PlatformSetting::ENFORCEMENT_MODES)],
        ]);

        $before = PlatformSetting::enforcement();

        PlatformSetting::set(
            PlatformSetting::KEY_ENFORCEMENT,
            $data['enforcement'],
            Auth::guard('super_admin')->id(),
        );

        AuditLog::record('platform_settings.enforcement_changed', [
            'target_type' => PlatformSetting::class,
            'target_id' => PlatformSetting::KEY_ENFORCEMENT,
            'before' => ['enforcement' => $before],
            'after' => ['enforcement' => $data['enforcement']],
            'description' => "Lapsed-subscription enforcement changed from {$before} to {$data['enforcement']}.",
        ]);

        return back()->with('status', match ($data['enforcement']) {
            PlatformSetting::ENFORCE_FULL => 'Lapsed workspaces are now fully locked — web and app, employees and admins.',
            PlatformSetting::ENFORCE_WRITES => 'Lapsed workspaces are now read-only. Records stay viewable and exportable.',
            default => 'Enforcement is OFF. Lapsed workspaces keep working — use this for testing only.',
        });
    }

    /**
     * Whether the server refuses a check-in with no selfie.
     *
     * Lives on this screen rather than a new one because it is the same kind of
     * control as the lockout above: a platform-wide switch whose effect is that
     * requests start being refused. Both deserve to be somewhere an operator
     * looks during an incident.
     *
     * Turning it ON while employees still have an older app build stops them
     * clocking in, so the confirmation message says so plainly instead of a
     * neutral "saved".
     */
    public function selfieEnforcement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'require_selfie' => ['required', 'in:0,1'],
        ]);

        $before = PlatformSetting::requiresSelfie();
        $after = (bool) $data['require_selfie'];

        PlatformSetting::set(
            PlatformSetting::KEY_REQUIRE_SELFIE,
            $after ? '1' : '0',
            Auth::guard('super_admin')->id(),
        );

        AuditLog::record('platform_settings.selfie_enforcement_changed', [
            'target_type' => PlatformSetting::class,
            'target_id' => PlatformSetting::KEY_REQUIRE_SELFIE,
            'before' => ['require_selfie' => $before],
            'after' => ['require_selfie' => $after],
            'description' => 'Selfie enforcement '.($after ? 'enabled' : 'disabled').'.',
        ]);

        return back()->with('status', $after
            ? 'Selfie check-in is now ENFORCED. Employees on an app build older than the '
                .'selfie release will be refused - make sure the new app is distributed first.'
            : 'Selfie enforcement is off. A check-in with no photo is accepted; the app still '
                .'asks for one when the employee is set to selfie-based attendance.');
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = $this->setting();

        $data = $request->validate([
            'mode' => ['required', Rule::in([
                PaymentGatewaySetting::MODE_TEST,
                PaymentGatewaySetting::MODE_LIVE,
            ])],

            /*
             * Validated per mode so the operator can fill in live keys while
             * still running in test mode. `nullable` throughout: blank means
             * "leave whatever is stored alone" (rule 2).
             */
            'test_publishable_key' => ['nullable', 'string', 'max:255', 'starts_with:pk_test_'],
            'test_secret_key' => ['nullable', 'string', 'max:255', 'starts_with:sk_test_,rk_test_'],
            'test_webhook_secret' => ['nullable', 'string', 'max:255', 'starts_with:whsec_'],

            'live_publishable_key' => ['nullable', 'string', 'max:255', 'starts_with:pk_live_'],
            'live_secret_key' => ['nullable', 'string', 'max:255', 'starts_with:sk_live_,rk_live_'],
            'live_webhook_secret' => ['nullable', 'string', 'max:255', 'starts_with:whsec_'],
        ], [
            'test_publishable_key.starts_with' => 'A test publishable key starts with pk_test_.',
            'test_secret_key.starts_with' => 'A test secret key starts with sk_test_ (or rk_test_ for a restricted key).',
            'live_publishable_key.starts_with' => 'A live publishable key starts with pk_live_.',
            'live_secret_key.starts_with' => 'A live secret key starts with sk_live_ (or rk_live_ for a restricted key).',
            'test_webhook_secret.starts_with' => 'A webhook signing secret starts with whsec_.',
            'live_webhook_secret.starts_with' => 'A webhook signing secret starts with whsec_.',
        ]);

        /*
         * The prefix rules above are not cosmetic. Pasting a live secret into
         * the test box is an easy mistake to make and an expensive one to
         * discover, because everything would appear to work right up until real
         * money moved.
         */

        $before = $this->snapshot($setting);

        foreach ([PaymentGatewaySetting::MODE_TEST, PaymentGatewaySetting::MODE_LIVE] as $mode) {
            $setting->mergeCredentials($mode, [
                'publishable_key' => $data["{$mode}_publishable_key"] ?? null,
                'secret_key' => $data["{$mode}_secret_key"] ?? null,
                'webhook_secret' => $data["{$mode}_webhook_secret"] ?? null,
            ]);
        }

        $setting->mode = $data['mode'];
        $setting->is_enabled = $request->boolean('is_enabled');
        $setting->updated_by = Auth::guard('super_admin')->id();
        $setting->save();

        AuditLog::record('payment_settings.updated', [
            'target_type' => PaymentGatewaySetting::class,
            'target_id' => (string) $setting->id,
            'before' => $before,
            // Rule 3: which fields were supplied, never their values.
            'after' => $this->snapshot($setting) + [
                'keys_changed' => array_values(array_filter(
                    array_keys($data),
                    fn ($k) => $k !== 'mode' && filled($data[$k] ?? null)
                )),
            ],
            'description' => "Stripe settings saved ({$setting->mode} mode, "
                .($setting->is_enabled ? 'enabled' : 'disabled').').',
        ]);

        return redirect()->route('central.admin.payment-settings.edit')
            ->with('status', $this->savedMessage($setting));
    }

    /**
     * Ask Stripe who we are, using the credentials just saved.
     *
     * Proves the key is valid and which account it belongs to BEFORE a customer
     * discovers it at the checkout. Persists nothing.
     */
    public function test(): RedirectResponse
    {
        $setting = $this->setting();
        $secret = $setting->secretKey();

        if (! filled($secret)) {
            return back()->with('error', "No {$setting->mode} secret key is saved yet.");
        }

        try {
            $response = Http::withToken($secret)
                ->timeout(15)
                ->get('https://api.stripe.com/v1/account');
        } catch (Throwable $e) {
            return back()->with('error', 'Could not reach Stripe: '.$e->getMessage());
        }

        if (! $response->successful()) {
            return back()->with('error', 'Stripe rejected the '.$setting->mode.' key: '
                .$response->json('error.message', 'HTTP '.$response->status()));
        }

        $account = $response->json();
        $name = $account['settings']['dashboard']['display_name']
            ?? $account['business_profile']['name']
            ?? $account['id'];

        // Stripe reports whether the account is live; a test key on a live
        // account (or the reverse) is worth surfacing plainly.
        $livemode = $account['charges_enabled'] ?? false;

        AuditLog::record('payment_settings.tested', [
            'target_type' => PaymentGatewaySetting::class,
            'target_id' => (string) $setting->id,
            'after' => ['mode' => $setting->mode, 'account' => $account['id'] ?? null],
            'description' => "Stripe {$setting->mode} key verified against account ".($account['id'] ?? '?'),
        ]);

        return back()->with('status', "Connected to Stripe as {$name} ({$account['id']}), "
            .$setting->mode.' mode. Charges '.($livemode ? 'enabled' : 'not yet enabled').'.');
    }

    /**
     * The single row for this gateway, created on first view.
     *
     * firstOrCreate rather than a seeder: the screen must work on a fresh
     * install with no migration data, and there is exactly one row per gateway.
     */
    private function setting(): PaymentGatewaySetting
    {
        return PaymentGatewaySetting::firstOrCreate(
            ['gateway' => self::GATEWAY],
            ['is_enabled' => false, 'mode' => PaymentGatewaySetting::MODE_TEST],
        );
    }

    /**
     * Audit snapshot. Built by hand, and it contains no secret - only which
     * fields are populated, so a diff still shows a key being added or removed
     * without ever recording one.
     */
    private function snapshot(PaymentGatewaySetting $setting): array
    {
        return [
            'is_enabled' => $setting->is_enabled,
            'mode' => $setting->mode,
            'test_configured' => $setting->configuredFields(PaymentGatewaySetting::MODE_TEST),
            'live_configured' => $setting->configuredFields(PaymentGatewaySetting::MODE_LIVE),
        ];
    }

    /**
     * Say plainly what state the platform is now in - "Saved." leaves an
     * operator guessing whether payments are actually live.
     */
    private function savedMessage(PaymentGatewaySetting $setting): string
    {
        if (! $setting->is_enabled) {
            return 'Settings saved. Stripe is switched OFF, so no payment can be taken.';
        }

        if (! $setting->isUsable()) {
            return 'Settings saved, but Stripe cannot run yet: the '.$setting->mode
                .' secret key and webhook signing secret are both required.';
        }

        return $setting->mode === PaymentGatewaySetting::MODE_LIVE
            ? 'Settings saved. Stripe is LIVE — real cards will now be charged.'
            : 'Settings saved. Stripe is enabled in test mode; use card 4242 4242 4242 4242.';
    }
}
