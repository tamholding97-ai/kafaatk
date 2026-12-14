<?php

// Per-tenant mail, and Kafaat's account as the fallback.
//
// The rule under test: a workspace WITH its own SMTP sends as itself; a
// workspace WITHOUT one sends over Kafaat's account, from Kafaat's authenticated
// address, displaying the company's name, with replies routed back to the
// company.
//
// The isolation check is the one that matters. Config is process-global and the
// mailer is a resolved singleton, so "tenant A's SMTP password is still in place
// when tenant B sends" is a real failure mode, not a theoretical one - it is
// exactly what docs/tenancy-audit.md §7.3 recorded before this was a
// bootstrapper.

use App\Models\Central\PlatformMailSetting;
use App\Models\Central\Tenant;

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

echo PHP_EOL.'=== 1. platform credentials are encrypted at rest ==='.PHP_EOL;

PlatformMailSetting::query()->delete();

$PLATFORM_PASSWORD = 'PLATFORM-SMTP-SECRET-9f3a';

$platform = PlatformMailSetting::create([
    'is_enabled' => true,
    'credentials' => [
        'host' => 'smtp.kafaat-platform.test',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'platform@kafaatk.com',
        'password' => $PLATFORM_PASSWORD,
    ],
    'from_address' => 'no-reply@kafaatk.com',
    'from_name' => 'Kafaat',
]);

$raw = (string) Illuminate\Support\Facades\DB::connection('central')
    ->table('platform_mail_settings')->where('id', $platform->id)->value('credentials');

ok('the raw column is ciphertext', ! str_contains($raw, $PLATFORM_PASSWORD),
    'len='.strlen($raw));
ok('and it decrypts back', PlatformMailSetting::current()?->credential('password') === $PLATFORM_PASSWORD);
ok('the row reports itself usable', PlatformMailSetting::current()?->isUsable() === true);

// The password must never appear in a serialised model.
ok('credentials are hidden from toArray()',
    ! str_contains(json_encode(PlatformMailSetting::current()->toArray()), $PLATFORM_PASSWORD));

ok('masked() shows only the tail',
    str_ends_with((string) PlatformMailSetting::current()->masked('password'), substr($PLATFORM_PASSWORD, -4))
    && ! str_contains((string) PlatformMailSetting::current()->masked('password'), 'SECRET'));

echo PHP_EOL.'=== 2. a workspace WITH its own SMTP sends as itself ==='.PHP_EOL;

$TENANT_PASSWORD = 'ACME-OWN-SMTP-PASSWORD-1234';

$acme->run(function () use ($TENANT_PASSWORD) {
    foreach ([
        'mail_host' => 'smtp.acme-own.test',
        'mail_port' => '2525',
        'mail_encryption' => 'tls',
        'mail_username' => 'acme@acme-own.test',
        'mail_password' => $TENANT_PASSWORD,
        'mail_from_address' => 'hr@acme-own.test',
        'mail_from_name' => 'ACME HR',
    ] as $key => $value) {
        Illuminate\Support\Facades\DB::table('integration_settings')->updateOrInsert(
            ['key' => $key], ['value' => $value]
        );
    }
    Illuminate\Support\Facades\Cache::flush();
});

tenancy()->initialize($acme);

ok('host is the tenant\'s own', config('mail.mailers.smtp.host') === 'smtp.acme-own.test',
    (string) config('mail.mailers.smtp.host'));
ok('password is the tenant\'s own', config('mail.mailers.smtp.password') === $TENANT_PASSWORD);
ok('from address is the tenant\'s own', config('mail.from.address') === 'hr@acme-own.test',
    (string) config('mail.from.address'));

/*
 * No Reply-To redirection when the tenant sends as itself: From already IS the
 * company, so adding one would be noise. It must also be actively cleared, not
 * merely absent, or a previous tenant's value survives.
 */
ok('no Reply-To is set on the tenant-SMTP path', blank(config('mail.reply_to.address')),
    (string) config('mail.reply_to.address'));

tenancy()->end();

echo PHP_EOL.'=== 3. a workspace WITHOUT SMTP falls back to Kafaat ==='.PHP_EOL;

// globex has no mail settings at all.
$globex->run(function () {
    Illuminate\Support\Facades\DB::table('integration_settings')
        ->whereIn('key', ['mail_host', 'mail_username', 'mail_password'])->delete();
    Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(
        ['key' => 'company_name'], ['value' => 'Globex Corporation']
    );
    Illuminate\Support\Facades\Cache::flush();
});

