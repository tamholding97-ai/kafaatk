<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing
|--------------------------------------------------------------------------
|
| Published deliberately. Until now no config/cors.php existed, so the
| framework fallback applied: paths ['api/*'], allowed_origins ['*']. That had
| two consequences worth stating, because both are fixed here.
|
|   1. `/files/*` sent no CORS headers at all, so every uploaded image -
|      avatars, attendance selfies, award badges, notice attachments - failed
|      to load in a browser client on another origin. Flutter 3.44 has no HTML
|      renderer left; CanvasKit and skwasm both fetch images via XHR and decode
|      them, so an image without CORS headers is a hard failure, not a
|      cosmetic one.
|
|   2. allowed_origins ['*'] let any website on the internet drive the API
|      with a token it had obtained. supports_credentials is false, so this
|      was not exploitable on its own, but there is no reason to keep it once
|      there is a known first-party web origin.
|
| supports_credentials stays FALSE. Auth is a Sanctum bearer token, not a
| cookie, and SESSION_DOMAIN is contractually pinned to null so a session
| cookie cannot span tenant subdomains (DEPLOYMENT.md §4,
| docs/tenancy-audit.md §14.2). Turning credentials on here would be the first
| step toward re-opening that.
|
*/

return [

    /*
     * `files/*` is here for the reason above. It is NOT a relaxation of that
     * route's authorization - it still requires an authenticated user; CORS
     * only decides whether the browser hands the response to the page.
     */
    'paths' => ['api/*', 'files/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
     * The first-party web client only. Native mobile clients send no Origin
     * header and are not subject to CORS, so tightening this cannot affect
     * the installed app fleet.
     *
     * Env-driven so a staging origin can be added without a code change;
     * comma-separated.
     */
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'CORS_ALLOWED_ORIGINS',
            'https://app.'.env('TENANCY_ROOT_DOMAIN', 'kafaatk.com')
        ))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    /*
     * `Date` is not on the CORS-safelist, so without exposing it
     * getAllResponseHeaders() hides it from JS entirely. The web client needs
     * a server-authoritative clock (it has no NTP - no UDP in a browser), and
     * this lets a plain response double as a coarse time source alongside
     * GET /api/v1/server-time.
     */
    'exposed_headers' => ['Date'],

    'max_age' => 3600,

    'supports_credentials' => false,

];
