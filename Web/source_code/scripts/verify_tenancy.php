<?php

// Exercises the real stancl pipeline: Tenant::create() -> CreateDatabase ->
// BuildTenantDatabase, then asserts isolation across two live tenants.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 52).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

echo PHP_EOL.'=== 1. create two tenants through the stancl pipeline ==='.PHP_EOL;

foreach ([
    ['acme', 'Acme Industrial', 'admin@acme.test', 'Riyadh HQ', 'Asia/Riyadh', 'SAR'],
    ['globex', 'Globex Corp', 'admin@globex.test', null, 'UTC', 'USD'],
] as [$id, $name, $adminEmail, $branch, $tz, $currency]) {
    $tenant = Tenant::create([
        'id' => $id,
        'name' => $name,
        'timezone' => $tz,
        'currency' => $currency,
        'admin_email' => $adminEmail,
        'admin_name' => $name.' Admin',
        'branch_name' => $branch,
    ]);
    $tenant->domains()->create(['domain' => $id.'.'.config('tenancy_domains.root')]);

    $tenant->refresh();
    ok("tenant [$id] provisioned", $tenant->provisioning_status === 'completed',
        "status={$tenant->status} db=".$tenant->database()->getName());
}

echo PHP_EOL.'=== 2. tenancy initialises and swaps the connection ==='.PHP_EOL;

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

tenancy()->initialize($acme);
ok('tenant() is acme', tenant('id') === 'acme');
ok('default connection is tenant db', DB::connection()->getDatabaseName() === 'tenant_acme',
    DB::connection()->getDatabaseName());
$acmeUsers = DB::table('users')->pluck('email')->all();
ok('acme sees only its own admin', $acmeUsers === ['admin@acme.test'], implode(',', $acmeUsers));
$acmeCompany = DB::table('companies')->value('company_name');
ok('acme company profile', $acmeCompany === 'Acme Industrial', (string) $acmeCompany);
$acmeBranch = DB::table('branches')->value('name');
ok('acme branch renamed', $acmeBranch === 'Riyadh HQ', (string) $acmeBranch);

tenancy()->end();
tenancy()->initialize($globex);
ok('tenant() is globex', tenant('id') === 'globex');
ok('connection swapped to globex', DB::connection()->getDatabaseName() === 'tenant_globex',
    DB::connection()->getDatabaseName());
$globexUsers = DB::table('users')->pluck('email')->all();
ok('globex sees only its own admin', $globexUsers === ['admin@globex.test'], implode(',', $globexUsers));
ok('globex branch kept default', DB::table('branches')->value('name') === 'Head Office');

echo PHP_EOL.'=== 3. ISOLATION: write in acme is invisible in globex ==='.PHP_EOL;

tenancy()->end();
tenancy()->initialize($acme);
DB::table('departments')->insert([
    'id' => 999, 'title' => 'ACME-SECRET-DEPT', 'branch_id' => 1,
    'created_at' => now(), 'updated_at' => now(),
]);
$inAcme = DB::table('departments')->where('title', 'ACME-SECRET-DEPT')->count();

tenancy()->end();
tenancy()->initialize($globex);
$inGlobex = DB::table('departments')->where('title', 'ACME-SECRET-DEPT')->count();

ok('row exists in acme', $inAcme === 1, "count=$inAcme");
ok('row NOT visible in globex', $inGlobex === 0, "count=$inGlobex");

echo PHP_EOL.'=== 4. cache is tenant-scoped (audit finding: global key bleed) ==='.PHP_EOL;

// Isolation is by PREFIX (App\Tenancy\PrefixCacheTenancyBootstrapper), so it
// must hold on a NON-taggable store - `database` is what this app runs.
// `shared_key` deliberately mimics globalSetting()'s `base_settings`: a fixed,
// process-wide key that every tenant writes.
tenancy()->end();
$centralPrefix = config('cache.prefix');
cache()->put('shared_key', 'CENTRAL-VALUE', 60);

