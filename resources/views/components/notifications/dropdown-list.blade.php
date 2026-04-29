@props(['notifications'])

<div class="school-notification-list">
    @forelse ($notifications as $notification)
        <x-notifications.card :notification="$notification" />
    @empty
        <div class="school-notification-empty">
            <span class="school-notification-empty-icon"><i class="bi bi-check2-circle"></i></span>
            <span>No new notifications</span>
        </div>
    @endforelse
</div>
