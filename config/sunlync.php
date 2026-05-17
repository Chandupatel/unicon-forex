<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SunLync API Connection
    |--------------------------------------------------------------------------
    | Authentication: HTTP Basic Auth on every request.
    | ngrok: When SUNLYNC_SKIP_BROWSER_WARNING=true the client sends the
    |   "ngrok-skip-browser-warning: true" header required by the ngrok tunnel.
    */

    'protocol'  => env('SUNLYNC_PROTOCOL', 'https'),
    'host'      => env('SUNLYNC_HOST', ''),
    'port'      => env('SUNLYNC_PORT', 443),
    'base_path' => '/slapi',
    'username'  => env('SUNLYNC_USERNAME', ''),
    'password'  => env('SUNLYNC_PASSWORD', ''),
    'timeout'   => (int) env('SUNLYNC_TIMEOUT', 30),

    // Set true when the SunLync API is served behind an ngrok tunnel
    'skip_browser_warning' => (bool) env('SUNLYNC_SKIP_BROWSER_WARNING', false),

    // Default SunLync identifiers used when registering new users.
    // These are salon-level values provided by SunLync during onboarding.
    'default_storecode' => env('SUNLYNC_DEFAULT_STORECODE', '0000000001'),
    'default_empno'     => env('SUNLYNC_DEFAULT_EMPNO', '0000000001'),
];
