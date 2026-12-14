<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Individual payment attempts against an invoice.
 *
 * Gateway-agnostic: `gateway` + `gateway_payment_id` identify the remote
 * record. The unique pair prevents the same gateway payment being recorded
 * twice if a webhook is redelivered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices');

            $table->enum('status', [
                'pending', 'succeeded', 'failed', 'refunded',
            ])->default('pending')->index();

            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('SAR');

            $table->string('gateway');
            $table->string('gateway_payment_id')->nullable();
            $table->string('method')->nullable();       // card, mada, transfer...
            $table->string('failure_code')->nullable();
            $table->text('failure_message')->nullable();

            $table->timestamp('processed_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_payment_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
