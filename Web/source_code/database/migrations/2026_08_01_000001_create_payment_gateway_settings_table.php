<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Payment provider credentials, entered by an operator.
 *
 * These were previously env-only (BILLING_* in docker-compose.yml), which meant
 * rotating a key or moving between test and live required a redeploy. Holding
 * them here lets an operator do it from the console.
 *
 * `credentials` is a single blob rather than one column per key because the set
 * of keys differs per provider - Stripe needs publishable/secret/webhook-signing,
 * a local acquirer will need something else - and widening the table for each
 * one is how a schema rots.
 *
 * It is cast `encrypted:array` on the model. That is deliberate and it is the
 * first encrypted-at-rest column in this application: a Stripe secret key can
 * move money, so unlike the tenant-side SMTP and S3 secrets (which are stored in
 * plaintext and should not be) it must not be readable from a database dump, a
 * backup, or a stray SELECT in a support session. The trade-off is that the
 * ciphertext is bound to APP_KEY - rotating that key without re-encrypting makes
 * these values unrecoverable, and the operator simply re-enters them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->id();

            $table->string('gateway')->unique();   // 'stripe'
            $table->boolean('is_enabled')->default(false);

            // Which credential set is live. Test mode is the default so a fresh
            // install can never take a real payment by accident.
            $table->enum('mode', ['test', 'live'])->default('test');

            // Encrypted blob: { test: {publishable_key, secret_key, webhook_secret},
            //                   live: { ... } }
            $table->text('credentials')->nullable();

            // Who last touched the keys. Kept for the same reason the audit log
            // exists; nullOnDelete so removing an operator never destroys the
            // settings row.
            $table->foreignId('updated_by')->nullable()
                ->constrained('super_admins')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_settings');
    }
};
