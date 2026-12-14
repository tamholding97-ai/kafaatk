<?php

// Does the existing HRM application actually work against a tenant database?
//
// The tenant baseline has no `company_id` columns (one company per database),
// but the shipped code still applies CompanyBranchScope and still writes
// `where company_id = ?` in ~19 places. This script exercises those paths
// against a real tenant database so the breakage is demonstrated rather than
// assumed.

use App\Models\Central\Tenant;

function check(string $label, callable $fn): void
{
    try {
        $result = $fn();
        echo '  PASS  '.str_pad($label, 46).(is_scalar($result) ? (string) $result : 'ok').PHP_EOL;
    } catch (Throwable $e) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
        $msg = $e->getMessage();
        if (preg_match("/Unknown column '([^']+)'/", $msg, $m)) {
            $msg = "Unknown column '{$m[1]}'";
        }
        echo '  FAIL  '.str_pad($label, 46).substr($msg, 0, 90).PHP_EOL;
    }
}
$GLOBALS['failures'] = 0;

tenancy()->initialize(Tenant::find('acme'));
echo PHP_EOL.'tenant=acme  db='.DB::connection()->getDatabaseName().PHP_EOL;

// CompanyBranchTrait registers its global scope only when NOT runningInConsole,
// and this script runs under tinker - i.e. in console. Simply calling
// Model::count() here would pass while proving nothing, because the scope is
// never attached. Apply the scope explicitly so the web-request behaviour is
// what actually gets exercised.
echo PHP_EOL.'=== CompanyBranchScope applied explicitly (simulates a web request) ==='.PHP_EOL;
$scoped = function (string $class) {
    $model = new $class;
    $query = $model->newQuery();
    (new \App\Scopes\CompanyBranchScope)->apply($query, $model);

    return $query->count();
};
foreach ([
    'Department' => \App\Models\Department::class,
    'Designation' => \App\Models\Designation::class,
    'Branch' => \App\Models\Branch::class,
    'Attendance' => \App\Models\Attendance\Attendance::class,
    'LeaveType' => \App\Models\Leave\LeaveType::class,
    'Setting' => \App\Models\Setting\Setting::class,
    'Weekend' => \App\Models\Attendance\Weekend::class,
] as $label => $class) {
    check("scope on $label", fn () => $scoped($class));
}

echo PHP_EOL.'=== models WITHOUT the trait (should already work) ==='.PHP_EOL;
check('User::count()', fn () => \App\Models\User::count());
check('Role::count()', fn () => \App\Models\Role::count());

echo PHP_EOL.'=== explicit company_id predicates in app code ==='.PHP_EOL;
check('User::companyBranchFilter()', fn () => \App\Models\User::companyBranchFilter()->count());
check('helpers getCompanyId()', fn () => var_export(getCompanyId(), true));
check('helpers getBranchId()', fn () => var_export(getBranchId(), true));

echo PHP_EOL.'=== columns the trait creating hook stamps ==='.PHP_EOL;
// The hook is console-disabled too, so assert the columns it depends on exist.
// Both are expected to be present: company_id is retained deliberately (it is
// a tautology inside a tenant DB but keeps core and addon code working), and
// branch_id is NOT NULL, so the hook must keep stamping it.
foreach (['company_id', 'branch_id'] as $column) {
    check("departments.$column present for hook", function () use ($column) {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('departments', $column)) {
            throw new RuntimeException("$column missing - hook would break inserts");
        }

        return 'present';
    });
}

tenancy()->end();

echo PHP_EOL.'=== nullable relations are not dereferenced unguarded in views ==='.PHP_EOL;

/*
 * users.designation_id and users.department_id are BOTH nullable, and the
 * workspace administrator always has both null - TenantProvisioner creates that
 * user before any department or designation exists, so there is nothing to
 * assign. Verified true of all ten production workspaces.
 *
 * A view doing {{ $x->designation->title }} therefore 500s the moment the admin
 * appears in it. That is not hypothetical: it took out the support-ticket
 * conversation page for a live customer, and three other views carried the same
 * pattern waiting to fire.
 *
 * `??` is a valid guard - it short-circuits the whole chain - as are `?->` and
 * the vendor's `@`. What is not valid is a bare two-level dereference.
 */
$unguarded = [];

