<?php

return [

    'apk' => [
        'download_url' => env('APK_DOWNLOAD_URL'),
        'path' => storage_path('app/releases/Nasi-Darurat.apk'),
    ],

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

    'biteship' => [
        'key' => env('BITESHIP_API_KEY'),
        'couriers' => env('BITESHIP_COURIERS', 'jne,jnt,sicepat'),
    ],
    'xendit' => [
        'return_url' => env('XENDIT_PUBLIC_URL'),
        'secret_key'    => env('XENDIT_SECRET_KEY'),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
        'base_url'      => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
    ],

];
