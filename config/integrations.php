<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform Meta / TikTok OAuth apps (Super Admin)
    |--------------------------------------------------------------------------
    | App ID / secret live in saas_settings (encrypted). Env is local fallback.
    */
    'meta' => [
        'app_id' => env('META_APP_ID', ''),
        'app_secret' => env('META_APP_SECRET', ''),
        'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
        'redirect_path' => '/admin/integrations/meta/callback',
        'scopes' => [
            'ads_management',
            'ads_read',
            'business_management',
            'catalog_management',
            'pages_show_list',
        ],
        'authorize_base' => 'https://www.facebook.com',
        'token_base' => 'https://graph.facebook.com',
        'http_timeout' => 25,
    ],

    'tiktok' => [
        'app_id' => env('TIKTOK_APP_ID', ''),
        'app_secret' => env('TIKTOK_APP_SECRET', ''),
        'redirect_path' => '/admin/integrations/tiktok/callback',
        'authorize_url' => 'https://business-api.tiktok.com/portal/auth',
        'token_url' => 'https://business-api.tiktok.com/open_api/v1.3/oauth2/access_token/',
        'advertiser_url' => 'https://business-api.tiktok.com/open_api/v1.3/oauth2/advertiser/get/',
        'http_timeout' => 25,
    ],
];
