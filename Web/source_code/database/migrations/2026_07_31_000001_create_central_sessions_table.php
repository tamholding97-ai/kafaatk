<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Session store for the central app.
 *
 * Corrects an omission in 2026_07_30_000009: that migration deliberately left
 * `sessions` out, on the reasoning that the central app was "API/panel only and
 * does not share a session store with tenants". The second half is right - the
 * store must NOT be shared - but the first half was wrong: the operator panel
 * authenticates on the `super_admin` guard, which is a SESSION driver, and
 * SESSION_DRIVER=database. Without this table every central request 500s on
 * `Table 'kafaat_central.sessions' doesn't exist`.
 *
 * This is a separate table from each tenant's own `sessions`, which is exactly
 * what keeps an operator session and a tenant employee session distinct.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sessions')) {
            return;
        }

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            // No foreign key to a users table: central has none. Operators live
            // in `super_admins`, and tenant users live in tenant databases.
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
