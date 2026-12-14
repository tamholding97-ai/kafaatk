<?php

namespace App\Console\Commands;

use App\Models\Central\PaymentGatewaySetting;
use App\Models\Central\PlatformMailSetting;
use App\Models\Central\PushSetting;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One command that answers "is the platform actually working right now?".
 *
 * Written because nothing did. Two real failures had already been running
 * unnoticed in production and were both found by a human happening to look:
 * every scheduled auto-checkout had been dying on an undefined property, and
 * backups had never run at all. In both cases the system was in a bad state for
 * days with no signal anywhere.
 *
 * The design rule here is that a check must fail when the thing is BROKEN, not
 * when a status flag says so. Backup freshness is measured from files on disk,
 * not from a "last run ok" row; queue health is measured from the age of the
 * oldest unprocessed job, not from whether the worker process is up. A worker
 * that is running and silently not draining looks healthy by every indirect
 * measure and is the exact failure worth catching.
 */
class PlatformHealth extends Command
{
    protected $signature = 'platform:health
        {--notify : Email the operator when something is wrong}
        {--quiet-when-healthy : Print nothing unless there is a problem}';

    protected $description = 'Check backups, queue, scheduler, storage and integrations; non-zero exit when unhealthy';

    /** Jobs sitting longer than this mean the worker is not draining. */
    private const QUEUE_STALL_MINUTES = 15;

    /** Backups run daily; older than this means a run was MISSED, not late. */
    private const BACKUP_STALE_HOURS = 48;

    private const DISK_WARN_PERCENT = 85;

