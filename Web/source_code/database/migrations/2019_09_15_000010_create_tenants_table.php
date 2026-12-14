<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            // The subdomain label, e.g. "acme". Becomes database `tenant_acme`.
            // Length-capped to match App\Rules\AvailableSubdomain (max 40) and
            // to stay inside MySQL's 64-char database name limit once prefixed.
            $table->string('id', 40)->primary();

            // Custom columns. These are declared in
            // App\Models\Central\Tenant::getCustomColumns() so stancl stores
            // them as real columns instead of folding them into `data`.
            // They are here because the super-admin panel filters on them.
            $table->string('name');

            $table->enum('status', ['pending', 'active', 'suspended', 'archived'])
                ->default('pending')
                ->index();

            // Attendance is timezone-critical and currency is never uniform
            // across tenants, so both are per-tenant rather than global config.
            $table->string('timezone')->default('UTC');
            $table->char('currency', 3)->default('SAR');

            $table->enum('provisioning_status', ['pending', 'running', 'completed', 'failed'])
                ->default('pending')
                ->index();
            $table->timestamp('provisioned_at')->nullable();

            // Set when access is withdrawn. The tenant's database is retained;
            // archiving is reversible by design.
            $table->timestamp('archived_at')->nullable();

            $table->timestamps();
            $table->json('data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
}
