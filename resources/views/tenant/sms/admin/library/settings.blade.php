@extends('tenant.sms.layouts.app')
@php $header_title = 'Library Settings'; @endphp

@section('content')
<div class="container-fluid py-3" style="max-width:760px">

    <div class="d-flex align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="bi bi-gear-fill text-primary me-2"></i>Library Settings</h4>
            <p class="text-muted small mb-0">Configure loan policies, fine rates, and borrowing limits for your school library.</p>
        </div>
    </div>

    <x-alert />

    <form method="POST" action="{{ route('admin.library.settings.save') }}">
        @csrf

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 fw-semibold">
                <i class="bi bi-clock-history me-2 text-primary"></i>Loan Policy
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Default Loan Period (days)</label>
                        <input type="number" name="library_default_loan_days" class="form-control"
                            value="{{ old('library_default_loan_days', $settings['library_default_loan_days']) }}"
                            min="1" max="365" required>
                        <div class="form-text">How many days a book can be borrowed. Used to auto-fill the due date.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Max Books Per Member (0 = unlimited)</label>
                        <input type="number" name="library_max_books_per_member" class="form-control"
                            value="{{ old('library_max_books_per_member', $settings['library_max_books_per_member']) }}"
                            min="0" max="50" required>
                        <div class="form-text">Maximum books a member can have on loan simultaneously.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Max Renewals Per Issue (0 = unlimited)</label>
                        <input type="number" name="library_max_renewals" class="form-control"
                            value="{{ old('library_max_renewals', $settings['library_max_renewals']) }}"
                            min="0" max="10" required>
                        <div class="form-text">How many times a member can renew (extend) a book loan.</div>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch"
                                name="library_block_on_unpaid_fine" value="1" id="blockFineSwitch"
                                {{ ($settings['library_block_on_unpaid_fine'] ?? '1') ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small" for="blockFineSwitch">
                                Block new loans when member has unpaid fines
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 fw-semibold">
                <i class="bi bi-cash-coin me-2 text-warning"></i>Fine Policy
            </div>
            <div class="card-body">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Default Fine Per Day (Rs.)</label>
                    <input type="number" name="library_default_fine_per_day" class="form-control"
                        value="{{ old('library_default_fine_per_day', $settings['library_default_fine_per_day']) }}"
                        min="0" step="0.5" required>
                    <div class="form-text">Used when issuing a book that has no per-book fine rate set.</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                <i class="bi bi-floppy-fill me-2"></i>Save Settings
            </button>
        </div>
    </form>
</div>
@endsection