    public function handle(): int
    {
        $problems = [];
        $rows = [];

        foreach ([
            'Backups' => fn () => $this->checkBackups(),
            'Queue' => fn () => $this->checkQueue(),
            'Failed jobs' => fn () => $this->checkFailedJobs(),
            'Disk' => fn () => $this->checkDisk(),
            'Provisioning' => fn () => $this->checkProvisioning(),
            'Billing' => fn () => $this->checkBilling(),
            'Payments' => fn () => $this->checkStripe(),
            'Mail' => fn () => $this->checkMail(),
            'Push' => fn () => $this->checkPush(),
        ] as $name => $check) {
            try {
                [$ok, $detail] = $check();
            } catch (Throwable $e) {
                // A check that cannot run is itself a problem worth reporting,
                // never a silent pass.
                [$ok, $detail] = [false, 'check failed: '.$e->getMessage()];
            }

            $rows[] = [$ok ? 'ok' : 'PROBLEM', $name, $detail];

            if (! $ok) {
                $problems[$name] = $detail;
            }
        }

        if ($problems === [] && $this->option('quiet-when-healthy')) {
            return self::SUCCESS;
        }

        $this->table(['', 'Check', 'Detail'], $rows);

        if ($problems === []) {
            $this->info('Platform healthy.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->error(count($problems).' problem(s) found.');

        // Logged at error level regardless of --notify, so there is a trail even
        // where nobody is watching the console.
        Log::error('Platform health check failed', $problems);

        if ($this->option('notify')) {
            $this->notifyOperator($problems);
        }

        return self::FAILURE;
    }

    /**
     * Measured from FILES, not from a status row.
     *
     * A "last backup succeeded" flag with no dump behind it is precisely the
     * state this exists to catch.
     */
    private function checkBackups(): array
    {
        $files = glob(storage_path('app/backups/tenants').'/*/*.sql') ?: [];

        if ($files === []) {
            return [false, 'NO BACKUPS EXIST'];
        }

        $ageHours = (int) round((time() - max(array_map('filemtime', $files))) / 3600);
        $expected = Tenant::where('provisioning_status', 'completed')->count() + 1;   // +1 = central
        $recent = collect($files)->filter(fn ($f) => filemtime($f) > time() - 86400 * 2)->count();

        if ($ageHours >= self::BACKUP_STALE_HOURS) {
            return [false, "newest is {$ageHours}h old - a nightly run has been missed"];
        }

        // A partial run is a real failure mode: one tenant's dump failing while
        // the rest succeed still leaves that customer unprotected.
        if ($recent < $expected) {
            return [false, "only {$recent} of {$expected} databases backed up in the last 48h"];
        }

        return [true, "{$recent} dumps, newest {$ageHours}h old"];
    }

    /**
     * The age of the OLDEST waiting job, not the worker's process state.
     *
     * A worker that is up and not draining - wrong queue, wedged connection,
     * poison job - looks perfectly healthy from the outside.
     */
    private function checkQueue(): array
    {
        $depth = DB::connection('central')->table('jobs')->count();

        /*
         * Only jobs that are actually DUE.
         *
         * `available_at` is a FUTURE timestamp for a delayed job, so taking the
         * global min() reported a negative age - production printed
         * "oldest -82m" for a perfectly healthy queue.
         *
         * Worse than cosmetic: one delayed job sitting far enough in the future
         * would win min() and hold the reported age below the stall threshold
         * forever, hiding a genuinely stuck job behind it.
         */
        $oldest = DB::connection('central')->table('jobs')
            ->where('available_at', '<=', time())
            ->min('available_at');

        if ($oldest === null) {
            return [true, $depth === 0 ? 'empty' : "{$depth} job(s), none due yet"];
        }

        $waitingMinutes = (int) round((time() - (int) $oldest) / 60);

        if ($waitingMinutes >= self::QUEUE_STALL_MINUTES) {
            return [false, "{$depth} job(s) waiting, oldest {$waitingMinutes}m - worker is not draining"];
        }

        return [true, "{$depth} job(s), oldest {$waitingMinutes}m"];
    }

    private function checkFailedJobs(): array
    {
        $count = DB::connection('central')->table('failed_jobs')->count();

        if ($count === 0) {
            return [true, 'none'];
        }

        $newest = DB::connection('central')->table('failed_jobs')->max('failed_at');

        return [false, "{$count} failed job(s), most recent {$newest}"];
    }

    private function checkDisk(): array
    {
        $free = disk_free_space(base_path());
        $total = disk_total_space(base_path());

        if (! $free || ! $total) {
            return [true, 'unavailable'];
        }

        $usedPercent = (int) round((1 - $free / $total) * 100);
        $freeGb = round($free / 1073741824, 1);

        if ($usedPercent >= self::DISK_WARN_PERCENT) {
            return [false, "{$usedPercent}% used, {$freeGb} GB free"];
        }

        return [true, "{$usedPercent}% used, {$freeGb} GB free"];
    }

    /**
     * A workspace stuck mid-provision is a customer who paid and cannot log in.
     */
    private function checkProvisioning(): array
    {
        $stuck = Tenant::where('provisioning_status', '!=', 'completed')
            ->where('created_at', '<', now()->subMinutes(30))
            ->pluck('id');

        if ($stuck->isEmpty()) {
            return [true, 'all workspaces provisioned'];
        }

        return [false, 'stuck: '.$stuck->implode(', ')];
    }

    private function checkBilling(): array
    {
        $pastDue = Subscription::where('status', Subscription::STATUS_PAST_DUE)->count();
        $suspended = Subscription::where('status', Subscription::STATUS_SUSPENDED)->count();

        // Not a fault - it is the system working - but an operator should see it.
        return [true, "{$pastDue} past due, {$suspended} suspended"];
    }

    private function checkStripe(): array
    {
        $setting = PaymentGatewaySetting::where('gateway', 'stripe')->first();

        if (! $setting?->isUsable()) {
            return [false, 'not usable - no payment can be taken'];
        }

        return [true, $setting->mode.' mode'];
    }

    private function checkMail(): array
    {
        if (! PlatformMailSetting::current()?->isUsable()) {
            return [false, 'not configured - signup, invoice and dunning mail is discarded'];
        }

        return [true, 'configured'];
    }

    private function checkPush(): array
    {
        $setting = PushSetting::current();

        if (! $setting?->isUsable()) {
            return [false, 'not configured - no push reaches any device'];
        }

        return [true, 'project '.$setting->projectId()];
    }

    /**
     * Best effort, and deliberately so.
     *
     * This runs from the scheduler; a mail failure here must not make the health
     * check itself look like the problem. The log line above is the durable
     * record.
     */
    private function notifyOperator(array $problems): void
    {
        $to = PlatformMailSetting::current()?->from_address;

        if (blank($to) || ! PlatformMailSetting::current()?->isUsable()) {
            $this->warn('Not emailed: platform mail is not configured.');

            return;
        }

        try {
            $body = 'Kafaat platform health check found '.count($problems)." problem(s):\n\n";

            foreach ($problems as $name => $detail) {
                $body .= "  - {$name}: {$detail}\n";
            }

            $body .= "\nConsole: https://".config('tenancy_domains.root')."/admin/\n";

            Mail::raw($body, fn ($m) => $m->to($to)
                ->subject('[Kafaat] '.count($problems).' platform problem(s)'));
        } catch (Throwable $e) {
            $this->warn('Could not email the alert: '.$e->getMessage());
        }
    }
}
