<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Services\Tenancy\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Repairs workspaces whose users cannot log in.
 *
 * Provisioning originally created the first admin's `users` row and nothing
 * else. LoginController refuses any user with no duty schedule, or whose
 * attendance configuration has no weekends or timezone, and hasPermission()
 * reads user_wise_permissions rather than the role - so those workspaces were
 * created successfully and then could not be signed into by anybody, with an
 * error that reads like a wrong password.
 *
 * TenantProvisioner now does this at creation time. This command applies the
 * same code to tenants created before that, and is safe to re-run: it only
 * inserts records that are missing, and changes nothing that already exists.
 *
 * Explicitly NOT destructive - no deletes, no truncates, no password resets.
 */
class TenantsRepairAdmins extends Command
{
    protected $signature = 'tenants:repair-admins
        {tenant?* : Tenant ids to repair (default: all provisioned tenants)}
        {--dry-run : Report what would change without writing}';

    protected $description = 'Add the duty schedule, attendance config and permissions a user needs in order to log in';

    public function handle(TenantProvisioner $provisioner): int
    {
        $tenants = Tenant::query()
            ->where('provisioning_status', 'completed')
            ->when($this->argument('tenant'), fn ($q) => $q->whereIn('id', $this->argument('tenant')))
            ->orderBy('id')
            ->get();

        if ($tenants->isEmpty()) {
            $this->warn('No provisioned tenants matched.');

            return self::SUCCESS;
        }

        $dryRun = $this->option('dry-run');
        $repaired = 0;
        $failed = 0;

        foreach ($tenants as $tenant) {
            try {
                $fixed = $tenant->run(function () use ($provisioner, $tenant, $dryRun) {
                    // The administrator is the lowest surviving user id - the
                    // one provisioning created. Only they get billing.
                    $adminId = DB::table('users')->whereNull('deleted_at')->min('id');

                    $broken = DB::table('users')
                        ->whereNull('deleted_at')
                        ->get()
                        ->filter(function ($user) use ($adminId) {
                            $noSchedule = ! DB::table('user_duty_schedules')
                                ->where('user_id', $user->id)->exists();

                            $config = DB::table('attendance_configurations')
                                ->where('user_id', $user->id)->first();

                            $permissionRow = DB::table('user_wise_permissions')
                                ->where('user_id', $user->id)->first();

                            $noPermissions = ! $permissionRow;

                            /*
                             * Workspaces created before self-service billing
                             * existed have a complete, working permission row
                             * that simply predates billing_read/billing_manage.
                             * Nothing above notices that, so their admin would
                             * get a 403 on a page we just shipped and told them
                             * to use. Detected separately, and only for the
                             * administrator.
                             */
                            $missingPlatform = $permissionRow
                                && $user->id === $adminId
                                && array_diff(
                                    TenantProvisioner::PLATFORM_PERMISSIONS,
                                    json_decode((string) $permissionRow->permissions, true) ?: []
                                ) !== [];

                            return $noSchedule
                                || ! $config
                                || empty($config->weekends)
                                || empty($config->time_zone)
                                || $noPermissions
                                || $missingPlatform;
                        });

                    if ($dryRun || $broken->isEmpty()) {
                        return $broken->pluck('email')->all();
                    }

                    foreach ($broken as $user) {
                        // 'tenant' is the connection stancl makes default
                        // inside run(); naming it keeps the provisioner from
                        // depending on ambient connection state.
                        $provisioner->makeAdminUsable('tenant', (int) $user->id, $user->role_id, [
                            'timezone' => $tenant->timezone ?: 'UTC',
                        ]);

                        // hasPermission() reads through a per-user cache, so a
                        // repaired admin would keep being refused until it aged
                        // out. Prefixed per tenant by the cache bootstrapper,
                        // which is why this has to happen inside run().
                        Cache::forget('user_permissions_'.$user->id);
                    }

                    return $broken->pluck('email')->all();
                });

                if ($fixed === []) {
                    $this->line("  = {$tenant->id}: nothing to repair");

                    continue;
                }

                $verb = $dryRun ? 'would repair' : 'repaired';
                $this->info("  + {$tenant->id}: {$verb} ".count($fixed).' user(s) — '.implode(', ', $fixed));
                $repaired++;
            } catch (Throwable $e) {
                // One unreachable tenant must not stop the rest of the fleet.
                $this->error("  ! {$tenant->id}: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info(($dryRun ? 'Dry run. ' : '')."Tenants needing repair: {$repaired}, failed: {$failed}, checked: {$tenants->count()}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
