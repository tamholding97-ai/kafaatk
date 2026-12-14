<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. One row per tenant subscription.
 *
 * `status` drives access control. Suspension blocks writes but must NEVER
 * destroy tenant data - a suspended tenant's database is left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            // stancl/tenancy uses a string primary key on `tenants`.
            // The FK is added separately once that table exists.
            $table->string('tenant_id')->index();
            $table->foreignId('plan_id')->constrained('plans');

            $table->enum('status', [
                'trialing',
                'active',
                'past_due',    // payment failed, still in grace
                'suspended',   // access blocked, data retained
                'cancelled',
                'expired',
            ])->default('trialing')->index();

            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();

            // Grace period after a failed payment, before suspension.
            $table->timestamp('grace_ends_at')->nullable();
            $table->unsignedTinyInteger('dunning_attempts')->default(0);

            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();

            // Gateway-agnostic: provider slug + that provider's own id.
            $table->string('gateway')->nullable();
            $table->string('gateway_subscription_id')->nullable();

            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_subscription_id']);
            $table->index(['status', 'current_period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
