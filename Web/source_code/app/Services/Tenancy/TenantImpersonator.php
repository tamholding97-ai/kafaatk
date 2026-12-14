<?php

namespace App\Services\Tenancy;

use App\Models\Central\AuditLog;
use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use RuntimeException;
use Stancl\Tenancy\Features\UserImpersonation;

/**
 * Lets a super admin enter a tenant as one of its users, for support.
 *
 * Every impersonation is written to the central audit log BEFORE the token is
 * issued. Support access to payroll and attendance records has to be
 * accountable after the fact, and a log written afterwards is a log that can be
 * skipped by an early return or a thrown exception.
 *
 * Tokens are single-use and short-lived (stancl's UserImpersonation), so a
 * link that leaks from a browser history or a chat message is not a standing
 * key to a customer's data.
 */
class TenantImpersonator
{
    /**
     * Impersonation tokens expire quickly - support sessions are started
     * immediately, not queued up for later.
     */
    private const TOKEN_TTL_SECONDS = 60;

    /**
     * @return string the URL the operator should open to enter the tenant
     */
    public function start(SuperAdmin $admin, Tenant $tenant, int $userId, ?string $reason = null): string
    {
        if (! $admin->canImpersonate()) {
            throw new RuntimeException("Super admin [{$admin->email}] is not permitted to impersonate.");
        }

        if ($tenant->provisioning_status !== 'completed') {
            throw new RuntimeException("Tenant [{$tenant->id}] is not provisioned.");
        }

        // Resolve the target user inside the tenant's own database, so an id
        // from another tenant simply does not exist.
        $user = $tenant->run(fn () => \App\Models\User::find($userId));

        if (! $user) {
            throw new RuntimeException("User [{$userId}] does not exist in tenant [{$tenant->id}].");
        }

        // Written BEFORE the token is issued: if audit logging fails, no
        // impersonation happens.
        AuditLog::record('impersonate.start', [
            'super_admin_id' => $admin->id,
            'tenant_id' => $tenant->id,
            'target_type' => \App\Models\User::class,
            'target_id' => (string) $userId,
            'description' => $reason,
            'after' => [
                'user_email' => $user->email,
                'user_name' => $user->name,
                'expires_in_seconds' => self::TOKEN_TTL_SECONDS,
            ],
        ]);

        /*
         * Mint the token here; REDEEM it on the tenant domain.
         *
         * UserImpersonation::makeResponse() is the tenant-side handler - it
         * reads tenant(), logs the user in and returns a redirect. Calling it
         * from the central panel fails ("getTenantKey() on null", since no
         * tenancy is initialised centrally) and would be wrong even if it did
         * not: the operator's browser has to arrive at the tenant's own origin
         * to receive that session.
         *
         * So the panel returns a URL pointing at the tenant's redemption route
         * (see routes/web.php), which consumes the single-use token.
         */
        $token = tenancy()->impersonate($tenant, (string) $userId, '/', 'web');

        return 'https://'.$tenant->primaryDomain().'/impersonate/'.$token->token;
    }

    /**
     * Records the end of a support session. Paired with impersonate.start so
     * the audit trail shows how long an operator held tenant access.
     */
    public function end(SuperAdmin $admin, Tenant $tenant, int $userId): void
    {
        AuditLog::record('impersonate.end', [
            'super_admin_id' => $admin->id,
            'tenant_id' => $tenant->id,
            'target_type' => \App\Models\User::class,
            'target_id' => (string) $userId,
        ]);
    }
}
