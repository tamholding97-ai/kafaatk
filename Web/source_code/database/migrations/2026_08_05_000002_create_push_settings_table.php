<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. The Firebase service account used to send push.
 *
 * ONE shared Firebase project for the whole platform, not one per tenant. There
 * is a single published app build with a single bundle id, so per-tenant Firebase
 * projects are not expressible - the same decision, for the same reason, as the
 * shared Pusher app documented in IntegrationConfigTenancyBootstrapper.
 *
 * Cross-tenant isolation therefore does NOT come from separate credentials. It
 * comes from token ownership: device tokens live in each tenant's own database
 * and a send only ever receives tokens read from the resolved tenant. FCM has no
 * channel-authorisation equivalent - a device token is a bearer capability to
 * reach one handset - so that property is the entire guarantee.
 *
 * The service-account JSON is `encrypted:array`. It contains a private key that
 * can send push to every installed copy of the app; it must not be readable from
 * a database dump or a backup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('is_enabled')->default(false);

            // Not secret, and needed to build the endpoint URL. Queryable so an
            // operator can confirm which Firebase project is wired without
            // decrypting anything.
            $table->string('project_id')->nullable();

            // Encrypted: the whole service-account JSON.
            $table->text('credentials')->nullable();

            $table->foreignId('updated_by')->nullable()
                ->constrained('super_admins')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_settings');
    }
};
