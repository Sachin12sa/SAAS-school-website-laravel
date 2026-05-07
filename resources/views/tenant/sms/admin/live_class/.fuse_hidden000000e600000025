@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $zoomCredentials = $zoom?->credentials ?? [];
        $googleCredentials = $googleMeet?->credentials ?? [];
    @endphp

    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="mb-1 fw-bold text-dark">Live Class Provider Settings</h4>
                <div class="text-muted small">Credentials are encrypted per tenant and never shown after saving.</div>
            </div>
            <a href="{{ route('admin.live-classes.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <form method="POST" action="{{ route('admin.live-classes.settings.update') }}" class="card border-0 shadow-sm h-100">
                    @csrf
                    <input type="hidden" name="provider" value="zoom">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-camera-video-fill text-primary"></i>
                            <h6 class="mb-0 fw-semibold">Zoom S2S OAuth</h6>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_enabled" value="1" @checked($zoom?->is_enabled)>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Account ID</label>
                                <input type="text" name="zoom[account_id]" value="{{ old('zoom.account_id', $zoomCredentials['account_id'] ?? '') }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Client ID</label>
                                <input type="text" name="zoom[client_id]" value="{{ old('zoom.client_id', $zoomCredentials['client_id'] ?? '') }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Client Secret</label>
                                <input type="password" name="zoom[client_secret]" class="form-control" placeholder="{{ isset($zoomCredentials['client_secret']) ? 'Saved. Leave blank to keep.' : '' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Webhook Secret Token</label>
                                <input type="password" name="zoom[webhook_secret]" class="form-control" placeholder="{{ isset($zoomCredentials['webhook_secret']) ? 'Saved. Leave blank to keep.' : '' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Host User</label>
                                <input type="text" name="zoom[host_user]" value="{{ old('zoom.host_user', $zoomCredentials['host_user'] ?? 'me') }}" class="form-control">
                            </div>
                            <div class="col-12 small text-muted">
                                Webhook URL: <code>{{ route('admin.live-classes.zoom.webhook') }}</code>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-end">
                        <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Save Zoom</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-6">
                <form method="POST" action="{{ route('admin.live-classes.settings.update') }}" class="card border-0 shadow-sm h-100">
                    @csrf
                    <input type="hidden" name="provider" value="google_meet">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-google text-success"></i>
                            <h6 class="mb-0 fw-semibold">Google Meet</h6>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_enabled" value="1" @checked($googleMeet?->is_enabled)>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Service Account Email</label>
                                <input type="email" name="google_meet[client_email]" value="{{ old('google_meet.client_email', $googleCredentials['client_email'] ?? '') }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Private Key</label>
                                <textarea name="google_meet[private_key]" rows="4" class="form-control" placeholder="{{ isset($googleCredentials['private_key']) ? 'Saved. Leave blank to keep.' : '-----BEGIN PRIVATE KEY-----' }}"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Delegate User Email</label>
                                <input type="email" name="google_meet[subject]" value="{{ old('google_meet.subject', $googleCredentials['subject'] ?? '') }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Calendar ID</label>
                                <input type="text" name="google_meet[calendar_id]" value="{{ old('google_meet.calendar_id', $googleCredentials['calendar_id'] ?? 'primary') }}" class="form-control">
                            </div>
                            <div class="col-12 small text-muted">
                                Google Meet links are created through Calendar events using a unique conference request.
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-end">
                        <button class="btn btn-success"><i class="bi bi-shield-check me-1"></i>Save Google Meet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
