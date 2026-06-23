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
        // Driver: log | sparrow | aakash | http
        'driver' => env('SMS_DRIVER', 'log'),

        // ── Sparrow SMS Nepal (sparrowsms.com) ──────────────────────────────
        // Get token: Dashboard → Tools → API
        'sparrow' => [
            'token' => env('SPARROW_TOKEN'),
            'from'  => env('SPARROW_FROM', 'Shikshara'),
        ],

        // ── Aakash SMS Nepal (aakashsms.com) ────────────────────────────────
        // Get auth_token: Dashboard → API Credentials
        'aakash' => [
            'auth_token' => env('AAKASH_AUTH_TOKEN'),
        ],

        // ── Generic HTTP driver (legacy / custom providers) ──────────────────
        'url'           => env('SMS_API_URL'),
        'token'         => env('SMS_API_TOKEN'),
        'to_param'      => env('SMS_TO_PARAM', 'to'),
        'message_param' => env('SMS_MESSAGE_PARAM', 'message'),
    ],

    // ── Web Push (VAPID — browser push notifications) ─────────────────────────
    // Generate keys: php artisan webpush:vapid
    'webpush' => [
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject'     => env('VAPID_SUBJECT', 'mailto:admin@shikshara.app'),
    ],

    // ── Firebase Cloud Messaging (push notifications for mobile app) ──────────
    // Get your Server Key from: Firebase Console → Project Settings → Cloud Messaging
    // Legacy HTTP API key — works with Flutter, React Native, and web apps.
    'firebase' => [
        'server_key' => env('FIREBASE_SERVER_KEY', ''),
        'project_id' => env('FIREBASE_PROJECT_ID', ''),
    ],

    // ── AI Providers ──────────────────────────────────────────────────────────
    // Active provider is selected via SiteSetting 'ai_provider' (default: claude).
    // Only set the key for the provider you are using.

    // Anthropic Claude — https://console.anthropic.com/settings/keys
    'claude' => [
        'key'     => env('ANTHROPIC_API_KEY'),
        'version' => env('CLAUDE_API_VERSION', '2023-06-01'),
    ],

    // OpenAI — https://platform.openai.com/api-keys  (alternative provider)
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],

    // Groq — https://console.groq.com/keys  (FREE tier, no credit card needed)
    // Supports Llama 3, Gemma 2, Mixtral. Compatible with OpenAI API format.
    'groq' => [
        'key' => env('GROQ_API_KEY'),
    ],

    // Google Gemini — https://aistudio.google.com/app/apikey
    // Uses the native Gemini REST API (NOT the OpenAI-compat endpoint — free tier has 0 quota there).
    // Model: gemini-2.5-flash — 500 req/day free, fast, multi-turn capable.
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),

        // Embeddings (free tier) — powers semantic search over the AI Knowledge Base.
        // text-embedding-004: 768-dim, generous free quota. Reuses the same GEMINI_API_KEY.
        'embedding_model'   => env('GEMINI_EMBEDDING_MODEL', 'text-embedding-004'),
        // Min cosine similarity for the KB "answer directly" fast-path (conservative;
        // below this the bot falls through to the full LLM with retrieved context).
        'embedding_match_threshold' => (float) env('GEMINI_EMBEDDING_MATCH_THRESHOLD', 0.75),
    ],

];
