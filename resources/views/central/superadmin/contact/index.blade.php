@extends('central.superadmin.layouts.app')
@section('heading', 'Contact Page')
@section('subheading', 'Edit the public contact page and read messages from the contact form')
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
.cp-input,.cp-text{width:100%;background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8;border-radius:8px;padding:10px 12px;font-size:13px}
.cp-text{min-height:76px;resize:vertical}
.cp-label{display:block;font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.12em;color:#A7A59D;margin-bottom:7px}
.cp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.cp-help{font-size:12px;color:#A7A59D;line-height:1.6}
.cp-btn{padding:9px 15px;border-radius:8px;font-size:12px;font-weight:700;border:0;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none}
.cp-save{background:#1D9E75;color:#F1EFE8}.cp-save:hover{background:#188a66}
.cp-danger{background:rgba(248,113,113,.12);color:#f87171}.cp-danger:hover{background:rgba(248,113,113,.2)}
.cp-muted{background:rgba(230,241,251,.08);color:#E6F1FB}.cp-muted:hover{background:rgba(230,241,251,.14)}
.cp-card{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:14px;padding:20px;margin-bottom:18px}
.cp-fieldset{border:1px solid rgba(241,239,232,.08);border-radius:12px;padding:16px;margin-bottom:14px}
.cp-fieldset legend{font:10px 'JetBrains Mono',monospace;text-transform:uppercase;letter-spacing:.14em;color:#5fe3b0;padding:0 8px}
/* tabs */
.cp-tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap}
.cp-tab{padding:10px 16px;border-radius:10px;font-size:13px;font-weight:800;border:1px solid rgba(241,239,232,.12);background:#1D1D1B;color:#A7A59D;cursor:pointer;display:inline-flex;align-items:center;gap:8px}
.cp-tab.on{background:rgba(29,158,117,.15);border-color:rgba(29,158,117,.45);color:#5fe3b0}
.cp-tab .cnt{font-size:10px;background:rgba(255,255,255,.1);border-radius:999px;padding:2px 7px}
.cp-pane{display:none}.cp-pane.on{display:block}
/* messages */
.msg{background:#262723;border:1px solid rgba(241,239,232,.10);border-radius:12px;padding:16px 18px;margin-bottom:12px}
.msg.unread{border-left:3px solid #5fe3b0;background:#2a2c27}
.msg-top{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.msg-name{font-weight:800;font-size:14.5px;color:#F1EFE8}
.msg-dot{width:8px;height:8px;border-radius:50%;background:#5fe3b0;flex:0 0 auto}
.msg-when{font-size:11px;color:#A7A59D;margin-left:auto}
.msg-meta{display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;color:#A7A59D;margin:8px 0 10px}
.msg-meta a{color:#8fc3ee;text-decoration:none}
.msg-meta i{color:#7d7b73;margin-right:4px}
.msg-body{font-size:13.5px;line-height:1.65;color:#E6F1FB;white-space:pre-line;background:#1D1D1B;border:1px solid rgba(241,239,232,.08);border-radius:9px;padding:12px 14px}
.msg-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
.msg-filter{display:flex;gap:8px;margin-bottom:16px}
.cp-empty{text-align:center;color:#A7A59D;padding:38px 0;font-size:13px}
.cp-flag{font-size:9px;padding:3px 8px;border-radius:999px;text-transform:uppercase;letter-spacing:.06em;font-weight:800;background:rgba(29,158,117,.2);color:#5fe3b0}
@media(max-width:800px){.cp-grid{grid-template-columns:1fr}}
</style>

@if(session('success'))
    <div style="background:rgba(29,158,117,.14);border:1px solid rgba(29,158,117,.4);color:#5fe3b0;border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:16px">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div style="background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.4);color:#f87171;border-radius:10px;padding:12px 16px;font-size:13px;margin-bottom:16px">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ $errors->first() }}
    </div>
@endif

<div class="cp-tabs">
    <button type="button" class="cp-tab {{ $filter === 'all' || $filter === 'unread' ? '' : 'on' }}" data-tab="content"><i class="bi bi-pencil-square"></i> Page Content</button>
    <button type="button" class="cp-tab {{ $filter === 'all' || $filter === 'unread' ? 'on' : '' }}" data-tab="messages"><i class="bi bi-inbox-fill"></i> Messages @if($unreadCount)<span class="cnt">{{ $unreadCount }} new</span>@endif</button>
</div>

{{-- ═══ Page content editor ═══ --}}
<div class="cp-pane {{ $filter === 'all' || $filter === 'unread' ? '' : 'on' }}" data-pane="content">
    <form method="POST" action="{{ route('superadmin.contact.content') }}">
        @csrf
        <div class="cp-card">
            <fieldset class="cp-fieldset">
                <legend>Hero</legend>
                <div class="cp-grid">
                    <div><label class="cp-label">Eyebrow</label><input class="cp-input" name="contact_eyebrow" value="{{ $content['contact_eyebrow'] }}"></div>
                    <div><label class="cp-label">Title</label><input class="cp-input" name="contact_title" value="{{ $content['contact_title'] }}"></div>
                    <div style="grid-column:1/-1"><label class="cp-label">Intro paragraph</label><textarea class="cp-text" name="contact_intro">{{ $content['contact_intro'] }}</textarea></div>
                </div>
            </fieldset>

            <fieldset class="cp-fieldset">
                <legend>Support cards (the three chips beside the hero)</legend>
                <div class="cp-grid">
                    <div><label class="cp-label">Card 1 title</label><input class="cp-input" name="contact_card1_title" value="{{ $content['contact_card1_title'] }}"></div>
                    <div><label class="cp-label">Card 1 text</label><input class="cp-input" name="contact_card1_text" value="{{ $content['contact_card1_text'] }}"></div>
                    <div><label class="cp-label">Card 2 title</label><input class="cp-input" name="contact_card2_title" value="{{ $content['contact_card2_title'] }}"></div>
                    <div><label class="cp-label">Card 2 text</label><input class="cp-input" name="contact_card2_text" value="{{ $content['contact_card2_text'] }}"></div>
                    <div><label class="cp-label">Card 3 title</label><input class="cp-input" name="contact_card3_title" value="{{ $content['contact_card3_title'] }}"></div>
                    <div><label class="cp-label">Card 3 text</label><input class="cp-input" name="contact_card3_text" value="{{ $content['contact_card3_text'] }}"></div>
                </div>
            </fieldset>

            <fieldset class="cp-fieldset">
                <legend>Services heading (above the form)</legend>
                <div class="cp-grid">
                    <div><label class="cp-label">Eyebrow</label><input class="cp-input" name="contact_services_eyebrow" value="{{ $content['contact_services_eyebrow'] }}"></div>
                    <div><label class="cp-label">Heading</label><input class="cp-input" name="contact_services_title" value="{{ $content['contact_services_title'] }}"></div>
                    <div style="grid-column:1/-1"><label class="cp-label">Sub text</label><textarea class="cp-text" name="contact_services_text">{{ $content['contact_services_text'] }}</textarea></div>
                </div>
            </fieldset>

            <fieldset class="cp-fieldset">
                <legend>Contact details (the three info cards)</legend>
                <div class="cp-grid">
                    <div><label class="cp-label">Phone</label><input class="cp-input" name="contact_phone" value="{{ $content['contact_phone'] }}"></div>
                    <div><label class="cp-label">Phone hours</label><input class="cp-input" name="contact_phone_hours" value="{{ $content['contact_phone_hours'] }}"></div>
                    <div><label class="cp-label">Primary email</label><input class="cp-input" name="contact_email_primary" value="{{ $content['contact_email_primary'] }}"></div>
                    <div><label class="cp-label">Secondary email</label><input class="cp-input" name="contact_email_secondary" value="{{ $content['contact_email_secondary'] }}"></div>
                    <div><label class="cp-label">Location</label><input class="cp-input" name="contact_location" value="{{ $content['contact_location'] }}"></div>
                    <div><label class="cp-label">Location note</label><input class="cp-input" name="contact_location_note" value="{{ $content['contact_location_note'] }}"></div>
                    <div style="grid-column:1/-1"><label class="cp-label">Note under the form (optional)</label><input class="cp-input" name="contact_form_note" value="{{ $content['contact_form_note'] }}" placeholder="e.g. We usually reply within one business day."></div>
                </div>
            </fieldset>

            <div style="display:flex;gap:8px;align-items:center;margin-top:6px">
                <button type="submit" class="cp-btn cp-save"><i class="bi bi-check-lg"></i> Save content</button>
                <a href="{{ route('landing.contact') }}" target="_blank" rel="noopener" class="cp-btn cp-muted"><i class="bi bi-box-arrow-up-right"></i> View live page</a>
                <span class="cp-help" style="margin-left:auto">Leave a field blank to fall back to the built-in default.</span>
            </div>
        </div>
    </form>
</div>

{{-- ═══ Message inbox ═══ --}}
<div class="cp-pane {{ $filter === 'all' || $filter === 'unread' ? 'on' : '' }}" data-pane="messages">
    <div class="msg-filter">
        <a href="{{ route('superadmin.contact.index', ['filter' => 'all']) }}" class="cp-btn {{ $filter !== 'unread' ? 'cp-save' : 'cp-muted' }}">All messages</a>
        <a href="{{ route('superadmin.contact.index', ['filter' => 'unread']) }}" class="cp-btn {{ $filter === 'unread' ? 'cp-save' : 'cp-muted' }}">Unread @if($unreadCount)({{ $unreadCount }})@endif</a>
    </div>

    @forelse($messages as $m)
        <div class="msg {{ $m->is_read ? '' : 'unread' }}">
            <div class="msg-top">
                @unless($m->is_read)<span class="msg-dot"></span>@endunless
                <span class="msg-name">{{ $m->name }}</span>
                @if(!$m->is_read)<span class="cp-flag">New</span>@endif
                @if($m->school_name)<span class="cp-help">· {{ $m->school_name }}</span>@endif
                <span class="msg-when">{{ $m->created_at->format('M j, Y · H:i') }} ({{ $m->created_at->diffForHumans() }})</span>
            </div>
            <div class="msg-meta">
                <span><i class="bi bi-envelope"></i><a href="mailto:{{ $m->email }}">{{ $m->email }}</a></span>
                @if($m->phone)<span><i class="bi bi-telephone"></i><a href="tel:{{ $m->phone }}">{{ $m->phone }}</a></span>@endif
                @if($m->subject)<span><i class="bi bi-tag"></i>{{ $m->subject }}</span>@endif
            </div>
            <div class="msg-body">{{ $m->message }}</div>
            <div class="msg-actions">
                <a href="mailto:{{ $m->email }}?subject=Re: Your message to {{ config('app.name') }}" class="cp-btn cp-save"><i class="bi bi-reply-fill"></i> Reply by email</a>
                <form method="POST" action="{{ route('superadmin.contact.messages.toggle', $m) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="cp-btn cp-muted"><i class="bi {{ $m->is_read ? 'bi-envelope' : 'bi-envelope-open' }}"></i> Mark {{ $m->is_read ? 'unread' : 'read' }}</button>
                </form>
                <form method="POST" action="{{ route('superadmin.contact.messages.destroy', $m) }}" onsubmit="return confirm('Delete this message?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="cp-btn cp-danger"><i class="bi bi-trash"></i> Delete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="cp-empty">
            <i class="bi bi-inbox" style="font-size:26px;display:block;margin-bottom:8px"></i>
            {{ $filter === 'unread' ? 'No unread messages.' : 'No messages yet. Submissions from the contact form will appear here.' }}
        </div>
    @endforelse

    <div style="margin-top:14px">{{ $messages->links() }}</div>
</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.cp-tab');
    const panes = document.querySelectorAll('.cp-pane');
    tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => x.classList.remove('on'));
        panes.forEach(p => p.classList.remove('on'));
        t.classList.add('on');
        document.querySelector('[data-pane="' + t.dataset.tab + '"]').classList.add('on');
    }));
})();
</script>
@endsection
