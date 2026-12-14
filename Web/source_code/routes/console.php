<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| Every task that touches tenant data MUST run through `tenants:run-each`,
| which executes it once per tenant inside that tenant's context and isolates
| per-tenant failures.
|
| Previously these ran once, globally, with tenancy disabled in console
| (docs/tenancy-audit.md §8.1): `app:user-status-check` executed every
| company's terminations, resignations and promotions in a single pass, and a
| single bad row aborted the chunk for every tenant after it. Employment
| status and payroll are the worst possible place for that shape of bug.
|
| Rule of thumb: if a command reads or writes employee, attendance, leave or
| payroll data, it belongs under `tenants:run-each`. Only infrastructure
| (queue workers, central housekeeping) runs globally.
|
*/

/*
 * Queue worker - infrastructure, runs globally.
 *
 * Tenant context travels inside each job's payload (stancl's
 * QueueTenancyBootstrapper), so a single worker safely drains jobs belonging
 * to many tenants. Proven by scripts/verify_jobs.php, which queues two
 * tenants' jobs simultaneously and asserts each writes only to its own
 * database.
 *
 * Uncomment the default-queue worker only if Supervisor is not running.
 */
// Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();

Schedule::command('queue:work --queue=import --stop-when-empty')
    ->everyMinute()
    ->withoutOverlapping();

/*
 * Employment status: terminations, resignations, promotions.
 * Per tenant, failures isolated.
 */
Schedule::command('tenants:run-each app:user-status-check --skip-inactive')
    ->everySixHours()
    ->withoutOverlapping();

/*
 * Auto check-out.
 *
 * Per tenant so each company's shifts are evaluated in its own database. A
 * schedule with no timezone of its own falls back to the TENANT's configured
 * timezone (AutoCheckOut.php), not the hardcoded 'Asia/Dhaka' the vendor
 * shipped - that fired auto-checkout at the wrong wall-clock time for every
 * company outside that zone.
 */
Schedule::command('tenants:run-each app:auto-check-out --skip-inactive')
    ->dailyAt('00:00')
    ->withoutOverlapping();

/*
 * Fail-safe for the above.
 *
 * `app:auto-check-out` only ever looks at duty schedules whose status is
 * 'active', so an employee on a 'pending' schedule is never scheduled for
 * checkout by any path. Two employees on a live workspace were left with
 * status='break' permanently that way - and the mobile app locks itself behind
 * a full-screen overlay for exactly as long as that status persists, so it
 * reads to the employee as "the app crashed and won't open".
 *
 * This sweep ignores schedules entirely and works from each attendance row's
 * own stamped auto_check_out_time, so no schedule state can strand anyone.
 * Hourly, with a two-hour grace, so it can never race the normal path.
 */
Schedule::command('tenants:run-each app:close-stale-attendance --skip-inactive')
    ->hourly()
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| Billing
|--------------------------------------------------------------------------
|
| Both run globally, not per tenant: they read the CENTRAL subscriptions and
| invoices tables and never touch a tenant database.
|
| Order matters. Charging runs first so a card that succeeds today is never
| swept an hour later by a grace period that had already lapsed.
*/

/*
 * Renew: charge the card saved at the first payment for any subscription whose
 * period has ended. The outcome is applied by Stripe's webhook, not here, so
 * one verified code path decides what a payment means.
 */
Schedule::command('billing:charge-due')
    ->dailyAt('02:00')
    ->withoutOverlapping();

/*
 * Sweep: withdraw access once the grace period AND the retry budget are spent.
 *
 * This was missing entirely. sweepExpired() existed and was covered by the
 * verification suite, but nothing in production ever called it - so a failed
 * payment opened a grace period that never resolved, and a workspace could use
 * the product indefinitely without paying.
 */
Schedule::command('billing:sweep')
    ->dailyAt('03:00')
    ->withoutOverlapping();

/*
 * Republish tenant hostnames to Traefik.
 *
 * Provisioning already does this inline; this is the reconciler that repairs a
 * missed or failed sync (and repopulates the file if the Traefik dynamic
 * directory is ever recreated). Cheap and idempotent.
 */
Schedule::command('tenants:sync-routes')->hourly()->withoutOverlapping();

/*
 * Health check, every 15 minutes.
 *
 * Added because nothing was watching anything. Two real production failures had
 * been running unnoticed for days and were both found by a person happening to
 * look: every scheduled auto-checkout was dying on an undefined property, and
 * backups had never run at all.
 *
 * --quiet-when-healthy so the scheduler log records problems rather than a
 * running commentary; --notify emails the operator, which starts working the
 * moment platform mail is configured and warns rather than fails until then.
 *
 * Exits non-zero when unhealthy, so an external uptime probe can watch it too.
 */
Schedule::command('platform:health --notify --quiet-when-healthy')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

/*
 * Nightly backup of the central database and every tenant database.
 *
 * This is `tenants:backup`, NOT the vendor's app:auto-database-backup. That one
 * stays disabled permanently: DatabaseBackupController.php:35 and
 * AutoDatabaseBackup.php:49 write the dump under public_path('database-backups'),
 * i.e. INSIDE THE WEB ROOT - a downloadable copy of a customer's entire database
 * at a guessable URL. `tenants:backup` writes to storage/app/backups/ at 0600,
 * which nothing serves.
 *
 * Turned on now because nothing was backing anything up at all: the command
 * existed and was covered by the suite, but was never scheduled, and the
 * production image had no mysqldump - so every run would have failed anyway.
 * A backup system that is tested but never runs is the worst of both worlds,
 * because it stops anyone worrying about it.
 *
 * 01:00, ahead of billing:charge-due at 02:00, so the night's snapshot predates
 * any money movement.
 *
 * IMPORTANT, and not yet solved: these dumps sit on the SAME DISK as the
 * database they came from. That covers a bad migration, a wrong DELETE and a
 * dropped table. It does NOT cover losing the volume or the host. Getting them
 * off the box is a separate, still-outstanding piece of work.
 */
Schedule::command('tenants:backup --keep=14')
    ->dailyAt('01:00')
    ->withoutOverlapping()
    ->runInBackground();
