@extends('tenant.sms.layouts.app')
@section('title', 'Request Support Access')
@section('page-title', 'Support Access')

@section('style')
@include('tenant.admin.frontend.layouts._styles')
<style>
    .sa-card     { background:var(--vs-glass-bg, #fff);border:1px solid var(--vs-glass-border, #e3e8ef);border-radius:10px;box-shadow:var(--vs-glass-shadow, 0 1px 4px rgba(0,0,0,.06));color:var(--vs-text-primary, #111827); }
    .sa-header   { padding:14px 20px;border-bottom:1px solid rgba(148,163,184,.22);display:flex;align-items:center;gap:10px;background:rgba(255,255,255,.42);border-radius:10px 10px 0 0; }
    .sa-title    { font-size:14px;font-weight:600;color:var(--vs-text-primary, #111827); }
    .sa-body     { padding:20px; }
    .status-pill { display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600; }
    .info-box    { background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:14px 16px;margin-bottom:20px; }
    .info-box p  { font-size:13px;color:#1e40af;line-height:1.6;margin:0; }
    html.dark .sa-header { background:rgba(255,255,255,.05);border-bottom-color:rgba(255,255,255,.10); }
    html.dark .info-box { background:rgba(24,95,165,.16);border-color:rgba(230,241,251,.22); }
    html.dark .info-box p { color:#E6F1FB; }
</style>
@endsection

@section('content')
<div class="container-fluid" style="max-width:860px;padding:24px 20px;">

    {{-- Flash messages --}}
    @if(session('success'))
    <div class="fe-alert-success mb-4"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="fe-alert-danger mb-4"><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}</div>
    @endif

    {{-- How it works info box --}}
    <div class="info-box">
        <p>
            <strong>How support access works:</strong> When you submit a request, the Shikshara platform team
            is notified. They will review your issue and — if needed — enter your school's admin panel to help resolve it.
            You can see exactly when they entered and for how long. You are in control.
        </p>
    </div>

    {{-- Request form — only show if no pending request --}}
    @if(! $hasPending)
    <div class="sa-card mb-4">
        <div class="sa-header">
            <i class="bi bi-headset" style="color:#3b6fe8;font-size:1rem;"></i>
            <span class="sa-title">Request Support Access</span>
        </div>
        <div class="sa-body">
            <form method="POST" action="{{ route('admin.support-access.store') }}">
                @csrf

                <div class="form-row-label">
                    <label>Issue Title <span class="req">*</span></label>
                    <input type="text" name="issue_title" class="form-control @error('issue_title') is-invalid @enderror"
                        placeholder="e.g. Fee report not generating correctly"
                        value="{{ old('issue_title') }}" maxlength="150">
                    @error('issue_title')
                    <div style="color:#dc2626;font-size:12px;margin-top:4px;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-row-label">
                    <label>Describe the Issue <span class="req">*</span></label>
                    <div>
                        <textarea name="issue_description" class="form-control @error('issue_description') is-invalid @enderror"
                            rows="5" maxlength="2000"
                            placeholder="Describe exactly what is happening, what you expected, and which students/classes are affected. The more detail, the faster we can help.">{{ old('issue_description') }}</textarea>
                        <p style="font-size:11px;color:#94a3b8;margin-top:4px;">
                            Be specific — mention page names, error messages, or affected records.
                        </p>
                        @error('issue_description')
                        <div style="color:#dc2626;font-size:12px;margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div style="padding-top:8px;display:flex;align-items:center;gap:12px;">
                    <button type="submit" class="btn btn-primary" style="background:#3b6fe8 !important;">
                        <i class="bi bi-send me-1"></i> Submit Request
                    </button>
                    <p style="font-size:11px;color:#94a3b8;margin:0;">
                        Request expires in 24 hours if not actioned.
                    </p>
                </div>
            </form>
        </div>
    </div>
    @else
    {{-- Pending request notice --}}
    <div class="sa-card mb-4" style="border-color:#fde68a;">
        <div class="sa-header" style="background:#fffbeb;border-radius:10px 10px 0 0;">
            <i class="bi bi-hourglass-split" style="color:#d97706;font-size:1rem;"></i>
            <span class="sa-title" style="color:#92400e;">Support Request Pending</span>
        </div>
        <div class="sa-body">
            <p style="font-size:13px;color:#78350f;margin:0;">
                You have an active support request waiting for the platform team. Once they review it,
                the status will update below. You can cancel it if your issue has been resolved.
            </p>
        </div>
    </div>
    @endif

    {{-- Request history --}}
    <div class="sa-card">
        <div class="sa-header">
            <i class="bi bi-clock-history" style="color:#64748b;font-size:1rem;"></i>
            <span class="sa-title">Request History</span>
        </div>
        <div style="overflow:hidden;">
            @forelse($requests as $req)
            @php $badge = $req->statusBadgeStyle(); @endphp
            <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;{{ $loop->last ? 'border-bottom:none' : '' }}">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;">
                            <span class="status-pill"
                                style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                                @if($req->isPending())
                                <span style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;animation:blink 1.5s infinite"></span>
                                @endif
                                {{ $badge['label'] }}
                            </span>
                            <span style="font-size:12px;font-weight:600;color:#1e2636;">{{ $req->issue_title }}</span>
                        </div>
                        <p style="font-size:12px;color:#64748b;margin:0 0 6px;line-height:1.5;">
                            {{ Str::limit($req->issue_description, 160) }}
                        </p>
                        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                            <span style="font-size:11px;color:#94a3b8;">
                                <i class="bi bi-calendar3 me-1"></i>{{ $req->created_at->format('M j, Y H:i') }}
                            </span>
                            @if($req->isPending())
                            <span style="font-size:11px;color:#d97706;">
                                <i class="bi bi-hourglass me-1"></i>Expires {{ $req->expiresIn() }}
                            </span>
                            @endif
                            @if($req->handled_by_admin_name)
                            <span style="font-size:11px;color:#64748b;">
                                <i class="bi bi-person-check me-1"></i>Handled by {{ $req->handled_by_admin_name }}
                                @if($req->handled_at) · {{ $req->handled_at->format('M j H:i') }} @endif
                            </span>
                            @endif
                        </div>
                        @if($req->rejection_note)
                        <div style="margin-top:8px;padding:8px 12px;background:#fef2f2;border-radius:6px;border-left:3px solid #ef4444;">
                            <p style="font-size:12px;color:#b91c1c;margin:0;">
                                <strong>Note from support:</strong> {{ $req->rejection_note }}
                            </p>
                        </div>
                        @endif
                    </div>

                    {{-- Cancel button for pending requests --}}
                    @if($req->isPending())
                    <form method="POST"
                        action="{{ route('admin.support-access.cancel', $req) }}"
                        onsubmit="return confirm('Cancel this support request?')">
                        @csrf @method('DELETE')
                        <button type="submit"
                            style="padding:5px 12px;border:1px solid #e3e8ef;border-radius:6px;background:#fff;font-size:12px;color:#64748b;cursor:pointer;white-space:nowrap;">
                            <i class="bi bi-x me-1"></i>Cancel
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <div style="padding:40px 20px;text-align:center;color:#94a3b8;">
                <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.4;"></i>
                <p style="font-size:13px;margin:0;">No support requests yet.</p>
            </div>
            @endforelse
        </div>
        @if($requests->hasPages())
        <div style="padding:12px 20px;border-top:1px solid #e3e8ef;">
            {{ $requests->links() }}
        </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<style>
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }
</style>
@endpush
