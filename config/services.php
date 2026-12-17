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

    'sms' => [
        // log | budgetsms | smsgate | smsto | twilio
        'driver' => env('SMS_DRIVER', 'log'),

        'budgetsms' => [
            'username' => env('BUDGETSMS_USERNAME'),
            'userid' => env('BUDGETSMS_USERID'),
            'handle' => env('BUDGETSMS_HANDLE'),
            // Sender name shown on the phone: max 11 letters/digits, no spaces or Greek.
            'from' => env('BUDGETSMS_FROM', 'FiltraNerou'),
        ],

        'smsgate' => [
            'username' => env('SMSGATE_USERNAME'),
            'password' => env('SMSGATE_PASSWORD'),
            'url' => env('SMSGATE_URL', 'https://api.sms-gate.app/3rdparty/v1'),
        ],

        'twilio' => [
            'sid' => env('TWILIO_SID'),
            'token' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],

        'smsto' => [
            'api_key' => env('SMSTO_API_KEY'),
            'sender_id' => env('SMSTO_SENDER_ID'),
        ],
    ],

];
