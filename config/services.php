<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    // CDNKroombox Edge API (lihat openapi.yml). Kunci disimpan di .env, jangan di-commit.
    'cdn' => [
        'base_url'       => rtrim(env('CDN_BASE_URL', 'https://api-cdn.kroombox.com'), '/'),
        'api_key'        => env('CDN_API_KEY'),
        'project_id'     => env('CDN_PROJECT_ID'),
        'signed_ttl'     => (int) env('CDN_SIGNED_TTL', 3600),
        // opsional: path CA bundle jika curl.cainfo di php.ini tidak valid (verifikasi SSL tetap aktif)
        'ca_bundle'      => env('CDN_CA_BUNDLE'),
        // false = upload baru tetap disimpan lokal (mis. saat CDN belum dikonfigurasi)
        'enabled'        => env('CDN_ENABLED', true),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
