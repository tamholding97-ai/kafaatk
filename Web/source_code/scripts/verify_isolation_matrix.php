<?php

// THE ISOLATION MATRIX
//
// Covers the checklist items not already proven by the focused suites:
//   jobs           -> verify_jobs.php
//   scheduler      -> verify_scheduler.php
//   cache          -> verify_tenancy.php  (section 4)
//   file storage   -> verify_storage.php
//   notifications  -> verify_broadcasting.php
//   worker bleed   -> verify_jobs.php     (section 4)
//
// Everything else in the checklist is asserted here: cross-tenant IDs,
// reports/exports, search, password reset, sessions, aggregates, and
// suspend/deprovision.

use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 54).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

// ---------------------------------------------------------------- fixtures
// Distinct, identifiable data in each tenant, plus one email deliberately
// shared by both so the password-reset check has something real to resolve.
$SHARED_EMAIL = 'shared.person@example.test';

$seed = function (Tenant $t, string $tag) use ($SHARED_EMAIL) {
    return $t->run(function () use ($tag, $SHARED_EMAIL) {
        $dept = DB::table('departments')->insertGetId([
            'title' => "{$tag}-DEPT", 'status' => 'active', 'branch_id' => 1, 'company_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('users')->updateOrInsert(
            ['email' => $SHARED_EMAIL],
            [
                'name' => "{$tag} Shared Person", 'password' => Hash::make('x'),
                'branch_id' => 1, 'company_id' => 1, 'department_id' => $dept,
                'status' => 'permanent', 'created_at' => now(), 'updated_at' => now(),
            ]
        );
        $userId = DB::table('users')->where('email', $SHARED_EMAIL)->value('id');
        DB::table('attendances')->insert([
            'user_id' => $userId, 'date' => now()->toDateString(), 'check_in' => now(),
            'branch_id' => 1, 'company_id' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['dept' => $dept, 'user' => $userId, 'admin' => DB::table('users')->min('id')];
    });
};

$A = $seed($acme, 'ACME');
$B = $seed($globex, 'GLOBEX');

echo PHP_EOL.'=== 1. request every resource by the OTHER tenant\'s IDs ==='.PHP_EOL;

tenancy()->initialize($acme);
$models = [
    'Department' => \App\Models\Department::class,
    'Designation' => \App\Models\Designation::class,
    'User' => \App\Models\User::class,
    'Attendance' => \App\Models\Attendance\Attendance::class,
];
// Use an id that exists in globex but was created independently in acme; the
// point is that acme resolves ITS row or nothing - never globex's.
$leaked = [];
foreach ($models as $label => $class) {
    $row = $class::find($B['dept']);
    if ($row && str_contains(json_encode($row->toArray()), 'GLOBEX')) {
        $leaked[] = $label;
    }
}
ok('no GLOBEX row reachable from acme by id', $leaked === [], implode(',', $leaked) ?: 'none');

$acmeDept = \App\Models\Department::find($A['dept']);
ok('acme resolves its OWN department', $acmeDept?->title === 'ACME-DEPT', $acmeDept?->title ?? 'null');
tenancy()->end();

echo PHP_EOL.'=== 2. reports and exports contain zero foreign records ==='.PHP_EOL;

tenancy()->initialize($acme);
$report = app(\App\Repositories\ReportRepository::class);

// NOTE on ids: every tenant database numbers users from 1, so globex's user id
// usually also exists in acme. Passing it and getting a row back is NOT a leak -
// it is acme's own user. Two assertions make this meaningful:
//   (a) an id that exists in NEITHER tenant must yield nothing, and
//   (b) a COLLIDING id must resolve acme's person, never globex's.
$absentId = (int) \App\Models\User::max('id') + 10_000;

$sheet = $report->monthlyTimeSheet(
    new Illuminate\Http\Request(['employee_id' => $absentId, 'month' => now()->format('Y-m')])
);
ok('timesheet for a non-existent employee returns nothing', $sheet === null,
    $sheet === null ? 'null' : 'DATA RETURNED');

$collide = $report->monthlyTimeSheet(
    new Illuminate\Http\Request(['employee_id' => $B['user'], 'month' => now()->format('Y-m')])
);
ok('colliding id resolves ACME\'s person, not GLOBEX\'s',
    $collide === null || ! str_contains(json_encode($collide), 'GLOBEX'),
    $collide === null ? 'null' : 'acme row');

$ownSheet = $report->monthlyTimeSheet(
    new Illuminate\Http\Request(['employee_id' => $A['user'], 'month' => now()->format('Y-m')])
);
ok('timesheet for own employee still works', $ownSheet !== null, $ownSheet === null ? 'null' : 'ok');
ok('report contains no GLOBEX data', ! str_contains(json_encode($ownSheet), 'GLOBEX'));
tenancy()->end();

echo PHP_EOL.'=== 3. search / directory listings never surface the other tenant ==='.PHP_EOL;

tenancy()->initialize($acme);
$found = User::where('email', $SHARED_EMAIL)->get();
ok('shared email resolves to exactly one user', $found->count() === 1, 'count='.$found->count());
ok('and it is the ACME one', str_contains((string) $found->first()?->name, 'ACME'), (string) $found->first()?->name);

$allDepts = DB::table('departments')->pluck('title')->implode(',');
ok('department listing has no GLOBEX rows', ! str_contains($allDepts, 'GLOBEX'), $allDepts);
tenancy()->end();

echo PHP_EOL.'=== 4. password reset resolves to the correct tenant only ==='.PHP_EOL;

// The same address exists in BOTH tenants - the audit's §6 concern, where a
// reset keyed on email alone could resolve across companies.
$resetFor = function (Tenant $t) use ($SHARED_EMAIL) {
    return $t->run(function () use ($SHARED_EMAIL) {
        $user = User::where('email', $SHARED_EMAIL)->first();
        DB::table('password_resets')->updateOrInsert(
            ['email' => $SHARED_EMAIL],
            ['token' => Hash::make('token-'.tenant('id')), 'created_at' => now()]
        );

        return ['name' => $user?->name, 'tokens' => DB::table('password_resets')->count()];
    });
};
$ra = $resetFor($acme);
$rb = $resetFor($globex);

ok('reset resolves the ACME user in acme', str_contains((string) $ra['name'], 'ACME'), (string) $ra['name']);
ok('reset resolves the GLOBEX user in globex', str_contains((string) $rb['name'], 'GLOBEX'), (string) $rb['name']);
ok('each tenant holds only its own reset token', $ra['tokens'] === 1 && $rb['tokens'] === 1,
    "acme={$ra['tokens']} globex={$rb['tokens']}");

echo PHP_EOL.'=== 5. sessions are not shared across subdomains ==='.PHP_EOL;

$cookieDomain = config('session.domain');
ok('session cookie is host-only', empty($cookieDomain), var_export($cookieDomain, true).
    (empty($cookieDomain) ? '' : '  <-- a leading-dot domain shares sessions across ALL tenants'));

// An authenticated user object from one tenant must not satisfy the other.
tenancy()->initialize($acme);
$acmeUser = User::find($A['admin']);
Auth::login($acmeUser);
$acmeAuthId = Auth::id();
tenancy()->end();

tenancy()->initialize($globex);
$sameIdInGlobex = User::find($acmeAuthId);
$isSamePerson = $sameIdInGlobex && $sameIdInGlobex->email === $acmeUser->email;
tenancy()->end();
Auth::logout();

ok('same user id is a different person per tenant', ! $isSamePerson,
    $sameIdInGlobex?->email ?? 'absent');

echo PHP_EOL.'=== 6. aggregates and counts are per tenant ==='.PHP_EOL;

$counts = fn (Tenant $t) => $t->run(fn () => [
    'users' => DB::table('users')->count(),
    'departments' => DB::table('departments')->count(),
    'attendances' => DB::table('attendances')->count(),
]);
$ca = $counts($acme);
$cb = $counts($globex);
$central = DB::connection('central')->table('tenants')->count();

ok('acme counts are its own', $ca['users'] >= 1 && $ca['departments'] >= 1, json_encode($ca));
ok('globex counts are its own', $cb['users'] >= 1 && $cb['departments'] >= 1, json_encode($cb));
ok('neither count includes the other', $ca['attendances'] === 1 && $cb['attendances'] === 1,
    "acme={$ca['attendances']} globex={$cb['attendances']}");
ok('central sees tenants, not employees', $central >= 2, 'tenants='.$central);

echo PHP_EOL.'=== 7. suspending one tenant leaves the other untouched ==='.PHP_EOL;

$before = $counts($globex);
$acme->forceFill(['status' => Tenant::STATUS_SUSPENDED])->save();

$globexAfter = $counts($globex);
ok('globex data unchanged by acme suspension', $globexAfter === $before, json_encode($globexAfter));
ok('globex still usable', Tenant::find('globex')->isUsable());
ok('acme marked suspended', Tenant::find('acme')->status === Tenant::STATUS_SUSPENDED);

// Suspension must never destroy data.
$acmeStillThere = $acme->run(fn () => DB::table('users')->count());
ok('suspended tenant KEEPS all its data', $acmeStillThere >= 1, 'users='.$acmeStillThere);

$archiver = app(\App\Services\Tenancy\TenantArchiver::class);
ok('suspended tenant is restorable', $archiver->assertRestorable('acme'));

$acme->forceFill(['status' => Tenant::STATUS_ACTIVE])->save();

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL ISOLATION MATRIX CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} ISOLATION CHECK(S) FAILED".PHP_EOL;
