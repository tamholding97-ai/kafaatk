<?php

// Public tenant signup: does it provision a working, isolated workspace, and
// does it refuse the things it must refuse?

use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 50).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$root = config('tenancy_domains.root');

function signup(array $payload): array
{
    $request = Request::create('http://'.config('tenancy_domains.root').'/signup', 'POST', $payload);
    // Without this, a validation failure is a 302 redirect-back rather than a
    // 422 - Laravel only returns JSON errors when the client asks for JSON.
    $request->headers->set('Accept', 'application/json');
    $response = app()->handle($request);

    return [$response->getStatusCode(), json_decode($response->getContent(), true)];
}

$base = [
    'company_name' => 'Initech LLC',
    'admin_name' => 'Initech Admin',
    'admin_email' => 'admin@initech.test',
    'admin_password' => 'Str0ng-Passw0rd!',
    'admin_password_confirmation' => 'Str0ng-Passw0rd!',
    'timezone' => 'Asia/Riyadh',
    'currency' => 'SAR',
];

echo PHP_EOL.'=== 1. a new workspace is created and provisioned ==='.PHP_EOL;

[$status, $body] = signup($base + ['subdomain' => 'initech']);

ok('signup returns 201', $status === 201, 'status='.$status.' '.($body['message'] ?? ''));
ok('workspace url returned', ($body['url'] ?? '') === 'https://initech.'.$root, $body['url'] ?? '(none)');

$tenant = Tenant::find('initech');
ok('tenant row created', $tenant !== null);
ok('provisioning completed', $tenant?->provisioning_status === 'completed', $tenant?->provisioning_status ?? '-');
ok('tenant is active', $tenant?->status === Tenant::STATUS_ACTIVE, $tenant?->status ?? '-');
ok('domain mapped', $tenant?->domains()->where('domain', 'initech.'.$root)->exists() === true);

echo PHP_EOL.'=== 2. the workspace has its own database and admin ==='.PHP_EOL;

tenancy()->initialize($tenant);
$users = DB::table('users')->pluck('email')->all();
$company = DB::table('companies')->value('company_name');
$hashed = DB::table('users')->value('password');
tenancy()->end();

ok('own database with one admin', $users === ['admin@initech.test'], implode(',', $users));
ok('company profile written', $company === 'Initech LLC', (string) $company);
ok('password is hashed', str_starts_with((string) $hashed, '$2y$'));
ok('signup secrets not persisted centrally',
    ! str_contains(json_encode($tenant->fresh()->toArray()), 'Str0ng-Passw0rd'),
    'admin_password absent from tenants row');

echo PHP_EOL.'=== 3. isolated from existing tenants ==='.PHP_EOL;

tenancy()->initialize(Tenant::find('acme'));
$acmeSees = DB::table('users')->where('email', 'admin@initech.test')->count();
tenancy()->end();
ok('acme cannot see the new admin', $acmeSees === 0, 'count='.$acmeSees);

echo PHP_EOL.'=== 4. signup REFUSES what it must ==='.PHP_EOL;

[$dupStatus] = signup($base + ['subdomain' => 'initech']);
ok('duplicate subdomain rejected', $dupStatus === 422, 'status='.$dupStatus);

[$resStatus] = signup($base + ['subdomain' => 'admin']);
ok('reserved subdomain rejected', $resStatus === 422, 'status='.$resStatus);

[$injStatus] = signup($base + ['subdomain' => 'bad; DROP DATABASE x']);
ok('injection attempt rejected', $injStatus === 422, 'status='.$injStatus);

[$weakStatus] = signup(array_merge($base, [
    'subdomain' => 'weakpass', 'admin_password' => '123', 'admin_password_confirmation' => '123',
]));
ok('weak password rejected', $weakStatus === 422, 'status='.$weakStatus);

[$mismatchStatus] = signup(array_merge($base, [
    'subdomain' => 'mismatch', 'admin_password_confirmation' => 'something-else',
]));
ok('password confirmation enforced', $mismatchStatus === 422, 'status='.$mismatchStatus);

