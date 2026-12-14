<?php

namespace App\Services\Tenancy;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Creates and populates a tenant database from the generated baseline.
 *
 * Deliberately package-agnostic: it talks to MySQL through the central
 * connection and a runtime tenant connection, so it can be driven by
 * stancl/tenancy's provisioning job, an artisan command, or a test.
 *
 * Two rules this class exists to enforce:
 *   1. It NEVER drops or truncates anything. Teardown is a separate,
 *      archive-only path (see TenantArchiver).
 *   2. It fails closed. An unusable identifier, a missing baseline file or a
 *      database that already has tables aborts the whole operation rather
 *      than producing a half-built tenant.
 */
class TenantProvisioner
{
    /**
     * Database names cannot be bound as query parameters, so the identifier is
     * whitelisted rather than escaped. Lowercase alphanumerics plus underscore,
     * must start with a letter, max 40 chars (MySQL's limit is 64 and the
     * 'tenant_' prefix takes 7).
     */
    private const ID_PATTERN = '/^[a-z][a-z0-9_]{1,39}$/';

    public function __construct(
        private readonly string $schemaPath = '',
        private readonly string $seedPath = '',
    ) {}

    private function schemaFile(): string
    {
        return $this->schemaPath ?: database_path('schema/tenant-baseline.sql');
    }

    private function seedFile(): string
    {
        return $this->seedPath ?: database_path('schema/tenant-baseline-seed.sql');
    }

    public static function databaseNameFor(string $tenantId): string
    {
        return 'tenant_'.$tenantId;
    }

    /**
     * @param  array{company_name?:string,email?:string,phone?:string,branch_name?:string,
     *               admin_name?:string,admin_email?:string,admin_password?:string}  $profile
     * @return array{database:string,admin_email:string,admin_password:?string}
     */
    public function provision(string $tenantId, array $profile = []): array
    {
        $this->assertValidId($tenantId);
        $database = self::databaseNameFor($tenantId);

        $schema = $this->readBaseline($this->schemaFile());
        $seed = $this->readBaseline($this->seedFile());

        $this->createDatabase($database);
        $connection = $this->tenantConnection($database);

        $this->assertEmpty($connection, $database);

        try {
            DB::connection($connection)->unprepared($schema);
            DB::connection($connection)->unprepared($seed);

            $generatedPassword = null;
            if (empty($profile['admin_password'])) {
                $generatedPassword = Str::password(16);
                $profile['admin_password'] = $generatedPassword;
            }

            $this->writeCompanyProfile($connection, $profile);
            $this->updateMainBranch($connection, $profile);
            $this->applyCompanyBranding($connection, $profile);
            $adminEmail = $this->createFirstAdmin($connection, $profile);

            return [
                'database' => $database,
                'admin_email' => $adminEmail,
                'admin_password' => $generatedPassword,
            ];
        } catch (\Throwable $e) {
            // The half-built database is intentionally LEFT IN PLACE. Dropping
            // it here would be a destructive action taken automatically, and
            // the failure needs to be inspectable. Provisioning status is
            // tracked centrally; an operator decides what happens next.
            throw new RuntimeException(
                "Provisioning failed for tenant [{$tenantId}]; database [{$database}] left in place for inspection: ".$e->getMessage(),
                previous: $e
            );
        } finally {
            DB::purge($connection);
        }
    }

    private function assertValidId(string $tenantId): void
    {
        if (! preg_match(self::ID_PATTERN, $tenantId)) {
            throw new RuntimeException(
                "Refusing to provision: [{$tenantId}] is not a valid tenant identifier."
            );
        }
    }

    private function readBaseline(string $path): string
    {
        if (! is_readable($path)) {
            throw new RuntimeException("Baseline SQL not readable at [{$path}]. Run scripts/build_tenant_schema.py.");
        }

        $sql = file_get_contents($path);

        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException("Baseline SQL at [{$path}] is empty.");
        }

