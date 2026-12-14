<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Root domain
    |--------------------------------------------------------------------------
    |
    | Tenants are addressed as <subdomain>.<root>. The apex itself is the
    | central application (super-admin panel, public signup) and is never
    | resolvable as a tenant.
    |
    */

    'root' => env('TENANCY_ROOT_DOMAIN', 'kafaatk.com'),

    /*
    |--------------------------------------------------------------------------
    | Central hostnames
    |--------------------------------------------------------------------------
    |
    | Requests to these hosts use the central connection and the central route
    | file. A hostname that is neither central nor a known tenant domain must
    | be rejected - never silently treated as either.
    |
    */

    'central' => [
        env('TENANCY_ROOT_DOMAIN', 'kafaatk.com'),
        'www.'.env('TENANCY_ROOT_DOMAIN', 'kafaatk.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved subdomains
    |--------------------------------------------------------------------------
    |
    | Labels a tenant may never claim. Three reasons they are here:
    |
    |   - Infrastructure: taking 'mail' or 'ns1' would break real services.
    |   - Impersonation: a tenant on 'admin', 'billing' or 'support' could
    |     phish other customers using a legitimate-looking address on our own
    |     domain.
    |   - Future use: reserving now is free; reclaiming a live tenant's
    |     subdomain later means a migration and a customer conversation.
    |
    | Matching is case-insensitive and exact. Also see 'reserved_patterns'.
    |
    */

    'reserved' => [
        // required by the brief
        'www', 'api', 'admin', 'mail', 'app',

        // central application surfaces
        'central', 'dashboard', 'panel', 'console', 'portal', 'account',
        'accounts', 'billing', 'invoice', 'invoices', 'pay', 'payment',
        'payments', 'checkout', 'subscribe', 'subscription', 'plans',
        'pricing', 'signup', 'register', 'login', 'auth', 'sso', 'oauth',

        // infrastructure and mail
        'ns', 'ns1', 'ns2', 'dns', 'mx', 'smtp', 'imap', 'pop', 'pop3',
        'webmail', 'email', 'ftp', 'sftp', 'ssh', 'vpn', 'proxy', 'gateway',
        'cdn', 'static', 'assets', 'media', 'img', 'images', 'files',
        'download', 'downloads', 'upload', 'uploads', 'storage', 'backup',
        'backups', 'db', 'database', 'redis', 'cache', 'queue', 'worker',

        // environments
        'dev', 'develop', 'development', 'stage', 'staging', 'test',
        'testing', 'qa', 'uat', 'sandbox', 'demo', 'preview', 'beta',
        'alpha', 'local', 'localhost', 'prod', 'production',

        // company and support surfaces
        'support', 'help', 'helpdesk', 'docs', 'documentation', 'kb',
        'status', 'blog', 'news', 'about', 'contact', 'legal', 'privacy',
        'terms', 'security', 'abuse', 'postmaster', 'hostmaster', 'webmaster',
        'noreply', 'no-reply', 'info', 'sales', 'marketing', 'careers',

        // brand
        'kafaat', 'kafaatk', 'trustedhrm', 'hrm', 'onest', 'onesttech',
    ],

    /*
    |--------------------------------------------------------------------------
    | Reserved patterns
    |--------------------------------------------------------------------------
    |
    | Regular expressions applied in addition to the exact list above.
    |
    */

    'reserved_patterns' => [
        '/^xn--/',              // punycode - homograph phishing risk
        '/^(www|api|admin)\d*$/', // www2, api3, admin1 ...
        '/^_/',                 // underscore-prefixed (SRV/DKIM style records)
    ],

    /*
    |--------------------------------------------------------------------------
    | Subdomain format
    |--------------------------------------------------------------------------
    |
    | Must match the database identifier rules enforced by TenantProvisioner:
    | lowercase, starts with a letter, alphanumerics and underscore, 2-40 chars.
    |
    */

    'pattern' => '/^[a-z][a-z0-9_]{1,39}$/',

];
