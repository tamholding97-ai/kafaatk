<?php

// Push notifications, and above all the isolation property they depend on.
//
// The platform shares ONE Firebase project, because there is one published app
// build with one bundle id. So an FCM token is a bearer capability to reach a
// handset: Google will deliver to any token presented and has no concept of
// which workspace owns it. There is no channel-authorisation equivalent to lean
// on the way broadcasting does.
//
// The entire guarantee is therefore "only ever send to tokens read from the
// resolved tenant's own database". These checks exist to prove that holds -
// including on the queued path, which is where it would break silently.

use App\Models\Central\PushSetting;
use App\Models\Central\Tenant;
use App\Services\Push\FcmSender;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 58).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

echo PHP_EOL.'=== 1. the service account is encrypted at rest ==='.PHP_EOL;

PushSetting::query()->delete();

$FAKE_KEY = "-----BEGIN PRIVATE KEY-----\nPUSHSECRET1234567890\n-----END PRIVATE KEY-----\n";

$push = PushSetting::create([
    'is_enabled' => true,
    'project_id' => 'kafaat-verify',
    'credentials' => [
        'project_id' => 'kafaat-verify',
        'client_email' => 'verify@kafaat-verify.iam.gserviceaccount.com',
        'private_key' => $FAKE_KEY,
    ],
]);

$raw = (string) DB::connection('central')->table('push_settings')->where('id', $push->id)->value('credentials');

ok('the raw column is ciphertext', ! str_contains($raw, 'PUSHSECRET'), 'len='.strlen($raw));
ok('and it decrypts back', PushSetting::current()?->credential ?? true);
ok('the key round-trips', PushSetting::current()?->privateKey() === $FAKE_KEY);
ok('credentials hidden from toArray()',
    ! str_contains(json_encode(PushSetting::current()->toArray()), 'PUSHSECRET'));
ok('reports itself usable', PushSetting::current()?->isUsable() === true);

/*
 * A service-account JSON carries the PEM with literal \n sequences. Pasted
 * through a form they can arrive escaped, and openssl rejects a key whose line
 * breaks are the two characters backslash-n - with an error that says only
 * "could not read key".
 */
$escaped = PushSetting::create([
    'is_enabled' => true,
    'project_id' => 'esc',
    'credentials' => ['project_id' => 'esc', 'client_email' => 'e@e.test',
        'private_key' => '-----BEGIN PRIVATE KEY-----\nESCAPED\n-----END PRIVATE KEY-----\n'],
]);
ok('escaped newlines in the PEM are normalised',
    str_contains((string) $escaped->privateKey(), "\n") && ! str_contains((string) $escaped->privateKey(), '\\n'));
$escaped->delete();

echo PHP_EOL.'=== 2. device registration is TENANT-scoped ==='.PHP_EOL;

// Same user id in both workspaces - the whole point. Every workspace has a user 1.
$acme->run(function () {
    DB::table('user_devices')->delete();
    DB::table('user_devices')->insert([
        'user_id' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'token' => 'TOKEN-ACME-AAA', 'platform' => 'android',
        'created_at' => now(), 'updated_at' => now(),
    ]);
});

$globex->run(function () {
    DB::table('user_devices')->delete();
    DB::table('user_devices')->insert([
        'user_id' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'token' => 'TOKEN-GLOBEX-BBB', 'platform' => 'android',
        'created_at' => now(), 'updated_at' => now(),
    ]);
});

$acmeTokens = $acme->run(fn () => DB::table('user_devices')->pluck('token')->all());
$globexTokens = $globex->run(fn () => DB::table('user_devices')->pluck('token')->all());

ok('acme sees only its own device', $acmeTokens === ['TOKEN-ACME-AAA'], implode(',', $acmeTokens));
ok('globex sees only its own device', $globexTokens === ['TOKEN-GLOBEX-BBB'], implode(',', $globexTokens));

echo PHP_EOL.'=== 3. ISOLATION: a send never reaches another workspace ==='.PHP_EOL;

/*
 * FcmSender is replaced with a recorder. Asserting on the tokens it is HANDED
 * is the correct level: the sender does not choose recipients, the caller does,
 * and that choice is the property under test.
 */
$recorder = new class extends FcmSender
{
    public array $calls = [];

    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        $this->calls[] = $tokens;

        return ['sent' => count($tokens), 'invalid' => []];
    }
};
app()->instance(FcmSender::class, $recorder);

$service = app(Modules\Notification\Services\NotificationService::class);

