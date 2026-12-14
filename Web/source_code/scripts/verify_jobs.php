<?php

// Does tenant context survive a real queue round-trip?
//
// This is the failure mode named in the brief: "tenant context resolved in
// middleware but lost inside queued jobs -> job writes to the wrong DB". The
// job is genuinely serialised to the database queue, tenancy is ended, and a
// worker picks it up in a fresh context - so a bootstrapper that only works
// in-process cannot pass this.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 50).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

echo PHP_EOL.'=== 1. queue payload carries tenant context ==='.PHP_EOL;

tenancy()->initialize($acme);
Queue::push(new App\Jobs\Tenancy\ProbeTenantContext('acme-probe'));
tenancy()->end();

$payload = json_decode(DB::connection('central')->table('jobs')->latest('id')->value('payload'), true);
ok('job was queued centrally', $payload !== null);
ok('payload records the tenant', ($payload['tenant_id'] ?? null) === 'acme',
    'tenant_id='.var_export($payload['tenant_id'] ?? null, true));

echo PHP_EOL.'=== 2. worker writes to the RIGHT tenant database ==='.PHP_EOL;

// Queue a second job for globex so both tenants are in the queue at once -
// the brief asks for exactly this.
tenancy()->initialize($globex);
Queue::push(new App\Jobs\Tenancy\ProbeTenantContext('globex-probe'));
tenancy()->end();

// Count only our probes. Anything else in the queue is a separate problem and
// should not silently pass or fail this isolation check.
$probesPending = DB::connection('central')->table('jobs')
    ->where('payload', 'like', '%ProbeTenantContext%')->count();
ok('both tenants queued simultaneously', $probesPending === 2, 'probes='.$probesPending);

// Drain the queue exactly as a worker would.
Artisan::call('queue:work', ['--stop-when-empty' => true, '--tries' => 1]);

ok('queue drained', DB::connection('central')->table('jobs')->count() === 0,
    'remaining='.DB::connection('central')->table('jobs')->count());

$failedProbes = DB::connection('central')->table('failed_jobs')
    ->where('payload', 'like', '%ProbeTenantContext%')->count();
ok('no probe failed', $failedProbes === 0, 'failed='.$failedProbes);

$otherFailed = DB::connection('central')->table('failed_jobs')
    ->where('payload', 'not like', '%ProbeTenantContext%')->count();
ok('no unrelated jobs failed', $otherFailed === 0, 'other_failed='.$otherFailed);

echo PHP_EOL.'=== 3. each write landed in its own tenant ==='.PHP_EOL;

tenancy()->initialize($acme);
$acmeRows = App\Jobs\Tenancy\ProbeTenantContext::markersFor();
tenancy()->end();

tenancy()->initialize($globex);
$globexRows = App\Jobs\Tenancy\ProbeTenantContext::markersFor();
tenancy()->end();

ok('acme has only its own probe', $acmeRows === ['acme-probe'], implode(',', $acmeRows) ?: '(none)');
ok('globex has only its own probe', $globexRows === ['globex-probe'], implode(',', $globexRows) ?: '(none)');

echo PHP_EOL.'=== 4. no tenant context leaked after the run ==='.PHP_EOL;
ok('tenancy ended', tenant() === null);
ok('connection back to central', DB::connection()->getDatabaseName() === config('database.connections.central.database'),
    DB::connection()->getDatabaseName());

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL JOB CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} JOB CHECK(S) FAILED".PHP_EOL;
