<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Kafaat's own outbound mail account.
 *
 * Two distinct jobs, which is why this is central and not a tenant setting:
 *
 *  1. PLATFORM mail - signup confirmations, invoices, receipts, dunning warnings.
 *     These are sent by Kafaat to a customer, outside any tenant context, so
 *     there is no tenant `settings` table to read them from. Before this, all of
 *     it went to `mail.default = log` and was silently discarded.
 *
 *  2. FALLBACK for a workspace that has not configured its own SMTP. The rule is
 *     the owner's: tenant has SMTP -> send as the tenant; tenant has none ->
 *     send over Kafaat's account. Nine of ten live workspaces have none, so
 *     without this their approval and password-reset mail goes nowhere.
 *
 * Single row, like a settings singleton. `credentials` is one encrypted blob for
 * the same reasons as payment_gateway_settings: an SMTP password is a credential
 * that must not be readable from a database dump or a backup, and the tenant-side
 * SMTP settings storing it in plaintext is a precedent to move away from, not to
 * copy. Ciphertext is bound to APP_KEY; rotating that means re-entering it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_mail_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('is_enabled')->default(false);

            // Encrypted blob: { host, port, encryption, username, password }
            $table->text('credentials')->nullable();

            /*
             * The envelope identity, deliberately NOT inside the encrypted blob:
             * it is not a secret, it is displayed in the console, and it is what
             * SPF/DKIM align against. Keeping it queryable also means an operator
             * can see who mail claims to be from without decrypting anything.
             */
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();

            $table->foreignId('updated_by')->nullable()
                ->constrained('super_admins')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_mail_settings');
    }
};
