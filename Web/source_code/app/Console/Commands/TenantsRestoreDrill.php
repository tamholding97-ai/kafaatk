<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Services\Tenancy\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Proves a tenant's backup can actually be restored.
 *
 * A backup nobody has restored is a hypothesis, not a backup. This restores the
 * most recent dump into a SCRATCH database and compares it against the live
 * tenant, so the answer to "can we recover this customer" is measured rather
 * than assumed.
 *
 * SAFETY - the live tenant database is never written to, and never dropped:
 *
 *   - the restore target NEVER begins with the tenant database prefix. Every
 *     tenant database is `tenant_<id>`; a drill database is
 *     `drilltmp_<id>_<timestamp>`, so the two namespaces cannot overlap,
 *   - assertScratchName() re-checks that suffix immediately before any DROP,
 *     so a bug that produced a live database name aborts instead of executing,
 *   - the only DROP in this class is of a database this command just created.
 */
class TenantsRestoreDrill extends Command
{
    protected $signature = 'tenants:restore-drill
        {tenant : Tenant id to drill}
        {--keep : Leave the restored copy in place for inspection}';

    protected $description = 'Restore a tenant backup into a scratch database and verify it against the live one';

    /**
     * Prefix for databases created by this drill.
     *
     * Deliberately NOT a suffix on the tenant database name. Tenant ids permit
     * underscores (App\Rules\AvailableSubdomain), so a customer could register
     * `acme__drill_1` and a suffix-based marker would then match their LIVE
     * database - and this command would drop it. A distinct prefix cannot
     * collide: tenant databases always start with `tenant_`.
     */
    private const SCRATCH_PREFIX = 'drilltmp_';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant');
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            $this->error("Unknown tenant [{$tenantId}].");

            return self::FAILURE;
        }

        $liveDb = TenantProvisioner::databaseNameFor($tenantId);
        $backup = $this->latestBackup($tenantId);

        if (! $backup) {
            $this->error("No backup found for [{$tenantId}]. Run tenants:backup first.");

            return self::FAILURE;
        }

        $scratchDb = self::SCRATCH_PREFIX.$tenantId.'_'.now()->format('YmdHis');

        $this->info("Tenant : {$tenantId}");
        $this->info('Backup : '.basename($backup).' ('.$this->age($backup).' old)');
        $this->info("Restore: {$scratchDb}");
        $this->newLine();

        try {
            $this->createScratch($scratchDb);
            $this->restoreInto($scratchDb, $backup);

            $result = $this->compare($liveDb, $scratchDb);

            $this->table(['Table', 'Live', 'Restored', 'Match'], $result['rows']);
            $this->newLine();

            if ($result['mismatches'] === 0) {
                $this->info("RESTORE VERIFIED: {$result['tables']} table(s) match the live database.");
            } else {
                // Not necessarily corruption - the live database moves on after
                // the dump is taken - but it MUST be looked at rather than
                // assumed benign.
                $this->warn("{$result['mismatches']} table(s) differ from live.");
                $this->warn('Expected if the tenant has been active since the backup; investigate if not.');
            }

            return $result['restored'] ? self::SUCCESS : self::FAILURE;
        } catch (Throwable $e) {
            $this->error('Drill failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if (! $this->option('keep')) {
                $this->dropScratch($scratchDb);
            } else {
                $this->warn("Left in place: {$scratchDb}");
            }
        }
    }

    private function latestBackup(string $tenantId): ?string
    {
        $files = glob(storage_path("app/backups/tenants/{$tenantId}/*.sql")) ?: [];

        if ($files === []) {
            return null;
        }

        rsort($files);

        return $files[0];
    }

    private function createScratch(string $database): void
    {
        $this->assertScratchName($database);

        DB::connection('central')->statement(
            "CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }

    private function restoreInto(string $database, string $backupPath): void
    {
        $config = config('database.connections.tenant_template');

        $handle = fopen($backupPath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("Cannot read backup [{$backupPath}].");
        }

        /*
         * No shell. The dump is streamed to mysql's stdin instead of using a
         * `< file` redirect.
         *
         * Two reasons: Process::fromShellCommandline()'s ${:VAR} placeholders
         * are not substituted by every shell (dash reports "Bad substitution"),
         * and an argv-array process has no shell metacharacter surface at all -
         * which matters because a database name reaches this command. Streaming
         * also avoids loading a multi-gigabyte dump into memory.
         */
        $process = new Process([
            'mysql',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            $database,
        ], null, ['MYSQL_PWD' => $config['password']], $handle, 1800);

        $process->run();

        fclose($handle);

        if (! $process->isSuccessful()) {
            throw new \RuntimeException(trim($process->getErrorOutput()) ?: 'mysql restore failed');
        }
    }

    /**
     * @return array{rows:array,tables:int,mismatches:int,restored:bool}
     */
    private function compare(string $liveDb, string $scratchDb): array
    {
        $counts = function (string $db): array {
            $tables = DB::connection('central')->select(
                'SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ?',
                [$db]
            );

            $out = [];
            foreach ($tables as $row) {
                $table = $row->t;
                $out[$table] = (int) DB::connection('central')
                    ->selectOne("SELECT COUNT(*) AS c FROM `{$db}`.`{$table}`")->c;
            }

            return $out;
        };

        $live = $counts($liveDb);
        $restored = $counts($scratchDb);

        $rows = [];
        $mismatches = 0;

        foreach ($live as $table => $liveCount) {
            $restoredCount = $restored[$table] ?? null;
            $match = $restoredCount === $liveCount;

            if (! $match) {
                $mismatches++;
            }

            // Only show tables that differ or hold data - a full 60-row table
            // of zeroes buries the signal.
            if (! $match || $liveCount > 0) {
                $rows[] = [
                    $table,
                    $liveCount,
                    $restoredCount ?? 'MISSING',
                    $match ? 'yes' : 'NO',
                ];
            }
        }

        return [
            'rows' => $rows,
            'tables' => count($restored),
            'mismatches' => $mismatches,
            // The drill succeeds if the backup produced a populated schema at
            // all; row drift against a live database is reported separately.
            'restored' => count($restored) > 0,
        ];
    }

    private function dropScratch(string $database): void
    {
        try {
            $this->assertScratchName($database);
            DB::connection('central')->statement("DROP DATABASE IF EXISTS `{$database}`");
        } catch (Throwable $e) {
            $this->error('Could not remove scratch database: '.$e->getMessage());
        }
    }

    /**
     * The last line of defence before any DROP.
     *
     * Checked immediately before execution rather than only at creation, so a
     * future refactor cannot route a live database name into dropScratch().
     */
    private function assertScratchName(string $database): void
    {
        if (! str_starts_with($database, self::SCRATCH_PREFIX)) {
            throw new \RuntimeException(
                "Refusing to operate on [{$database}]: not a drill scratch database."
            );
        }

        // Belt and braces: a tenant database can never carry the drill prefix,
        // but assert the negative too rather than rely on one condition.
        if (str_starts_with($database, (string) config('tenancy.database.prefix'))) {
            throw new \RuntimeException(
                "Refusing to operate on [{$database}]: that is a tenant database."
            );
        }
    }

    private function age(string $path): string
    {
        return now()->diffForHumans(
            \Illuminate\Support\Carbon::createFromTimestamp(filemtime($path)),
            ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]
        );
    }
}
