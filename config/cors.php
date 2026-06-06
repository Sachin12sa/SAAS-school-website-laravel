<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    | For the Shikshara mobile app, the API is consumed by Flutter which does
    | not send browser-style CORS preflight requests. However, keeping CORS
    | correctly configured ensures web-based API consumers (Postman, web app
    | future SPA features) also work correctly.
    |
    | Production note: tighten `allowed_origins` to your specific domains.
    | Never leave '*' in production if cookies/credentials are used.
    | Since the mobile app uses Sanctum Bearer tokens (NOT cookies),
    | '*' is safe for the /api/* paths.
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
    | In production, replace '*' with your actual domains:
    | 'allowed_origins' => ['https://*.shikshara.com', 'https://shikshara.com'],
    */
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
    | Must be false when allowed_origins is '*'.
    | Only set to true if you switch to explicit origin list + cookie-based auth.
    */
    'supports_credentials' => false,

];
