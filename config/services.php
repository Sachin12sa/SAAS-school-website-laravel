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

    'zoom' => [
        'account_id' => env('ZOOM_ACCOUNT_ID'),
        'client_id' => env('ZOOM_CLIENT_ID'),
        'client_secret' => env('ZOOM_CLIENT_SECRET'),
        'webhook_secret' => env('ZOOM_WEBHOOK_SECRET'),
        'host_user' => env('ZOOM_HOST_USER', 'me'),
    ],

    'google_meet' => [
        'client_email' => env('GOOGLE_MEET_CLIENT_EMAIL'),
        'private_key' => env('GOOGLE_MEET_PRIVATE_KEY'),
        'subject' => env('GOOGLE_MEET_SUBJECT'),
        'calendar_id' => env('GOOGLE_MEET_CALENDAR_ID', 'primary'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'stripe' => [
        'key'            => env('STRIPE_KEY'),
        'secret'         => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'khalti' => [
        'public_key' => env('KHALTI_PUBLIC_KEY'),
        'secret_key' => env('KHALTI_SECRET_KEY'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'url' => env('SMS_API_URL'),
        'token' => env('SMS_API_TOKEN'),
        'to_param' => env('SMS_TO_PARAM', 'to'),
        'message_param' => env('SMS_MESSAGE_PARAM', 'message'),
    ],

    // ── Firebase Cloud Messaging (push notifications for mobile app) ──────────
    // Get your Server Key from: Firebase Console → Project Settings → Cloud Messaging
    // Legacy HTTP API key — works with Flutter, React Native, and web apps.
    'firebase' => [
        'server_key' => env('FIREBASE_SERVER_KEY', ''),
        'project_id' => env('FIREBASE_PROJECT_ID', ''),
    ],

];
