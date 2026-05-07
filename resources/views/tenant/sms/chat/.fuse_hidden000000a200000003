{{-- chat/_messages.blade.php — message list partial --}}
@forelse($getChat as $value)
    @include('tenant.sms.chat._single', ['value' => $value])
@empty
    <div class="text-center text-muted py-5">
        <i class="bi bi-chat-square-dots" style="font-size:2.2rem;opacity:.3;"></i>
        <p class="mt-2 small">No messages yet. Say hello!</p>
    </div>
@endforelse
