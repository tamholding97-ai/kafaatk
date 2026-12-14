<?php

// Can an employee always get out of a break?
//
// THE FAILURE THIS FILE EXISTS FOR
//
// Two employees on a live workspace started a break and were locked out of the
// mobile app entirely - which reached us as "the app crashed and won't open".
// It had not crashed. BreakLockOverlay covers the whole bottom navigation
// whenever the dashboard reports `is_in_break`, and `is_in_break` is simply
// `attendance.status == 'break'`. So the ONLY thing that lifts the lock is the
// server closing the break.
//
// It never closed. `app:auto-check-out` starts from
// DutySchedule::where('status', 'active'), and their schedule was 'pending', so
// no auto-checkout path covered them at all. One of the two then had their
// account deleted mid-break, after which it could not even authenticate to send
// an End Break. There was no recovery: not that evening, not at midnight, ever.
//
// Each check below is one link in that chain. Unlike verify_app_compat.php this
// file initialises no fixture tenant - it asserts against whatever tenants
// actually exist, so it is meaningful in production as well as locally.

/*
 * A check that verified nothing must not print PASS.
 *
 * The Flutter assertions below cannot run on the server, where only the Laravel
 * tree is deployed. Reporting those as PASS would be the same false comfort
 * this suite has already been burned by twice - so a skip says SKIP, and the
 * summary counts skips separately from passes.
 */
function check(string $label, callable $fn): void
{
    try {
        $result = $fn();
        $text = is_scalar($result) ? (string) $result : 'ok';
        $skipped = str_starts_with($text, 'skipped');

        if ($skipped) {
            $GLOBALS['skips'] = ($GLOBALS['skips'] ?? 0) + 1;
        }

        echo '  '.($skipped ? 'SKIP' : 'PASS').'  '.str_pad($label, 52).$text.PHP_EOL;
    } catch (Throwable $e) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
        echo '  FAIL  '.str_pad($label, 52).substr($e->getMessage(), 0, 90).PHP_EOL;
    }
}
$GLOBALS['failures'] = 0;

/*
 * Comments must not satisfy a check about code.
 *
 * This suite has twice reported a passing check that was matching its own
 * explanatory docblock - the check proved nothing and said PASS. Strip comments
 * before asserting anything about source.
 */
$phpCode = function (string $path): string {
    $out = '';
    foreach (token_get_all((string) file_get_contents($path)) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $out .= is_array($token) ? $token[1] : $token;
    }

    return $out;
};

$dartCode = fn (string $path): string => implode('', array_map(
    fn ($line) => preg_replace('#//.*$#', '', $line),
    file($path)
));

echo PHP_EOL.'=== the invariant, against real data ==='.PHP_EOL;

/*
 * The property that actually matters, asserted against every tenant rather than
 * inferred from code: nothing may sit open long past the moment it said it
 * would close. Six hours of slack, so a legitimately long overtime shift and
 * the hourly sweep's own two-hour grace can never trip it.
 */
check('no attendance is stranded past its auto-checkout', function () {
    $stranded = [];

    foreach (App\Models\Central\Tenant::all() as $tenant) {
        tenancy()->initialize($tenant);

        $count = App\Models\Attendance\Attendance::query()
            ->whereNull('check_out')
            ->whereIn('status', ['check_in', 'break'])
            ->whereNotNull('check_in')
            ->where('check_in_info->auto_check_out_time', '<', now()->subHours(6)->toDateTimeString())
            ->count();

        if ($count > 0) {
            $stranded[] = "{$tenant->id}:{$count}";
        }

        tenancy()->end();
    }

    if ($stranded !== []) {
        throw new RuntimeException('stranded: '.implode(', ', $stranded));
    }

    return 'none';
});

// Narrower and more specific: an OPEN BREAK is the case that bricks the app,
// because that is the status the overlay keys on.
check('nobody is left on a break that cannot end', function () {
    $stuck = [];

    foreach (App\Models\Central\Tenant::all() as $tenant) {
        tenancy()->initialize($tenant);

        $count = App\Models\Attendance\Attendance::query()
            ->where('status', 'break')
            ->whereNull('check_out')
            ->where('check_in_info->auto_check_out_time', '<', now()->subHours(6)->toDateTimeString())
            ->count();

        if ($count > 0) {
            $stuck[] = "{$tenant->id}:{$count}";
        }

        tenancy()->end();
    }

    if ($stuck !== []) {
        throw new RuntimeException('locked out of the app: '.implode(', ', $stuck));
    }

    return 'none';
});

echo PHP_EOL.'=== the recovery path exists and cannot be blinded ==='.PHP_EOL;

