<?php

namespace App\Console\Commands;

use App\Models\Central\AuditLog;
use App\Models\Central\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a platform operator account.
 *
 * CLI-only on purpose: there is no self-service route to operator access, and
 * no tenant-facing surface that can create one. Anyone able to run this already
 * has shell access to the server.
 */
class SuperAdminCreate extends Command
{
    protected $signature = 'super-admin:create
        {email : Login email}
        {--name= : Display name}
        {--role=owner : owner|admin|support|billing}
        {--password= : Password (generated and shown once if omitted)}';

    protected $description = 'Create a platform operator account in the central database';

    public function handle(): int
    {
        $email = $this->argument('email');
        $role = $this->option('role');

        if (! in_array($role, ['owner', 'admin', 'support', 'billing'], true)) {
            $this->error("Invalid role [{$role}].");

            return self::FAILURE;
        }

        if (SuperAdmin::where('email', $email)->exists()) {
            $this->error("An operator with [{$email}] already exists.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(20);

        $validator = validator(
            ['password' => $password],
            ['password' => [Password::defaults()->min(12)]]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $admin = SuperAdmin::create([
            'name' => $this->option('name') ?: Str::before($email, '@'),
            'email' => $email,
            'password' => $password, // hashed by the model cast
            'role' => $role,
            'is_active' => true,
        ]);

        AuditLog::record('super_admin.created', [
            'target_type' => SuperAdmin::class,
            'target_id' => (string) $admin->id,
            'after' => ['email' => $email, 'role' => $role],
        ]);

        $this->info("Operator created: {$email} ({$role})");

        if (! $this->option('password')) {
            $this->warn('Generated password (shown once): '.$password);
        }

        return self::SUCCESS;
    }
}
