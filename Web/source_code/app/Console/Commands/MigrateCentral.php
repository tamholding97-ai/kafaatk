<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Run ONLY the central-database migrations.
 *
 * A bare `php artisan migrate` is unsafe in this application: the module
 * service providers (nwidart/laravel-modules) auto-register each module's
 * migrations with the default migrator, and those are TENANT migrations. Run
 * against the central connection they fail - `performances` references a
 * `users` table that exists only inside a tenant database - and they leave the
 * central schema half-built.
 *
 * This command pins both the connection and the path so that cannot happen.
 * Tenant schemas are not built by the migrator at all; they come from the
 * generated baseline in database/schema (see database/schema/README.md).
 */
class MigrateCentral extends Command
{
    protected $signature = 'migrate:central
        {--pretend : Dump the SQL instead of running it}
        {--force : Run without confirmation in production}';

    protected $description = 'Run the central database migrations only';

    public function handle(): int
    {
        $this->info('Migrating CENTRAL database only (module/tenant migrations excluded).');

        return $this->call('migrate', array_filter([
            '--database' => 'central',
            '--path' => 'database/migrations',
            '--pretend' => $this->option('pretend') ?: null,
            '--force' => $this->option('force') ?: null,
        ]));
    }
}
