<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Append-only record of operator actions.
 *
 * Every super-admin impersonation of a tenant user MUST write a row here
 * (Phase 3), as must plan changes, manual extensions, suspensions and
 * deprovisioning. Rows are never updated or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('super_admin_id')->nullable()
                ->constrained('super_admins')->nullOnDelete();
            $table->string('tenant_id')->nullable()->index();

            // e.g. impersonate.start, impersonate.end, plan.change,
            // subscription.suspend, tenant.deprovision
            $table->string('action')->index();

            $table->string('target_type')->nullable();
            $table->string('target_id')->nullable();

            $table->text('description')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
