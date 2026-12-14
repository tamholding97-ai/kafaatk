<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Idempotency ledger for inbound gateway webhooks.
 *
 * A webhook processed twice means a double charge or a double extension.
 * The handler MUST insert into this table first, inside the same transaction
 * as the side effect: the unique index on (gateway, event_id) makes a
 * redelivery fail fast instead of applying the effect again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('gateway');
            $table->string('event_id');          // the gateway's own event id
            $table->string('event_type')->nullable();
            $table->string('tenant_id')->nullable()->index();

            $table->enum('status', [
                'received', 'processed', 'failed', 'ignored',
            ])->default('received')->index();

            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            // The idempotency guarantee.
            $table->unique(['gateway', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
