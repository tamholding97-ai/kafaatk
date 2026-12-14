<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active gateway
    |--------------------------------------------------------------------------
    |
    | Resolved to an App\Contracts\PaymentGateway implementation. Adding a real
    | provider means writing one class and changing this value - nothing in
    | SubscriptionManager, the controllers or the audit trail changes.
    |
    */

    'gateway' => env('BILLING_GATEWAY', 'stripe'),

    'gateways' => [
        'stripe' => App\Services\Billing\Gateways\StripeGateway::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | Currency is per-plan; this is only the fallback for a plan that omits it.
    | Never assume one currency across tenants.
    |
    */

    'default_currency' => env('BILLING_DEFAULT_CURRENCY', 'SAR'),

    /*
    |--------------------------------------------------------------------------
    | Plan a new signup starts on
    |--------------------------------------------------------------------------
    |
    | Slug of the plan a self-service signup is placed on, as a trial. If the
    | slug does not exist the tenant is still created - it simply has no
    | subscription yet, and an operator assigns one from the panel. Signup must
    | never fail because billing is misconfigured: the workspace and its data
    | are the customer's, the subscription is our bookkeeping.
    |
    */

    'default_plan' => env('BILLING_DEFAULT_PLAN', 'starter'),

];