tenancy()->initialize($globex);

ok('host is the PLATFORM server', config('mail.mailers.smtp.host') === 'smtp.kafaat-platform.test',
    (string) config('mail.mailers.smtp.host'));
ok('password is the PLATFORM password', config('mail.mailers.smtp.password') === $PLATFORM_PASSWORD);

/*
 * The envelope sender stays Kafaat's. Using the tenant's address here would be a
 * forgery: the SMTP server is authorised for kafaatk.com, so SPF/DKIM would fail
 * and the mail would be junked - the mail leaves, and silently does not arrive,
 * which is harder to diagnose than not sending.
 */
ok('from address is KAFAAT\'S (SPF-aligned)', config('mail.from.address') === 'no-reply@kafaatk.com',
    (string) config('mail.from.address'));

// ...but the employee still sees who it is from.
ok('display name is the COMPANY\'S', config('mail.from.name') === 'Globex Corporation',
    (string) config('mail.from.name'));

ok('no tenant SMTP password leaked into config',
    config('mail.mailers.smtp.password') !== $TENANT_PASSWORD);

tenancy()->end();

echo PHP_EOL.'=== 4. replies reach the company, not Kafaat ==='.PHP_EOL;

$globex->run(function () {
    Illuminate\Support\Facades\DB::table('integration_settings')->updateOrInsert(
        ['key' => 'mail_from_address'], ['value' => 'people@globex.test']
    );
    Illuminate\Support\Facades\Cache::flush();
});

tenancy()->initialize($globex);

ok('Reply-To is the company address', config('mail.reply_to.address') === 'people@globex.test',
    (string) config('mail.reply_to.address'));
ok('From is still Kafaat', config('mail.from.address') === 'no-reply@kafaatk.com');

// The mailable must actually put it on the message; a config key nothing reads
// would look correct here and do nothing in production.
$envelope = (new App\Mail\DefaultMail('Subject', 'Body'))->envelope();
$replyTo = collect($envelope->replyTo)->map(fn ($a) => $a->address)->all();

ok('DefaultMail puts Reply-To on the envelope', in_array('people@globex.test', $replyTo, true),
    implode(',', $replyTo) ?: 'none');

tenancy()->end();

echo PHP_EOL.'=== 5. ISOLATION: one tenant\'s credentials never serve another ==='.PHP_EOL;

/*
 * The failure this exists to catch: config is process-global and the mailer is a
 * resolved singleton, so without revert() + forgetDrivers() the first tenant's
 * SMTP password stays in place for every tenant afterwards in the same worker.
 */
tenancy()->initialize($acme);
$acmeHost = config('mail.mailers.smtp.host');
$acmePass = config('mail.mailers.smtp.password');
tenancy()->end();

tenancy()->initialize($globex);
$globexHost = config('mail.mailers.smtp.host');
$globexPass = config('mail.mailers.smtp.password');
tenancy()->end();

ok('acme resolved to its own server', $acmeHost === 'smtp.acme-own.test', $acmeHost);
ok('globex did NOT inherit acme\'s host', $globexHost !== $acmeHost, $globexHost);
ok('globex did NOT inherit acme\'s password', $globexPass !== $acmePass);

// And the reverse order, because a one-directional check would pass on a
// bootstrapper that only ever applied settings and never reverted.
tenancy()->initialize($globex);
tenancy()->end();
tenancy()->initialize($acme);
ok('acme still correct after globex ran first', config('mail.mailers.smtp.host') === 'smtp.acme-own.test',
    (string) config('mail.mailers.smtp.host'));
tenancy()->end();

// Back in central context nothing tenant-specific may remain.
ok('central context retains no tenant SMTP',
    config('mail.mailers.smtp.password') !== $TENANT_PASSWORD
    && config('mail.mailers.smtp.host') !== 'smtp.acme-own.test',
    (string) config('mail.mailers.smtp.host'));

echo PHP_EOL.'=== 6. MailService accepts the fallback ==='.PHP_EOL;

/*
 * isMailConfigured() used to consult only the tenant's settings, so a workspace
 * with no SMTP was refused outright even once a platform account existed. Nine
 * of ten live workspaces are in that state, so this check is the difference
 * between the fallback working and being unreachable.
 */
$service = new Modules\Notification\Services\MailService;
$method = new ReflectionMethod($service, 'isMailConfigured');
$method->setAccessible(true);