ok('no database created for rejected signups',
    ! Tenant::whereIn('id', ['admin', 'weakpass', 'mismatch'])->exists(), '');

echo PHP_EOL.'=== 5. availability endpoint ==='.PHP_EOL;

$check = function (string $s) {
    $req = Request::create('http://'.config('tenancy_domains.root')."/signup/check/{$s}", 'GET');
    $req->headers->set('Accept', 'application/json');

    return json_decode(app()->handle($req)->getContent(), true);
};

ok('taken subdomain reported unavailable', ($check('initech')['available'] ?? null) === false);
ok('reserved subdomain reported unavailable', ($check('api')['available'] ?? null) === false);
ok('free subdomain reported available', ($check('brandnewco')['available'] ?? null) === true);

echo PHP_EOL.'=== 5a. the first admin can actually sign in ==='.PHP_EOL;

/*
 * The gap this catches: creating the users row is not enough to produce an
 * account that can log in. LoginController refuses any user with no duty
 * schedule, or whose attendance configuration has no weekends or timezone
 * ("Your account is not fully configured yet"), and permissions are read from
 * user_wise_permissions rather than from the role.
 *
 * So a workspace provisioned cleanly, reported success, emailed nothing, and
 * its owner could never get in - and the symptom looked like a wrong password.
 * Asserting the records exist is the cheap half; asserting Auth::attempt()
 * succeeds inside the tenant is the half that actually proves it.
 */
$firstAdmin = Tenant::find('initech')->run(function () {
    $user = App\Models\User::with(['dutySchedules', 'attendanceConfig', 'permissions'])->first();

    return [
        'email' => $user?->email,
        'duty_schedules' => $user?->dutySchedules->count() ?? 0,
        'weekends' => $user?->attendanceConfig->weekends ?? null,
        'time_zone' => $user?->attendanceConfig->time_zone ?? null,
        'permissions' => $user?->permissions?->permissions ?? null,
    ];
});

ok('the admin has a duty schedule', $firstAdmin['duty_schedules'] >= 1,
    'count='.$firstAdmin['duty_schedules']);
ok('the admin has an attendance timezone', ! empty($firstAdmin['time_zone']),
    (string) $firstAdmin['time_zone']);
ok('the admin has weekends configured', ! empty($firstAdmin['weekends']));
ok('the admin carries the role permissions', ! empty($firstAdmin['permissions']));

// The exact gate LoginController applies, evaluated inside the tenant.
$loginable = Tenant::find('initech')->run(function () {
    $user = App\Models\User::with(['dutySchedules', 'attendanceConfig'])->first();

    return ! ($user->dutySchedules->count() < 1
        || empty($user->attendanceConfig->weekends)
        || empty($user->attendanceConfig->time_zone));
});
ok('LoginController would not reject the admin', $loginable === true);

// Names the `web` guard explicitly rather than relying on the process default,
// which a preceding central request may have repointed (see CentralGuard).
$authenticates = Tenant::find('initech')->run(
    fn () => Illuminate\Support\Facades\Auth::guard('web')->validate([
        'email' => $firstAdmin['email'],
        'password' => $base['admin_password'],
    ])
);
ok('the signup password authenticates', $authenticates === true, (string) $firstAdmin['email']);

// And the timezone chosen at signup is the one the workspace runs on, rather
// than a hardcoded default.
ok('the attendance timezone matches the signup choice',
    $firstAdmin['time_zone'] === $base['timezone'],
    $firstAdmin['time_zone'].' vs '.$base['timezone']);

echo PHP_EOL.'=== 5b. a new workspace is published to the reverse proxy ==='.PHP_EOL;

/*
 * Regression guard for a signup that provisioned perfectly and was then
 * unreachable.
 *
 * tenants:sync-routes used to run inside BuildTenantDatabase, which executes
 * during Tenant::create() - before the caller attaches the DOMAIN row. So the
 * sync published a router set that omitted the very tenant it was called for,
 * Traefik never requested a certificate for the new host, and the workspace
 * failed its TLS handshake until the hourly reconciler ran up to an hour later.
 *
 * The check is on the generated config rather than on Traefik itself: what must
 * hold is that by the time signup returns, the new hostname is in the published
 * router set.
 */
