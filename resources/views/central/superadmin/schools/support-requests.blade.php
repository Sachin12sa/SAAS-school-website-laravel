@extends('central.superadmin.layouts.app')
@section('title', 'Support Requests')
@section('heading', 'Support Requests')
@section('subheading', 'Schools requesting platform team access — review, approve, or reject')

@section('content')

{{-- Flash --}}
@if(session('error'))
<div class="mb-4 px-4 py-2.5 rounded-lg text-xs" style="background:rgba(255,77,77,.1);border:1px solid rgba(255,77,77,.2);color:#ff4d4d">
    {{ session('error') }}
</div>
@endif

{{-- ── Summary strip ── --}}
<div class="grid grid-cols-3 gap-4 mb-6">
    @php
        $pending   = \App\Models\ImpersonationRequest::pending()->count();
        $approved  = \App\Models\ImpersonationRequest::where('status','approved')->count();
        $today     = \App\Models\ImpersonationRequest::whereDate('created_at', today())->count();
    @endphp
    @foreach([
        ['Awaiting Review',  $pending,  $pending > 0 ? '#f5a623' : '#6b6b80'],
        ['Active Sessions',  $approved, $approved > 0 ? '#34c88e' : '#6b6b80'],
        ['Requests Today',   $today,    '#6b6b80'],
    ] as [$lbl, $val, $clr])
    <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <p class="font-mono text-xs mb-2" style="color:#6b6b80">{{ $lbl }}</p>
        <p class="font-head text-3xl font-bold" style="color:{{ $clr }}">{{ $val }}</p>
    </div>
    @endforeach
</div>

{{-- ── Filter bar ── --}}
<form method="GET" class="flex items-center gap-3 mb-4 flex-wrap">
    <select name="status" class="px-3 py-2 rounded-lg text-xs outline-none"
        style="background:#111118;border:1px solid rgba(255,255,255,.1);color:#e8e8f0;">
        <option value="">Active (pending + approved)</option>
        <option value="pending"   {{ request('status')==='pending'   ? 'selected' : '' }}>Pending only</option>
        <option value="approved"  {{ request('status')==='approved'  ? 'selected' : '' }}>Approved</option>
        <option value="completed" {{ request('status')==='completed' ? 'selected' : '' }}>Completed</option>
        <option value="rejected"  {{ request('status')==='rejected'  ? 'selected' : '' }}>Rejected</option>
        <option value="expired"   {{ request('status')==='expired'   ? 'selected' : '' }}>Expired</option>
    </select>
    <input type="text" name="tenant" value="{{ request('tenant') }}" placeholder="Filter by school…"
        class="px-3 py-2 rounded-lg text-xs outline-none"
        style="background:#111118;border:1px solid rgba(255,255,255,.1);color:#e8e8f0;width:200px;">
    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold"
        style="background:#34c88e;color:#0a0a0f">Filter</button>
    @if(request()->hasAny(['status','tenant']))
    <a href="{{ route('superadmin.support-requests') }}" class="font-mono text-xs" style="color:#6b6b80">Clear</a>
    @endif
</form>

{{-- ── Request cards ── --}}
<div class="space-y-3">
@forelse($requests as $req)
@php
    $badge = $req->statusBadgeStyle();
    $isPending = $req->isPending();
