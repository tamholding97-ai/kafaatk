<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Backstop: a request to a tenant host must have tenancy initialised.
 *
 * Deliberately registered on the global `web` group rather than the `tenant`
 * group. EnsureTenantContext already makes this assertion, but it only runs
 * INSIDE the `tenant` group - so it protects exactly the routes that remembered
 * to ask for protection, and no others.
 *
 * That gap was not hypothetical. All six addon modules registered their routes
 * with `Route::middleware('web')` and no tenancy, so every request to
 * /award/*, /documents/*, /bulletins and /employee-performance ran against the
 * CENTRAL connection. It produced 90 production 500s
 * (`Table 'kafaat_central.users' doesn't exist`) rather than a data leak only
 * because those tables happen not to exist centrally. That is luck, not design:
 * the same mistake on a table name the central database DOES have would have
 * read or written the wrong database silently.
 *
 * The Addon Manager installs new modules from an uploaded ZIP at runtime, so
 * "review every new module's RouteServiceProvider" is not a control we can
 * rely on. This is.
 *
 * Cost of being wrong in each direction shaped the logic below: refusing a
 * legitimate central request breaks the marketing site and the operator
 * console, so central hosts pass untouched and the check is narrow.
 */
class RequireTenancyOnTenantHost
{
    public function handle(Request $request, Closure $next)
    {
        // Central hosts legitimately run without tenancy: the landing page, the
        // signup flow, the operator console, the checkout page and the gateway
        // webhooks all live there. Matched the same way stancl matches them, so
        // the two cannot disagree.
        if (in_array($request->getHost(), (array) config('tenancy.central_domains', []), true)) {
            return $next($request);
        }

        // Identification middleware ran and resolved a tenant.
        if (tenancy()->initialized) {
            return $next($request);
        }

        /*
         * A non-central host with no tenancy. Either the route forgot the
         * `tenant` middleware group, or the host matches no domain at all.
         *
         * Aborts in both cases. There is deliberately no fallback to a default
         * tenant, the first tenant, or the central database - the same rule
         * EnsureTenantContext follows, for the same reason.
         *
         * NotFoundHttpException rather than a 500: it renders the branded
         * "workspace not found" page via bootstrap/app.php, which is the right
         * answer for an unknown subdomain and an honest one for a
         * misconfigured route.
         */
        throw new NotFoundHttpException(
            'No tenancy initialised for host ['.$request->getHost().']. '
            .'If this host is a workspace, the route is missing the `tenant` middleware group.'
        );
    }
}
