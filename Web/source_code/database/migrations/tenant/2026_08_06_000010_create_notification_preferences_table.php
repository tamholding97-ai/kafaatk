<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TENANT database. Which notification categories an employee wants pushed.
 *
 * Needed because push is now raised by ~20 different events. Without a way to
 * turn off the noisy ones, the first thing a user does is mute Kafaat at the OS
 * level - and then they miss their leave approval too. A per-category switch
 * keeps the important ones reachable.
 *
 * Stored as an OPT-OUT: a row exists only when someone has switched a category
 * off. No row means enabled, so a new employee gets everything without needing
 * rows seeded for them, and adding a new category later does not silently
 * arrive muted for existing staff.
 *
 * Enforced server-side, in NotificationService, before the push is sent -
 * filtering on the device would be too late, because the phone has already
 * buzzed. The in-app notification is still written either way: muting push is
 * not the same as refusing the record, and an employee who mutes announcements
 * should still find them in the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Guarded: this table reaches a tenant by two routes - the baseline for
        // new workspaces, this migration for existing ones. See the
        // user_devices migration for the same reasoning.
        if (Schema::hasTable('notification_preferences')) {
            return;
        }

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');

            // A group name, not a raw event type: 'approvals', 'announcements',
            // 'attendance', 'records', 'support'. Grouping keeps the settings
            // screen to five switches instead of twenty.
            $table->string('category', 32);

            $table->timestamps();

            // One row per user per category, and the lookup is always by user.
            $table->unique(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
