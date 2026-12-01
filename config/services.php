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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Konfigurasi Single Sign-On (OAuth 2.0 / OIDC) ke portal oauth-rs
    'oauth_rs' => [
        'enabled' => filter_var(env('OAUTH_RS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'url' => rtrim((string) env('OAUTH_RS_URL', ''), '/'),
        'client_id' => env('OAUTH_RS_CLIENT_ID'),
        'client_secret' => env('OAUTH_RS_CLIENT_SECRET'),
        'redirect_uri' => env('OAUTH_RS_REDIRECT_URI'),
        'scopes' => env('OAUTH_RS_SCOPES', 'openid profile email role'),
        'auto_provision' => filter_var(env('OAUTH_RS_AUTO_PROVISION', true), FILTER_VALIDATE_BOOLEAN),
        'default_role' => env('OAUTH_RS_DEFAULT_ROLE', 'Staf Rumah Sakit'),
        'verify_ssl' => filter_var(env('OAUTH_RS_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
