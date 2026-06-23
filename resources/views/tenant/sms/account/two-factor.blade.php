@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width: 840px;">

    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <h4 class="mb-0 fw-bold"><i class="bi bi-shield-lock-fill text-success me-2"></i>Two-Factor Authentication</h4>
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
    @endif

    @if ($enabled)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="badge bg-success-subtle text-success px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i>Enabled</span>
                <div class="text-muted small">Your account asks for an authenticator code each time you sign in.</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3"><h6 class="mb-0 fw-semibold text-danger">Disable two-factor</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('security.two-factor.disable') }}" class="row g-2 align-items-start">
                    @csrf
                    <div class="col-12"><p class="small text-muted mb-1">Enter your password to turn off two-factor authentication.</p></div>
                    <div class="col-sm-7">
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Current password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-5">
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-shield-slash me-1"></i>Disable 2FA</button>
                    </div>
                </form>
            </div>
        </div>

    @elseif ($setupSecret)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3"><h6 class="mb-0 fw-semibold">Step 1 — Scan or enter the key</h6></div>
            <div class="card-body">
                <div class="row g-4 align-items-center">
                    <div class="col-md-auto text-center">
                        <canvas id="totp-qr" width="180" height="180" class="border rounded p-2 bg-white"></canvas>
                    </div>
                    <div class="col">
                        <p class="small text-muted mb-2">Scan the QR with Google Authenticator, Authy or Microsoft Authenticator — or enter this key manually:</p>
                        <input type="text" class="form-control font-monospace mb-2" value="{{ $setupKey }}" readonly onclick="this.select()">
                        <div class="small text-muted">Issuer: <strong>{{ tenant('name') ?: 'Shikshara' }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3"><h6 class="mb-0 fw-semibold">Step 2 — Save your recovery codes</h6></div>
            <div class="card-body">
                <p class="small text-muted">Keep these somewhere safe. Each code lets you sign in once if you lose your authenticator.</p>
                <div class="row row-cols-2 row-cols-sm-4 g-2">
                    @foreach ($recoveryCodes as $rc)
                        <div class="col"><code class="d-block bg-light border rounded text-center py-2">{{ $rc }}</code></div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3"><h6 class="mb-0 fw-semibold">Step 3 — Confirm a code to finish</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('security.two-factor.confirm') }}" class="row g-2 align-items-start">
                    @csrf
                    <div class="col-sm-6">
                        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                            class="form-control @error('code') is-invalid @enderror" placeholder="6-digit code" required autofocus>
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 d-flex gap-2">
                        <button class="btn btn-success flex-grow-1"><i class="bi bi-check2-circle me-1"></i>Enable 2FA</button>
                        <button type="submit" form="cancel-2fa" class="btn btn-outline-secondary">Cancel</button>
                    </div>
                </form>
                <form id="cancel-2fa" method="POST" action="{{ route('security.two-factor.cancel') }}" class="d-none">@csrf</form>
            </div>
        </div>

    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-shield-lock display-5 text-muted"></i>
                <h5 class="mt-3 fw-semibold">Add an extra layer of security</h5>
                <p class="text-muted small mb-4">Require a one-time code from your phone's authenticator app every time you sign in.</p>
                <form method="POST" action="{{ route('security.two-factor.enable') }}">
                    @csrf
                    <button class="btn btn-success px-4"><i class="bi bi-shield-plus me-1"></i>Enable Two-Factor</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@section('script')
@if ($setupSecret ?? false)
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <script>
        (function () {
            var uri = @json($otpauthUri);
            var canvas = document.getElementById('totp-qr');
            if (uri && canvas && window.QRCode) {
                window.QRCode.toCanvas(canvas, uri, { width: 180, margin: 1 }, function (err) {
                    if (err) { console.error(err); }
                });
            }
        })();
    </script>
@endif
@endsection
