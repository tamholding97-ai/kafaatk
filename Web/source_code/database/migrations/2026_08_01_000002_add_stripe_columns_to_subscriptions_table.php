<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CENTRAL database only. Where a workspace's saved card lives.
 *
 * Recurrence is owned here, not by Stripe: there is no Stripe Subscription
 * object. The first payment goes through Checkout with
 * `setup_future_usage: off_session`, which returns a Customer and a
 * PaymentMethod; those two ids are all that is needed to charge the same card
 * again when the period rolls over.
 *
 * They are ids, not card data - nothing here is sensitive on its own and none of
 * it can be used outside our own Stripe account, so unlike the API keys these
 * are stored plainly and left queryable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->after('plan_id');
            $table->string('stripe_payment_method_id')->nullable()->after('stripe_customer_id');

            // Set when a customer asks to stop. Access continues to
            // current_period_end and the card is simply not charged again, so
            // this is a flag rather than an immediate state change.
            $table->timestamp('cancel_at_period_end')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_customer_id',
                'stripe_payment_method_id',
                'cancel_at_period_end',
            ]);
        });
    }
};