tenancy()->initialize($acme);
ok('cache store is the non-taggable one we ship', ! cache()->getStore() instanceof Illuminate\Cache\TaggableStore,
    class_basename(cache()->getStore()));
ok('prefix is tenant-scoped', str_contains(config('cache.prefix'), 'tenant_acme'), config('cache.prefix'));
cache()->put('shared_key', 'ACME-VALUE', 60);
$acmeCached = cache()->get('shared_key');

tenancy()->end();
tenancy()->initialize($globex);
$globexCached = cache()->get('shared_key');
cache()->put('shared_key', 'GLOBEX-VALUE', 60);

ok('acme reads its own value', $acmeCached === 'ACME-VALUE', (string) $acmeCached);
ok('globex does NOT see acme value', $globexCached === null, var_export($globexCached, true));

// Re-entering acme must still find its own value, not globex's - this is the
// bleed a shared key would cause.
tenancy()->end();
tenancy()->initialize($acme);
ok('acme value survives globex write', cache()->get('shared_key') === 'ACME-VALUE',
    (string) cache()->get('shared_key'));

// And central context must be restored exactly, not left tenant-prefixed.
tenancy()->end();
ok('central prefix restored on revert', config('cache.prefix') === $centralPrefix, config('cache.prefix'));
ok('central value untouched by tenants', cache()->get('shared_key') === 'CENTRAL-VALUE',
    (string) cache()->get('shared_key'));

echo PHP_EOL.'=== 5. central models stay on the central connection ==='.PHP_EOL;

// Still inside globex tenancy - central models must NOT follow the swap.
$tenantCount = Tenant::count();
ok('Tenant model queries central while tenancy active', $tenantCount === 2, "count=$tenantCount");
ok('Tenant model connection pinned', (new Tenant)->getConnectionName() === 'central');

tenancy()->end();

echo PHP_EOL.'=== 6. central DB has no tenant business data ==='.PHP_EOL;

$centralTables = collect(DB::connection('central')->select('SHOW TABLES'))
    ->map(fn ($r) => array_values((array) $r)[0])->all();
ok('central has tenants + domains', in_array('tenants', $centralTables) && in_array('domains', $centralTables));
ok('central has NO users table', ! in_array('users', $centralTables));
ok('central has NO attendances table', ! in_array('attendances', $centralTables));

echo PHP_EOL.'=== 7. FK from subscriptions -> tenants was added ==='.PHP_EOL;

$fk = DB::connection('central')->select(
    "SELECT COUNT(*) c FROM information_schema.key_column_usage
     WHERE table_schema = DATABASE() AND table_name='subscriptions'
       AND referenced_table_name='tenants'"
);
ok('subscriptions.tenant_id FK present', (int) $fk[0]->c === 1, 'count='.$fk[0]->c);

echo PHP_EOL.'=== 8. fleet operations (Phase 8) ==='.PHP_EOL;

// Dry run must enumerate every provisioned tenant without changing anything.
$buffer = new Symfony\Component\Console\Output\BufferedOutput;
$exit = Artisan::call('tenants:migrate-all', ['--dry-run' => true], $buffer);
$out = $buffer->fetch();

ok('migration runner enumerates the fleet', $exit === 0, 'exit='.$exit);
ok('reports acme', str_contains($out, 'acme'));
ok('reports globex', str_contains($out, 'globex'));

// A failing tenant must not stop the others.
//
// withoutEvents() is essential: Tenant::create() fires the TenantCreated
// pipeline, so a plain create would attempt real provisioning (and fail on the
// missing admin email) instead of producing the case under test - a central
// row whose database does not exist.
$broken = App\Models\Central\Tenant::withoutEvents(function () {
    $t = new App\Models\Central\Tenant;
    $t->id = 'brokentenant';
    $t->name = 'Broken';
    $t->status = 'active';
    $t->provisioning_status = 'completed';
    $t->save();

    return $t;
});

