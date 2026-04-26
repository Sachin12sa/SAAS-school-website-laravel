{{-- chat/_user_list.blade.php — sidebar contact list --}}
@forelse($getChatUsers as $chatRow)
    @php
        $chatUser = $chatRow->sender_id == Auth::id() ? $chatRow->receiver : $chatRow->sender;
        $unread   = $chatRow->receiver_id == Auth::id() && $chatRow->status == 0
                        ? \App\Models\ChatModel::unreadFrom($chatUser->id ?? 0, Auth::id())
                        : 0;
        $isActive = ($receiver_id ?? 0) == ($chatUser->id ?? 0);
    @endphp

    @if(!empty($chatUser))
    <a href="{{ url('admin/chat?receiver_id=' . $chatUser->id) }}"
       class="chat-contact {{ $isActive ? 'active' : '' }}">

        <div style="position:relative;flex-shrink:0;">
            <img src="{{ $chatUser->getProfile() }}" alt="{{ $chatUser->name }}" class="contact-avatar">
            @if($unread > 0)
                <span class="unread-badge">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </div>

        <div class="contact-info">
            <div class="d-flex justify-content-between align-items-center">
                <span class="contact-name {{ $unread > 0 ? 'fw-bold' : '' }}">
                    {{ $chatUser->name }} {{ $chatUser->last_name }}
                    <span class="badge bg-secondary ms-1" style="font-size:.58rem;font-weight:normal;">
                        {{ match((int)$chatUser->user_type) { 1=>'Admin', 2=>'Teacher', 3=>'Student', 4=>'Parent', 5=>'Accountant', 6=>'Librarian', default=>'User' } }}
                    </span>
                </span>
                <span class="contact-time ms-2">
                    {{ \Carbon\Carbon::parse($chatRow->created_at)->diffForHumans(null, true) }}
                </span>
            </div>
            <div class="contact-meta {{ $unread > 0 ? 'fw-semibold' : '' }}">
                @if($chatRow->sender_id == Auth::id())
                    <i class="bi {{ $chatRow->status == 1 ? 'bi-check2-all text-primary' : 'bi-check2' }} me-1" style="font-size:.75rem;"></i>
                @endif
                {{ $chatRow->message ? \Illuminate\Support\Str::limit($chatRow->message, 32) : ($chatRow->file_type === 'image' ? '📷 Photo' : '📎 Attachment') }}
            </div>
        </div>
    </a>
    @endif
@empty
    <div class="text-center text-muted py-5 px-3">
        <i class="bi bi-people" style="font-size:1.8rem;opacity:.3;"></i>
        <p class="mt-2 small">No conversations yet.<br>Click <i class="bi bi-pencil-square"></i> to start one.</p>
    </div>
@endforelse
