<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Adds the FKs from our billing tables to `tenants`.
 *
 * `tenants` is created by stancl/tenancy's own published migration, which may
 * not have run yet when this file is first added to the repo. The guard keeps
 * this migration safe to run in either order: if `tenants` is absent the FKs
 * are skipped, and re-running after the package is installed adds them.
 *
 * Deliberately restrictOnDelete, never cascade: deleting a tenant must not
 * silently destroy its billing history. Teardown soft-archives instead.
 */
return new class extends Migration
{
    private array $tables = ['subscriptions', 'invoices', 'payments', 'webhook_events', 'audit_logs'];

    public function up(): void
    {
        if (! Schema::hasTable('tenants')) {
            return;
        }

        foreach ($this->tables as $name) {
            if (! Schema::hasTable($name) || $this->hasForeignKey($name)) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) {
                $table->foreign('tenant_id')
                    ->references('id')->on('tenants')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            if (Schema::hasTable($name) && $this->hasForeignKey($name)) {
                Schema::table($name, function (Blueprint $table) {
                    $table->dropForeign(['tenant_id']);
                });
            }
        }
    }

    private function hasForeignKey(string $table): bool
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if (in_array('tenant_id', $foreignKey['columns'], true)) {
                return true;
            }
        }

        return false;
    }
};
