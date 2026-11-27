<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'central_auth' => [
        'url' => env('CENTRAL_AUTH_URL', 'https://auth.bps7500.my.id'),
        'client_id' => env('CENTRAL_AUTH_CLIENT_ID', 'patih-bps'),
        'enabled' => env('CENTRAL_AUTH_ENABLED', true),
        'timeout' => (int) env('CENTRAL_AUTH_TIMEOUT', 15),
        'verify_ssl' => env('CENTRAL_AUTH_VERIFY_SSL', true),
        'proxy' => env('CENTRAL_AUTH_PROXY', env('HTTP_PROXY', null)),
    ],

];