        return $sql;
    }

    private function createDatabase(string $database): void
    {
        $charset = config('database.connections.tenant_template.charset', 'utf8mb4');
        $collation = config('database.connections.tenant_template.collation', 'utf8mb4_unicode_ci');

        DB::connection('central')->statement(
            "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET {$charset} COLLATE {$collation}"
        );
    }

    /**
     * Registers a one-off connection pointed at the tenant database.
     */
    private function tenantConnection(string $database): string
    {
        $name = 'tenant_provisioning';
        $config = config('database.connections.tenant_template');
        $config['database'] = $database;

        config(["database.connections.{$name}" => $config]);
        DB::purge($name);

        return $name;
    }

    /**
     * Refuse to write into a database that already has tables. Provisioning
     * over live tenant data would be destructive.
     */
    private function assertEmpty(string $connection, string $database): void
    {
        $count = DB::connection($connection)->selectOne(
            'SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = ?',
            [$database]
        );

        if ((int) ($count->c ?? 0) > 0) {
            throw new RuntimeException(
                "Refusing to provision: database [{$database}] already contains tables."
            );
        }
    }

    /**
     * The baseline seed ships company row id 1 with its demo details blanked,
     * because rows in settings/roles/languages carry company_id = 1 behind a
     * foreign key - the company has to exist before the seed can load. So this
     * fills in the real details rather than inserting a second row.
     */
    private function writeCompanyProfile(string $connection, array $profile): void
    {
        DB::connection($connection)->table('companies')->updateOrInsert(
            ['id' => 1],
            [
                'name' => $profile['company_name'] ?? 'New Company',
                'company_name' => $profile['company_name'] ?? 'New Company',
                'email' => $profile['email'] ?? null,
                'phone' => $profile['phone'] ?? null,
                'status' => 'active',
                'updated_at' => now(),
            ]
        );
    }

    /**
     * The baseline seed ships branch id 1 named 'Head Office' with blank
     * contact details, because languages/weekends/leave_types need a branch to
     * exist. Fill in the tenant's real details here.
     */
    private function updateMainBranch(string $connection, array $profile): void
    {
        DB::connection($connection)->table('branches')->where('id', 1)->update(array_filter([
            'name' => $profile['branch_name'] ?? null,
            'email' => $profile['email'] ?? null,
            'phone' => $profile['phone'] ?? null,
            'updated_at' => now(),
        ], fn ($v) => $v !== null));
    }

    /**
     * Put the customer's own identity into brand_settings.
     *
     * These rows drive the workspace's page titles, landing page and login
     * screen. The vendor dump shipped its own identity in them - "TrustedHRM",
     * yourmail@yourdomain.com and a fake US street address - so without this a
     * real company's workspace advertised somebody else's brand and contact
     * details. The generated seed now blanks them (see
     * scripts/build_tenant_schema.py) and this fills in the real values.
     *
     * updateOrInsert rather than update: a seed that has been regenerated
     * without a given key must still end up with the tenant's value.
     */
    private function applyCompanyBranding(string $connection, array $profile): void
    {
        $values = array_filter([
            'company_name' => $profile['company_name'] ?? null,
            'company_email' => $profile['email'] ?? null,
            'company_phone' => $profile['phone'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        foreach ($values as $key => $value) {
            DB::connection($connection)->table('brand_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => now()],
            );
        }
    }

    private function createFirstAdmin(string $connection, array $profile): string
    {
        $email = $profile['admin_email'] ?? null;

        if (! $email) {
            throw new RuntimeException('Refusing to provision: admin_email is required.');
        }

        $adminRoleId = DB::connection($connection)->table('roles')->min('id');

        $userId = DB::connection($connection)->table('users')->insertGetId([
            'name' => $profile['admin_name'] ?? 'Administrator',
            'email' => $email,
            'password' => Hash::make($profile['admin_password']),
            'role_id' => $adminRoleId,
            'branch_id' => 1,
            'status' => 'permanent',
            'email_verified_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->makeAdminUsable($connection, $userId, $adminRoleId, $profile);

        return $email;
    }

    /**
     * Give the first admin the records the application requires to let them in.
     *
     * Creating the users row is not enough to produce an account that can log
     * in. LoginController rejects any user with no duty schedule, or whose
     * attendance configuration has no weekends or timezone, with "Your account
     * is not fully configured yet" - so a freshly provisioned workspace had an
     * owner who could never sign in to it. Self-service signup was completely
     * unusable, and the failure looked like a wrong password rather than a
     * provisioning gap.
     *
     * Separately, permissions are read from user_wise_permissions, not from the
     * role, so an admin with no row there passes every login check and then
     * fails every permission check on the other side.
     *
     * Mirrors what UserRepository does when an employee is created through the
     * UI, so a provisioned admin is indistinguishable from one added by hand.
     *
     * Public and idempotent so `tenants:repair-admins` can apply exactly the
     * same logic to workspaces created before this existed, rather than a
     * second implementation that could drift from this one. Every write is
     * guarded by an existence check: it only ever adds what is missing, and
     * never modifies or removes a record the tenant already has.
     */
    public function makeAdminUsable(string $connection, int $userId, ?int $roleId, array $profile): void
    {
        $db = DB::connection($connection);
        $timezone = $profile['timezone'] ?? 'UTC';
        $now = now();

        /*
         * A default shift, only if the workspace has none. Times are stored in
         * UTC (the application renders them in the user's timezone), so a 09:00
         * local start is converted rather than written literally - otherwise
         * every new tenant outside UTC would get a shift that starts at the
         * wrong time of day.
         */
        $dutyScheduleId = $db->table('duty_schedules')->min('id');

        if (! $dutyScheduleId) {
            $toUtc = function (string $time) use ($timezone): string {
                try {
                    return Carbon::createFromFormat('H:i:s', $time, $timezone)
                        ->setTimezone('UTC')
                        ->format('H:i:s');
                } catch (Throwable) {
                    return $time;
                }
            };

            $dutyScheduleId = $db->table('duty_schedules')->insertGetId([
                'shift' => 'General Shift',
                'start_time' => $toUtc('09:00:00'),
                'end_time' => $toUtc('17:00:00'),
                'checkin_consider_time' => 15,
                'checkout_consider_time' => 15,
                'hour' => 8,
                'max_over_time' => 60,
                'early_checkin_buffer' => 30,
                'is_tardy_applicable' => 1,
                'status' => 'active',
                'end_on_same_date' => 1,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! $db->table('user_duty_schedules')->where('user_id', $userId)->exists()) {
            $db->table('user_duty_schedules')->insert([
                'user_id' => $userId,
                'duty_schedule_id' => $dutyScheduleId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! $db->table('attendance_configurations')->where('user_id', $userId)->exists()) {
            /*
             * Weekends come from the workspace's own `weekends` table where
             * possible, so a tenant seeded with a Friday/Saturday weekend does
             * not silently get a Saturday/Sunday one.
             */
            $weekends = $db->table('weekends')
                ->where('is_weekend', 1)
                ->pluck('name')
                ->map(fn ($name) => strtolower((string) $name))
                ->values()
                ->all();

            $db->table('attendance_configurations')->insert([
                'user_id' => $userId,
                'time_zone' => $timezone,
                'attendance_method' => json_encode(['normal_attendance']),
                'weekends' => json_encode($weekends ?: ['saturday', 'sunday']),
                'is_free_ip' => 1,
                'is_free_location' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! $db->table('user_wise_permissions')->where('user_id', $userId)->exists()) {
            // Copy the role's permission set onto the user, which is where
            // hasPermission() actually reads from.
            $permissions = $roleId
                ? $db->table('role_wise_permissions')->where('role_id', $roleId)->value('permissions')
                : null;

            $db->table('user_wise_permissions')->insert([
                'user_id' => $userId,
                'permissions' => $permissions ?: json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        /*
         * Permissions the PLATFORM adds, which no role in the vendor's product
         * grants. Topped up even when the user already has a permission row,
         * because a workspace provisioned before a platform feature existed
         * would otherwise never gain access to it - the permission would sit in
         * the catalogue, held by nobody, and the screen would 403 forever.
         *
         * Must run AFTER the row exists. It did not, and returned early on
         * every fresh provision: new workspaces were getting billing only
         * because the baseline seed happens to put it on role 1, so an admin
         * given any other role would never have received it.
         */
        $this->grantPlatformPermissions($db, $userId);
    }

    /**
     * Permissions Kafaat adds on top of the vendor's product.
     *
     * Public because two callers need the same list: provisioning, for new
     * workspaces, and tenants:repair-admins, which backfills the ones created
     * before self-service billing existed. Two hardcoded copies would drift,
     * and the failure mode is a silent 403 on a page the customer is being
     * told to use.
     */
    public const PLATFORM_PERMISSIONS = ['billing_read', 'billing_manage'];

    /**
     * Grant those permissions to a workspace's administrator.
     *
     * The self-service billing screen is a Kafaat feature, so no role in the
     * original HRM grants it. Applied to the workspace ADMINISTRATOR only -
     * an ordinary employee has no business changing the company's plan or
     * cancelling the subscription.
     *
     * Idempotent, and only ever adds: it never removes a permission an operator
     * or the customer has deliberately taken away.
     */
    private function grantPlatformPermissions(\Illuminate\Database\Connection $db, int $userId): void
    {
        $platform = self::PLATFORM_PERMISSIONS;

        $row = $db->table('user_wise_permissions')->where('user_id', $userId)->first();

        if (! $row) {
            return;   // no permission row at all is a different repair
        }

        $current = json_decode((string) $row->permissions, true);

        if (! is_array($current)) {
            return;
        }

        // Only the first admin. Later employees inherit whatever their role
        // grants, which deliberately does not include billing.
        $isFirstAdmin = $db->table('users')->whereNull('deleted_at')->min('id') === $userId;

        if (! $isFirstAdmin) {
            return;
        }

        $missing = array_diff($platform, $current);

        if ($missing === []) {
            return;
        }

        $db->table('user_wise_permissions')->where('user_id', $userId)->update([
            'permissions' => json_encode(array_values(array_merge($current, $missing))),
            'updated_at' => now(),
        ]);
    }
}
