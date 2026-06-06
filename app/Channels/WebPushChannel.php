<?php

namespace App\Channels;

use App\Models\PushSubscription;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Browser Web Push notification channel (VAPID / W3C Push API).
 *
 * Requires: composer require minishlink/web-push
 * Keys:     php artisan webpush:vapid  (adds VAPID_PUBLIC_KEY + VAPID_PRIVATE_KEY to .env)
 *
 * Usage in a Notification:
 *
 *   public function via($notifiable): array { return ['database', WebPushChannel::class]; }
 *
 *   public function toWebPush($notifiable): array {
 *       return ['title' => 'Hello', 'body' => 'You have a new message', 'url' => '/admin'];
 *   }
 */
class WebPushChannel
{
    /**
     * Send the notification to all browser subscriptions of this user.
     */
    public function send(mixed $notifiable, Notification $notification): void
    {
        // Guard: VAPID keys must be configured
        $publicKey  = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        $subject    = config('services.webpush.subject', 'mailto:admin@shikshara.app');

        if (! $publicKey || ! $privateKey) {
            return; // Not configured — silently skip
        }

        // Notification must implement toWebPush()
        if (! method_exists($notification, 'toWebPush')) {
            return;
        }

        // Fetch all subscriptions for this user
        $subscriptions = PushSubscription::where('user_id', $notifiable->id)
            ->whereNotNull('public_key')
            ->whereNotNull('auth_token')
            ->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $payload = $notification->toWebPush($notifiable);

        // Check minishlink/web-push is installed
        if (! class_exists(\Minishlink\WebPush\WebPush::class)) {
            Log::warning('[WebPushChannel] minishlink/web-push not installed. Run: composer require minishlink/web-push');
            return;
        }

        $auth = [
            'VAPID' => [
                'subject'    => $subject,
                'publicKey'  => $publicKey,
                'privateKey' => $privateKey,
            ],
        ];

        $webPush = new \Minishlink\WebPush\WebPush($auth);

        $expiredEndpoints = [];

        foreach ($subscriptions as $sub) {
            $subscription = \Minishlink\WebPush\Subscription::create([
                'endpoint'        => $sub->endpoint,
                'publicKey'       => $sub->public_key,
                'authToken'       => $sub->auth_token,
                'contentEncoding' => 'aesgcm',
            ]);

            $webPush->queueNotification(
                $subscription,
                json_encode($payload)
            );
        }

        // Flush and collect results
        foreach ($webPush->flush() as $report) {
            if (! $report->isSuccess()) {
                $statusCode = $report->getResponse()?->getStatusCode();

                // 410 Gone = subscription expired/user unsubscribed — clean up
                if ($statusCode === 410) {
                    $expiredEndpoints[] = $report->getRequest()->getUri()->__toString();
                } else {
                    Log::warning('[WebPushChannel] Push failed.', [
                        'user_id' => $notifiable->id,
                        'reason'  => $report->getReason(),
                        'status'  => $statusCode,
                    ]);
                }
            }
        }

        // Remove expired subscriptions
        if (! empty($expiredEndpoints)) {
            PushSubscription::where('user_id', $notifiable->id)
                ->whereIn('endpoint', $expiredEndpoints)
                ->delete();
        }
    }
}
