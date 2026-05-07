{{-- chat/_single.blade.php  — one message bubble --}}
@php $isMine = $value->sender_id == Auth::id(); @endphp

<div class="d-flex mb-3 {{ $isMine ? 'justify-content-end' : 'justify-content-start' }} bubble-wrap"
     data-msg-id="{{ $value->id }}">

    {{-- incoming avatar --}}
    @unless($isMine)
    <img src="{{ $value->sender->getProfile() }}" alt="{{ $value->sender->name }}"
         class="rounded-circle me-2 mt-1 flex-shrink-0"
         style="width:34px;height:34px;object-fit:cover;border:2px solid #e9ecef;align-self:flex-end;">
    @endunless

    <div style="max-width:70%;">
        <div class="bubble-body {{ $isMine ? 'bubble-out' : 'bubble-in' }}">

            {{-- text --}}
            @if(!empty($value->message))
                <p class="small mb-0" style="word-break:break-word;line-height:1.5;">{{ $value->message }}</p>
            @endif

            {{-- attachment --}}
            @if(!empty($value->file))
                @php $fileUrl = $value->getFileUrl(); @endphp
                @if($fileUrl)
                    <div class="{{ !empty($value->message) ? 'mt-2' : '' }}">
                        @if($value->isImage())
                            <a href="{{ $fileUrl }}" target="_blank">
                                <img src="{{ $fileUrl }}" alt="image"
                                     style="max-width:220px;max-height:180px;border-radius:10px;display:block;cursor:pointer;"
                                     onerror="this.style.display='none'">
                            </a>
                        @elseif($value->file_type === 'pdf')
                            <a href="{{ $fileUrl }}" target="_blank"
                               class="text-decoration-none d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3"
                               style="background:rgba(0,0,0,.07);font-size:.8rem;">
                                <i class="bi bi-file-pdf-fill text-danger"></i>
                                <span>{{ $value->file_original_name ?? 'Document.pdf' }}</span>
                            </a>
                        @else
                            <a href="{{ $fileUrl }}" target="_blank"
                               class="text-decoration-none d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3"
                               style="background:rgba(0,0,0,.07);font-size:.8rem;">
                                <i class="bi bi-paperclip"></i>
                                <span>{{ $value->file_original_name ?? 'Attachment' }}</span>
                            </a>
                        @endif
                    </div>
                @endif
            @endif
        </div>

        {{-- time + delete --}}
        <div class="d-flex align-items-center gap-2 mt-1 {{ $isMine ? 'justify-content-end' : '' }}">
            <span class="bubble-time">{{ \Carbon\Carbon::parse($value->created_at)->format('h:i A') }}</span>
            @if($isMine)
                <span class="bubble-time">
                    @if($value->status == 1)
                        <i class="bi bi-check2-all text-primary" title="Read" style="font-size:.75rem;"></i>
                    @else
                        <i class="bi bi-check2 text-muted" title="Sent" style="font-size:.75rem;"></i>
                    @endif
                </span>
                <button class="btn-msg-delete" onclick="deleteMsg({{ $value->id }}, this)" title="Delete">
                    <i class="bi bi-trash3" style="font-size:.72rem;"></i>
                </button>
            @endif
        </div>
    </div>
</div>
