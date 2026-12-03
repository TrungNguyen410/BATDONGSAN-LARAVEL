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

    // SMS for viewing OTPs: "log" writes to the log (development), "esms" calls eSMS.vn like Java.
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    // Java: esms.* in application.yml (same environment variable names).
    'esms' => [
        'api_key' => env('API_KEY_eSMS', ''),
        'secret_key' => env('ESMS_SECRET_KEY', ''),
        'api_url' => env('ESMS_API_URL', 'https://rest.esms.vn/MainService.svc/json/SendMultipleMessage_V4_post_json/'),
        'brandname' => env('ESMS_BRANDNAME', ''),
        'sms_type' => (string) env('ESMS_SMS_TYPE', '2'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
