<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $category,
        public string $title,
        public ?string $body = null,
        public ?string $url = null,
        public string $icon = 'bi-bell-fill',
        public string $tone = 'info',
        public array $meta = [],
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return ['database'];
        }

        return NotificationPreference::forUser($notifiable, $this->category)->enabledChannels();
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $schoolName = SiteSetting::get('school_name', config('app.name'));
        $message = (new MailMessage)
            ->subject($schoolName . ' - ' . $this->title)
            ->markdown('mail.notifications.school-alert', [
                'schoolName' => $schoolName,
                'title' => $this->title,
                'body' => $this->body,
                'url' => $this->url,
            ]);

        return $message;
    }

    /**
     * SMS text sent via SmsChannel.
     * Kept under 160 chars so it fits a single SMS unit.
     */
    public function toSms(object $notifiable): string
    {
        $school = \App\Models\SiteSetting::get('school_name', config('app.name'));
        $body   = $this->body ? ' — ' . $this->body : '';
        $msg    = "[{$school}] {$this->title}{$body}";

        // Truncate to 160 chars (standard single SMS length)
        return mb_substr($msg, 0, 160);
    }

    /** Payload sent as FCM push notification. FcmChannel calls this automatically. */
    public function toFcm(object $notifiable): array
    {
        // Map category → mobile deep link so Flutter navigates to the right screen
        $deepLink = match ($this->category) {
            'attendance'  => 'shikshara://attendance',
            'fee'         => 'shikshara://fees',
            'notice'      => 'shikshara://notices',
            'exam'        => 'shikshara://exams',
            'homework'    => 'shikshara://homework',
            'emergency'   => 'shikshara://notices',
            'ai_briefing' => 'shikshara://dashboard',
            default       => 'shikshara://dashboard',
        };

        return [
            'title' => $this->title,
            'body'  => $this->body ?? '',
            'data'  => array_filter([
                'type'      => 'school_alert',
                'category'  => $this->category,
                'url'       => $this->url,
                'icon'      => $this->icon,
                'tone'      => $this->tone,
                'deep_link' => $deepLink,
            ]),
        ];
    }

    /**
     * Payload sent to WebPushChannel.
     * Becomes the `event.data.json()` object inside the Service Worker.
     */
    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body ?? '',
            'icon'  => '/images/pwa-icon-192.png',
            'badge' => '/images/pwa-badge-72.png',
            'url'   => $this->url ?? '/admin',
            'tag'   => 'school-alert-' . $this->category,
        ];
    }

    private function payload(): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
            'tone' => $this->tone,
            'meta' => $this->meta,
        ];
    }
}