@endphp
<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid {{ $isPending ? 'rgba(245,166,35,.3)' : 'rgba(255,255,255,.07)' }}">

    {{-- Card header --}}
    <div class="flex items-start justify-between px-5 py-4 gap-4"
        style="border-bottom:1px solid rgba(255,255,255,.06);background:{{ $isPending ? 'rgba(245,166,35,.04)' : 'rgba(255,255,255,.01)' }}">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2.5 mb-1">
                {{-- Status badge --}}
                <span class="font-mono font-bold" style="font-size:9px;padding:2px 8px;border-radius:20px;background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                    @if($isPending)
                    <span style="display:inline-block;width:5px;height:5px;border-radius:50%;background:currentColor;margin-right:3px;animation:blink 1.5s infinite;vertical-align:middle"></span>
                    @endif
                    {{ strtoupper($badge['label']) }}
                </span>
                <span class="font-head text-sm font-semibold" style="color:#e8e8f0">{{ $req->issue_title }}</span>
            </div>
            <div class="flex items-center gap-4 flex-wrap">
                <span class="font-mono text-xs" style="color:#34c88e">{{ $req->tenant_name }}</span>
                <span class="font-mono" style="font-size:10px;color:#6b6b80">
                    Requested by {{ $req->requested_by_name }}
                </span>
                <span class="font-mono" style="font-size:10px;color:#6b6b80">
                    {{ $req->created_at->diffForHumans() }}
                </span>
                @if($isPending)
                <span class="font-mono" style="font-size:10px;color:#f5a623">
                    ⏱ Expires {{ $req->expiresIn() }}
                </span>
                @endif
            </div>
        </div>

        {{-- Action buttons --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            @if($isPending)
            {{-- Approve → enter immediately --}}
            <form method="POST" action="{{ route('superadmin.support-requests.approve', $req) }}">
                @csrf
                <button type="submit"
                    onclick="return confirm('Approve and enter {{ addslashes($req->tenant_name) }} now?')"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-mono font-bold transition-all"
                    style="font-size:10px;background:rgba(52,200,142,.15);border:1px solid rgba(52,200,142,.3);color:#34c88e;cursor:pointer"
                    onmouseover="this.style.background='rgba(52,200,142,.25)'"
                    onmouseout="this.style.background='rgba(52,200,142,.15)'">
                    <svg style="width:11px;height:11px" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    Approve & Enter
                </button>
            </form>

            {{-- Reject with optional note --}}
            <button type="button" onclick="toggleReject({{ $req->id }})"
                class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-mono transition-all"
                style="font-size:10px;background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff6b6b;cursor:pointer"
                onmouseover="this.style.background='rgba(255,77,77,.16)'"
                onmouseout="this.style.background='rgba(255,77,77,.08)'">
                Reject
            </button>
            @endif

            @if($req->handled_by_admin_name)
            <span class="font-mono" style="font-size:10px;color:#6b6b80">
                by {{ $req->handled_by_admin_name }}
            </span>
            @endif
        </div>
    </div>

    {{-- Issue description --}}
    <div class="px-5 py-3.5">
        <p class="text-xs leading-relaxed" style="color:#9b9baa">{{ $req->issue_description }}</p>
    </div>

    {{-- Rejection note (shown after rejected) --}}
    @if($req->rejection_note)
    <div class="px-5 py-3" style="background:rgba(255,77,77,.06);border-top:1px solid rgba(255,77,77,.15)">
        <p class="text-xs" style="color:#ff6b6b"><strong>Your note:</strong> {{ $req->rejection_note }}</p>
    </div>
    @endif

    {{-- Reject form (hidden by default) --}}
    @if($isPending)
    <div id="reject-{{ $req->id }}" style="display:none;padding:12px 20px;background:rgba(255,77,77,.04);border-top:1px solid rgba(255,77,77,.12)">
        <form method="POST" action="{{ route('superadmin.support-requests.reject', $req) }}">
            @csrf
            <div class="flex items-end gap-3">
                <div style="flex:1">
                    <label style="font-size:10px;color:#6b6b80;display:block;margin-bottom:4px;">
                        Reason for rejection (shown to school admin — optional)
                    </label>
                    <input type="text" name="rejection_note" maxlength="500"
                        placeholder="e.g. This is a user error — see our help docs at…"
                        style="width:100%;background:#16161f;border:1px solid rgba(255,77,77,.25);border-radius:6px;padding:6px 10px;font-size:11px;color:#e8e8f0;outline:none;">
                </div>
                <button type="submit"
                    style="padding:6px 14px;border-radius:6px;font-size:11px;font-weight:600;background:rgba(255,77,77,.15);border:1px solid rgba(255,77,77,.3);color:#ff6b6b;cursor:pointer;white-space:nowrap">
                    Confirm Reject
                </button>
                <button type="button" onclick="toggleReject({{ $req->id }})"
                    style="padding:6px 10px;border-radius:6px;font-size:11px;background:none;border:1px solid rgba(255,255,255,.1);color:#6b6b80;cursor:pointer">
                    Cancel
                </button>
            </div>
        </form>
    </div>
    @endif

</div>
@empty
<div class="rounded-xl flex flex-col items-center py-16" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <svg style="width:40px;height:40px;color:#2a2a38;margin-bottom:12px" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
    </svg>
    <p class="font-mono text-xs" style="color:#6b6b80">No support requests match the current filter.</p>
</div>
@endforelse
</div>

{{-- Pagination --}}
@if($requests->hasPages())
<div class="mt-4 flex justify-end">{{ $requests->links() }}</div>
@endif

@endsection

@push('scripts')
<script>
function toggleReject(id) {
    const el = document.getElementById('reject-' + id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
<style>
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }
</style>
@endpush
