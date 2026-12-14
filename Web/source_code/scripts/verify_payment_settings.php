<?php

// Stripe credentials in the central database: are they actually encrypted at
// rest, and can a secret ever get back out through the console or the audit log?
//
// This is the first encrypted-at-rest column in the application, so none of it
// is assumed - the ciphertext is read straight off the raw column.

use App\Models\Central\AuditLog;
use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

$admin = SuperAdmin::firstOrCreate(
    ['email' => 'paysettings@'.$root],
    ['name' => 'Pay Ops', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

$call = function (string $method, string $uri, array $data = [], bool $auth = true) use ($root, $admin) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $auth ? Auth::guard('super_admin')->setUser($admin) : Auth::guard('super_admin')->logout();

    $r = Request::create('http://'.$root.$uri, $method, $data);
    $r->setLaravelSession(app('session.store'));
    $r->headers->set('Accept', $auth ? 'text/html' : 'application/json');

    try {
        $response = app()->handle($r);

        return [$response->getStatusCode(), (string) $response->getContent()];
    } catch (Throwable $e) {
        return [500, get_class($e).': '.$e->getMessage()];
    }
};

// Distinctive values so a leak is unambiguous when grepping for them.
$TEST_SECRET = 'sk_test_VERIFYSECRET1234567890abcd';
$TEST_WHSEC = 'whsec_VERIFYSIGNING1234567890abcd';
$TEST_PUB = 'pk_test_VERIFYPUBLISH1234567890abcd';

echo PHP_EOL.'=== 1. the settings screen renders ==='.PHP_EOL;

/*
 * Establish the precondition rather than assume it.
 *
 * This section asserts what an operator sees on a FRESH platform, before any
 * key has been entered. Earlier scripts in the suite configure Stripe to drive
 * their own checks, so inheriting whatever they left behind made this pass or
 * fail on run order rather than on behaviour.
 */
App\Models\Central\PaymentGatewaySetting::where('gateway', 'stripe')->delete();
app()->forgetInstance(App\Contracts\PaymentGateway::class);

[$status, $body] = $call('GET', '/admin/ui/payment-settings');
ok('payment settings page renders', $status === 200, 'status='.$status);
ok('it warns that Stripe is off by default', str_contains($body, 'switched off'));

echo PHP_EOL.'=== 2. saving credentials ==='.PHP_EOL;

[$saveStatus] = $call('PUT', '/admin/ui/payment-settings', [
    'mode' => 'test',
    'is_enabled' => '1',
    'test_publishable_key' => $TEST_PUB,
    'test_secret_key' => $TEST_SECRET,
    'test_webhook_secret' => $TEST_WHSEC,
]);
ok('settings save', in_array($saveStatus, [200, 302], true), 'status='.$saveStatus);

$setting = PaymentGatewaySetting::where('gateway', 'stripe')->first();
ok('a row exists', $setting !== null);
ok('the secret decrypts back correctly', $setting?->secretKey() === $TEST_SECRET);
ok('the webhook secret decrypts back correctly', $setting?->webhookSecret() === $TEST_WHSEC);
ok('the gateway reports itself usable', $setting?->isUsable() === true);

echo PHP_EOL.'=== 3. it is ENCRYPTED on disk, not just cast ==='.PHP_EOL;

/*
 * Read the raw column, bypassing Eloquent and its casts entirely. If the cast
 * were ever dropped or changed to 'array', this is the assertion that catches
 * it - the value would sit in the table, in every backup and every dump, in
 * plaintext.
 */
$raw = DB::connection('central')->table('payment_gateway_settings')
    ->where('gateway', 'stripe')->value('credentials');

ok('the raw column holds no plaintext secret', ! str_contains((string) $raw, $TEST_SECRET));
ok('nor the signing secret', ! str_contains((string) $raw, $TEST_WHSEC));
ok('nor the publishable key', ! str_contains((string) $raw, $TEST_PUB));
ok('and does not even contain the sk_test_ prefix', ! str_contains((string) $raw, 'sk_test_'));
ok('the ciphertext is non-empty', filled($raw), strlen((string) $raw).' bytes');

echo PHP_EOL.'=== 4. a saved secret is never rendered back ==='.PHP_EOL;

[, $rendered] = $call('GET', '/admin/ui/payment-settings');

ok('the page does not contain the secret key', ! str_contains($rendered, $TEST_SECRET));
ok('nor the webhook signing secret', ! str_contains($rendered, $TEST_WHSEC));
ok('it shows a masked hint instead', str_contains($rendered, '••••'));
ok('and reports the keys as configured', str_contains($rendered, 'configured'));

echo PHP_EOL.'=== 5. a blank field means UNCHANGED, not wiped ==='.PHP_EOL;

/*
 * An operator flipping the mode should not have to retype three keys - and an
 * untouched password input posts an empty string, which a naive save would
 * write straight over a working key.
 */
$call('PUT', '/admin/ui/payment-settings', [
    'mode' => 'test',
    'is_enabled' => '1',
    'test_publishable_key' => '',
    'test_secret_key' => '',
    'test_webhook_secret' => '',
]);

$after = PaymentGatewaySetting::where('gateway', 'stripe')->first();
ok('the secret key survived a blank submit', $after?->secretKey() === $TEST_SECRET);
ok('the webhook secret survived too', $after?->webhookSecret() === $TEST_WHSEC);

echo PHP_EOL.'=== 6. the audit log records the change, never the value ==='.PHP_EOL;

$entries = AuditLog::where('action', 'payment_settings.updated')->latest('id')->limit(5)->get();
$audit = $entries->toJson();

ok('an audit entry was written', $entries->isNotEmpty());
ok('it contains no secret key', ! str_contains($audit, $TEST_SECRET));
ok('it contains no signing secret', ! str_contains($audit, $TEST_WHSEC));
ok('but it does name which fields changed', str_contains($audit, 'keys_changed'));

echo PHP_EOL.'=== 7. test and live never mix ==='.PHP_EOL;

$LIVE_SECRET = 'sk_live_VERIFYLIVE1234567890abcdef';

$call('PUT', '/admin/ui/payment-settings', [
    'mode' => 'test',
    'is_enabled' => '1',
    'live_secret_key' => $LIVE_SECRET,
]);

$mixed = PaymentGatewaySetting::where('gateway', 'stripe')->first();
ok('storing a live key leaves test mode active', $mixed?->mode === 'test');
ok('and the ACTIVE secret is still the test one', $mixed?->secretKey() === $TEST_SECRET,
    'active mode='.$mixed?->mode);

/*
 * The dangerous direction: selecting a mode whose keys are absent must refuse,
 * never silently fall back to the other set and charge a real card.
 */
$blank = new PaymentGatewaySetting([
    'gateway' => 'probe', 'is_enabled' => true, 'mode' => 'live',
    'credentials' => ['test' => ['secret_key' => 'sk_test_x', 'webhook_secret' => 'whsec_x']],
]);
ok('a mode with no keys does NOT fall back to the other', $blank->secretKey() === null);
ok('and is reported unusable', $blank->isUsable() === false);

echo PHP_EOL.'=== 8. a bad key shape is refused ==='.PHP_EOL;

[$badStatus] = $call('PUT', '/admin/ui/payment-settings', [
    'mode' => 'test',
    'is_enabled' => '1',
    // A live secret pasted into the test box: easy to do, expensive to discover.
    'test_secret_key' => 'sk_live_WRONGBOX1234567890abcdef',
]);
ok('a live key in the test box is rejected', $badStatus === 302, 'status='.$badStatus);
ok('and the stored test key is untouched',
    PaymentGatewaySetting::where('gateway', 'stripe')->first()?->secretKey() === $TEST_SECRET);

echo PHP_EOL.'=== 9. the screen is operator-only ==='.PHP_EOL;

[$anonStatus] = $call('GET', '/admin/ui/payment-settings', [], false);
ok('anonymous is refused', $anonStatus !== 200, 'status='.$anonStatus);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL PAYMENT SETTINGS CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} PAYMENT SETTINGS CHECK(S) FAILED".PHP_EOL;
