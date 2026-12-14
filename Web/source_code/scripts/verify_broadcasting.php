<?php

// Can a user subscribe to another tenant's - or another user's - channel?
//
// Audit §15: routes/channels.php had zero authorization callbacks and
// NotificationEvent broadcast on a PUBLIC channel named `user.<id>`. With one
// Pusher app shared across tenants and user ids restarting at 1 in each tenant
// database, that channel was both unauthenticated and colliding across
// companies.

use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

echo PHP_EOL.'=== 1. events broadcast on PRIVATE, tenant-scoped channels ==='.PHP_EOL;

tenancy()->initialize(Tenant::find('acme'));
$acmeUser = User::first();

$notification = new Modules\Notification\Models\Notification([
    'receiver_id' => $acmeUser->id,
    'title' => 'x',
    'message' => 'x',
]);
$notification->id = 1;
$notification->created_at = now();
$notification->is_seen = 0;

$channel = (new Modules\Notification\Events\NotificationEvent($notification))->broadcastOn();
ok('notification channel is private',
    $channel instanceof Illuminate\Broadcasting\PrivateChannel, class_basename($channel));
ok('notification channel is tenant-scoped',
    str_contains($channel->name, 'tenant.acme.'), $channel->name);

$activity = (new App\Events\TodayActivity)->broadcastOn();
ok('activity channel is private',
    $activity instanceof Illuminate\Broadcasting\PrivateChannel, class_basename($activity));
ok('activity channel is tenant-scoped',
    str_contains($activity->name, 'tenant.acme.'), $activity->name);

echo PHP_EOL.'=== 2. authorization callbacks are registered ==='.PHP_EOL;

// Channel callbacks live in routes/channels.php, loaded via withBroadcasting().
$registered = array_keys((fn () => $this->channels)->call(Broadcast::driver()));
ok('channels have callbacks', count($registered) >= 3, count($registered).' channels');
ok('user channel registered',
    (bool) collect($registered)->first(fn ($c) => str_contains($c, 'user.')), implode(' | ', $registered));

echo PHP_EOL.'=== 3. a user CANNOT authorize another user\'s channel ==='.PHP_EOL;

$callback = (fn () => $this->channels)->call(Broadcast::driver());
$userChannel = collect($callback)->first(fn ($v, $k) => str_contains($k, 'user.'), null);
$userChannelKey = collect(array_keys($callback))->first(fn ($c) => str_contains($c, 'user.'));
$fn = $callback[$userChannelKey];

ok('own channel authorized', $fn($acmeUser, 'acme', (string) $acmeUser->id) === true);
ok('another user REJECTED', $fn($acmeUser, 'acme', (string) ($acmeUser->id + 999)) === false);
ok('another TENANT rejected', $fn($acmeUser, 'globex', (string) $acmeUser->id) === false);

echo PHP_EOL.'=== 4. cross-tenant channel names never collide ==='.PHP_EOL;

$acmeName = $channel->name;
tenancy()->end();

tenancy()->initialize(Tenant::find('globex'));
$globexUser = User::first();
$n2 = new Modules\Notification\Models\Notification([
    'receiver_id' => $globexUser->id, 'title' => 'x', 'message' => 'x',
]);
$n2->id = 1;
$n2->created_at = now();
$n2->is_seen = 0;
$globexName = (new Modules\Notification\Events\NotificationEvent($n2))->broadcastOn()->name;
tenancy()->end();

ok('same user id, different channel', $acmeName !== $globexName, $acmeName.'  vs  '.$globexName);

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL BROADCAST CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} BROADCAST CHECK(S) FAILED".PHP_EOL;
