<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Services\Tenancy\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Per-tenant database backups, written OUTSIDE the web root.
 *
 * The shipped backup path was public_path('database-backups') - inside the
 * document root, with a filename whose only entropy is a six-digit time of day
 * (docs/tenancy-audit.md §18). Under database-per-tenant that would put every
 * customer's employees, salaries and password hashes one guessable URL away.
 *
 * This writes to storage/app/backups/tenants/<tenant>/ instead, which is not
 * web-served, and takes one dump PER TENANT so a restore can target a single
 * customer without touching anyone else - the property a shared dump can never
 * offer.
 *
 * Failures are isolated and reported per tenant, for the same reason as
 * TenantsMigrateAll: a backup run that stops at the first error silently
 * leaves every later tenant unprotected.
 */
class TenantsBackup extends Command
{
    protected $signature = 'tenants:backup
        {--tenant=* : Limit to specific tenant ids}
        {--keep=14 : How many backups to retain per tenant}';

    protected $description = 'Back up each tenant database to a non-web-served path';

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

        $succeeded = [];
        $failed = [];

        /*
         * CENTRAL FIRST, and it is not optional.
         *
         * kafaat_central holds who the customers are, what they have paid, and
         * the encrypted Stripe / mail / Firebase credentials. Without it a pile
         * of tenant_*.sql files is close to unusable: nothing says which
         * database belongs to which company, on which plan, having paid what.
         *
         * Counted alongside the tenants so a central failure makes the whole
         * run report failure - a night where only the central dump failed must
         * not look like a successful backup.
         */
        try {
            $centralPath = $this->backupCentral();
            $this->pruneCentral();

            $succeeded[] = 'central';
            $this->line('  <fg=green>ok</>      central -> '.basename($centralPath));
        } catch (Throwable $e) {
            $failed['central'] = $e->getMessage();
            $this->line('  <fg=red>FAILED</>  central: '.$e->getMessage());

            Log::error('Central backup failed', ['error' => $e->getMessage()]);
        }

        foreach ($tenants as $tenant) {
            try {
                $path = $this->backup($tenant);
                $this->prune($tenant);

                $succeeded[] = $tenant->id;
                $this->line("  <fg=green>ok</>      {$tenant->id}  ".
                    $this->humanSize(filesize($path)));
            } catch (Throwable $e) {
                $failed[$tenant->id] = $e->getMessage();
                $this->line("  <fg=red>FAILED</>  {$tenant->id}: ".$e->getMessage());

                Log::error('Tenant backup failed', [
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->newLine();

        if ($failed !== []) {
            $this->error(count($failed).' of '.$tenants->count().' backup(s) FAILED:');
            foreach ($failed as $id => $msg) {
                $this->error("  {$id}: {$msg}");
            }

            return self::FAILURE;
        }

        $this->info('Backed up '.count($succeeded).' tenant(s) to '.$this->root());

        return self::SUCCESS;
    }

    private function backup(Tenant $tenant): string
    {
        $database = TenantProvisioner::databaseNameFor($tenant->id);
        $dir = $this->directoryFor($tenant);

        File::ensureDirectoryExists($dir, 0700);

        $path = $dir.'/'.$database.'_'.now()->format('Y-m-d_His').'.sql';

        $config = config('database.connections.tenant_template');

        // Credentials go via the environment, never on the command line -
        // argv is world-readable in `ps` on a shared host.
        $process = new Process([
            'mysqldump',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--single-transaction',   // consistent snapshot without locking
            '--quick',
            '--routines',
            '--result-file='.$path,
            $database,
        ], env: ['MYSQL_PWD' => $config['password']], timeout: 1800);

        $process->run();

        if (! $process->isSuccessful()) {
            // Never leave a truncated dump that looks like a valid backup.
            if (file_exists($path)) {
                unlink($path);
            }

            throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'mysqldump failed');
        }

        chmod($path, 0600);

        return $path;
    }

    /**
     * Dump the central database.
     *
     * Same shape as a tenant dump - credentials via the environment, single
     * transaction, 0600, deleted rather than left truncated on failure - but
     * reads the `central` connection rather than the tenant template.
     */
    private function backupCentral(): string
    {
        $config = config('database.connections.central');
        $database = $config['database'];

        $dir = $this->root().'/_central';
        File::ensureDirectoryExists($dir, 0700);

        $path = $dir.'/'.$database.'_'.now()->format('Y-m-d_His').'.sql';

        $process = new Process([
            'mysqldump',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--single-transaction',
            '--quick',
            '--routines',
            '--result-file='.$path,
            $database,
        ], env: ['MYSQL_PWD' => $config['password']], timeout: 1800);

        $process->run();

        if (! $process->isSuccessful()) {
            if (file_exists($path)) {
                unlink($path);
            }

            throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'mysqldump failed');
        }

        chmod($path, 0600);

        return $path;
    }

    private function pruneCentral(): void
    {
        $keep = max(1, (int) $this->option('keep'));

        collect(glob($this->root().'/_central/*.sql'))
            ->sortDesc()
            ->values()
            ->slice($keep)
            ->each(fn ($f) => @unlink($f));
    }

    /**
     * Retention is per tenant, so one busy customer cannot age out another's
     * history.
     */
    private function prune(Tenant $tenant): void
    {
        $keep = max(1, (int) $this->option('keep'));

        $files = collect(glob($this->directoryFor($tenant).'/*.sql'))
            ->sortDesc()
            ->values();

        $files->slice($keep)->each(fn ($f) => @unlink($f));
    }

    private function root(): string
    {
        // storage/, not public/. Nothing under here is web-served.
        return storage_path('app/backups/tenants');
    }

    private function directoryFor(Tenant $tenant): string
    {
        return $this->root().'/'.$tenant->id;
    }

    private function humanSize(int|false $bytes): string
    {
        if ($bytes === false) {
            return 'unknown';
        }

        return $bytes > 1048576
            ? round($bytes / 1048576, 1).' MB'
            : round($bytes / 1024).' KB';
    }
}
