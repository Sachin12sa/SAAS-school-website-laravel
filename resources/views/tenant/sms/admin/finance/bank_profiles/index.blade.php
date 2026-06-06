@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-bank2 me-2 text-danger"></i>Bank Profiles</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBankModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Bank Profile
                    </button>
                    <a href="{{ route('admin.finance.setup.index') }}" class="btn btn-outline-secondary btn-sm ms-1">
                        <i class="bi bi-arrow-left me-1"></i> Setup
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <div class="row g-3">
                @forelse($banks as $bank)
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-3 h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="fw-semibold mb-0">{{ $bank->bank_name }}</h6>
                                    <small class="text-muted">{{ $bank->branch }}</small>
                                </div>
                                <div>
                                    @if($bank->is_primary)
                                        <span class="badge bg-success">Primary</span>
                                    @endif
                                    @if(!$bank->is_active)
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Account Name</small>
                                <span>{{ $bank->account_name }}</span>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Account Number</small>
                                <code>{{ $bank->account_number }}</code>
                            </div>
                            @if($bank->swift_code)
                            <div class="mb-2">
                                <small class="text-muted d-block">SWIFT Code</small>
                                <code>{{ $bank->swift_code }}</code>
                            </div>
                            @endif
                            @if($bank->qr_code_url)
                            <div class="mb-2">
                                <small class="text-muted d-block">QR Code ({{ ucfirst($bank->qr_type) }})</small>
                                <img src="{{ $bank->qr_code_url }}" alt="QR Code" class="img-thumbnail mt-1" style="max-width:120px">
                            </div>
                            @endif
                            <div class="mt-3 text-end">
                                <form action="{{ route('admin.finance.bank-profiles.destroy', $bank) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this bank profile?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center text-muted py-5">
                            <i class="bi bi-bank fs-1 d-block mb-2"></i>
                            No bank profiles configured. Add your school's bank account details for invoice printing and QR-based payments.
                        </div>
                    </div>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</main>

{{-- Add Bank Modal --}}
<div class="modal fade" id="addBankModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.finance.bank-profiles.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Bank Profile</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Branch</label>
                            <input type="text" name="branch" class="form-control">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Account Name <span class="text-danger">*</span></label>
                            <input type="text" name="account_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Account Number <span class="text-danger">*</span></label>
                            <input type="text" name="account_number" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">SWIFT Code</label>
                            <input type="text" name="swift_code" class="form-control" maxlength="20">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ledger Account</label>
                            <select name="chart_account_id" class="form-select">
                                <option value="">— None —</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">QR Type</label>
                            <select name="qr_type" class="form-select">
                                <option value="static">Static (Image Upload)</option>
                                <option value="dynamic">Dynamic (API)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">QR Code Image</label>
                            <input type="file" name="qr_code" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input type="checkbox" name="is_primary" value="1" class="form-check-input" id="isPrimary">
                                <label class="form-check-label" for="isPrimary">Set as primary bank account</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Bank Profile</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
