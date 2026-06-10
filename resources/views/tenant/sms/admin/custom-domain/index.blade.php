@extends('tenant.sms.layouts.app')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-globe2 text-primary fs-4"></i>
    <div>
        <h4 class="mb-0 fw-bold">Custom Domain</h4>
        <div class="text-muted small">Use your school's own domain for your public website</div>
    </div>
</div>

<x-alert />

<div class="row g-4">
    <div class="col-lg-7">
        @if($request)
            @php $badge = $request->statusBadge(); @endphp
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between" style="border-left:4px solid {{ $badge['color'] }};">
                    <span class="fw-semibold"><i class="bi bi-hdd-network me-1"></i>Your Domain</span>
                    <span class="badge" style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }};">
                        {{ ucfirst($request->status) }}@if($request->isVerified()) · Verified @endif
                    </span>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="fs-5 fw-bold font-monospace">{{ $request->custom_domain }}</span>
                        @if($request->status === 'approved')
                            <a href="https://{{ $request->custom_domain }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                        @endif
                    </div>

                    @if($request->status === 'approved')
                        <div class="alert alert-success small mb-3"><i class="bi bi-check-circle-fill me-1"></i>Your website is live on this domain. If it doesn't load yet, confirm the DNS &amp; SSL steps below are complete.</div>
                    @elseif($request->status === 'rejected')
                        <div class="alert alert-danger small mb-3"><i class="bi bi-x-circle-fill me-1"></i>This request was rejected. Remove it below and submit again, or contact support.</div>
                    @else
                        <div class="alert alert-warning small mb-3"><i class="bi bi-clock-history me-1"></i>Pending review. Add the two DNS records below so we can verify and go live.</div>
                    @endif

                    {{-- DNS setup --}}
                    <div class="fw-semibold small text-uppercase text-muted mb-2">DNS Records To Add</div>

                    <div class="border rounded-3 p-3 mb-2">
                        <div class="small fw-semibold mb-1"><span class="badge bg-secondary me-1">1</span>Verify ownership — TXT record</div>
                        <div class="small"><span class="text-muted">Type:</span> <code>TXT</code></div>
                        <div class="small d-flex align-items-center gap-2"><span class="text-muted">Host:</span> <code class="flex-grow-1">{{ $request->verificationHost() }}</code><button class="btn btn-sm btn-light border copy-btn" data-copy="{{ $request->verificationHost() }}" type="button"><i class="bi bi-clipboard"></i></button></div>
                        <div class="small d-flex align-items-center gap-2"><span class="text-muted">Value:</span> <code class="flex-grow-1">{{ $request->verificationValue() }}</code><button class="btn btn-sm btn-light border copy-btn" data-copy="{{ $request->verificationValue() }}" type="button"><i class="bi bi-clipboard"></i></button></div>
                    </div>

                    <div class="border rounded-3 p-3 mb-2">
                        <div class="small fw-semibold mb-1"><span class="badge bg-secondary me-1">2</span>Point traffic — CNAME record</div>
                        <div class="small"><span class="text-muted">Type:</span> <code>CNAME</code></div>
                        <div class="small"><span class="text-muted">Host:</span> <code>{{ $request->custom_domain }}</code></div>
                        <div class="small d-flex align-items-center gap-2"><span class="text-muted">Target:</span> <code class="flex-grow-1">{{ $request->cnameTarget() ?: '—' }}</code><button class="btn btn-sm btn-light border copy-btn" data-copy="{{ $request->cnameTarget() }}" type="button"><i class="bi bi-clipboard"></i></button></div>
                    </div>

                    <div class="text-muted small mb-3"><i class="bi bi-shield-lock me-1"></i>SSL (https) is issued automatically once the domain is verified — no action needed from you.</div>

                    @if($request->status !== 'approved')
                        <form method="POST" action="{{ route('admin.custom-domain.destroy', $request->id) }}"
                              onsubmit="return confirm('Remove this domain request?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash3 me-1"></i>Remove &amp; start over</button>
                        </form>
                    @endif
                </div>
            </div>
        @else
            {{-- Request form --}}
            <div class="card">
                <div class="card-header" style="border-left:4px solid #3b82f6;">
                    <span class="fw-semibold"><i class="bi bi-plus-circle me-1"></i>Request a Custom Domain</span>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Enter a domain you already own. After submitting, you'll get two DNS records to add at your domain registrar. We verify them and take your site live.</p>
                    <form method="POST" action="{{ route('admin.custom-domain.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Domain <span class="text-danger">*</span></label>
                            <input type="text" name="custom_domain"
                                   class="form-control @error('custom_domain') is-invalid @enderror"
                                   placeholder="www.yourschool.edu.np" value="{{ old('custom_domain') }}" required>
                            @error('custom_domain')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">No <code>http://</code> and no path — just the domain.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="domain_type" class="form-select">
                                <option value="domain" {{ old('domain_type') === 'domain' ? 'selected' : '' }}>Full domain (e.g. yourschool.com)</option>
                                <option value="subdomain" {{ old('domain_type') === 'subdomain' ? 'selected' : '' }}>Subdomain (e.g. portal.yourschool.com)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-send me-1"></i>Submit Request</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header" style="border-left:4px solid #f59e0b;"><span class="fw-semibold"><i class="bi bi-info-circle me-1"></i>How It Works</span></div>
            <div class="card-body small text-muted">
                <ol class="ps-3 mb-0" style="line-height:1.9;">
                    <li>Enter a domain you own and submit.</li>
                    <li>Add the <strong>TXT</strong> record at your registrar to prove ownership.</li>
                    <li>Add the <strong>CNAME</strong> record to point the domain at us.</li>
                    <li>We verify and approve — your website goes live on your domain with automatic SSL.</li>
                </ol>
                <div class="mt-3"><i class="bi bi-lightbulb me-1 text-warning"></i>DNS changes can take a few minutes to a few hours to take effect.</div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('click', (e) => {
    const btn = e.target.closest('.copy-btn');
    if (!btn) return;
    const val = btn.dataset.copy || '';
    if (navigator.clipboard) navigator.clipboard.writeText(val);
    const i = btn.querySelector('i');
    const prev = i.className;
    i.className = 'bi bi-check2';
    setTimeout(() => { i.className = prev; }, 1200);
});
</script>
@endpush
@endsection
