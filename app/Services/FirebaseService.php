<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging — push notifications for the Shikshara mobile app.
 *
 * Uses the FCM Legacy HTTP API (still fully supported as of 2026).
 * Future migration path: FCM HTTP v1 API with service-account OAuth tokens.
 *
 * Setup:
 *   1. Go to Firebase Console → Project Settings → Cloud Messaging
 *   2. Copy the "Server key" value
 *   3. Set FIREBASE_SERVER_KEY=<your key> in .env
 *   4. Set FIREBASE_PROJECT_ID=<your-project-id> in .env
 */
class FirebaseService
{
    private const FCM_URL = 'https://fcm.googleapis.com/fcm/send';

    private string $serverKey;

    public function __construct()
    {
        $this->serverKey = config('services.firebase.server_key', '');
    }

    /**
     * Send a push notification to a single device.
     *
     * @param  string  $token   The recipient's FCM device token
     * @param  string  $title   Notification title
     * @param  string  $body    Notification body text
     * @param  array   $data    Extra key-value data passed to the app (deep-link, entity IDs, etc.)
     * @return array{ok: bool, error: string|null}
     */
    public function send(string $token, string $title, string $body, array $data = []): array
    {
        if (empty($this->serverKey)) {
            Log::warning('[FirebaseService] FIREBASE_SERVER_KEY is not set — push skipped.');
            return ['ok' => false, 'error' => 'FIREBASE_SERVER_KEY not configured.'];
        }

        if (empty($token)) {
            return ['ok' => false, 'error' => 'Empty FCM token.'];
        }

        $response = Http::withHeaders([
            'Authorization' => 'key=' . $this->serverKey,
            'Content-Type'  => 'application/json',
        ])->post(self::FCM_URL, [
            'to'           => $token,
            'notification' => [
                'title' => $title,
                'body'  => $body,
                'sound' => 'default',
                'badge' => 1,
            ],
            'data'         => $data,
            'priority'     => 'high',
        ]);

        if ($response->successful() && ($response->json('success') ?? 0) >= 1) {
            return ['ok' => true, 'error' => null];
        }

        $error = $response->json('results.0.error')
            ?? $response->json('error')
            ?? 'FCM send failed (HTTP ' . $response->status() . ')';

        Log::warning('[FirebaseService] Push failed', [
            'token_prefix' => substr($token, 0, 20) . '...',
            'error'        => $error,
            'status'       => $response->status(),
        ]);

        return ['ok' => false, 'error' => $error];
    }

    /**
     * Send a push notification to multiple devices (batch, up to 1000 tokens).
     *
     * @param  array<string>  $tokens
     * @return array{ok: bool, success_count: int, failure_count: int, error: string|null}
     */
    public function sendMulticast(array $tokens, string $title, string $body, array $data = []): array
    {
        if (empty($this->serverKey)) {
            Log::warning('[FirebaseService] FIREBASE_SERVER_KEY is not set — multicast push skipped.');
            return ['ok' => false, 'success_count' => 0, 'failure_count' => count($tokens), 'error' => 'FIREBASE_SERVER_KEY not configured.'];
        }

        $tokens = array_values(array_filter($tokens));

        if (empty($tokens)) {
            return ['ok' => true, 'success_count' => 0, 'failure_count' => 0, 'error' => null];
        }

        $response = Http::withHeaders([
            'Authorization' => 'key=' . $this->serverKey,
            'Content-Type'  => 'application/json',
        ])->post(self::FCM_URL, [
            'registration_ids' => $tokens,
            'notification'     => [
                'title' => $title,
                'body'  => $body,
                'sound' => 'default',
            ],
            'data'             => $data,
            'priority'         => 'high',
        ]);

        if ($response->successful()) {
            return [
                'ok'            => true,
                'success_count' => $response->json('success', 0),
                'failure_count' => $response->json('failure', 0),
                'error'         => null,
            ];
        }

        $error = $response->json('error', 'FCM multicast failed (HTTP ' . $response->status() . ')');
        Log::warning('[FirebaseService] Multicast push failed', ['error' => $error, 'token_count' => count($tokens)]);

        return ['ok' => false, 'success_count' => 0, 'failure_count' => count($tokens), 'error' => $error];
    }

    /** Returns true when the service is properly configured. */
    public function isConfigured(): bool
    {
        return ! empty($this->serverKey);
    }
}
