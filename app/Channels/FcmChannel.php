<?php

namespace App\Channels;

use App\Services\FirebaseService;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Laravel notification channel for Firebase Cloud Messaging.
 *
 * Usage in a Notification class:
 *
 *   public function via($notifiable): array
 *   {
 *       return ['mail', 'fcm'];
 *   }
 *
 *   public function toFcm($notifiable): array
 *   {
 *       return [
 *           'title' => 'Hello',
 *           'body'  => 'You have a new message.',
 *           'data'  => ['type' => 'message', 'id' => 42],
 *       ];
 *   }
 *
 * The notifiable must have routeNotificationForFcm() returning the FCM token string.
 */
class FcmChannel
{
    public function __construct(private readonly FirebaseService $firebase) {}

    /**
     * Send the given notification via FCM.
     * Silently skipped when: no server key, no FCM token, or no toFcm() method.
     */
    public function send(mixed $notifiable, Notification $notification): void
    {
        // Guard: skip when Firebase is not configured (local dev without key)
        if (! $this->firebase->isConfigured()) {
            return;
        }

        // Get the device token from the notifiable model
        $token = $notifiable->routeNotificationFor('fcm', $notification);

        if (empty($token)) {
            return; // User has no registered device
        }

        // Notification must implement toFcm()
        if (! method_exists($notification, 'toFcm')) {
            Log::warning('[FcmChannel] Notification has no toFcm() method.', [
                'notification' => get_class($notification),
            ]);
            return;
        }

        $message = $notification->toFcm($notifiable);

        $title = $message['title'] ?? config('app.name');
        $body  = $message['body']  ?? '';
        $data  = $message['data']  ?? [];

        $result = $this->firebase->send($token, $title, $body, $data);

        if (! $result['ok']) {
            Log::warning('[FcmChannel] Push notification failed', [
                'notifiable_id'   => $notifiable->id ?? null,
                'notifiable_type' => get_class($notifiable),
                'error'           => $result['error'],
            ]);
        }
    }
}