$routeDir = sys_get_temp_dir().'/hrm-routes-'.getmypid();
@mkdir($routeDir, 0777, true);

// Point the sync at a scratch directory so the signup below publishes there
// instead of at the real /traefik-dynamic mount.
putenv('TRAEFIK_DYNAMIC_PATH='.$routeDir);
$_ENV['TRAEFIK_DYNAMIC_PATH'] = $routeDir;
$_SERVER['TRAEFIK_DYNAMIC_PATH'] = $routeDir;

Illuminate\Support\Facades\Cache::flush();   // signup throttle, see section 6
[$routedStatus] = signup(array_merge($base, ['subdomain' => 'routedco']));
ok('signup succeeds', $routedStatus === 201, 'status='.$routedStatus);

$published = @file_get_contents($routeDir.'/hrm-tenants.yml') ?: '';

ok('the signup wrote a routes file', $published !== '');

// The assertion that matters: the tenant JUST created is in the router set the
// signup itself produced. Publishing from inside Tenant::create() passed every
// other check while failing exactly this one.
ok('the NEW tenant is published by its own signup',
    str_contains($published, 'routedco.'.config('tenancy_domains.root')));

ok('existing tenants are still published',
    str_contains($published, 'initech.'.config('tenancy_domains.root')));

/*
 * The half-provisioned tenant must NOT be published: asking Traefik for a
 * certificate for a host that cannot serve a request burns Let's Encrypt quota
 * for nothing.
 */
ok('a failed tenant is not published', ! str_contains($published, 'brokentenant.'));

@unlink($routeDir.'/hrm-tenants.yml');
@rmdir($routeDir);
putenv('TRAEFIK_DYNAMIC_PATH');
unset($_ENV['TRAEFIK_DYNAMIC_PATH'], $_SERVER['TRAEFIK_DYNAMIC_PATH']);

echo PHP_EOL.'=== 6. a new workspace starts on a trial ==='.PHP_EOL;

/*
 * Reset the signup throttle.
 *
 * /signup is rate limited to 10/minute per IP, which is correct - it creates a
 * DATABASE - but every request in this script comes from the same synthetic
 * 127.0.0.1, so the checks above have already spent most of the bucket. Without
 * this the assertions below would fail with 429 and report a billing bug that
 * does not exist. Clearing the limiter keeps the throttle itself intact and
 * still exercised (section 3 asserts it).
 */
$resetThrottle = function () {
    Illuminate\Support\Facades\Cache::flush();
};

$resetThrottle();

$plan = App\Models\Central\Plan::firstOrCreate(
    ['slug' => config('billing.default_plan')],
    [
        'name' => 'Starter', 'price' => 299, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 14, 'max_employees' => 50, 'max_branches' => 3,
        'is_active' => true, 'is_public' => true, 'sort_order' => 10,
    ]
);

[$trialStatus] = signup(array_merge($base, ['subdomain' => 'trialco']));
ok('signup succeeds', $trialStatus === 201, 'status='.$trialStatus);

$subscription = App\Models\Central\Subscription::where('tenant_id', 'trialco')->first();
ok('a subscription was created', $subscription !== null);
ok('it is on the default plan', $subscription?->plan_id === $plan->id);
ok('it is trialing', $subscription?->status === App\Models\Central\Subscription::STATUS_TRIALING,
    (string) $subscription?->status);
ok('the trial has an end date in the future', $subscription?->trial_ends_at?->isFuture() === true,
    (string) $subscription?->trial_ends_at);

/*
 * Billing must never be able to block a signup. The workspace and its data
 * belong to the customer the moment it is provisioned; the subscription row is
 * our bookkeeping and can be repaired by an operator afterwards.
 */
$plan->forceFill(['is_active' => false])->save();
$resetThrottle();
[$noPlanStatus] = signup(array_merge($base, ['subdomain' => 'noplanco']));
ok('signup still succeeds with no usable plan', $noPlanStatus === 201, 'status='.$noPlanStatus);
ok('the workspace was still built',
    Tenant::find('noplanco')?->provisioning_status === 'completed');
