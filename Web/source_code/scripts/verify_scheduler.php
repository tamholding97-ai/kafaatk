<?php

// Does the scheduler fan out per tenant, and does one tenant's failure leave
// the others alone?
//
// The audit's §8.1 finding: scheduled commands ran once, globally, with
// tenancy disabled in console - so every company's employment-status changes
// were processed in a single pass and one bad row aborted the rest.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 52).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

echo PHP_EOL.'=== 1. scheduled tasks are tenant-scoped ==='.PHP_EOL;

$events = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events());
$tenantAware = $events->filter(fn ($e) => str_contains($e->command ?? '', 'tenants:run-each'));
$global = $events->reject(fn ($e) => str_contains($e->command ?? '', 'tenants:run-each'));

ok('there are scheduled tasks', $events->isNotEmpty(), $events->count().' events');
ok('tenant work fans out per tenant', $tenantAware->count() >= 2, $tenantAware->count().' tenant-scoped');
// Global tasks must touch CENTRAL data only. queue:work drains jobs that each
// carry their own tenant context; tenants:sync-routes reads the central tenants
// table and writes one Traefik file; billing:charge-due and billing:sweep read
// the central subscriptions/invoices tables and never open a tenant database.
// Anything that reads employee, attendance or payroll data must fan out per
// tenant instead.
//
// tenants:backup is the one entry here that DOES touch tenant databases, and it
// is allowed because it fans out internally - it enumerates the fleet from the
// central tenants table and dumps each database in turn, exactly as
// tenants:run-each would, but it needs one process to also dump central and to
// apply retention across the whole set.
$infrastructure = ['queue:work', 'tenants:sync-routes', 'billing:charge-due', 'billing:sweep',
    'tenants:backup', 'platform:health'];
ok('only infrastructure runs globally',
    $global->every(fn ($e) => collect($infrastructure)
        ->contains(fn ($cmd) => str_contains($e->command ?? '', $cmd))),
    $global->map(fn ($e) => trim(str_replace(["'", PHP_EOL], '', substr($e->command ?? '', -40))))->implode(' | ') ?: 'none');

echo PHP_EOL.'=== 2. fan-out runs once per tenant, in each tenant context ==='.PHP_EOL;

// user-status-check writes nothing when there is no approved, due termination,
// so it is safe to run for real here. What matters is that it executes per
// tenant without error and leaves tenancy ended.
// Capture with an explicit buffer. Artisan::output() returns the buffer of the
// LAST call() made, and tenants:run-each calls Artisan internally per tenant -
// so the ambient buffer holds the inner command's (empty) output, not ours.
$buffer = new Symfony\Component\Console\Output\BufferedOutput;
$exit = Artisan::call('tenants:run-each', ['target' => 'app:user-status-check'], $buffer);
$output = $buffer->fetch();

ok('fan-out succeeded', $exit === 0, 'exit='.$exit);
ok('ran for acme', str_contains($output, 'acme'), '');
ok('ran for globex', str_contains($output, 'globex'), '');
ok('tenancy ended afterwards', tenant() === null);
ok('connection back to central',
    DB::connection()->getDatabaseName() === config('database.connections.central.database'),
    DB::connection()->getDatabaseName());

echo PHP_EOL.'=== 3. one tenant failing does not stop the others ==='.PHP_EOL;

// Break globex only: drop a table its command needs, so that tenant throws
// while acme stays healthy. Recreated immediately afterwards.
tenancy()->initialize(Tenant::find('globex'));
$createSql = DB::selectOne('SHOW CREATE TABLE terminations')->{'Create Table'};
DB::statement('SET FOREIGN_KEY_CHECKS=0');
DB::statement('DROP TABLE terminations');
tenancy()->end();

// Capture with an explicit buffer. Artisan::output() returns the buffer of the
// LAST call() made, and tenants:run-each calls Artisan internally per tenant -
// so the ambient buffer holds the inner command's (empty) output, not ours.
$buffer = new Symfony\Component\Console\Output\BufferedOutput;
$exit = Artisan::call('tenants:run-each', ['target' => 'app:user-status-check'], $buffer);
$output = $buffer->fetch();

ok('acme still ran', str_contains($output, 'ok      acme'), '');
ok('globex reported as FAILED', str_contains($output, 'FAILED  globex'), '');
ok('exit code signals failure', $exit !== 0, 'exit='.$exit);
ok('failure is named, not silent', str_contains($output, 'terminations'), '');

// Restore globex.
tenancy()->initialize(Tenant::find('globex'));
DB::statement($createSql);
DB::statement('SET FOREIGN_KEY_CHECKS=1');
$restored = DB::getSchemaBuilder()->hasTable('terminations');
tenancy()->end();
ok('globex restored', $restored);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL SCHEDULER CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} SCHEDULER CHECK(S) FAILED".PHP_EOL;
