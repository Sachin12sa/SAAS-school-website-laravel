<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\SchoolAlertNotification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class SchoolNotificationService
{
    public function send(User|Collection|EloquentCollection|array $recipients, SchoolAlertNotification $notification): void
    {
        $users = $recipients instanceof User ? collect([$recipients]) : collect($recipients);

        $users = $users
            ->filter(fn ($user) => $user instanceof User && $user->exists)
            ->unique('id')
            ->filter(fn (User $user) => $this->passesRateLimit($user, $notification));

        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, $notification);
    }

    public function alert(
        User|Collection|EloquentCollection|array $recipients,
        string $category,
        string $title,
        ?string $body = null,
        ?string $url = null,
        string $icon = 'bi-bell-fill',
        string $tone = 'info',
        array $meta = [],
    ): void {
        $this->send($recipients, new SchoolAlertNotification(
            category: $category,
            title: $title,
            body: $body,
            url: $url,
            icon: $icon,
            tone: $tone,
            meta: $meta,
        ));
    }

    private function passesRateLimit(User $user, SchoolAlertNotification $notification): bool
    {
        $tenantId = function_exists('tenant') ? tenant('id') : ($user->tenant_id ?? 'central');
        $fingerprint = md5($notification->category . '|' . $notification->title . '|' . $notification->url);
        $key = "notif-rate:{$tenantId}:{$user->id}:{$fingerprint}";

        if (Cache::has($key)) {
            return false;
        }

        Cache::put($key, true, now()->addMinute());

        return true;
    }
}
