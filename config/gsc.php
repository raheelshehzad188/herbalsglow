<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Google Search Console (platform-wide, Super Admin)
    |--------------------------------------------------------------------------
    | Client ID / secret / tokens are stored encrypted in saas_settings.
    | Optional env fallbacks for local bootstrap only — prefer Super Admin UI.
    */
    'client_id' => env('GSC_CLIENT_ID', ''),
    'client_secret' => env('GSC_CLIENT_SECRET', ''),
    'api_key' => env('GSC_API_KEY', ''),
    'redirect_path' => '/superadmin/google-search-console/callback',
    'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
    'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
    'token_url' => 'https://oauth2.googleapis.com/token',
    'api_base' => 'https://www.googleapis.com/webmasters/v3',
    'cache_ttl_seconds' => (int) env('GSC_CACHE_TTL', 1800), // 30 minutes
    'default_date_range_days' => (int) env('GSC_DATE_RANGE_DAYS', 28),
    'http_timeout' => 20,
];