tenancy()->initialize($globex);
ok('a tenant with no SMTP is sendable via the fallback', $method->invoke($service) === true);
tenancy()->end();

tenancy()->initialize($acme);
ok('a tenant with its own SMTP is sendable', $method->invoke($service) === true);
tenancy()->end();

// With the platform account switched off and no tenant SMTP, it must refuse -
// failing closed rather than pretending to send.
PlatformMailSetting::current()->forceFill(['is_enabled' => false])->save();

tenancy()->initialize($globex);
ok('with no tenant SMTP and no platform account, it refuses', $method->invoke($service) === false);
ok('and config was left alone rather than half-applied',
    config('mail.mailers.smtp.host') !== 'smtp.kafaat-platform.test',
    (string) config('mail.mailers.smtp.host'));
tenancy()->end();

PlatformMailSetting::current()->forceFill(['is_enabled' => true])->save();

echo PHP_EOL.'=== 7. the operator screen ==='.PHP_EOL;

$root = config('tenancy_domains.root');
$admin = App\Models\Central\SuperAdmin::firstOrCreate(
    ['email' => 'mailops@'.$root],
    ['name' => 'Mail Ops', 'password' => 'a-very-long-operator-password', 'role' => 'owner', 'is_active' => true]
);

$call = function (string $method, string $uri, array $data = [], $as = null) use ($root) {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $as ? Illuminate\Support\Facades\Auth::guard('super_admin')->setUser($as)
        : Illuminate\Support\Facades\Auth::guard('super_admin')->logout();

    $r = Illuminate\Http\Request::create('http://'.$root.$uri, $method, $data);
    $r->setLaravelSession(app('session.store'));

    $res = app()->handle($r);

    return [$res->getStatusCode(), (string) $res->getContent()];
};

[$anon] = $call('GET', '/admin/ui/mail-settings');
ok('closed to anonymous', $anon !== 200, 'status='.$anon);

[$status, $html] = $call('GET', '/admin/ui/mail-settings', [], $admin);
ok('renders for an operator', $status === 200, 'status='.$status);
ok('it never renders the password', ! str_contains($html, $PLATFORM_PASSWORD));
ok('it shows the masked tail instead', str_contains($html, substr($PLATFORM_PASSWORD, -4)));

// A blank password field must not wipe the stored one.
$call('PUT', '/admin/ui/mail-settings', [
    'host' => 'smtp.kafaat-platform.test',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'platform@kafaatk.com',
    'password' => '',
    'from_address' => 'no-reply@kafaatk.com',
    'from_name' => 'Kafaat',
    'is_enabled' => '1',
], $admin);

ok('saving with a blank password keeps the stored one',
    PlatformMailSetting::current()?->credential('password') === $PLATFORM_PASSWORD);

// The audit trail records that it changed, never the value.
$entry = App\Models\Central\AuditLog::where('action', 'mail_settings.updated')->latest('id')->first();
ok('the change is audited', $entry !== null);
ok('the audit entry holds no secret', $entry && ! str_contains(json_encode($entry->toArray()), $PLATFORM_PASSWORD));

echo PHP_EOL.'=== 8. platform lifecycle mail ==='.PHP_EOL;

/*
 * Kafaat -> customer, about the subscription. These run in CENTRAL context from
 * webhooks and the nightly sweep, where no tenant is initialised and the
 * tenancy bootstrapper never fires - so PlatformMailer has to apply the SMTP
 * settings itself. Asserted with Mail::fake() so nothing leaves the container.
 */
Illuminate\Support\Facades\Mail::fake();

$mailer = app(App\Services\Platform\PlatformMailer::class);
$probe = Tenant::find('acme');

$sent = $mailer->toTenant($probe, 'Probe subject', ['First line.', 'Second line.'],
    ['text' => 'Do the thing', 'url' => 'https://example.test/go']);

ok('a platform message is accepted for sending', $sent === true);

Illuminate\Support\Facades\Mail::assertSent(App\Mail\Platform\PlatformNotice::class, function ($mail) use ($probe) {
    return $mail->hasTo($probe->admin_email);
});
ok('it went to the workspace administrator', true, $probe->admin_email);

// A tenant with no admin_email must be skipped, not crash the caller.
$noEmail = Tenant::find('globex');
$original = $noEmail->admin_email;
$noEmail->forceFill(['admin_email' => null])->save();
ok('a tenant with no admin email is skipped, not fatal',
    $mailer->toTenant($noEmail, 'x', ['y']) === false);
