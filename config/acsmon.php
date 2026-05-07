<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | ACS Monitor — base URL
    |--------------------------------------------------------------------------
    |
    | Root URL of your ACS Monitor install. The package appends /api/v1.
    | Trailing slashes are trimmed automatically.
    |
    */

    'base_url' => env('ACSMON_BASE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Bearer token
    |--------------------------------------------------------------------------
    |
    | Long-lived token issued from Settings → Users in your ACS Monitor
    | install. Preferred over storing email + password in env. Leave null
    | if you intend to call AcsMonitor::login() at runtime.
    |
    */

    'token' => env('ACSMON_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Login fallback (optional)
    |--------------------------------------------------------------------------
    |
    | If `token` is null and these are set, the package will trade them
    | for a token on first use and cache it in memory for the request
    | lifecycle. Prefer a long-lived token in production.
    |
    */

    'email'    => env('ACSMON_EMAIL'),
    'password' => env('ACSMON_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | HTTP client options
    |--------------------------------------------------------------------------
    |
    | Forwarded directly to Guzzle. See:
    | https://docs.guzzlephp.org/en/stable/request-options.html
    |
    */

    'http' => [
        'timeout'         => (float) env('ACSMON_TIMEOUT', 30),
        'connect_timeout' => (float) env('ACSMON_CONNECT_TIMEOUT', 10),
        'verify'          => env('ACSMON_VERIFY_TLS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | The package can optionally cache `system/health` and similar
    | low-churn responses to reduce load on the monitoring server.
    |
    */

    'cache' => [
        'enabled' => (bool) env('ACSMON_CACHE_ENABLED', false),
        'store'   => env('ACSMON_CACHE_STORE', null),    // null = default cache store
        'ttl'     => (int)  env('ACSMON_CACHE_TTL', 60), // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Queue connection / queue used by the shipped jobs
    | (ForwardAlertEvents, SyncDevices, etc.).
    |
    */

    'queue' => [
        'connection' => env('ACSMON_QUEUE_CONNECTION', null),
        'queue'      => env('ACSMON_QUEUE_NAME', 'default'),
    ],

];
