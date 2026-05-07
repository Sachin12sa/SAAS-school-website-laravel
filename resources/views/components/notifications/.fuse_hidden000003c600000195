@props(['notification', 'mode' => 'dropdown'])

@php
    $data = $notification->data ?? [];
    $tone = $data['tone'] ?? 'info';
    $icon = $data['icon'] ?? 'bi-bell-fill';
    $title = $data['title'] ?? 'Notification';
    $body = $data['body'] ?? null;
    $url = $data['url'] ?? null;
    $read = ! is_null($notification->read_at);
    $href = $url ? route('admin.notifications.read', $notification->id) : route('admin.notifications.index');

    $toneClass = match ($tone) {
        'success' => 'notif-tone-success',
        'warning' => 'notif-tone-warning',
        'danger', 'emergency' => 'notif-tone-danger',
        'fee' => 'notif-tone-fee',
        default => 'notif-tone-info',
    };
@endphp

<a href="{{ $href }}" class="school-notification-card {{ $toneClass }} {{ $read ? 'is-read' : 'is-unread' }} {{ $mode === 'full' ? 'is-full' : '' }}">
    <span class="school-notification-icon">
        <i class="bi {{ $icon }}"></i>
    </span>
    <span class="school-notification-body">
        <span class="school-notification-title">{{ $title }}</span>
        @if ($body)
            <span class="school-notification-text">{{ \Illuminate\Support\Str::limit($body, $mode === 'full' ? 140 : 72) }}</span>
        @endif
        <span class="school-notification-time">
            <i class="bi bi-clock"></i>
            {{ $notification->created_at?->diffForHumans() }}
        </span>
    </span>
    @if (! $read)
        <span class="school-notification-dot"></span>
    @endif
</a>
