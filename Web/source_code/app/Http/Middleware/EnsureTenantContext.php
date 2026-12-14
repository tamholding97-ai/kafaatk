<?php

namespace App\Http\Middleware;

use App\Models\Central\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Fail-closed assertion that a tenant is actually initialised.
 *
 * Runs AFTER stancl's identification middleware, as the last line of defence.
 * The behaviour it exists to prevent is the one the original codebase shipped
 * with: getCompanyId() resolved an unknown host to `Company::first()`, so a
 * request that matched no tenant was silently served the first tenant's data.
 *
 * Every branch here aborts. There is deliberately no fallback to a default
 * tenant, the first tenant, or the central database.
 */
class EnsureTenantContext
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = tenant();

        // No tenancy initialised. Either the identification middleware is
        // missing from this route group, or the host matched no domain.
        if (! $tenant instanceof Tenant) {
            throw new NotFoundHttpException(
                'No tenant resolved for host ['.$request->getHost().'].'
            );
        }

        // Provisioning failed or never finished: the database may be absent or
        // half-built. Serving it would produce confusing partial data.
        if ($tenant->provisioning_status !== 'completed') {
            throw new ServiceUnavailableHttpException(
                null,
                'Tenant ['.$tenant->id.'] is not ready (provisioning: '.$tenant->provisioning_status.').'
            );
        }

        // Archived tenants keep their data but lose access entirely.
        if ($tenant->status === Tenant::STATUS_ARCHIVED) {
            throw new NotFoundHttpException('Tenant ['.$tenant->id.'] is archived.');
        }

        return $next($request);
    }
}
