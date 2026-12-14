<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Billing documents issued to a tenant.
 *
 * Invoices are append-only in practice: never delete, use `status` to void.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions');

            $table->string('number')->unique();

            $table->enum('status', [
                'draft', 'open', 'paid', 'void', 'uncollectible',
            ])->default('draft')->index();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->char('currency', 3)->default('SAR');

            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->string('gateway')->nullable();
            $table->string('gateway_invoice_id')->nullable();

            // Snapshot of tenant billing details at issue time, so a later
            // tenant edit never rewrites history on an issued invoice.
            $table->json('billing_details')->nullable();
            $table->json('line_items')->nullable();

            $table->timestamps();

            $table->unique(['gateway', 'gateway_invoice_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
