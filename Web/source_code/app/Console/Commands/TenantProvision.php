<?php

namespace App\Console\Commands;

use App\Services\Tenancy\TenantProvisioner;
use Illuminate\Console\Command;

/**
 * Provision a tenant database from the generated baseline.
 *
 * Intended for local/staging use and for the super-admin panel to shell out to
 * during Phase 6. The queued provisioning job will call TenantProvisioner
 * directly rather than this command.
 */
class TenantProvision extends Command
{
    protected $signature = 'tenant:provision
        {tenant : Tenant identifier, e.g. acme (becomes database tenant_acme)}
        {--company= : Company name}
        {--email= : Company contact email}
        {--phone= : Company contact phone}
        {--branch= : Main branch name (default: Head Office)}
        {--admin-name= : First admin display name}
        {--admin-email= : First admin login email (required)}
        {--admin-password= : First admin password (generated if omitted)}';

    protected $description = 'Create and seed a new tenant database';

    public function handle(TenantProvisioner $provisioner): int
    {
        $tenant = $this->argument('tenant');

        if (! $this->option('admin-email')) {
            $this->error('--admin-email is required.');

            return self::FAILURE;
        }

        $this->info("Provisioning tenant [{$tenant}] -> ".TenantProvisioner::databaseNameFor($tenant));

        try {
            $result = $provisioner->provision($tenant, array_filter([
                'company_name' => $this->option('company'),
                'email' => $this->option('email'),
                'phone' => $this->option('phone'),
                'branch_name' => $this->option('branch'),
                'admin_name' => $this->option('admin-name'),
                'admin_email' => $this->option('admin-email'),
                'admin_password' => $this->option('admin-password'),
            ]));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Database : '.$result['database']);
        $this->info('Admin    : '.$result['admin_email']);

        if ($result['admin_password']) {
            $this->warn('Generated password (shown once): '.$result['admin_password']);
        }

        return self::SUCCESS;
    }
}
