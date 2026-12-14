<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use Stancl\Tenancy\Database\Models\Domain;

return [
    'tenant_model' => Tenant::class,

    /**
     * Tenant IDs are the subdomain label (e.g. "acme"), not UUIDs.
     *
     * The id becomes the database name via prefix + id, and a human-readable
     * database (tenant_acme) is far easier to operate, back up and restore than
     * tenant_9f8c1e2a-.... IDs are validated by App\Rules\AvailableSubdomain,
     * which enforces exactly what is safe to interpolate into CREATE DATABASE.
     */
    'id_generator' => null,

    'domain_model' => Domain::class,

    /**
     * Hosts serving the CENTRAL app: super-admin panel, public signup, billing.
     * A request to one of these never resolves as a tenant.
     *
     * NOTE: these values are built from env() rather than read from
     * config/tenancy_domains.php. Config files may not call config() on each
     * other - Laravel loads them alphabetically, so tenancy.php is evaluated
     * before tenancy_domains.php and the lookup silently returns an empty
     * array, leaving this list with only the loopback entries. Both files
     * derive from the same TENANCY_ROOT_DOMAIN env var instead; the test
     * `central domains stay in sync` asserts they cannot drift.
     */
    'central_domains' => array_values(array_filter([
        env('TENANCY_ROOT_DOMAIN', 'kafaatk.com'),
        'www.'.env('TENANCY_ROOT_DOMAIN', 'kafaatk.com'),
        '127.0.0.1',
        'localhost',
    ])),

    /**
     * Tenancy bootstrappers are executed when tenancy is initialized.
     * Their responsibility is making Laravel features tenant-aware.
     *
     * To configure their behavior, see the config keys below.
     */
    'bootstrappers' => [
        Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper::class,

        // Prefix-based, NOT stancl's CacheTenancyBootstrapper.
        //
        // The stock bootstrapper separates tenants with cache TAGS, which
        // requires a taggable store. Laravel's `database` and `file` stores are
        // not taggable, and this deployment uses `database` - the stock class
        // throws "This cache store does not support tagging" on the first
        // tenant-context cache call. Prefixing achieves the same isolation on
        // any store. See App\Tenancy\PrefixCacheTenancyBootstrapper.
        App\Tenancy\PrefixCacheTenancyBootstrapper::class,

        Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper::class,

        // Per-tenant mail / S3 / Pusher credentials. Must come AFTER the
        // database bootstrapper - it reads integration_settings out of the
        // tenant's own database, so the connection has to be swapped first.
        App\Tenancy\IntegrationConfigTenancyBootstrapper::class,
        // Stancl\Tenancy\Bootstrappers\RedisTenancyBootstrapper::class, // Note: phpredis is needed
    ],

    /**
     * Database tenancy config. Used by DatabaseTenancyBootstrapper.
     */
    'database' => [
        // Pinned by name, NOT env(): the central connection must stay central
        // even when DB_CONNECTION points elsewhere. App\Models\Central\* models
        // pin the same connection.
        'central_connection' => 'central',

        /**
         * Connection used as a "template" for the dynamically created tenant connection.
         * Defined in config/database.php with a deliberately null database name.
         */
        'template_tenant_connection' => 'tenant_template',

        /**
         * Tenant database names are prefix + tenant_id + suffix.
         *
         * NOTE the trailing underscore. The package default is 'tenant', which
         * would produce "tenantacme"; App\Services\Tenancy\TenantProvisioner and
         * database/schema/README.md both specify "tenant_acme". These two must
         * agree or provisioning writes to one database and tenancy reads another.
         */
        'prefix' => 'tenant_',
        'suffix' => '',

        /**
         * TenantDatabaseManagers are classes that handle the creation & deletion of tenant databases.
         */
        'managers' => [
            'sqlite' => Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager::class,
            'mysql' => Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager::class,
            'mariadb' => Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager::class,
            'pgsql' => Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager::class,

        /**
         * Use this database manager for MySQL to have a DB user created for each tenant database.
         * You can customize the grants given to these users by changing the $grants property.
         */
            // 'mysql' => Stancl\Tenancy\TenantDatabaseManagers\PermissionControlledMySQLDatabaseManager::class,

        /**
         * Disable the pgsql manager above, and enable the one below if you
         * want to separate tenant DBs by schemas rather than databases.
         */
            // 'pgsql' => Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLSchemaManager::class, // Separate by schema instead of database
        ],
    ],

    /**
     * Cache tenancy config. Used by CacheTenancyBootstrapper.
     *
     * This works for all Cache facade calls, cache() helper
     * calls and direct calls to injected cache stores.
     *
     * Each key in cache will have a tag applied on it. This tag is used to
     * scope the cache both when writing to it and when reading from it.
     *
     * You can clear cache selectively by specifying the tag.
     */
    'cache' => [
        'tag_base' => 'tenant', // This tag_base, followed by the tenant_id, will form a tag that will be applied on each cache call.
    ],

    /**
     * Filesystem tenancy config. Used by FilesystemTenancyBootstrapper.
     * https://tenancyforlaravel.com/docs/v3/tenancy-bootstrappers/#filesystem-tenancy-boostrapper.
     */
    'filesystem' => [
        /**
         * Each disk listed in the 'disks' array will be suffixed by the suffix_base, followed by the tenant_id.
         */
        'suffix_base' => 'tenant',
        'disks' => [
            'local',
            'public',
            // 's3',
        ],

        /**
         * Use this for local disks.
         *
         * See https://tenancyforlaravel.com/docs/v3/tenancy-bootstrappers/#filesystem-tenancy-boostrapper
         */
        'root_override' => [
            // Disks whose roots should be overridden after storage_path() is suffixed.
            'local' => '%storage_path%/app/',
            'public' => '%storage_path%/app/public/',
        ],

        /**
         * Should storage_path() be suffixed.
         *
         * Note: Disabling this will likely break local disk tenancy. Only disable this if you're using an external file storage service like S3.
         *
         * For the vast majority of applications, this feature should be enabled. But in some
         * edge cases, it can cause issues (like using Passport with Vapor - see #196), so
         * you may want to disable this if you are experiencing these edge case issues.
         */
        'suffix_storage_path' => true,

        /**
         * DISABLED DELIBERATELY. Do not turn this back on.
         *
         * When enabled, FilesystemTenancyBootstrapper rewrites the asset() root
         * to route('stancl.tenancy.asset') while a tenant is initialised, so
         * every asset('assets/...') call renders as
         *   https://<tenant>.kafaatk.com/tenancy/assets/assets/...
         * which stancl serves out of the tenant's storage/app/public.
         *
         * This application's ~139 asset() calls point at the STATIC theme
         * shipped in public/assets (17 MB of bootstrap, lineawesome, jquery,
         * select2, images). Those files are not in tenant storage and never
         * will be, so every one of them 404'd and every tenant page rendered
         * with no CSS and no JavaScript - including the login form, whose
         * device-uuid.min.js is required for the login POST to validate.
         *
         * Turning this off is safe here because nothing in this app uses
         * asset() for tenant-owned files. Uploaded files (avatars, attendance
         * selfies, employee documents) are addressed by getFilePath() ->
         * tenantFileUrl() -> route('tenant.file'), a separate authorised route
         * (routes/web.php). See app/Helpers/helpers.php.
         *
         * It does NOT weaken file isolation. Per-tenant storage comes from the
         * separate storage_path() suffixing and filesystems.disks.*.root
         * override in the same bootstrapper, both of which are unaffected by
         * this flag. tenant_asset() also still works if it is ever needed.
         */
        'asset_helper_tenancy' => false,
    ],

    /**
     * Redis tenancy config. Used by RedisTenancyBootstrapper.
     *
     * Note: You need phpredis to use Redis tenancy.
     *
     * Note: You don't need to use this if you're using Redis only for cache.
     * Redis tenancy is only relevant if you're making direct Redis calls,
     * either using the Redis facade or by injecting it as a dependency.
     */
    'redis' => [
        'prefix_base' => 'tenant', // Each key in Redis will be prepended by this prefix_base, followed by the tenant id.
        'prefixed_connections' => [ // Redis connections whose keys are prefixed, to separate one tenant's keys from another.
            // 'default',
        ],
    ],

    /**
     * Features are classes that provide additional functionality
     * not needed for tenancy to be bootstrapped. They are run
     * regardless of whether tenancy has been initialized.
     *
     * See the documentation page for each class to
     * understand which ones you want to enable.
     */
    'features' => [
        // Enables tenancy()->impersonate(), used by App\Services\Tenancy\TenantImpersonator
        // for audited super-admin support access. Tokens are single-use and
        // short-lived; the token table lives in the CENTRAL database.
        Stancl\Tenancy\Features\UserImpersonation::class,
        // Stancl\Tenancy\Features\TelescopeTags::class,
        // Stancl\Tenancy\Features\UniversalRoutes::class,
        // Stancl\Tenancy\Features\TenantConfig::class, // https://tenancyforlaravel.com/docs/v3/features/tenant-config
        // Stancl\Tenancy\Features\CrossDomainRedirect::class, // https://tenancyforlaravel.com/docs/v3/features/cross-domain-redirect
        // Stancl\Tenancy\Features\ViteBundler::class,
    ],

    /**
     * DISABLED DELIBERATELY - this is a security control, not a preference.
     *
     * The only thing this registers is
     *   GET /tenancy/assets/{path}  ->  Stancl\Tenancy\Controllers\TenantAssetsController
     * whose ONLY middleware is InitializeTenancyByDomain. There is no
     * authentication and no authorization: it streams any file under the
     * tenant's `public` disk to anyone who asks.
     *
     * That disk is where this application stores attendance selfies, employee
     * ID documents and payslips, under time()+uniqid() filenames the audit
     * already flagged as guessable (docs/tenancy-audit.md §12). So the route
     * silently re-opened exactly the hole TenantFileController was written to
     * close - an anonymous GET returned a file that the app's own /files/{path}
     * route correctly refuses.
     *
     * Verified against production before disabling: a probe file written to
     * tenantkafaatdemo's public disk was returned in full, with no session, at
     * /tenancy/assets/uploads/<name>, while /files/uploads/<name> redirected to
     * login. See scripts/verify_storage.php section 6.
     *
     * Nothing in this application calls tenant_asset() or references
     * route('stancl.tenancy.asset'), so removing it has no call sites to fix.
     * Tenant-owned files are served exclusively by the authenticated
     * route('tenant.file') (routes/web.php).
     */
    'routes' => false,

    /**
     * Parameters used by the tenants:migrate command.
     */
    'migration_parameters' => [
        '--force' => true, // This needs to be true to run migrations in production.
        '--path' => [database_path('migrations/tenant')],
        '--realpath' => true,
    ],

    /**
     * Parameters used by the tenants:seed command.
     */
    'seeder_parameters' => [
        '--class' => 'DatabaseSeeder', // root seeder class
        // '--force' => true, // This needs to be true to seed tenant databases in production
    ],
];
