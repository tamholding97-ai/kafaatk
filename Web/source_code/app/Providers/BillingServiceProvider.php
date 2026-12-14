<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Binds the configured payment gateway.
 *
 * Controllers and services type-hint the CONTRACT, never a provider, so
 * swapping to a real gateway is a config change plus one new class.
 */
class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function () {
            $name = config('billing.gateway');
            $class = config("billing.gateways.{$name}");

            if (! $class || ! class_exists($class)) {
                // Fail loudly. A missing gateway must not silently degrade into
                // "no payments are processed" - that looks like everything is
                // free rather than like an outage.
                throw new RuntimeException(
                    "Unknown billing gateway [{$name}]. Check config/billing.php."
                );
            }

            return $this->app->make($class);
        });
    }
}
