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

    'contact_app' => [
        'settings_url' => env('CONTACT_APP_SETTINGS_URL', '#'),
        'api_key' => env('CONTACT_APP_API_KEY', '1234567890'),
        'form_link_validity' => env('CONTACT_APP_LINK_VALIDITY'),
        'feedback_secret' => env('FEEDBACK_SHARED_SECRET'),
        'feedback_allowed_parents' => array_filter(array_map('trim', explode(',', env('FEEDBACK_ALLOWED_PARENTS', '')))),
    ],
    'stage_for_documentupdate' => 'Joining & Onboarding',

];
