@props(['notification', 'mode' => 'dropdown', 'modal' => false])

@php
    $data      = $notification->data ?? [];
    $tone      = $data['tone']  ?? 'info';
    $icon      = $data['icon']  ?? 'bi-bell-fill';
    $title     = $data['title'] ?? 'Notification';
    $body      = $data['body']  ?? null;
    $url       = $data['url']   ?? null;
    $category  = $data['category'] ?? 'general';
    $read      = ! is_null($notification->read_at);
    $href      = $url ? route('admin.notifications.read', $notification->id) : route('admin.notifications.index');
    $readRoute = route('admin.notifications.read', $notification->id);

    $toneClass = match ($tone) {
        'success'             => 'notif-tone-success',
        'warning'             => 'notif-tone-warning',
        'danger', 'emergency' => 'notif-tone-danger',
        'fee'                 => 'notif-tone-fee',
        default               => 'notif-tone-info',
    };

    $notifJson = json_encode([
        'id'        => $notification->id,
        'title'     => $title,
        'body'      => $body,
        'url'       => $url,
        'icon'      => $icon,
        'tone'      => $tone,
        'category'  => $category,
        'readRoute' => $readRoute,
        'timeAgo'   => $notification->created_at?->diffForHumans() ?? '',
        'timeExact' => $notification->created_at?->format('d M Y, g:i A') ?? '',
        'read'      => $read,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp

@if ($modal)
    {{-- Modal-trigger version (full notification list page) --}}
    <button type="button"
        class="school-notification-card {{ $toneClass }} {{ $read ? 'is-read' : 'is-unread' }} is-full notif-modal-trigger"
        data-notif="{{ $notifJson }}"
        style="background:none;border:none;width:100%;text-align:left;cursor:pointer;padding:0;">
        <span class="school-notification-icon">
            <i class="bi {{ $icon }}"></i>
        </span>
        <span class="school-notification-body">
            <span class="school-notification-title">{{ $title }}</span>
            @if ($body)
                <span class="school-notification-text">{{ \Illuminate\Support\Str::limit($body, 120) }}</span>
            @endif
            <span class="school-notification-time">
                <i class="bi bi-clock"></i>
                {{ $notification->created_at?->diffForHumans() }}
            </span>
        </span>
        @if (! $read)
            <span class="school-notification-dot"></span>
        @endif
    </button>
@else
    {{-- Default link version (bell dropdown) --}}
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
@endif
