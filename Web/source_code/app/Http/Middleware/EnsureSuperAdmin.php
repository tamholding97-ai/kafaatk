<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gate for the operator panel at kafaatk.com/admin.
 *
 * Three separate checks, in order, and every one aborts:
 *
 *  1. The request must be on a CENTRAL host. The panel can read every tenant's
 *     billing state, so serving it from a tenant subdomain would put a
 *     cross-tenant surface inside a customer's own origin - shared cookies,
 *     shared CSRF, shared everything.
 *  2. Tenancy must NOT be initialised. If a tenant is active the default
 *     connection points at that tenant's database, and panel queries would
 *     silently read the wrong place.
 *  3. The `super_admin` guard must have an active user. Deliberately its own
 *     guard: a tenant employee session must never satisfy this, no matter how
 *     the session is manipulated.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $centralHosts = config('tenancy.central_domains', []);

        if (! in_array($request->getHost(), $centralHosts, true)) {
            // 404, not 403: do not confirm the panel exists to someone probing
            // a tenant subdomain for it.
            throw new NotFoundHttpException;
        }

        if (tenancy()->initialized) {
            throw new AccessDeniedHttpException('The operator panel cannot run inside a tenant context.');
        }

        $admin = Auth::guard('super_admin')->user();

        if (! $admin) {
            // A browser gets the sign-in form; an API client gets 403. Without
            // this a logged-out operator saw a bare "access denied" page with
            // no way to authenticate from it.
            return $this->refuse($request, 'Operator authentication required.');
        }

        if (! $admin->is_active) {
            // Disabled mid-session: drop the session as well as refusing, so
            // access ends immediately rather than at the next login.
            Auth::guard('super_admin')->logout();

            return $this->refuse($request, 'This operator account is disabled.');
        }

        return $next($request);
    }

    /**
     * Redirect a browser to the operator sign-in page; refuse anything else.
     *
     * Kept as a redirect rather than a 401 challenge so the panel behaves like
     * a normal web app, and `redirect()->intended()` returns the operator to the
     * page they were trying to reach.
     */
    private function refuse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            throw new AccessDeniedHttpException($message);
        }

        return redirect()->guest(route('central.admin.login'))->with('error', $message);
    }
}
