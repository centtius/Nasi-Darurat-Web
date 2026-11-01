<?php

return [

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

    'xendit' => [
        'secret_key'    => env('xnd_development_ioUref9HelJjFwbO4OX2FDsOSMvOo9ImvNXYLaKXbPAhycWwZ8dI8djDyrhgs'),
        'webhook_token' => env('nxyZ7xSCuC7WL8cACEjvg764sdlMov6puHDe5Q7O7XVWwGIn'),
        'base_url'      => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
    ],

];