foreach ([base_path('resources/views'), base_path('Modules')] as $root) {
    if (! is_dir($root)) {
        continue;
    }

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

    foreach ($files as $file) {
        if ($file->isDir() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        foreach (file($file->getPathname()) as $no => $line) {
            foreach (['->designation->', '->department->'] as $chain) {
                if (! str_contains($line, $chain)) {
                    continue;
                }

                // Guarded by ??, ?-> or @ anywhere on the line.
                if (str_contains($line, '??') || str_contains($line, '?->') || str_contains($line, '@$')) {
                    continue;
                }

                $unguarded[] = str_replace(base_path().'/', '', $file->getPathname()).':'.($no + 1);
            }
        }
    }
}

// This file's helper is check(callable), not ok(bool) - it reports PASS unless
// the closure throws. Using the wrong one aborted the whole file, which the
// suite's completeness verdict caught immediately.
check('no view dereferences a nullable relation unguarded', function () use ($unguarded) {
    if ($unguarded !== []) {
        throw new RuntimeException(implode(' | ', array_slice($unguarded, 0, 3)));
    }

    return 'all guarded';
});

echo PHP_EOL.'=== selfie attendance reaches the mobile app ==='.PHP_EOL;

/*
 * The app has always had a complete selfie flow, gated on one key from the
 * dashboard response:
 *
 *     selfieBasedAttendance: json["selfie_based_attendance"]
 *
 * The server never sent it. "selfie" appeared nowhere in ApiVersion1, so the app
 * read null, `null == true` was false, and every check-in went through with no
 * camera - on workspaces where selfie attendance was switched on and correctly
 * saved. Nothing failed; the feature simply did not happen.
 */
check('the dashboard endpoint sends selfie_based_attendance', function () {
    $src = file_get_contents(base_path('Modules/ApiVersion1/app/Http/Controllers/DashboardController.php'));

    if (! str_contains($src, "'selfie_based_attendance'")) {
        throw new RuntimeException('key absent - the app can never know a selfie is required');
    }

    return 'present';
});

// It must be derived per USER, not hardcoded: attendance_method lives on
// attendance_configurations, so colleagues can differ.
check('and derives it from the user\'s own attendance method', function () {
    $src = file_get_contents(base_path('Modules/ApiVersion1/app/Http/Controllers/DashboardController.php'));

    if (! str_contains($src, 'isEnabledSelfieBaseAttendance()')) {
        throw new RuntimeException('not derived from the user config');
    }

    return 'per user';
});

/*
 * Enforcement must be switchable and OFF by default. Every installed app build
 * sends no selfie, so enforcing before those devices are updated would stop
 * real employees clocking in - a worse failure than the one being fixed.
 */
check('selfie enforcement defaults to OFF', function () {
    App\Models\Central\PlatformSetting::query()
        ->where('key', App\Models\Central\PlatformSetting::KEY_REQUIRE_SELFIE)->delete();

    if (App\Models\Central\PlatformSetting::requiresSelfie() !== false) {
        throw new RuntimeException('default is ON - would lock out older app builds');
    }

    return 'off';
});

check('the check-in rules follow the switch', function () {
    // Asserted through the shared definition rather than by grepping this file
    // for helper names: the per-user and platform-wide conditions moved into
    // SelfieAttendance when the web entry points were added, and a check tied
    // to where the code USED to live fails on a correct refactor while proving
    // nothing about behaviour.
    $src = file_get_contents(base_path('Modules/ApiVersion1/app/Http/Requests/CheckinRequest.php'));

    if (! str_contains($src, 'SelfieAttendance::rules()')) {
        throw new RuntimeException('check-in does not apply the shared rule');
    }

    $shared = file_get_contents(base_path('app/Support/SelfieAttendance.php'));

    foreach (['requiresSelfie()', 'isEnabledSelfieBaseAttendance()'] as $needle) {
        if (! str_contains($shared, $needle)) {
            throw new RuntimeException("the shared rule is missing {$needle}");
        }
    }

    return 'conditional';
});

// Check-OUT too: the app captures on both and LogAttendance stores on both, so
// enforcing only check-in would leave half the record unproven.
check('check-out is covered as well', function () {
    $src = file_get_contents(base_path('Modules/ApiVersion1/app/Http/Requests/CheckoutRequest.php'));

    if (! str_contains($src, "'selfie_image'")) {
        throw new RuntimeException('check-out accepts no photo requirement');
    }

    return 'conditional';
});

/*
 * ALL FOUR entry points, not just the API pair.
 *
 * The rule shipped on the mobile API only, and the web was left open: its modal
 * captured a selfie but nothing on the server required it, and attendance.js
 * does `if (selfieFile) formData.append(...)` - so a denied camera submitted
 * without a photo and was accepted. A selfie-based employee got a photo-less
 * check-in through the browser on 8 August with enforcement ON.
 *
 * Asserted per entry point, because "the API enforces it" was exactly the
 * incomplete belief that produced the bypass.
 */
check('all four attendance entry points enforce the photo', function () {
    $sites = [
        'api check-in' => base_path('Modules/ApiVersion1/app/Http/Requests/CheckinRequest.php'),
        'api check-out' => base_path('Modules/ApiVersion1/app/Http/Requests/CheckoutRequest.php'),
        'web controller' => base_path('app/Http/Controllers/Attendance/AttendanceController.php'),
    ];

    $missing = [];

    foreach ($sites as $label => $path) {
        if (! str_contains((string) file_get_contents($path), 'SelfieAttendance::rules()')) {
            $missing[] = $label;
        }
    }

    // The web file carries BOTH check-in and check-out, so it must use the rule
    // twice - one call would mean only half the day is covered.
    $web = (string) file_get_contents($sites['web controller']);

    if (substr_count($web, 'SelfieAttendance::rules()') < 2) {
        $missing[] = 'web check-in or check-out';
    }

    if ($missing !== []) {
        throw new RuntimeException('not enforced at: '.implode(', ', $missing));
    }

    return '4 of 4';
});

// One definition, so the four cannot drift apart.
check('the rule has a single definition', function () {
    if (! class_exists(App\Support\SelfieAttendance::class)) {
        throw new RuntimeException('no shared definition - copies will drift');
    }

    return 'SelfieAttendance';
});

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'APP IS COMPATIBLE WITH THE TENANT SCHEMA'.PHP_EOL
    : "{$GLOBALS['failures']} INCOMPATIBILITY(IES) FOUND".PHP_EOL;
