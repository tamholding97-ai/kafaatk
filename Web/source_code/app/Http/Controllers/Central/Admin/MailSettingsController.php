<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\PlatformMailSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Kafaat's own outbound mail account. OPERATOR-facing, central.
 *
 * Two jobs, both previously impossible:
 *
 *  1. Platform mail - signup, invoices, receipts, dunning. These are sent
 *     outside any tenant context, so there is no tenant settings table to read
 *     from, and production was running `mail.default = log`: every one of them
 *     was written to a log file and discarded.
 *  2. Fallback for a workspace that has not configured its own SMTP. Nine of ten
 *     live workspaces are in that state.
 *
 * Secret handling follows the operator-password rules used by the Stripe
 * settings screen: the password is `type="password"`, blank means unchanged,
 * the stored value is never re-rendered (masked tail only), and the audit entry
 * records THAT it changed, never what to.
 *
 * Access control is the EnsureSuperAdmin middleware on the route group.
 */
class MailSettingsController extends Controller
{
    public function edit(): View
    {
        return view('central.admin.mail-settings.form', [
            'setting' => $this->setting(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = $this->setting();

        $data = $request->validate([
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'string', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:255'],

            // Blank means "leave the stored password alone" - the form renders a
            // masked placeholder, so saving the page unmodified must not wipe it.
            'password' => ['nullable', 'string', 'max:255'],

            /*
             * Required whenever the mailer is switched on. An empty From leaves
             * Laravel's hello@example.com in the envelope, which fails SPF at
             * every serious receiver: the mail leaves and lands in spam, which
             * is harder to diagnose than not sending at all.
             */
            'from_address' => ['nullable', 'email', 'max:255', 'required_with:host'],
            'from_name' => ['nullable', 'string', 'max:255'],
        ], [
            'from_address.required_with' => 'A from address is required, or the mail will fail SPF and be junked.',
        ]);

        $before = $this->snapshot($setting);

        $setting->mergeCredentials([
            'host' => $data['host'] ?? null,
            'port' => $data['port'] ?? null,
            'encryption' => $data['encryption'] ?? null,
            'username' => $data['username'] ?? null,
            'password' => $data['password'] ?? null,
        ]);

        $setting->from_address = $data['from_address'] ?? $setting->from_address;
        $setting->from_name = $data['from_name'] ?? $setting->from_name;
        $setting->is_enabled = $request->boolean('is_enabled');
        $setting->updated_by = Auth::guard('super_admin')->id();
        $setting->save();

        AuditLog::record('mail_settings.updated', [
            'target_type' => PlatformMailSetting::class,
            'target_id' => (string) $setting->id,
            'before' => $before,
            // Which fields were supplied, never their values.
            'after' => $this->snapshot($setting) + [
                'fields_changed' => array_values(array_filter(
                    array_keys($data),
                    fn ($k) => filled($data[$k] ?? null)
                )),
            ],
            'description' => 'Platform mail settings saved ('
                .($setting->is_enabled ? 'enabled' : 'disabled').').',
        ]);

        return redirect()->route('central.admin.mail-settings.edit')
            ->with('status', $setting->isUsable()
                ? 'Saved. Workspaces without their own SMTP will now send over this account.'
                : 'Saved, but not usable yet - host, username, password and a from address are all required.');
    }

    /**
     * Actually send a message with the saved credentials.
     *
     * A "test" that only checks fields are non-empty proves nothing; the failure
     * modes that matter here are a wrong password, a blocked port and a rejected
     * sender, all of which only appear when a real SMTP session is opened.
     */
    public function test(Request $request): RedirectResponse
    {
        $setting = $this->setting();

        if (! $setting->isUsable()) {
            return back()->with('error',
                'Fill in host, username, password and a from address first, and switch it on.');
        }

        $to = $request->validate([
            'test_recipient' => ['required', 'email'],
        ])['test_recipient'];

        /*
         * Applied to config for this request only. The settings are normally
         * installed by IntegrationConfigTenancyBootstrapper on a tenant switch,
         * which never happens on a central operator route - so without this the
         * test would send over whatever central config happens to hold.
         */
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => $setting->mailerConfig(),
            'mail.from.address' => $setting->from_address,
            'mail.from.name' => $setting->from_name ?: 'Kafaat',
            'mail.reply_to.address' => null,
            'mail.reply_to.name' => null,
        ]);

        Mail::forgetMailers();

        try {
            Mail::raw(
                "This is a test message from Kafaat.\n\n"
                .'If you received it, the platform mail account is working, and workspaces '
                .'without their own SMTP will send over it.',
                fn ($m) => $m->to($to)->subject('Kafaat mail test')
            );
        } catch (Throwable $e) {
            // The operator gets the real reason - they are the one who can fix
            // it, and "sending failed" would send them hunting.
            return back()->with('error', 'Could not send: '.$e->getMessage());
        } finally {
            Mail::forgetMailers();
        }

        AuditLog::record('mail_settings.tested', [
            'target_type' => PlatformMailSetting::class,
            'target_id' => (string) $setting->id,
            'after' => ['recipient' => $to],
            'description' => 'Platform mail test sent to '.$to.'.',
        ]);

        return back()->with('status', "Test message sent to {$to}. "
            .'If it does not arrive, check spam - that would mean SPF or DKIM is not aligned for '
            .$setting->from_address.'.');
    }

    /**
     * The single settings row, created on first view.
     *
     * firstOrCreate rather than a seeder, matching the Stripe screen: the page
     * must work on a fresh install with no seed data.
     */
    private function setting(): PlatformMailSetting
    {
        return PlatformMailSetting::current()
            ?? PlatformMailSetting::create(['is_enabled' => false]);
    }

    /**
     * Audit-safe view of the row: state, never secrets.
     */
    private function snapshot(PlatformMailSetting $setting): array
    {
        return [
            'is_enabled' => $setting->is_enabled,
            'from_address' => $setting->from_address,
            'from_name' => $setting->from_name,
            'host' => $setting->credential('host'),
            'username' => $setting->credential('username'),
            'password_set' => filled($setting->credential('password')),
            'usable' => $setting->isUsable(),
        ];
    }
}
