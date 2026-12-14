<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Run an artisan command once per tenant, inside that tenant's context.
 *
 * The scheduler previously invoked commands ONCE, globally, with tenancy
 * disabled in console - so `app:user-status-check` executed every company's
 * terminations, resignations and promotions in a single pass, and one bad row
 * aborted the run for every tenant downstream (docs/tenancy-audit.md §8.1).
 * For employment-status and payroll work that is the most dangerous shape a
 * scheduled task can have.
 *
 * This runs each tenant separately and, critically, ISOLATES FAILURES: a
 * tenant that throws is reported and the run continues with the next one.
 * Nothing is skipped silently - the summary lists every failure and the
 * command exits non-zero so the scheduler surfaces it.
 *
 * stancl ships `tenants:run`, but it halts the whole run on the first
 * exception and gives no per-tenant reporting, which is the property that
 * matters most here.
 */
class TenantsRun extends Command
{
    /**
     * The argument is `target`, not `command`: every Artisan command already
     * defines a built-in `command` argument (the command's own name), and
     * redeclaring it throws "An argument with name command already exists".
     */
    protected $signature = 'tenants:run-each
        {target : The artisan command to run for each tenant}
        {--tenant=* : Limit to specific tenant ids}
        {--skip-inactive : Skip tenants that are not active}';

    protected $description = 'Run an artisan command once per tenant, isolating failures';

    public function handle(): int
    {
        $command = $this->argument('target');

        $query = Tenant::query()
            ->where('provisioning_status', 'completed')
            ->orderBy('id');

        if ($ids = $this->option('tenant')) {
            $query->whereIn('id', $ids);
        }

        if ($this->option('skip-inactive')) {
            $query->where('status', Tenant::STATUS_ACTIVE);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('No tenants matched; nothing to run.');

            return self::SUCCESS;
        }

        $this->info("Running [{$command}] for {$tenants->count()} tenant(s).");

        $failures = [];

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                // Let the inner command buffer its own output rather than
                // handing it $this->output. Passing our output interface down
                // redirects the capture buffer, so a caller using
                // Artisan::output() gets the inner command's (usually empty)
                // buffer instead of this command's per-tenant ok/FAILED lines.
                Artisan::call($command);

                $this->line("  ok      {$tenant->id}");
            } catch (Throwable $e) {
                // Isolate: one tenant's bad data must never stop the others.
                $failures[$tenant->id] = $e->getMessage();
                $this->error("  FAILED  {$tenant->id}: ".$e->getMessage());
            } finally {
                tenancy()->end();
            }
        }

        if ($failures) {
            $this->newLine();
            $this->error(count($failures).' of '.$tenants->count().' tenant(s) failed:');
            foreach ($failures as $tenantId => $message) {
                $this->error("  {$tenantId}: {$message}");
            }

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("All {$tenants->count()} tenant(s) completed.");

        return self::SUCCESS;
    }
}
