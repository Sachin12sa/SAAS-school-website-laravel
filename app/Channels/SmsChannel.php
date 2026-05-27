<?php

namespace App\Channels;

use App\Services\Sms\SmsGateway;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Laravel notification channel for SMS delivery.
 *
 * Usage in a Notification class:
 *
 *   public function via($notifiable): array
 *   {
 *       return ['database', \App\Channels\SmsChannel::class];
 *   }
 *
 *   public function toSms($notifiable): string
 *   {
 *       return "Fee of Rs.{$this->amount} is due. Please pay via school portal.";
 *   }
 *
 * The notifiable must have a non-empty `mobile_number` field.
 */
class SmsChannel
{
    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * Send the notification as an SMS.
     * Silently skipped when: driver=log, no mobile number, or no toSms() method.
     */
    public function send(mixed $notifiable, Notification $notification): void
    {
        // Notification must implement toSms()
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        // Resolve the phone number — support both field names used in the project
        $phone = $notifiable->mobile_number ?? $notifiable->mobile_no ?? null;

        if (empty($phone)) {
            return; // User has no phone number registered
        }

        $message = $notification->toSms($notifiable);

        if (empty($message)) {
            return;
        }

        try {
            $this->sms->send($phone, $message);
        } catch (\Throwable $e) {
            Log::error('[SmsChannel] Failed to send SMS.', [
                'notifiable_id' => $notifiable->id ?? null,
                'phone'         => $phone,
                'error'         => $e->getMessage(),
            ]);
        }
    }
}
