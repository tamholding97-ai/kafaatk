<?php

namespace App\Providers;

use App\Models\SalaryConfiguration;
use App\Models\Setting\AddonSetting;
use App\Models\Setting\IntegrationSetting;
use App\Models\Setting\Setting;
use App\Models\User;
use App\Models\UserWisePermission;
use App\Observers\AddonSettingObserver;
use App\Observers\IntegrationSettingObserver;
use App\Observers\SalaryConfigurationObserver;
use App\Observers\SettingObserver;
use App\Observers\UserObserver;
use App\Observers\UserWisePermissionObserver;
use Exception;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('pdf', function ($app) {
            return new \App\Services\PdfService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.custom');

        if (isSecureConn()) {
            URL::forceScheme('https');
        }

        try {
            Setting::observe(SettingObserver::class);
            UserWisePermission::observe(UserWisePermissionObserver::class);
            AddonSetting::observe(AddonSettingObserver::class);
            IntegrationSetting::observe(IntegrationSettingObserver::class);
            SalaryConfiguration::observe(SalaryConfigurationObserver::class);
            User::observe(UserObserver::class);

            // Plan limits, applied on creation regardless of which code path
            // creates the record - web controller, mobile API or the queued
            // importer. See App\Observers\PlanLimitObserver.
            foreach (array_keys(\App\Observers\PlanLimitObserver::WATCHED) as $model) {
                $model::observe(\App\Observers\PlanLimitObserver::class);
            }

            /*
             * Integration config (mail / S3 / Pusher) is NO LONGER read here.
             *
             * A provider boots long before the tenancy middleware resolves a
             * host, so the default connection is still central - which has no
             * `settings` or `integration_settings` table. The Schema::hasTable()
             * guard inside setConfigs() therefore failed and nothing was
             * applied; under tenancy this code had quietly stopped working.
             * And when it did apply, it applied ONCE PER PROCESS, so a worker
             * serving many tenants kept the first tenant's SMTP password and S3
             * keys for all of them (docs/tenancy-audit.md §7.3).
             *
             * It now runs per tenant, after the database connection is swapped:
             * App\Tenancy\IntegrationConfigTenancyBootstrapper.
             */

        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }

    private function setConfigs()
    {
        if (Schema::hasTable('settings') && Schema::hasTable('integration_settings')) {

            config([
                'filesystems.default' => globalSetting('default_storage', 'integration'),

                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => globalSetting('mail_host', 'integration'),
                'mail.mailers.smtp.port' => (int) globalSetting('mail_port', 'integration'),
                'mail.mailers.smtp.encryption' => globalSetting('mail_encryption', 'integration'),
                'mail.mailers.smtp.username' => globalSetting('mail_username', 'integration'),
                'mail.mailers.smtp.password' => globalSetting('mail_password', 'integration'),
                'mail.from.address' => globalSetting('mail_from_address', 'integration'),
                'mail.from.name' => globalSetting('mail_from_name', 'integration'),
            ]);

            if (globalSetting('default_storage', 'integration') == 's3') {
                config([
                    'filesystems.disks.s3.key' => globalSetting('aws_access_key_id', 'integration'),
                    'filesystems.disks.s3.secret' => globalSetting('aws_secret_access_key', 'integration'),
                    'filesystems.disks.s3.region' => globalSetting('aws_default_region', 'integration'),
                    'filesystems.disks.s3.bucket' => globalSetting('aws_bucket', 'integration'),
                    'filesystems.disks.s3.endpoint' => globalSetting('aws_endpoint_url', 'integration'),
                    'filesystems.disks.s3.use_path_style_endpoint' => globalSetting('aws_use_path_style_endpoint', 'integration') ? true : false,
                ]);
            }

        }
    }

    private function setPusherConfig()
    {
        if (Schema::hasTable('integration_settings') && config('broadcasting.default') == 'pusher') {
            $pusherKey = globalSetting('pusher_app_key', 'integration');
            $pusherSecret = globalSetting('pusher_app_secret', 'integration');
            $pusherAppId = globalSetting('pusher_app_id', 'integration');
            $pusherCluster = globalSetting('pusher_app_cluster', 'integration');

            // Only set Pusher config if all required values are present
            if (! empty($pusherKey) && ! empty($pusherSecret) && ! empty($pusherAppId) && ! empty($pusherCluster)) {
                config([
                    'broadcasting.connections.pusher.key' => $pusherKey,
                    'broadcasting.connections.pusher.secret' => $pusherSecret,
                    'broadcasting.connections.pusher.app_id' => $pusherAppId,
                    'broadcasting.connections.pusher.options.cluster' => $pusherCluster,
                ]);
            } else {
                // If Pusher credentials are missing, fall back to null driver
                config([
                    'broadcasting.default' => 'null',
                ]);
            }
        }
    }

    /**
     * DISABLED under multi-tenancy. Retained so the removal is explicit rather
     * than looking like an accidental deletion.
     *
     * This ran on every boot where config was not cached, and did two harmful
     * things once tenancy exists:
     *
     *  1. `Artisan::queue('optimize')` compiles a config cache in a worker.
     *     setConfigs()/setPusherConfig() above overwrite mail, S3 and Pusher
     *     credentials from the database at boot, so whichever tenant happened
     *     to be active would have ITS SMTP password and S3 keys baked into the
     *     shared compiled config for every other tenant.
     *  2. `DB::table('jobs')` runs on the default connection, which in tenant
     *     context is that tenant's database - so every tenant queued its own
     *     optimize job, on an unindexed LIKE '%...%' full scan each boot.
     *     scripts/verify_jobs.php caught exactly this: a third, failing job
     *     appearing in a queue that should have held two.
     *
     * Config caching belongs in the deploy pipeline (`php artisan optimize`),
     * not in a request lifecycle.
     */
    private function configCache(): void
    {
        // intentionally empty
    }
}
