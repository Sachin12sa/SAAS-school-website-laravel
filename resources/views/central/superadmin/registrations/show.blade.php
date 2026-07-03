@extends('central.superadmin.layouts.app')

@section('title', 'Registration — ' . $reg->school_name)
@section('heading', $reg->school_name)
@section('subheading', 'Registration #' . $reg->id . ' — ' . ucfirst($reg->status))

@section('actions')
    <a href="{{ route('superadmin.registrations.index') }}" class="btn-sm btn-view" style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:7px;font-size:.65rem;font-weight:600;background:rgba(255,255,255,.05);border:1px solid var(--border);color:var(--muted);text-decoration:none">
        &larr; Back to list
    </a>
@endsection

@push('styles')
<style>
.detail-section { margin-bottom:20px; }
.detail-section-title {
    font-size:.6rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase;
    color:var(--muted); font-family:'JetBrains Mono',monospace;
    margin-bottom:10px; padding-bottom:6px; border-bottom:1px solid var(--border);
}
.detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.detail-item label { font-size:.6rem; color:var(--muted); font-family:'JetBrains Mono',monospace; display:block; margin-bottom:3px; }
.detail-item .val { font-size:.75rem; color:var(--text); }
.badge { display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:.62rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-family:'JetBrains Mono',monospace; }
.badge-pending  { background:rgba(245,166,35,.12);  color:#f5a623; border:1px solid rgba(245,166,35,.25); }
.badge-approved { background:rgba(52,200,142,.12);   color:#34c88e; border:1px solid rgba(52,200,142,.25); }
.badge-rejected { background:rgba(248,113,113,.12); color:#f87171; border:1px solid rgba(248,113,113,.25); }
.card { background:rgba(255,255,255,.02); border:1px solid var(--border); border-radius:10px; padding:20px; }
</style>
@endpush

@section('content')
<div style="max-width:760px">

    @if(session('success'))
        <div style="background:rgba(52,200,142,.14);border:1px solid rgba(52,200,142,.4);color:#34c88e;border-radius:10px;padding:11px 15px;font-size:.72rem;margin-bottom:14px">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.4);color:#f87171;border-radius:10px;padding:11px 15px;font-size:.72rem;margin-bottom:14px">
            {{ session('error') }}
        </div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
            <span class="badge badge-{{ $reg->status }}">{{ $reg->status }}</span>
            <span style="font-size:.62rem;color:var(--muted);font-family:'JetBrains Mono',monospace">
                Submitted {{ $reg->created_at->format('d M Y H:i') }}
            </span>
            @if($reg->approved_at)
                <span style="font-size:.62rem;color:var(--muted);font-family:'JetBrains Mono',monospace">
                    &bull; Reviewed {{ $reg->approved_at->format('d M Y H:i') }}
                </span>
            @endif
        </div>

        <div class="detail-section">
            <div class="detail-section-title">School Information</div>
            <div class="detail-grid">
                <div class="detail-item"><label>School Name</label><div class="val">{{ $reg->school_name }}</div></div>
                <div class="detail-item"><label>Requested Subdomain</label><div class="val" style="font-family:'JetBrains Mono',monospace;color:var(--teal)">{{ $reg->subdomain }}</div></div>
                <div class="detail-item"><label>School Type</label><div class="val">{{ str_replace('_', ' ', ucfirst($reg->school_type)) }}</div></div>
                <div class="detail-item"><label>Estimated Students</label><div class="val">{{ $reg->student_count_range ?? '—' }}</div></div>
                <div class="detail-item"><label>Address</label><div class="val">{{ $reg->address ?? '—' }}</div></div>
                <div class="detail-item"><label>Plan</label><div class="val" style="color:var(--amber)">{{ $reg->plan_slug ?? '—' }}</div></div>
            </div>
        </div>

        <div class="detail-section">
            <div class="detail-section-title">Admin Contact</div>
            <div class="detail-grid">
                <div class="detail-item"><label>Full Name</label><div class="val">{{ $reg->admin_name }}</div></div>
                <div class="detail-item"><label>Email</label><div class="val">{{ $reg->admin_email }}</div></div>
                <div class="detail-item"><label>Phone</label><div class="val">{{ $reg->admin_phone }}</div></div>
                <div class="detail-item"><label>Request Type</label><div class="val">{{ ucfirst($reg->request_type) }}</div></div>
            </div>
        </div>

        @if($reg->notes)
        <div class="detail-section">
            <div class="detail-section-title">Notes / Message</div>
            <p style="font-size:.75rem;color:var(--text);line-height:1.6">{{ $reg->notes }}</p>
        </div>
        @endif

        @if($reg->rejection_reason)
        <div class="detail-section">
            <div class="detail-section-title" style="color:#f87171">Rejection Reason</div>
            <p style="font-size:.75rem;color:#f87171;line-height:1.6">{{ $reg->rejection_reason }}</p>
        </div>
        @endif

        @if($reg->tenant_id)
        <div class="detail-section">
            <div class="detail-section-title">Provisioned Tenant</div>
            <div class="detail-item"><label>Tenant ID</label>
                <div class="val" style="font-family:'JetBrains Mono',monospace;font-size:.65rem">{{ $reg->tenant_id }}</div>
            </div>
        </div>
        @endif

        @if($reg->status === 'approved')
        <div class="detail-section">
            <div class="detail-section-title">Welcome Notifications</div>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Welcome Email</label>
                    <div class="val">
                        @if($reg->welcome_email_status === 'sent')
                            <span style="color:#34c88e;font-weight:700">✓ Sent</span>
                            @if($reg->welcome_email_sent_at)<span style="color:var(--muted);font-size:.62rem;font-family:'JetBrains Mono',monospace"> · {{ $reg->welcome_email_sent_at->format('d M Y H:i') }}</span>@endif
                        @elseif($reg->welcome_email_status === 'failed')
                            <span style="color:#f87171;font-weight:700">✗ Failed</span>
                        @else
                            <span style="color:var(--muted)">Not sent</span>
                        @endif
                    </div>
                </div>
                <div class="detail-item">
                    <label>Sent To</label>
                    <div class="val" style="font-family:'JetBrains Mono',monospace;font-size:.65rem">{{ $reg->admin_email }}</div>
                </div>
                <div class="detail-item">
                    <label>Welcome SMS</label>
                    <div class="val">
                        @if($reg->welcome_sms_status === 'sent')
                            <span style="color:#34c88e;font-weight:700">✓ Sent</span>
                        @elseif($reg->welcome_sms_status === 'skipped')
                            <span style="color:var(--amber)">Pending — SMS gateway not configured</span>
                        @else
                            <span style="color:var(--muted)">—</span>
                        @endif
                    </div>
                </div>
            </div>
            @if($reg->welcome_email_status === 'failed' && $reg->welcome_email_error)
                <p style="font-size:.66rem;color:#f87171;line-height:1.6;margin-top:10px;font-family:'JetBrains Mono',monospace">
                    Error: {{ $reg->welcome_email_error }}
                </p>
            @endif
            <form method="POST" action="{{ route('superadmin.registrations.resend-welcome', $reg) }}" style="margin-top:14px">
                @csrf
                <button type="submit"
                    style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.68rem;font-weight:700;cursor:pointer;background:rgba(52,200,142,.12);border:1px solid rgba(52,200,142,.3);color:#34c88e"
                    onmouseover="this.style.background='rgba(52,200,142,.2)'" onmouseout="this.style.background='rgba(52,200,142,.12)'">
                    {{ $reg->welcome_email_status === 'sent' ? '↻ Resend welcome email' : '✉ Send welcome email' }}
                </button>
            </form>
        </div>
        @endif
    </div>

</div>
@endsection
