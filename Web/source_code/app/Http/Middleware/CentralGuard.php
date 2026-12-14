<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pins the default authentication guard to `super_admin` on the central domain.
 *
 * The central database has no `users` table - employees live in tenant
 * databases. But the framework default guard is `web`, whose provider is
 * App\Models\User. So any central code path that reaches for Auth::check(),
 * Auth::user() or auth()->id() without naming a guard queries a table that
 * cannot exist here, and the request dies with
 * `Table 'kafaat_central.users' doesn't exist`.
 *
 * That is not hypothetical. It took down the public landing page: visitors who
 * still held a "remember me" cookie from the old single-tenant app - which was
 * served from this exact hostname - triggered SessionGuard::userFromRecaller(),
 * which queries the provider even with no active session. The result was a 500
 * for returning users and a 200 for everyone else, which is the most confusing
 * possible failure shape.
 *
 * Pinning the guard fixes the whole class: on central, "the authenticated user"
 * means the operator, read from the central `super_admins` table, and a tenant
 * credential can never be resolved here by any code path. It changes no
 * behaviour for the tenant app, which never runs this middleware.
 *
 * The stale cookie is also cleared, so the browser stops sending a credential
 * that can never be honoured on this domain.
 */
class CentralGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        /*
         * Restored afterwards because shouldUse() mutates the AuthManager
         * singleton, not the request. Under php-fpm the container is rebuilt
         * per request so a leak is invisible, but under Octane or a queue
         * worker the process is shared - and a central request would leave
         * `super_admin` as the default guard for every tenant request that
         * followed it in the same worker. That would silently break tenant
         * authentication in a way that only appears under load.
         */
        $previous = config('auth.defaults.guard');

        Auth::shouldUse('super_admin');

        try {
            $response = $next($request);
        } finally {
            Auth::shouldUse($previous);
        }

        /*
         * Expire the tenant-guard recaller cookie if the browser still sends
         * one for this host. It is a leftover from the pre-SaaS deployment and
         * is meaningless on the central domain: the `web` guard has no backing
         * table here, so the cookie can only ever cause errors.
         *
         * Cleared on the response rather than the request so it is removed from
         * the browser permanently instead of being ignored on every visit.
         */
        $recaller = Auth::guard('web')->getRecallerName();

        if ($request->cookies->has($recaller)) {
            $response->headers->clearCookie($recaller);
        }

        return $response;
    }
}
