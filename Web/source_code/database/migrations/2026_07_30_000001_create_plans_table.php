<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Subscription plans and their enforceable limits.
 *
 * Limits are stored here and enforced server-side at the point of creation
 * (Phase 5), never only in the UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Money. Currency is per-plan on purpose: never assume one
            // currency across tenants.
            $table->decimal('price', 12, 2)->default(0);
            $table->char('currency', 3)->default('SAR');
            $table->enum('interval', ['monthly', 'yearly'])->default('monthly');
            $table->unsignedSmallInteger('trial_days')->default(0);

            // Enforceable limits. NULL means unlimited.
            $table->unsignedInteger('max_employees')->nullable();
            $table->unsignedInteger('max_branches')->nullable();
            $table->unsignedInteger('max_storage_mb')->nullable();

            // Feature flags, e.g. {"selfie_attendance": true, "payroll": false}
            $table->json('features')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