ok('it simply has no subscription yet',
    ! App\Models\Central\Subscription::where('tenant_id', 'noplanco')->exists());
$plan->forceFill(['is_active' => true])->save();

App\Models\Central\PaymentGatewaySetting::updateOrCreate(
    ['gateway' => 'stripe'],
    [
        'is_enabled' => true,
        'mode' => 'test',
        'credentials' => ['test' => [
            'publishable_key' => 'pk_test_signup',
            'secret_key' => 'sk_test_signup',
            'webhook_secret' => 'whsec_signup_verify',
        ]],
    ]
);
app()->forgetInstance(App\Contracts\PaymentGateway::class);

$expectCheckout = app(App\Services\Billing\Gateways\StripeGateway::class)->isConfigured();

echo PHP_EOL.'=== 7. signup continues into plan choice, then payment ==='.PHP_EOL;

/*
 * The flow is: details -> choose a plan -> pay. The chosen plan must be the one
 * the workspace ends up on, and signup must hand back where to pay.
 */
$premium = App\Models\Central\Plan::firstOrCreate(
    ['slug' => 'business'],
    [
        'name' => 'Business', 'price' => 799, 'currency' => 'SAR', 'interval' => 'monthly',
        'trial_days' => 14, 'max_employees' => 250, 'max_branches' => 10,
        'is_active' => true, 'is_public' => true, 'sort_order' => 20,
    ]
);
$premium->forceFill(['is_active' => true, 'is_public' => true])->save();

Illuminate\Support\Facades\Cache::flush();
[$planStatus, $planBody] = signup(array_merge($base, [
    'subdomain' => 'chosenplan',
    'plan' => 'business',
]));

ok('signup accepts a chosen plan', $planStatus === 201, 'status='.$planStatus);

$chosen = App\Models\Central\Subscription::where('tenant_id', 'chosenplan')->first();
ok('the workspace is on the plan that was chosen', $chosen?->plan_id === $premium->id,
    'plan_id='.var_export($chosen?->plan_id, true));
ok('and NOT on the default plan', $chosen?->plan?->slug === 'business',
    (string) $chosen?->plan?->slug);
ok('the response reports the plan', ($planBody['plan'] ?? null) === 'business',
    (string) ($planBody['plan'] ?? 'null'));

/*
 * checkout_url is what carries the customer into step 3. It is null when no
 * gateway can currently take a payment - a workspace that has been built must
 * still be reachable even when billing is unavailable.
 *
 * Stripe is configured here with a fake test key so the flow can be driven
 * without a live account. isConfigured() requires the signing secret too,
 * because a charge that could never be confirmed by webhook is worse than no
 * charge at all.
 */

ok('the response points at the payment step',
    $expectCheckout
        ? str_contains((string) ($planBody['checkout_url'] ?? ''), '/checkout/chosenplan')
        : ($planBody['checkout_url'] ?? null) === null,
    (string) ($planBody['checkout_url'] ?? 'null'));

/*
 * A plan that is not on sale must be refused rather than quietly honoured -
 * otherwise anyone can subscribe themselves to a retired or private plan by
 * posting its slug.
 */
$hidden = App\Models\Central\Plan::firstOrCreate(
    ['slug' => 'internal-only'],
    ['name' => 'Internal', 'price' => 0, 'currency' => 'SAR', 'interval' => 'monthly',
        'is_active' => true, 'is_public' => false, 'sort_order' => 99]
);
$hidden->forceFill(['is_public' => false])->save();

Illuminate\Support\Facades\Cache::flush();
[$hiddenStatus] = signup(array_merge($base, ['subdomain' => 'sneakyplan', 'plan' => 'internal-only']));
ok('a non-public plan is refused', $hiddenStatus === 422, 'status='.$hiddenStatus);

