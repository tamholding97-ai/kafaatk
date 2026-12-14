<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Operator-editable platform policy.
 *
 * Key/value rather than a column per setting, because these are policy switches
 * that get added one at a time and a migration per toggle is how a schema rots.
 * It is deliberately NOT the tenant-side `settings` table: that one lives inside
 * each customer's database and is theirs to edit. This is the platform's, and a
 * tenant must never be able to reach it.
 *
 * Values are plain, not encrypted - unlike payment_gateway_settings, nothing
 * here is a credential. If a secret ever belongs in here, it belongs in its own
 * encrypted column instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();

            $table->string('key')->unique();
            $table->text('value')->nullable();

            $table->foreignId('updated_by')->nullable()
                ->constrained('super_admins')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
