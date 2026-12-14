<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TENANT database. One row per signed-in device, holding its FCM token.
 *
 * This table is where cross-tenant push isolation actually lives. The platform
 * shares one Firebase project (see push_settings), so a device token is simply a
 * bearer capability to reach one handset - FCM will deliver to any token
 * presented, with no notion of who owns it.
 *
 * Storing tokens per tenant means a send can only ever address devices read from
 * the resolved tenant's own database. Putting them centrally, or keying them by
 * user id alone, would make "notify user 5" ambiguous across workspaces - and
 * every workspace has a user 5.
 *
 * Not a column on `users`: one employee legitimately has several devices, and a
 * handset shared by two employees must be able to move between them.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * Guarded, because this table reaches a tenant by TWO routes.
         *
         * New workspaces are built from database/schema/tenant-baseline.sql, which
         * now contains user_devices - and provisioning never runs pending
         * migrations. Existing workspaces get it from this file via
         * tenants:migrate-all. A workspace created from the baseline and later
         * swept by migrate-all would therefore hit "table already exists" and
         * abort the rest of the fleet's migration.
         */
        if (Schema::hasTable('user_devices')) {
            return;
        }

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->index();

            /*
             * Unique across the workspace, NOT per user.
             *
             * A shared handset that logs out and back in as someone else must
             * move the token to the new owner, not end up delivering one
             * employee's notifications to another. Registration therefore
             * upserts on the token and overwrites user_id.
             *
             * 512 chars: FCM tokens are ~160 today but have grown before, and
             * the failure mode of a too-short column is a silently truncated
             * token that never receives anything.
             */
            $table->string('token', 512)->unique();

            $table->string('platform', 16)->nullable();   // android | ios
            $table->string('app_version', 32)->nullable();

            // Used to prune devices that stopped checking in.
            $table->timestamp('last_seen_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');
    }
};