$buffer2 = new Symfony\Component\Console\Output\BufferedOutput;
$exit2 = Artisan::call('tenants:migrate-all', [], $buffer2);
$out2 = $buffer2->fetch();

ok('a broken tenant does not abort the fleet', str_contains($out2, 'acme'), '');
ok('the broken tenant is named', str_contains($out2, 'brokentenant'), '');
ok('exit code signals partial failure', $exit2 !== 0, 'exit='.$exit2);
ok('partial state is stated explicitly', str_contains($out2, 'PARTIALLY migrated'), '');

App\Models\Central\Tenant::withoutEvents(fn () => $broken->delete());

echo PHP_EOL.'=== 9. backup and restore drill (Phase 8) ==='.PHP_EOL;

$buf = new Symfony\Component\Console\Output\BufferedOutput;
$backupExit = Artisan::call('tenants:backup', ['--tenant' => ['acme']], $buf);
$backupOut = $buf->fetch();

ok('backup succeeds', $backupExit === 0, 'exit='.$backupExit);

$backupDir = storage_path('app/backups/tenants/acme');
$dumps = glob($backupDir.'/*.sql') ?: [];
ok('a dump was written', count($dumps) >= 1, count($dumps).' file(s)');
ok('dump is NOT under the web root', ! str_contains($backupDir, public_path()), $backupDir);
ok('dump is not world readable', count($dumps) > 0 && (fileperms($dumps[0]) & 0o077) === 0,
    count($dumps) > 0 ? substr(sprintf('%o', fileperms($dumps[0])), -4) : 'n/a');
ok('dump contains tenant data', count($dumps) > 0 &&
    str_contains(file_get_contents($dumps[0]), 'CREATE TABLE'), '');

// The drill must restore into a scratch database and leave the live one alone.
$liveBefore = $acme->run(fn () => DB::table('users')->count());

$buf2 = new Symfony\Component\Console\Output\BufferedOutput;
$drillExit = Artisan::call('tenants:restore-drill', ['tenant' => 'acme'], $buf2);
$drillOut = $buf2->fetch();

ok('restore drill succeeds', $drillExit === 0,
    'exit='.$drillExit.($drillExit === 0 ? '' : '  '.trim(preg_replace('/\s+/', ' ', substr($drillOut, -300)))));
ok('drill reports a verified restore', str_contains($drillOut, 'RESTORE VERIFIED')
    || str_contains($drillOut, 'differ from live'), '');
ok('drill used a scratch database, not tenant_', str_contains($drillOut, 'drilltmp_acme'), '');

$liveAfter = $acme->run(fn () => DB::table('users')->count());
ok('live tenant untouched by the drill', $liveAfter === $liveBefore,
    "before={$liveBefore} after={$liveAfter}");

$leftovers = collect(DB::connection('central')->select('SHOW DATABASES'))
    ->map(fn ($r) => array_values((array) $r)[0])
    ->filter(fn ($d) => str_starts_with($d, 'drilltmp_'))->all();
ok('scratch database cleaned up', $leftovers === [], implode(',', $leftovers) ?: 'none');
ok('live tenant database still present',
    app(\App\Services\Tenancy\TenantArchiver::class)->assertRestorable('acme'));

echo PHP_EOL.'=== 9b. backups are actually RUNNABLE and SCHEDULED ==='.PHP_EOL;

/*
 * The command existing and the suite covering it proved nothing in production:
 * tenants:backup was never scheduled, and the production image shipped without
 * mysqldump, so every run would have failed with "exec: mysqldump: not found".
 * A tested backup that cannot run is worse than none, because nobody worries
 * about it.
 */
ok('mysqldump is available to the app',
    (function () {
        $p = new Symfony\Component\Process\Process(['which', 'mysqldump']);
        $p->run();

        return $p->isSuccessful();
    })(),
    'without it every backup fails at runtime');

