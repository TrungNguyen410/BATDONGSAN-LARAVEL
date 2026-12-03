<?php

/*
 * Java's CorsConfigurationSource: only the configured origins may read the JSON API from a browser.
 * Laravel's default config would answer every origin with "*".
 */
return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        env('APP_URL', 'http://localhost'),
    ))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
