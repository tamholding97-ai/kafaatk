<?php

namespace App\Jobs\Tenancy;

use App\Models\Central\Tenant;
use App\Services\Tenancy\TenantProvisioner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Builds a tenant's schema from the generated baseline.
 *
 * Replaces stancl's Jobs\MigrateDatabase in the TenantCreated pipeline. The
 * migrator cannot build a tenant here: this application has no core migrations
 * (database/migrations holds CENTRAL migrations only), and the 62-table schema
 * exists as a generated SQL baseline. See database/schema/README.md.
 *
 * stancl's CreateDatabase job runs before this one and creates the empty
 * database, so TenantProvisioner finds it present and empty - which is exactly
 * the precondition it asserts.
 */
class BuildTenantDatabase implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public Tenant $tenant) {}

    public function handle(TenantProvisioner $provisioner): void
    {
        $this->tenant->forceFill(['provisioning_status' => 'running'])->save();

        try {
            $result = $provisioner->provision($this->tenant->id, [
                'company_name' => $this->tenant->name,
                'email' => $this->tenant->admin_email,
                'phone' => $this->tenant->phone,
                'branch_name' => $this->tenant->branch_name,
                'admin_name' => $this->tenant->admin_name,
                'admin_email' => $this->tenant->admin_email,
                'admin_password' => $this->tenant->admin_password,

                // Drives the first admin's attendance configuration and the
                // default shift's UTC conversion. Without it every workspace
                // was configured as UTC regardless of what the customer chose
                // at signup.
                'timezone' => $this->tenant->timezone,
            ]);

            $this->tenant->forceFill([
                'provisioning_status' => 'completed',
                'provisioned_at' => now(),
                'status' => Tenant::STATUS_ACTIVE,
            ]);

            $this->scrubSignupSecrets();

            $this->tenant->save();

            /*
             * Route publishing deliberately does NOT happen here.
             *
             * This job runs inside the TenantCreated pipeline, which fires from
             * Tenant::create() - and the tenant's DOMAIN row is created by the
             * caller immediately afterwards. So at this point the tenant has no
             * hostname yet, and tenants:sync-routes would publish a router set
             * that omits the tenant it was called for. That is exactly what
             * happened: a new workspace provisioned cleanly but had no Traefik
             * router and no certificate, so it was unreachable until the hourly
             * reconciler ran up to an hour later.
             *
             * The sync now belongs to whoever creates the domain - see
             * TenantSignupController::publishRoutes().
             */

            // The generated password must reach the operator exactly once and
            // must never be persisted. Phase 3 replaces this with an emailed
            // set-password link; until then it is surfaced for the caller.
            if ($result['admin_password']) {
                $this->tenant->setAttribute('generated_admin_password', $result['admin_password']);
            }
        } catch (Throwable $e) {
            $this->tenant->forceFill(['provisioning_status' => 'failed']);
            $this->scrubSignupSecrets();
            $this->tenant->save();

            Log::error('Tenant provisioning failed', [
                'tenant_id' => $this->tenant->id,
                'error' => $e->getMessage(),
            ]);

            // Rethrow so the pipeline halts and the failure is visible in the
            // central failed_jobs table rather than silently leaving a tenant
            // that looks created but has no schema.
            throw $e;
        }
    }

    /**
     * Remove the signup credentials from the tenant record.
     *
     * The Tenant model uses VirtualColumn: any attribute that is not a declared
     * custom column is folded into the `data` JSON blob and persisted. So
     * passing `admin_password` through Tenant::create() writes the PLAINTEXT
     * signup password into the central `tenants` table, where it would sit
     * indefinitely - readable by anything with central database access, and
     * captured by every central backup.
     *
     * They exist only to hand off to TenantProvisioner, so they are cleared as
     * soon as provisioning has run - on failure as well as success.
     */
    private function scrubSignupSecrets(): void
    {
        foreach (['admin_password', 'admin_name', 'phone'] as $key) {
            unset($this->tenant->$key);
        }
    }
}
