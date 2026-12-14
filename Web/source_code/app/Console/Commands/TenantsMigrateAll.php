<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Applies pending migrations to EVERY tenant database, reporting per tenant.
 *
 * Database-per-tenant means a release is N migrations, not one, and the failure
 * mode that matters is a PARTIAL rollout: some tenants on the new schema, some
 * on the old, and no record of which. So this command:
 *
 *   - continues past a failing tenant instead of aborting the fleet,
 *   - reports every tenant individually and exits non-zero if any failed,
 *   - never stops at the first error, because the tenants after it are the
 *     ones that would otherwise be silently skipped.
 *
 * stancl ships `tenants:migrate`, but it halts the whole run on the first
 * exception - which is exactly the behaviour that produces a half-migrated
 * fleet nobody can enumerate.
 *
 * Tenant schemas are NOT built by the migrator (see database/schema/README.md);
 * this applies incremental changes on top of the generated baseline.
 */
class TenantsMigrateAll extends Command
{
    protected $signature = 'tenants:migrate-all
        {--tenant=* : Limit to specific tenant ids}
        {--pretend : Show the SQL without running it}
        {--dry-run : Report which tenants have pending migrations, change nothing}
        {--step : Force each migration into its own batch, so rollback is granular}';

    protected $description = 'Run pending migrations for every tenant, isolating and reporting per-tenant failures';

    public function handle(): int
    {
        $tenants = Tenant::query()
            ->where('provisioning_status', 'completed')
            ->when($this->option('tenant'), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        if ($tenants->isEmpty()) {
            $this->warn('No provisioned tenants matched.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            return $this->reportPending($tenants);
        }

        $this->info("Migrating {$tenants->count()} tenant database(s).");
        $this->newLine();

        $succeeded = [];
        $failed = [];

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                /*
                 * Refuse to migrate a tenant whose database is not there.
                 *
                 * Laravel's `migrate` CREATES a missing MySQL database rather
                 * than failing, so without this a workspace whose database had
                 * been lost, renamed, or never provisioned would be handed a
                 * brand new EMPTY one - and the command would report `ok`. The
                 * operator's next signal would be a customer reporting that all
                 * their data is gone.
                 *
                 * A missing tenant database is an alarm, not a task.
                 */
                $expected = 'tenant_'.$tenant->id;

                $exists = DB::connection('central')->selectOne(
                    'SELECT COUNT(*) AS c FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?',
                    [$expected]
                );

                if ((int) ($exists->c ?? 0) === 0) {
                    throw new RuntimeException(
                        "database [{$expected}] does not exist - refusing to create it"
                    );
                }

                Artisan::call('migrate', array_filter([
                    '--force' => true,
                    '--path' => 'database/migrations/tenant',
                    '--pretend' => $this->option('pretend') ?: null,
                    '--step' => $this->option('step') ?: null,
                ]));

                $succeeded[] = $tenant->id;
                $this->line("  <fg=green>ok</>      {$tenant->id}");
            } catch (Throwable $e) {
                // Isolate. The tenants after this one are the whole reason
                // this command exists.
                $failed[$tenant->id] = $e->getMessage();
                $this->line("  <fg=red>FAILED</>  {$tenant->id}: ".$e->getMessage());

                Log::error('Tenant migration failed', [
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
            } finally {
                tenancy()->end();
            }
        }

        return $this->summarise($succeeded, $failed);
    }

    /**
     * Which tenants would change, without changing anything. Worth running
     * before any release: it turns "will this migration work" into a question
     * with an answer per tenant.
     */
    private function reportPending($tenants): int
    {
        $rows = [];

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                $ran = DB::table('migrations')->pluck('migration')->all();
                $files = collect(glob(database_path('migrations/tenant/*.php')))
                    ->map(fn ($f) => basename($f, '.php'))->all();
                $pending = array_values(array_diff($files, $ran));

                $rows[] = [$tenant->id, count($pending), implode(', ', array_slice($pending, 0, 3))];
            } catch (Throwable $e) {
                $rows[] = [$tenant->id, 'ERROR', $e->getMessage()];
            } finally {
                tenancy()->end();
            }
        }

        $this->table(['Tenant', 'Pending', 'Next'], $rows);

        return self::SUCCESS;
    }

    private function summarise(array $succeeded, array $failed): int
    {
        $this->newLine();

        if ($failed === []) {
            $this->info('All '.count($succeeded).' tenant(s) migrated.');

            return self::SUCCESS;
        }

        // Loud, enumerated, and non-zero: a partial rollout must never look
        // like a success in CI or a deploy log.
        $this->error(count($failed).' of '.(count($succeeded) + count($failed)).' tenant(s) FAILED:');

        foreach ($failed as $tenantId => $message) {
            $this->error("  {$tenantId}: {$message}");
        }

        $this->newLine();
        $this->warn('The fleet is now PARTIALLY migrated. Migrated: '.
            (implode(', ', $succeeded) ?: 'none'));

        return self::FAILURE;
    }
}
