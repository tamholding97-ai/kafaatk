<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign-in for platform operators. CENTRAL domain only.
 *
 * Authenticates on the `super_admin` guard against the central `super_admins`
 * table - never the tenant `users` table, which does not exist in the central
 * database and must never be reachable from here.
 *
 * This existed nowhere before: EnsureSuperAdmin required an authenticated
 * operator, but nothing could ever authenticate one, so the panel was
 * unreachable in a browser and only testable by calling setUser() directly.
 */
class OperatorAuthController extends Controller
{
    /** Attempts allowed per email+IP before lockout. */
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function show(): View|RedirectResponse
    {
        if (Auth::guard('super_admin')->check()) {
            return redirect()->route('central.admin.ui.dashboard');
        }

        return view('central.admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        /*
         * Throttled per email+IP. The operator panel is the single most
         * valuable credential on the platform - it can read every tenant's
         * billing state and issue impersonation links - so an unthrottled form
         * on a public hostname is not acceptable.
         */
        $key = 'operator-login:'.strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '
                    .ceil(RateLimiter::availableIn($key) / 60).' minute(s).',
            ]);
        }

        if (! Auth::guard('super_admin')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            // Deliberately does not distinguish "no such operator" from "wrong
            // password": either answer tells an attacker which emails are real.
            throw ValidationException::withMessages([
                'email' => 'Those credentials do not match our records.',
            ]);
        }

        $admin = Auth::guard('super_admin')->user();

        if (! $admin->is_active) {
            Auth::guard('super_admin')->logout();

            throw ValidationException::withMessages([
                'email' => 'This operator account is disabled.',
            ]);
        }

        RateLimiter::clear($key);

        // Prevents session fixation: the pre-login session id must not survive
        // into an authenticated session.
        $request->session()->regenerate();

        AuditLog::record('operator.login', [
            'target_type' => $admin::class,
            'target_id' => (string) $admin->id,
            'after' => ['email' => $admin->email, 'ip' => $request->ip()],
        ]);

        return redirect()->intended(route('central.admin.ui.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $admin = Auth::guard('super_admin')->user();

        if ($admin) {
            AuditLog::record('operator.logout', [
                'target_type' => $admin::class,
                'target_id' => (string) $admin->id,
                'after' => ['email' => $admin->email],
            ]);
        }

        Auth::guard('super_admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('central.admin.login');
    }
}