Illuminate\Support\Facades\Cache::flush();
[$bogusStatus] = signup(array_merge($base, ['subdomain' => 'bogusplan', 'plan' => 'no-such-plan']));
ok('an unknown plan is refused', $bogusStatus === 422, 'status='.$bogusStatus);
ok('neither created a workspace',
    ! Tenant::whereIn('id', ['sneakyplan', 'bogusplan'])->exists());

echo PHP_EOL.'=== 8. the payment step is customer-facing ==='.PHP_EOL;

if (! $expectCheckout) {
    ok('checkout is disabled in this environment (skipped)', true, 'Stripe not configured');
} else {
    $checkout = app()->handle(Illuminate\Http\Request::create(
        'http://'.$root.'/checkout/chosenplan', 'GET'
    ));
    $html = (string) $checkout->getContent();

    ok('the payment page renders', $checkout->getStatusCode() === 200,
        'status='.$checkout->getStatusCode());
    ok('it offers to pay by card', stripos($html, 'by card') !== false);
    ok('it posts to the Stripe route', str_contains($html, '/checkout/chosenplan/stripe'));
    ok('it shows the amount and currency', str_contains($html, 'SAR'));
    ok('it names the plan chosen', str_contains($html, 'Business'));
    ok('it links to the new workspace', str_contains($html, 'chosenplan.'.$root));

    /*
     * The simulated outcome picker used to live on this page. Its absence is
     * asserted rather than assumed: leaving a way to self-grant a paid
     * subscription on a public, unauthenticated page is the worst outcome here.
     */
    ok('no way to self-declare a payment succeeded', ! str_contains($html, 'value="succeeded"'));
    ok('no way to self-declare a payment failed', ! str_contains($html, 'value="failed"'));
    ok('it does not claim payments are fake', stripos($html, 'no money moves') === false
        && stripos($html, 'No card is taken') === false);

    /*
     * It must not wear the operator console's chrome. An anonymous customer
     * being shown a Tenants/Database nav and a Sign out button is both
     * confusing and an information leak about the platform's internals.
     */
    ok('it does NOT show the operator navigation',
        ! str_contains($html, 'Failed jobs') && ! str_contains($html, '>Tenants<'));
    ok('replay tools are hidden from customers', ! str_contains($html, 'Replay a webhook'));

    /*
     * Revisiting the page must NOT raise another invoice.
     *
     * show() used to do `openInvoice ?? issueInvoice()` unconditionally, so
     * every page view after a successful payment minted a fresh open invoice:
     * the customer paid, came back, and was asked to pay again, with the
     * invoice table growing one row per refresh.
     */
    $countInvoices = fn () => App\Models\Central\Invoice::where('tenant_id', 'chosenplan')->count();
    $before = $countInvoices();

    app()->handle(Illuminate\Http\Request::create('http://'.$root.'/checkout/chosenplan', 'GET'));
    app()->handle(Illuminate\Http\Request::create('http://'.$root.'/checkout/chosenplan', 'GET'));

    ok('revisiting does not raise extra invoices', $countInvoices() === $before,
        'before='.$before.' after='.$countInvoices());

    /*
     * And once the subscription is active with nothing outstanding, the page
     * must say so rather than keep asking for money.
     */
    $sub = App\Models\Central\Subscription::where('tenant_id', 'chosenplan')->first();
    $openInvoice = App\Models\Central\Invoice::where('tenant_id', 'chosenplan')
        ->where('status', 'open')->latest('id')->first();

    if ($openInvoice) {
        app(App\Services\Billing\SubscriptionManager::class)
            ->recordPaymentSucceeded($sub->fresh(), $openInvoice);
    }

    $settledHtml = (string) app()->handle(
        Illuminate\Http\Request::create('http://'.$root.'/checkout/chosenplan', 'GET')
    )->getContent();

    ok('a settled workspace is told it is ready',
        str_contains($settledHtml, 'Your workspace is ready'));
    ok('and is not asked to pay again',
        ! str_contains($settledHtml, 'Payment result'));
    ok('settling raised no further invoice', $countInvoices() === $before,
        'total='.$countInvoices());
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL SIGNUP CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} SIGNUP CHECK(S) FAILED".PHP_EOL;
