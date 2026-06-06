@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-gear-wide-connected me-2 text-primary"></i>Finance Setup</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <div class="row g-4">

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.chart-of-accounts.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-journal-text fs-3 text-primary"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">Chart of Accounts</h6>
                                <small class="text-muted">Manage ledger accounts for double-entry bookkeeping</small>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.fiscal-years.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-calendar-range fs-3 text-success"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">Fiscal Years</h6>
                                <small class="text-muted">Define fiscal year boundaries (Shrawan–Ashadh)</small>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.payment-periods.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-info bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-clock-history fs-3 text-info"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">Payment Periods</h6>
                                <small class="text-muted">Monthly billing cycles & custom term installments</small>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.payment-methods.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-credit-card-2-front fs-3 text-warning"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">Payment Methods</h6>
                                <small class="text-muted">Map Cash, eSewa, Khalti, Bank to ledger accounts</small>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.bank-profiles.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-bank2 fs-3 text-danger"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">Bank Profiles</h6>
                                <small class="text-muted">School bank accounts & QR codes for invoices</small>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="{{ route('admin.finance.config.index') }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px">
                                    <i class="bi bi-toggles fs-3 text-secondary"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">System Configuration</h6>
                                <small class="text-muted">Invoice rules, auto-apply settings, document prefixes</small>
                            </div>
                        </div>
                    </a>
                </div>

            </div>
        </div>
    </div>
</main>

<style>
.hover-lift { transition: transform .15s ease, box-shadow .15s ease; }
.hover-lift:hover { transform: translateY(-4px); box-shadow: 0 .5rem 1.5rem rgba(0,0,0,.08) !important; }
</style>
@endsection
