<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Operator accounts for the panel at
 * kafaatk.com/admin/dashboard.
 *
 * Deliberately a separate table and a separate auth guard from tenant `users`:
 * a super admin is not an employee of any tenant, and no tenant login must
 * ever be able to escalate into this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');

            $table->enum('role', ['owner', 'admin', 'support', 'billing'])
                ->default('support');

            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_admins');
    }
};
