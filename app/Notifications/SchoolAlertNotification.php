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

    public string $queue = 'notifications';

    public function __construct(
        public string $category,
        public string $title,
        public ?string $body = null,
        public ?string $url = null,
        public string $icon = 'bi-bell-fill',
        public string $tone = 'info',
        public array $meta = [],
    ) {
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

    /** Payload sent as FCM push notification. FcmChannel calls this automatically. */
    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body ?? '',
            'data'  => array_filter([
                'type'     => 'school_alert',
                'category' => $this->category,
                'url'      => $this->url,
                'icon'     => $this->icon,
                'tone'     => $this->tone,
            ]),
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
