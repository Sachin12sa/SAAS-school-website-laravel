@extends('central.superadmin.layouts.app')

@section('title', 'School Registrations')
@section('heading', 'School Registrations')
@section('subheading', 'Review and approve registration requests from schools')

@section('actions')
    <a href="{{ route('superadmin.registrations.index') }}" style="font-size:.65rem;color:var(--muted);font-family:'JetBrains Mono',monospace;text-decoration:none">
        Refresh
    </a>
@endsection

@push('styles')
<style>
.reg-table { width:100%; border-collapse:collapse; }
.reg-table th {
    padding:8px 12px; text-align:left;
    font-size:.6rem; font-weight:600; letter-spacing:.08em; text-transform:uppercase;
    color:var(--muted); border-bottom:1px solid var(--border);
    font-family:'JetBrains Mono',monospace;
}
.reg-table td {
    padding:10px 12px; font-size:.72rem; color:var(--text);
    border-bottom:1px solid rgba(255,255,255,.04);
    vertical-align:middle;
}
.reg-table tr:hover td { background:rgba(255,255,255,.02); }

.badge {
    display:inline-flex; align-items:center;
    padding:2px 8px; border-radius:20px;
    font-size:.58rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase;
    font-family:'JetBrains Mono',monospace;
}
.badge-pending  { background:rgba(245,166,35,.12);  color:#f5a623; border:1px solid rgba(245,166,35,.25); }
.badge-approved { background:rgba(52,200,142,.12);   color:#34c88e; border:1px solid rgba(52,200,142,.25); }
.badge-rejected { background:rgba(248,113,113,.12); color:#f87171; border:1px solid rgba(248,113,113,.25); }
.badge-demo     { background:rgba(56,189,248,.12);  color:#38bdf8; border:1px solid rgba(56,189,248,.25); }
.badge-reg      { background:rgba(148,163,184,.08); color:#94a3b8; border:1px solid rgba(148,163,184,.15); }

.btn-sm {
    display:inline-flex; align-items:center; gap:4px;
    padding:4px 10px; border-radius:6px; font-size:.65rem; font-weight:600;
    cursor:pointer; border:1px solid transparent; transition:all .15s;
    font-family:'Outfit',sans-serif; text-decoration:none;
}
.btn-approve { background:rgba(52,200,142,.1); color:#34c88e; border-color:rgba(52,200,142,.2); }
.btn-approve:hover { background:rgba(52,200,142,.18); border-color:rgba(52,200,142,.35); }
.btn-reject  { background:rgba(248,113,113,.08); color:#f87171; border-color:rgba(248,113,113,.15); }
.btn-reject:hover  { background:rgba(248,113,113,.15); border-color:rgba(248,113,113,.3); }
.btn-view    { background:rgba(255,255,255,.05); color:var(--muted); border-color:var(--border); }
.btn-view:hover    { background:rgba(255,255,255,.08); color:var(--text); }

.stat-card {
    background:rgba(255,255,255,.03); border:1px solid var(--border);
    border-radius:10px; padding:14px 18px;
    display:flex; align-items:center; gap:12px;
}
.stat-num { font-size:1.4rem; font-weight:700; color:var(--text); line-height:1; }
.stat-lbl { font-size:.62rem; color:var(--muted); font-family:'JetBrains Mono',monospace; margin-top:2px; }

.filter-tabs { display:flex; gap:6px; flex-wrap:wrap; }
.filter-tab {
    padding:5px 14px; border-radius:20px; font-size:.65rem; font-weight:600;
    cursor:pointer; border:1px solid var(--border); color:var(--muted);
    background:rgba(255,255,255,.03); text-decoration:none;
    transition:all .15s; font-family:'Outfit',sans-serif;
}
.filter-tab:hover { background:rgba(255,255,255,.06); color:var(--text); }
.filter-tab.active { background:rgba(52,200,142,.1); color:#34c88e; border-color:rgba(52,200,142,.25); }

.modal-overlay {
    display:none; position:fixed; inset:0; z-index:100;
    background:rgba(0,0,0,.7); backdrop-filter:blur(4px);
    align-items:center; justify-content:center;
}
.modal-overlay.open { display:flex; }
.modal-box {
    background:#0d1a38; border:1px solid var(--border-2);
    border-radius:12px; padding:24px; width:440px; max-width:calc(100vw - 40px);
    box-shadow:0 24px 60px rgba(0,0,0,.6);
}
.modal-title { font-size:.88rem; font-weight:700; color:var(--text); margin-bottom:4px; }
.modal-sub   { font-size:.7rem; color:var(--muted); margin-bottom:16px; }
.modal-field label { font-size:.65rem; color:var(--muted); font-family:'JetBrains Mono',monospace; display:block; margin-bottom:4px; }
.modal-field textarea {
    width:100%; background:rgba(255,255,255,.05); border:1px solid var(--border);
    border-radius:7px; padding:8px 10px; font-size:.72rem; color:var(--text);
    outline:none; resize:vertical; font-family:'Outfit',sans-serif;
    transition:border-color .15s;
}
.modal-field textarea:focus { border-color:rgba(248,113,113,.35); }
.modal-actions { display:flex; gap:8px; justify-content:flex-end; margin-top:16px; }
.modal-cancel {
    padding:7px 16px; border-radius:7px; font-size:.7rem; font-weight:600;
    background:rgba(255,255,255,.05); border:1px solid var(--border); color:var(--muted);
    cursor:pointer; font-family:'Outfit',sans-serif;
}
.modal-submit-approve {
    padding:7px 16px; border-radius:7px; font-size:.7rem; font-weight:600;
    background:rgba(52,200,142,.15); border:1px solid rgba(52,200,142,.3); color:#34c88e;
    cursor:pointer; font-family:'Outfit',sans-serif;
}
.modal-submit-reject {
    padding:7px 16px; border-radius:7px; font-size:.7rem; font-weight:600;
    background:rgba(248,113,113,.12); border:1px solid rgba(248,113,113,.25); color:#f87171;
    cursor:pointer; font-family:'Outfit',sans-serif;
}
.detail-row { display:flex; gap:8px; margin-bottom:6px; }
.detail-key { font-size:.62rem; color:var(--muted); font-family:'JetBrains Mono',monospace; width:110px; flex-shrink:0; }
.detail-val { font-size:.72rem; color:var(--text); }
</style>
@endpush

@section('content')
@php
    $currentStatus = $status ?? 'all';
    $currentType   = $type ?? 'all';
@endphp

{{-- Stats bar --}}
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:24px">
    <div class="stat-card">
        <div>
            <div class="stat-num">{{ $stats['total'] }}</div>
            <div class="stat-lbl">Total</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:rgba(245,166,35,.2)">
        <div>
            <div class="stat-num" style="color:#f5a623">{{ $stats['pending'] }}</div>
            <div class="stat-lbl">Pending</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:rgba(52,200,142,.2)">
        <div>
            <div class="stat-num" style="color:#34c88e">{{ $stats['approved'] }}</div>
            <div class="stat-lbl">Approved</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:rgba(248,113,113,.2)">
        <div>
            <div class="stat-num" style="color:#f87171">{{ $stats['rejected'] }}</div>
            <div class="stat-lbl">Rejected</div>
        </div>
    </div>
    <div class="stat-card" style="border-color:rgba(56,189,248,.2)">
        <div>
            <div class="stat-num" style="color:#38bdf8">{{ $stats['demo'] }}</div>
            <div class="stat-lbl">Demo Requests</div>
        </div>
    </div>
</div>

{{-- Filter tabs --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px">
    <div class="filter-tabs">
        <a href="{{ route('superadmin.registrations.index') }}"
           class="filter-tab {{ $currentStatus === 'all' && $currentType === 'all' ? 'active' : '' }}">All</a>
        <a href="{{ route('superadmin.registrations.index', ['status' => 'pending']) }}"
           class="filter-tab {{ $currentStatus === 'pending' ? 'active' : '' }}">Pending</a>
        <a href="{{ route('superadmin.registrations.index', ['status' => 'approved']) }}"
           class="filter-tab {{ $currentStatus === 'approved' ? 'active' : '' }}">Approved</a>
        <a href="{{ route('superadmin.registrations.index', ['status' => 'rejected']) }}"
           class="filter-tab {{ $currentStatus === 'rejected' ? 'active' : '' }}">Rejected</a>
        <a href="{{ route('superadmin.registrations.index', ['type' => 'demo']) }}"
           class="filter-tab {{ $currentType === 'demo' ? 'active' : '' }}">Demo Requests</a>
    </div>
    <span style="font-size:.62rem;color:var(--muted);font-family:'JetBrains Mono',monospace">
        {{ $registrations->total() }} record(s)
    </span>
</div>

{{-- Table --}}
<div style="background:rgba(255,255,255,.02);border:1px solid var(--border);border-radius:10px;overflow:hidden">
    @if($registrations->isEmpty())
        <div style="padding:48px;text-align:center;color:var(--muted);font-size:.75rem">
            No registrations found for the current filter.
        </div>
    @else
        <div style="overflow-x:auto">
            <table class="reg-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>School</th>
                        <th>Subdomain</th>
                        <th>Contact</th>
                        <th>Plan</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registrations as $reg)
                    <tr>
                        <td style="color:var(--muted);font-family:'JetBrains Mono',monospace;font-size:.62rem">#{{ $reg->id }}</td>
                        <td>
                            <div style="font-weight:600;color:var(--text)">{{ $reg->school_name }}</div>
                            <div style="font-size:.6rem;color:var(--muted)">{{ $reg->admin_name }}</div>
                        </td>
                        <td>
                            <span style="font-family:'JetBrains Mono',monospace;font-size:.65rem;color:var(--teal)">
                                {{ $reg->subdomain }}
                            </span>
                        </td>
                        <td>
                            <div style="font-size:.68rem">{{ $reg->admin_email }}</div>
                            <div style="font-size:.6rem;color:var(--muted)">{{ $reg->admin_phone }}</div>
                        </td>
                        <td>
                            <span style="font-family:'JetBrains Mono',monospace;font-size:.62rem;color:var(--amber)">
                                {{ $reg->plan_slug ?? '—' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $reg->request_type === 'demo' ? 'badge-demo' : 'badge-reg' }}">
                                {{ $reg->request_type }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-{{ $reg->status }}">{{ $reg->status }}</span>
                        </td>
                        <td style="font-size:.6rem;color:var(--muted);font-family:'JetBrains Mono',monospace;white-space:nowrap">
                            {{ $reg->created_at->format('d M Y') }}<br>
                            {{ $reg->created_at->format('H:i') }}
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;align-items:center">
                                @if($reg->isPending() && auth('admin')->user()?->isSuperAdmin())
                                    <button
                                        data-approve-id="{{ $reg->id }}"
                                        onclick="openApproveModal({{ $reg->id }}, '{{ addslashes($reg->school_name) }}', '{{ $reg->subdomain }}', '{{ addslashes($reg->admin_email) }}', '{{ $reg->plan_slug ?? 'N/A' }}', {{ $reg->request_type === 'demo' ? 'true' : 'false' }})"
                                        class="btn-sm btn-approve">
                                        Approve
                                    </button>
                                    <button
                                        onclick="openRejectModal({{ $reg->id }}, '{{ addslashes($reg->school_name) }}')"
                                        class="btn-sm btn-reject">
                                        Reject
                                    </button>
                                @else
                                    <a href="{{ route('superadmin.registrations.show', $reg) }}" class="btn-sm btn-view">View</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($registrations->hasPages())
            <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;justify-content:flex-end">
                {{ $registrations->links() }}
            </div>
        @endif
    @endif
</div>

{{-- ── Approve Modal ─────────────────────────────────────────────── --}}
<div class="modal-overlay" id="approveModal">
    <div class="modal-box">
        <div class="modal-title">Confirm School Provisioning</div>
        <div class="modal-sub">This will create the tenant, admin user, and send a welcome email.</div>

        <div style="background:rgba(52,200,142,.05);border:1px solid rgba(52,200,142,.15);border-radius:8px;padding:14px;margin-bottom:16px">
            <div class="detail-row"><span class="detail-key">School:</span>    <span class="detail-val" id="ap-school"></span></div>
            <div class="detail-row"><span class="detail-key">Subdomain:</span> <span class="detail-val" id="ap-subdomain" style="font-family:'JetBrains Mono',monospace;color:var(--teal)"></span></div>
            <div class="detail-row"><span class="detail-key">Plan:</span>       <span class="detail-val" id="ap-plan" style="color:var(--amber)"></span></div>
        </div>

        <form id="approveForm" method="POST">
            @csrf
            <div class="modal-field" style="margin-bottom:14px">
                <label>Admin email <span style="color:#f87171">*</span></label>
                <input type="email" name="admin_email" id="ap-email-input" required
                    style="width:100%;padding:9px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.04);color:inherit;font-size:.82rem">
                <div style="font-size:.68rem;color:var(--muted,#94a3b8);margin-top:5px">
                    Must be unique across schools, it's the admin's landing-page login.
                </div>
                @error('admin_email')
                    <div style="color:#f87171;font-size:.72rem;margin-top:5px">{{ $message }}</div>
                @enderror
            </div>

            <div class="modal-field" style="margin-bottom:14px">
                <label>Plan <span style="color:#f87171">*</span></label>
                <select name="plan" id="ap-plan-select" required
                    style="width:100%;padding:9px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.04);color:inherit;font-size:.82rem">
                    @foreach($plans as $p)
                        <option value="{{ $p->slug }}">{{ $p->name }} ({{ $p->price > 0 ? 'NPR '.number_format($p->price).'/'.$p->interval : 'Free' }})</option>
                    @endforeach
                </select>
                @error('plan')<div style="color:#f87171;font-size:.72rem;margin-top:5px">{{ $message }}</div>@enderror
            </div>

            <div class="modal-field" style="margin-bottom:14px">
                <label>Admin password <span style="color:#f87171">*</span></label>
                <div style="display:flex;gap:8px">
                    <input type="text" name="admin_password" id="ap-password-input" required minlength="8"
                        style="flex:1;padding:9px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.04);color:inherit;font-size:.82rem;font-family:'JetBrains Mono',monospace">
                    <button type="button" onclick="genApprovePassword()" class="modal-cancel" style="white-space:nowrap;padding:9px 14px">Generate</button>
                </div>
                <div style="font-size:.68rem;color:var(--muted,#94a3b8);margin-top:5px">
                    Emailed to the admin so they can log in. Minimum 8 characters.
                </div>
                @error('admin_password')<div style="color:#f87171;font-size:.72rem;margin-top:5px">{{ $message }}</div>@enderror
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-cancel" onclick="closeModal('approveModal')">Cancel</button>
                <button type="submit" class="modal-submit-approve">Provision School</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Reject Modal ──────────────────────────────────────────────── --}}
<div class="modal-overlay" id="rejectModal">
    <div class="modal-box">
        <div class="modal-title">Reject Registration</div>
        <div class="modal-sub">A rejection email will be sent to the applicant with your reason.</div>

        <form id="rejectForm" method="POST">
            @csrf
            <div class="modal-field" style="margin-bottom:12px">
                <label>Rejection reason <span style="color:#f87171">*</span></label>
                <textarea name="rejection_reason" rows="4"
                    placeholder="Explain why the registration is being rejected. This message will be sent to the applicant."
                    required></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="modal-cancel" onclick="closeModal('rejectModal')">Cancel</button>
                <button type="submit" class="modal-submit-reject">Reject & Notify</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openApproveModal(id, school, subdomain, email, plan, isDemo) {
    document.getElementById('ap-school').textContent    = school;
    document.getElementById('ap-subdomain').textContent = subdomain;
    document.getElementById('ap-email-input').value     = email;
    document.getElementById('ap-plan').textContent      = plan;

    // Preselect the plan: use the school's requested plan; demos default to Free.
    var sel  = document.getElementById('ap-plan-select');
    var want = isDemo ? 'free' : String(plan || '').toLowerCase();
    for (var i = 0; i < sel.options.length; i++) {
        if (sel.options[i].value === want) { sel.selectedIndex = i; break; }
    }

    document.getElementById('ap-password-input').value = '';
    document.getElementById('approveForm').action = '/superadmin/registrations/' + id + '/approve';
    document.getElementById('approveModal').classList.add('open');
}

// Generate a readable 12-char password (no ambiguous chars) for the new admin.
function genApprovePassword() {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    var pw = '';
    for (var i = 0; i < 12; i++) pw += chars.charAt(Math.floor(Math.random() * chars.length));
    document.getElementById('ap-password-input').value = pw;
}

function openRejectModal(id, school) {
    document.getElementById('rejectForm').action = '/superadmin/registrations/' + id + '/reject';
    document.getElementById('rejectModal').classList.add('open');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

// Close on overlay click
document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) overlay.classList.remove('open');
    });
});

// Re-open the approve modal (with the entered email + error) if approval
// bounced back on a duplicate / invalid admin email.
@if($errors->has('admin_email') && session('approve_reg_id'))
(function () {
    var btn = document.querySelector('[data-approve-id="{{ session('approve_reg_id') }}"]');
    if (btn) btn.click();
    var input = document.getElementById('ap-email-input');
    if (input) input.value = @json(old('admin_email'));
})();
@endif
</script>
@endpush