$schedule = app(Illuminate\Console\Scheduling\Schedule::class);
$commands = collect($schedule->events())->map(fn ($e) => $e->command ?? '')->implode(' | ');

ok('a backup is on the schedule', str_contains($commands, 'tenants:backup'),
    str_contains($commands, 'tenants:backup') ? '' : 'nothing backs anything up');

// The vendor's own backup writes into the WEB ROOT - a downloadable copy of a
// customer's entire database at a guessable URL. It must never be scheduled.
ok('the vendor web-root backup is NOT scheduled',
    ! str_contains($commands, 'auto-database-backup'));

ok('backups include the CENTRAL database',
    str_contains(file_get_contents(base_path('app/Console/Commands/TenantsBackup.php')), 'backupCentral'),
    'tenant dumps alone cannot say which database belongs to whom');

echo PHP_EOL.'=== 9c. no database dump is ever written to the web root ==='.PHP_EOL;

/*
 * The vendor's backup wrote its dump to public_path('database-backups') - a
 * complete copy of a tenant's employees, salaries and attendance at a guessable
 * URL, needing no authentication. It never actually landed there only because
 * the directory could not be created; a successful run would have published it.
 *
 * Asserted against the source rather than the filesystem: the directory being
 * absent today proves nothing about what the next run would do.
 */
/*
 * CODE ONLY - comments stripped with the tokenizer.
 *
 * The first version matched the raw file and failed on TenantsBackup.php, whose
 * docblock EXPLAINS that the shipped path used to be public_path(...). The check
 * fired on its own documentation. Same false positive as the module-middleware
 * check, and worth the tokenizer both times: a check that trips over prose is
 * one people learn to ignore.
 */
$codeOf = function (string $file): string {
    $code = '';

    foreach (token_get_all((string) file_get_contents(base_path($file))) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= $token[1];
        } else {
            $code .= $token;
        }
    }

    return $code;
};

foreach ([
    'app/Http/Controllers/DatabaseBackupController.php',
    'app/Console/Commands/AutoDatabaseBackup.php',
    'app/Console/Commands/ManualDatabaseBackup.php',
    'app/Console/Commands/TenantsBackup.php',
] as $file) {
    ok(basename($file).' does not write to public/',
        ! str_contains($codeOf($file), "public_path('database-backups"),
        '');
}

// And nothing is sitting there now.
ok('no dumps are present under public/', ! is_dir(public_path('database-backups')));

/*
 * The database password must not appear in argv: this host runs an unrelated
 * project too, and `ps` is world-readable.
 */
$manual = (string) file_get_contents(base_path('app/Console/Commands/ManualDatabaseBackup.php'));

ok('the backup password is not on the command line',
    ! str_contains($manual, '--password=%s'),
    str_contains($manual, 'MYSQL_PWD') ? 'uses MYSQL_PWD' : '');

echo PHP_EOL.'=== 9d. lifecycle jobs survive a deleted employee ==='.PHP_EOL;

/*
 * All three lifecycle jobs called logLifecycle($employee->id, ...) AFTER an
 * `if ($employee)` that had just established it might be null. A promotion or
 * termination whose employee had been deleted killed the job, and every later
 * record in the same batch went unprocessed. It failed in production on
 * 8 August.
 */
foreach ([
    'UserPromotionCheckJob',
    'UserResignationCheckJob',
    'UserTerminationCheckJob',
] as $job) {
    $src = (string) file_get_contents(base_path("app/Jobs/{$job}.php"));

    // The guard must SKIP the iteration, so nothing after it can dereference a
    // null employee. `if ($employee) { ... }` followed by more code is exactly
    // the shape that broke.
    ok("{$job} skips a missing employee",
        str_contains($src, 'if (! $employee) {') && str_contains($src, 'continue;'),
        '');
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} CHECK(S) FAILED".PHP_EOL;
