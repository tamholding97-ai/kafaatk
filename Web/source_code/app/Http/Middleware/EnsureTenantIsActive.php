<?php

namespace App\Http\Middleware;

use App\Models\Central\PlatformSetting;
use App\Models\Central\Tenant;
use Closure;
use Illuminate\Http\Request;

/**
 * A workspace that is not paying stops working. Completely.
 *
 * This replaces EnsureTenantCanWrite, which blocked only POST/PUT/PATCH/DELETE
 * and deliberately preserved reads so a lapsed customer could still export
 * records they may be legally required to retain. That is a defensible policy;
 * it is not the one chosen here. The requirement is explicit: nobody - employee
 * or administrator, web or mobile - can do anything until the account is
 * settled.
 *
 * Consequences that follow from that, and are intended:
 *
 *  - GET is blocked too, so the login page itself is unreachable. A locked
 *    workspace cannot be signed into at all.
 *  - The mobile API shares the `tenant` middleware group, so the app is covered
 *    by the same code. There is no second implementation to drift.
 *  - DATA IS NEVER TOUCHED. Suspension withdraws access; every row remains, and
 *    paying restores everything by a status change alone.
 *
 * Recovery is deliberately NOT self-service from inside the workspace: an
 * operator reactivates, or the customer pays through the central checkout at
 * kafaatk.com, which is not behind this middleware.
 */
class EnsureTenantIsActive
{
    /**
     * Paths that stay reachable on a locked workspace.
     *
     * Only the impersonation redemption link, so an operator can still get in
     * to investigate what is wrong with an account they have just been called
     * about. It is single-use, short-lived and audited.
     */
    private const ALWAYS_ALLOWED = [
        'impersonate/*',
    ];

    /** Methods treated as writes when enforcement is set to writes-only. */
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, Closure $next)
    {
        $tenant = tenant();

        // No tenant resolved is not this middleware's problem - EnsureTenantContext
        // fails closed on that before we get here.
        if (! $tenant instanceof Tenant) {
            return $next($request);
        }

        if ($request->is(self::ALWAYS_ALLOWED)) {
            return $next($request);
        }

        /*
         * How hard to enforce is an operator decision, set in the console.
         *
         * `off` short-circuits before the status lookup, so switching
         * enforcement off also removes the per-request central query.
         */
        $mode = PlatformSetting::enforcement();

        if ($mode === PlatformSetting::ENFORCE_OFF) {
            return $next($request);
        }

        if ($mode === PlatformSetting::ENFORCE_WRITES
            && ! in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        /*
         * Re-read the status instead of trusting the in-memory model.
         *
         * Tenancy::initialize() returns early when the same tenant key is
         * already initialised, so it keeps the Tenant instance resolved earlier
         * in the process. Under PHP-FPM that is one request and harmless, but in
         * a queue worker or under Octane the object can be minutes old - long
         * enough for a workspace to have been suspended (still working) or
         * reactivated (still locked out after paying).
         */
        $current = Tenant::find($tenant->getTenantKey()) ?? $tenant;

        if ($current->isUsable()) {
            return $next($request);
        }

        return $this->refuse($request, $current);
    }

    /**
     * A raw 402 is useless to the person holding the phone.
     *
     * The API gets a structured body with a stable `code` the mobile app can
     * switch on; a browser gets a branded page explaining what happened and
     * that nothing has been deleted.
     */
    private function refuse(Request $request, Tenant $tenant)
    {
        $writesOnly = PlatformSetting::enforcement() === PlatformSetting::ENFORCE_WRITES;

        $message = $writesOnly
            ? 'This workspace is suspended because the subscription is not active. '
                .'You can still read and export your records, but nothing can be changed '
                .'until the account is settled.'
            : 'This workspace is suspended because the subscription is not active. '
                .'No data has been deleted. Please contact your administrator to restore access.';

        if ($request->expectsJson() || $request->is('api/*')) {
            // Aborting via HttpException would render the HTML error view for
            // some clients; the app needs a predictable JSON shape.
            abort(response()->json([
                'success' => false,
                'code' => 'workspace_suspended',
                'message' => $message,
            ], 402));
        }

        abort(response()->view('errors.workspace-suspended', [
            'workspace' => $tenant->name ?: $tenant->getTenantKey(),
            'rootDomain' => config('tenancy_domains.root'),
        ], 402));
    }
}