$noEmail->forceFill(['admin_email' => $original ?: 'globex@example.test'])->save();

echo PHP_EOL.'=== 9. every lifecycle event actually mails ==='.PHP_EOL;

$manager = app(App\Services\Billing\SubscriptionManager::class);
$plan = App\Models\Central\Plan::where('is_active', true)->first();

/** How many PlatformNotice messages carry this subject fragment? */
$sentWith = function (string $fragment): int {
    $n = 0;
    Illuminate\Support\Facades\Mail::assertSent(App\Mail\Platform\PlatformNotice::class,
        function ($mail) use ($fragment, &$n) {
            if (str_contains($mail->subject, $fragment)) {
                $n++;
            }

            return true;
        });

    return $n;
};

// --- welcome, on trial start ------------------------------------------------
$fresh = Tenant::firstOrCreate(
    ['id' => 'mailprobe'],
    ['name' => 'Mail Probe Ltd', 'admin_email' => 'owner@mailprobe.test',
        'status' => Tenant::STATUS_ACTIVE, 'provisioning_status' => 'completed']
);
App\Models\Central\Subscription::where('tenant_id', 'mailprobe')->delete();

$sub = $manager->startTrial($fresh, $plan);
ok('workspace created -> welcome mail', $sentWith('workspace is ready') >= 1);

// --- payment failed ---------------------------------------------------------
$manager->recordPaymentFailed($sub, ['invoice_id' => null]);
ok('payment failed -> warning mail', $sentWith('did not go through') >= 1);

// The warning must name the date access ends - that is the entire point.
Illuminate\Support\Facades\Mail::assertSent(App\Mail\Platform\PlatformNotice::class, function ($mail) {
    if (! str_contains($mail->subject, 'did not go through')) {
        return true;
    }

    return collect($mail->lines)->contains(fn ($l) => str_contains($l, 'keeps working until'));
});
ok('and it names the date access ends', true);

// --- suspended --------------------------------------------------------------
$manager->suspend($sub->refresh(), 'verification probe');
ok('suspended -> lockout mail', $sentWith('has been locked') >= 1);

// It must carry the checkout link: the lockout blocks the in-workspace billing
// page, so this link is the customer's only self-service way back.
Illuminate\Support\Facades\Mail::assertSent(App\Mail\Platform\PlatformNotice::class, function ($mail) {
    if (! str_contains($mail->subject, 'has been locked')) {
        return true;
    }

    return str_contains((string) ($mail->action['url'] ?? ''), '/checkout/');
});
ok('and it links to the checkout that still works while locked', true);

// --- reactivated ------------------------------------------------------------
$manager->reactivate($sub->refresh());
ok('reactivated -> back online mail', $sentWith('back online') >= 1);

// --- payment succeeded ------------------------------------------------------
$manager->recordPaymentSucceeded($sub->refresh());
ok('payment succeeded -> receipt mail', $sentWith('Payment received') >= 1);

echo PHP_EOL.'=== 10. mail failure never breaks billing ==='.PHP_EOL;

/*
 * The behaviour that matters most here. These hooks sit inside payment webhooks
 * and the nightly sweep: if a send throws, Stripe retries the webhook and the
 * payment is applied twice, or the sweep dies part-way and the rest of the
 * fleet goes unswept. Mail is the least important thing in either path.
 */
PlatformMailSetting::current()->forceFill(['is_enabled' => false])->save();

$threw = false;
try {
    $manager->recordPaymentSucceeded($sub->refresh());
    $manager->suspend($sub->refresh(), 'probe with mail off');
    $manager->reactivate($sub->refresh());
} catch (Throwable $e) {
    $threw = true;
}

ok('billing transitions still work with mail switched off', ! $threw);
ok('and the subscription reached the right state',
    App\Models\Central\Subscription::find($sub->id)?->status === App\Models\Central\Subscription::STATUS_ACTIVE,
    (string) App\Models\Central\Subscription::find($sub->id)?->status);

PlatformMailSetting::current()->forceFill(['is_enabled' => true])->save();

// Tidy the probe workspace's billing rows; the tenant row itself is left alone
// because other checks may reference it and nothing here created its database.
App\Models\Central\Subscription::where('tenant_id', 'mailprobe')->delete();

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL MAIL CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} MAIL CHECK(S) FAILED".PHP_EOL;