check('a fail-safe sweep exists', function () use ($phpCode) {
    $path = base_path('app/Console/Commands/CloseStaleAttendance.php');

    if (! file_exists($path)) {
        throw new RuntimeException('no sweep - a non-active schedule strands employees forever');
    }

    $src = $phpCode($path);

    // It must key off the attendance row's own stamped time. Consulting
    // DutySchedule is precisely the blind spot it exists to cover, so its
    // presence here is a regression, not an implementation detail.
    if (! str_contains($src, 'auto_check_out_time')) {
        throw new RuntimeException("does not use the row's own auto_check_out_time");
    }

    if (str_contains($src, 'DutySchedule')) {
        throw new RuntimeException('consults DutySchedule - reintroduces the original blind spot');
    }

    return 'CloseStaleAttendance';
});

check('the sweep only ever closes, never deletes', function () use ($phpCode) {
    $src = $phpCode(base_path('app/Console/Commands/CloseStaleAttendance.php'));

    foreach (['->delete(', '->forceDelete(', '->truncate('] as $destructive) {
        if (str_contains($src, $destructive)) {
            throw new RuntimeException("sweep calls {$destructive} on tenant data");
        }
    }

    return 'closes only';
});

check('and it runs hourly, not once a day', function () use ($phpCode) {
    $src = $phpCode(base_path('routes/console.php'));

    if (! str_contains($src, 'app:close-stale-attendance')) {
        throw new RuntimeException('sweep is not scheduled at all');
    }

    // Anchored to the sweep's own Schedule::command call, so the dailyAt()
    // auto-checkout declared above it cannot make this pass by accident.
    $offset = strpos($src, 'app:close-stale-attendance');

    if (! str_contains(substr($src, $offset, 200), 'hourly')) {
        throw new RuntimeException('not hourly - a stuck employee waits up to a day');
    }

    return 'hourly';
});

echo PHP_EOL.'=== a deleted employee cannot strand or crash anything ==='.PHP_EOL;

/*
 * User uses SoftDeletes, so deleting an employee leaves their attendance rows
 * behind while User::find() starts returning null. Every attendance path
 * dereferences that user.
 */
check('a missing employee fails closed, not on a null deref', function () use ($phpCode) {
    $src = $phpCode(base_path('app/Traits/LogAttendance.php'));

    if (! preg_match('/if\s*\(\s*!\s*\$this->user\s*\)/', $src)) {
        throw new RuntimeException('syncAttendance still dereferences a null user');
    }

    return 'guarded';
});

check('one bad employee cannot abandon a whole shift', function () use ($phpCode) {
    $src = $phpCode(base_path('app/Jobs/ScheduleAutoCheckoutJobs.php'));

    if (! preg_match('/try\s*\{/', $src) || ! preg_match('/catch\s*\(/', $src)) {
        throw new RuntimeException('auto-checkout has no per-employee isolation');
    }

    return 'isolated';
});

check('deleting an employee closes their attendance first', function () use ($phpCode) {
    $src = $phpCode(base_path('app/Repositories/UserRepository.php'));

    if (! str_contains($src, 'closeOpenAttendance')) {
        throw new RuntimeException('deletion strands any open break the employee had');
    }

    // Order matters: after $user->delete() the employee is soft-deleted and the
    // close would be operating on a record the rest of the app treats as gone.
    if (strpos($src, 'closeOpenAttendance') > strpos($src, '$user->delete()')) {
        throw new RuntimeException('closes attendance AFTER deleting the employee');
    }

    return 'closed first';
});

echo PHP_EOL.'=== the app is not a dead end ==='.PHP_EOL;

$flutter = base_path('../../Flutter/source_code/lib');

check('the lock is not wired straight to is_in_break', function () use ($dartCode, $flutter) {
    $overlay = "{$flutter}/page/home/view/widget/break_lock_overlay.dart";

    if (! file_exists($overlay)) {
        return 'skipped - Flutter tree not present';
    }

    $src = $dartCode($overlay);

    if (str_contains($src, 'breakInfo?.isInBreak')) {
        throw new RuntimeException('reads isInBreak directly - no escape when the break will not close');
    }

    if (! str_contains($src, 'isLockedOnBreak')) {
        throw new RuntimeException('does not use the guarded lock getter');
    }

    return 'guarded';
});

check('the employee is given a way out of it', function () use ($dartCode, $flutter) {
    $provider = "{$flutter}/core/providers/home/home_provider.dart";

    if (! file_exists($provider)) {
        return 'skipped - Flutter tree not present';
    }

    $src = $dartCode($provider);

    foreach (['dismissBreakLock', 'refreshBreakStatus', 'isLockedOnBreak'] as $needle) {
        if (! str_contains($src, $needle)) {
            throw new RuntimeException("no escape from the break lock: {$needle} missing");
        }
    }

    return 'dismiss + refresh';
});

/*
 * A break end queued offline used to return success and leave the lock up: the
 * employee was told it worked and then stared at the same full-screen overlay,
 * because `is_in_break` only changes when the SERVER closes the break.
 */
