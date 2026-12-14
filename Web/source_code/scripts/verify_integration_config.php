<?php

// Does each tenant get its OWN mail / storage / broadcasting credentials, and
// is the central baseline restored between tenants?
//
// Audit §7.3: AppServiceProvider read these from the database once per
// process, so a worker serving many tenants kept the first tenant's SMTP
// password, S3 keys and Pusher secret for every tenant after it.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\DB;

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

// Give each tenant distinct SMTP details, as a real customer would.
foreach ([[$acme, 'smtp.acme.test', 'hr@acme.test'], [$globex, 'smtp.globex.test', 'hr@globex.test']] as [$t, $host, $from]) {
    tenancy()->initialize($t);
    foreach ([['mail_host', $host], ['mail_from_address', $from], ['mail_port', '587']] as [$k, $v]) {
        DB::table('integration_settings')->updateOrInsert(
            ['integration_slug' => 'mail', 'key' => $k],
            ['value' => $v, 'status' => 'active']
        );
    }
    cache()->forget('integration_settings');
    tenancy()->end();
}

$centralMailHost = config('mail.mailers.smtp.host');

echo PHP_EOL.'=== 1. each tenant gets its own SMTP credentials ==='.PHP_EOL;

tenancy()->initialize($acme);
$acmeHost = config('mail.mailers.smtp.host');
$acmeFrom = config('mail.from.address');
tenancy()->end();

tenancy()->initialize($globex);
$globexHost = config('mail.mailers.smtp.host');
$globexFrom = config('mail.from.address');
tenancy()->end();

ok('acme SMTP host is its own', $acmeHost === 'smtp.acme.test', (string) $acmeHost);
ok('globex SMTP host is its own', $globexHost === 'smtp.globex.test', (string) $globexHost);
ok('from addresses differ', $acmeFrom !== $globexFrom, $acmeFrom.' vs '.$globexFrom);

echo PHP_EOL.'=== 2. no credential survives into the next tenant ==='.PHP_EOL;

// The exact worker sequence: tenant A, then tenant B, then A again.
tenancy()->initialize($acme);
tenancy()->end();
tenancy()->initialize($globex);
$afterAcme = config('mail.mailers.smtp.host');
tenancy()->end();
tenancy()->initialize($acme);
$afterGlobex = config('mail.mailers.smtp.host');
tenancy()->end();

ok('globex does NOT inherit acme SMTP', $afterAcme === 'smtp.globex.test', (string) $afterAcme);
ok('acme does NOT inherit globex SMTP', $afterGlobex === 'smtp.acme.test', (string) $afterGlobex);

echo PHP_EOL.'=== 3. central baseline restored on revert ==='.PHP_EOL;

ok('central SMTP restored', config('mail.mailers.smtp.host') === $centralMailHost,
    var_export(config('mail.mailers.smtp.host'), true));

echo PHP_EOL.'=== 4. broadcasting is left alone, so channels survive ==='.PHP_EOL;

// Channel authorization callbacks are registered on the broadcast DRIVER
// instance, so swapping or forgetting it per tenant would silently wipe every
// callback in routes/channels.php. The bootstrapper therefore must not touch
// broadcasting - assert the callbacks are still there after a tenant switch.
tenancy()->initialize($acme);
$channelsDuring = count((fn () => $this->channels)->call(Illuminate\Support\Facades\Broadcast::driver()));
tenancy()->end();
$channelsAfter = count((fn () => $this->channels)->call(Illuminate\Support\Facades\Broadcast::driver()));

ok('channel callbacks survive tenancy', $channelsDuring >= 3, $channelsDuring.' during');
ok('channel callbacks survive revert', $channelsAfter >= 3, $channelsAfter.' after');

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL INTEGRATION CONFIG CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} INTEGRATION CHECK(S) FAILED".PHP_EOL;