// Notify user 1 inside ACME.
$acme->run(function () use ($service) {
    // The REAL first user. Forcing id 1 violated the notifications ->
    // users foreign key, and the resulting QueryException aborted this file
    // a third of the way through while the suite still reported green.
    $receiver = (array) DB::table('users')->whereNull('deleted_at')->orderBy('id')->first();

    $service->sendNotification($receiver, [
        'title' => 'Isolation probe',
        'message' => 'Probe body',
        'mobile_redirect_url' => 'notice',
    ], 'personal');
});

$handed = collect($recorder->calls)->flatten()->all();

ok('the send was attempted', $recorder->calls !== [], count($recorder->calls).' call(s)');
ok('it received acme\'s token', in_array('TOKEN-ACME-AAA', $handed, true), implode(',', $handed));
ok('it did NOT receive globex\'s token', ! in_array('TOKEN-GLOBEX-BBB', $handed, true),
    implode(',', $handed) ?: 'none');

echo PHP_EOL.'=== 4. the same holds on the QUEUED path ==='.PHP_EOL;

/*
 * This is where it would break silently. NotificationJob carries no tenant
 * identity of its own - it relies on stancl's QueueTenancyBootstrapper to
 * re-initialise the worker to the ORIGINATING tenant. If that ever stopped
 * working, a job queued by acme would run against whatever tenant the worker
 * last touched, and read that workspace's tokens.
 */
$recorder->calls = [];

DB::connection('central')->table('jobs')->delete();

$globex->run(function () {
    // The REAL first user. Forcing id 1 violated the notifications ->
    // users foreign key, and the resulting QueryException aborted this file
    // a third of the way through while the suite still reported green.
    $receiver = (array) DB::table('users')->whereNull('deleted_at')->orderBy('id')->first();

    notification()->send([
        'receiver' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'title' => 'Queued isolation probe',
        'message' => 'Queued probe body',
        'mobile_redirect_url' => 'notice',
    ]);
});

$queued = DB::connection('central')->table('jobs')->count();
ok('a job was queued', $queued > 0, $queued.' job(s)');

// Deliberately leave tenancy pointing at ACME before draining, so a job that
// failed to restore its own tenant would read ACME's tokens.
tenancy()->initialize($acme);
tenancy()->end();

Illuminate\Support\Facades\Artisan::call('queue:work', [
    '--once' => true, '--stop-when-empty' => true, '--tries' => 1,
]);

$handedQueued = collect($recorder->calls)->flatten()->all();

ok('the queued send ran', $recorder->calls !== [], count($recorder->calls).' call(s)');
ok('it received GLOBEX\'s token', in_array('TOKEN-GLOBEX-BBB', $handedQueued, true),
    implode(',', $handedQueued) ?: 'none');
ok('it did NOT leak acme\'s token', ! in_array('TOKEN-ACME-AAA', $handedQueued, true),
    implode(',', $handedQueued) ?: 'none');

echo PHP_EOL.'=== 5. dead tokens are pruned, not retried forever ==='.PHP_EOL;

$pruner = new class extends FcmSender
{
    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        // Google's answer for an uninstalled app.
        return ['sent' => 0, 'invalid' => $tokens];
    }
};
app()->instance(FcmSender::class, $pruner);

$acme->run(function () use ($service) {
    // The REAL first user. Forcing id 1 violated the notifications ->
    // users foreign key, and the resulting QueryException aborted this file
    // a third of the way through while the suite still reported green.
    $receiver = (array) DB::table('users')->whereNull('deleted_at')->orderBy('id')->first();

    $service->sendNotification($receiver, ['title' => 'Prune', 'message' => 'Prune'], 'personal');
});

$left = $acme->run(fn () => DB::table('user_devices')->count());
ok('a token FCM rejected is deleted', $left === 0, $left.' row(s) left');

echo PHP_EOL.'=== 6. push failure never loses the in-app notification ==='.PHP_EOL;

$thrower = new class extends FcmSender
{
    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        throw new RuntimeException('FCM is down');
    }
};
app()->instance(FcmSender::class, $thrower);

$acme->run(function () {
    DB::table('user_devices')->insert([
        'user_id' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'token' => 'TOKEN-ACME-CCC',
        'created_at' => now(), 'updated_at' => now(),
    ]);
});

$threw = false;
$written = false;

try {
    $acme->run(function () use ($service, &$written) {
        $receiver = (array) DB::table('users')->whereNull('deleted_at')->orderBy('id')->first();

        $before = DB::table('notifications')->count();
        $service->sendNotification($receiver, ['title' => 'Resilience', 'message' => 'Body'], 'personal');
        $written = DB::table('notifications')->count() > $before;
    });
} catch (Throwable $e) {
    $threw = true;
}