check('an offline break end lifts the lock locally', function () use ($dartCode, $flutter) {
    $provider = "{$flutter}/core/providers/home/home_provider.dart";

    if (! file_exists($provider)) {
        return 'skipped - Flutter tree not present';
    }

    $src = $dartCode($provider);

    // Both offline paths - the pre-flight connectivity check and the
    // network-error fallback - must set it, or one of them still locks.
    if (substr_count($src, '_breakEndPendingSync = true') < 2) {
        throw new RuntimeException('a queued break end still leaves the employee locked');
    }

    return 'both offline paths';
});

/*
 * The likeliest reason End Break never reached the server.
 *
 * ConnectivityService decides online/offline for EVERY punch - check in, check
 * out, break start, break end - and "offline" silently diverts the punch into a
 * local queue instead of sending it. That decision used to rest on resolving
 * `example.com`, a third-party domain with no relationship to this service. On
 * any network with filtered DNS or a captive portal the app declares itself
 * offline while the API host is perfectly reachable.
 */
check('reachability probes the API host, not a third party', function () use ($dartCode, $flutter) {
    $path = "{$flutter}/core/services/connectivity_service.dart";

    if (! file_exists($path)) {
        return 'skipped - Flutter tree not present';
    }

    $src = $dartCode($path);

    if (preg_match('/InternetAddress\.lookup\(\s*[\'"]/', $src)) {
        throw new RuntimeException('probes a hardcoded domain - offline decision depends on an unrelated host');
    }

    if (! str_contains($src, 'TenantStore.apiBaseUrl')) {
        throw new RuntimeException('probe is not derived from the workspace API host');
    }

    // No timeout means a hung DNS server blocks a punch indefinitely.
    if (! str_contains($src, '.timeout(')) {
        throw new RuntimeException('lookup has no timeout');
    }

    return 'API host + timeout';
});

/*
 * A 401 must not be able to loop the app out of every session.
 *
 * Session teardown makes network calls, and the 401 handler runs teardown. So
 * a 401 raised BY teardown re-entered the handler and looped: 333 DELETE
 * /device-token calls in one day, and an employee who could not stay signed in
 * because each new session was wiped seconds after login by the cascade still
 * running from the previous attempt. They could not reach the End Break button
 * at all - which is why this lives in this file.
 *
 * Three independent guards, asserted separately: any one stops the loop, and
 * checking all three means removing one is a visible failure rather than a
 * silent narrowing.
 */
check('a 401 during teardown cannot loop the session', function () use ($dartCode, $flutter) {
    $handler = "{$flutter}/core/services/auth_error_handler.dart";
    $session = "{$flutter}/core/services/session_manager.dart";
    $api = "{$flutter}/configs/api_configs.dart";

    foreach ([$handler, $session, $api] as $path) {
        if (! file_exists($path)) {
            return 'skipped - Flutter tree not present';
        }
    }

    // 1. The handler refuses to re-enter while already tearing down.
    if (! str_contains($dartCode($handler), '_handling')) {
        throw new RuntimeException('handleUnauthorized has no re-entrancy guard');
    }

    // 2. The 401 path does not make the authenticated call that cannot succeed.
    if (! str_contains($dartCode($handler), 'notifyServer: false')) {
        throw new RuntimeException('the 401 path still tries to unregister with a dead token');
    }

    if (! str_contains($dartCode($session), 'bool notifyServer')) {
        throw new RuntimeException('endSession cannot skip the server call');
    }

    // 3. The interceptor never escalates a teardown call's own 401.
    if (! str_contains($dartCode($api), 'device-token')) {
        throw new RuntimeException('interceptor does not exempt the teardown endpoint');
    }

    return '3 guards';
});

check('the two escape actions are translated in all 5 locales', function () use ($flutter) {
    $dir = dirname($flutter).'/assets/translations';

    if (! is_dir($dir)) {
        return 'skipped - Flutter tree not present';
    }

    $missing = [];

    foreach (['en', 'ar', 'es', 'hi', 'zh'] as $locale) {
        $json = json_decode((string) file_get_contents("{$dir}/{$locale}.json"), true) ?: [];

        foreach (['break_check_again', 'break_continue_anyway'] as $key) {
            if (empty($json[$key])) {
                $missing[] = "{$locale}.{$key}";
            }
        }
    }

    if ($missing !== []) {
        throw new RuntimeException(implode(', ', $missing));
    }

    return '5/5';
});

echo PHP_EOL;

$skips = $GLOBALS['skips'] ?? 0;

if ($GLOBALS['failures'] === 0) {
    // Never claim the app-side checks passed when they did not run. On the
    // server the Flutter tree is absent by design; those four are proven by
    // running this file from the repo root instead.
    echo $skips === 0
        ? 'A BREAK CAN ALWAYS BE ESCAPED'.PHP_EOL
        : "A BREAK CAN ALWAYS BE ESCAPED (server side) - {$skips} app-side check(s) SKIPPED, run this from the repo to cover them".PHP_EOL;
} else {
    echo "{$GLOBALS['failures']} FAILURE(S) - AN EMPLOYEE CAN BE LOCKED OUT".PHP_EOL;
}
