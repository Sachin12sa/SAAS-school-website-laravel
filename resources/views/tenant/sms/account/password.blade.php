@extends('tenant.sms.layouts.app')

@section('content')
    <x-account.shell title="Change Password" :subtitle="'Keep your account secure with a strong password.'"
        icon="bi-shield-lock-fill" :accent="$portal['accent']" :back-url="$portal['account']" back-label="My Account">

        <div class="row justify-content-center">
            <div class="col-lg-7">
                <x-account.panel as="form" method="POST" action="{{ $portal['password'] }}" autocomplete="off"
                    title="Security" icon="bi-key-fill" :accent="$portal['accent']">
                    @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Current Password <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="current_password" id="currentPassword"
                                    class="form-control @error('current_password') is-invalid @enderror" required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('currentPassword', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @error('current_password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="account-section-grid">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">New Password <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="password" id="newPassword"
                                        class="form-control @error('password') is-invalid @enderror" required minlength="8">
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="togglePassword('newPassword', this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-secondary">Confirm Password <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="password_confirmation" id="confirmPassword"
                                        class="form-control" required minlength="8">
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="togglePassword('confirmPassword', this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info mb-0">
                            Use at least 8 characters. A mix of letters, numbers, and symbols is recommended.
                        </div>

                    <div class="p-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ $portal['account'] }}" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-success px-5 fw-bold">
                            <i class="bi bi-check2-circle me-1"></i>Update Password
                        </button>
                    </div>
                </x-account.panel>
            </div>
        </div>
    </x-account.shell>
@endsection

@section('script')
    <script>
        function togglePassword(id, btn) {
            const input = document.getElementById(id);
            const icon = btn.querySelector('i');
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }
    </script>
@endsection