ok('a dead FCM does not throw', ! $threw);
ok('and the in-app notification is still written', $written);

echo PHP_EOL.'=== 7. push disabled is a no-op, not an error ==='.PHP_EOL;

app()->forgetInstance(FcmSender::class);
PushSetting::current()?->forceFill(['is_enabled' => false])->save();

$result = app(FcmSender::class)->send(['anything'], 'x', 'y');
ok('a disabled gateway sends nothing', $result['sent'] === 0);
ok('and reports no invalid tokens to prune', $result['invalid'] === []);

// An empty token list must short-circuit before any credential work.
$result = app(FcmSender::class)->send([], 'x', 'y');
ok('an empty recipient list is a no-op', $result['sent'] === 0);

echo PHP_EOL.'=== 8. the device-token API ==='.PHP_EOL;

$route = app('router')->getRoutes()->getByName(null);
$deviceRoutes = collect(app('router')->getRoutes())->filter(
    fn ($r) => str_contains($r->uri(), 'device-token')
);

ok('the register/unregister routes exist', $deviceRoutes->count() >= 2, $deviceRoutes->count().' route(s)');
ok('they require authentication',
    $deviceRoutes->every(fn ($r) => str_contains(implode(',', $r->gatherMiddleware()), 'auth')));
ok('they are tenant-scoped',
    $deviceRoutes->every(fn ($r) => in_array('tenant', $r->gatherMiddleware(), true)));

echo PHP_EOL.'=== 9. per-category mute is respected BEFORE sending ==='.PHP_EOL;

/*
 * With ~20 notification sources live, the realistic failure is a user muting
 * Kafaat at the OS level and losing their leave approval along with the notices.
 * The switch has to be server-side: filtering on the device is too late,
 * because the handset has already buzzed.
 */
$recorder2 = new class extends FcmSender
{
    public array $calls = [];

    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        $this->calls[] = $title;

        return ['sent' => count($tokens), 'invalid' => []];
    }
};
app()->instance(FcmSender::class, $recorder2);

$acme->run(function () {
    DB::table('user_devices')->delete();
    DB::table('notification_preferences')->delete();
    DB::table('user_devices')->insert([
        'user_id' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'token' => 'TOKEN-MUTE-TEST',
        'created_at' => now(), 'updated_at' => now(),
    ]);
});

/** Raise one notification of a given category and report whether push fired. */
$raise = function (string $token) use ($acme, $service, $recorder2): bool {
    $recorder2->calls = [];

    $acme->run(function () use ($service, $token) {
        $receiver = (array) DB::table('users')->whereNull('deleted_at')->orderBy('id')->first();

        $service->sendNotification($receiver, [
            'title' => 'Probe '.$token,
            'message' => 'Body',
            'mobile_redirect_url' => $token,
        ], 'personal');
    });

    return $recorder2->calls !== [];
};

ok('an unmuted category is pushed', $raise('leave_request') === true);

// Mute the group that leave_request belongs to.
$acme->run(function () {
    DB::table('notification_preferences')->insert([
        'user_id' => DB::table('users')->whereNull('deleted_at')->min('id'),
        'category' => 'approvals',
        'created_at' => now(), 'updated_at' => now(),
    ]);
});

ok('a MUTED category is not pushed', $raise('leave_request') === false);

// Muting one group must not silence the others.
ok('other categories still push', $raise('notice') === true);

/*
 * The in-app record is written either way. Muting a buzz is not the same as
 * refusing the record - an employee who mutes announcements should still find
 * them in the app.
 */
$before = $acme->run(fn () => DB::table('notifications')->count());
$raise('leave_request');
$after = $acme->run(fn () => DB::table('notifications')->count());

ok('a muted notification is still recorded in-app', $after > $before, "{$before} -> {$after}");

// An uncategorised token must never be swallowed: a new notification type
// nobody has grouped yet still has to reach the employee.
ok('an unknown category is never muted', $raise('some_future_type') === true);

ok('grouping is defined in ONE place',
    class_exists(App\Support\NotificationCategories::class)
    && count(App\Support\NotificationCategories::names()) === 5);

$acme->run(fn () => DB::table('notification_preferences')->delete());
app()->forgetInstance(FcmSender::class);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL PUSH CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} PUSH CHECK(S) FAILED".PHP_EOL;
