@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-collection-fill me-2 text-primary"></i>Other Collections</h4><small class="text-muted">Hostel, Transport, Coaching &amp; Canteen fees</small></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="row g-3">
            <div class="col-md-3"><a href="{{ route('admin.fee.other.hostel') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-3 h-100 text-center py-4"><div class="card-body"><i class="bi bi-building-fill fs-2 text-info d-block mb-2"></i><h6 class="fw-semibold">Hostel Finance</h6><small class="text-muted">Manage hostel fee collections</small></div></div></a></div>
            <div class="col-md-3"><a href="{{ route('admin.fee.other.transport') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-3 h-100 text-center py-4"><div class="card-body"><i class="bi bi-bus-front-fill fs-2 text-warning d-block mb-2"></i><h6 class="fw-semibold">Transport Finance</h6><small class="text-muted">Manage bus fee collections</small></div></div></a></div>
            <div class="col-md-3"><a href="{{ route('admin.fee.other.coaching') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-3 h-100 text-center py-4"><div class="card-body"><i class="bi bi-mortarboard-fill fs-2 text-success d-block mb-2"></i><h6 class="fw-semibold">Coaching Finance</h6><small class="text-muted">Assign &amp; collect coaching fees</small></div></div></a></div>
            <div class="col-md-3"><a href="{{ route('admin.fee.other.canteen') }}" class="text-decoration-none"><div class="card border-0 shadow-sm rounded-3 h-100 text-center py-4"><div class="card-body"><i class="bi bi-cup-hot-fill fs-2 text-danger d-block mb-2"></i><h6 class="fw-semibold">Canteen Wallet</h6><small class="text-muted">Load &amp; manage canteen wallets</small></div></div></a></div>
        </div>
        @if(isset($hostelSummary) || isset($transportSummary))
        <div class="row g-3 mt-1">
            <div class="col-md-6"><div class="card border-0 shadow-sm rounded-3"><div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Hostel Outstanding</h6></div><div class="card-body py-2"><span class="text-danger fw-bold">Rs. {{ number_format($hostelSummary['pending'] ?? 0, 2) }}</span> pending · <span class="text-success">Rs. {{ number_format($hostelSummary['paid'] ?? 0, 2) }}</span> collected</div></div></div>
            <div class="col-md-6"><div class="card border-0 shadow-sm rounded-3"><div class="card-header bg-warning bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-warning">Transport Outstanding</h6></div><div class="card-body py-2"><span class="text-danger fw-bold">Rs. {{ number_format($transportSummary['pending'] ?? 0, 2) }}</span> pending · <span class="text-success">Rs. {{ number_format($transportSummary['paid'] ?? 0, 2) }}</span> collected</div></div></div>
        </div>
        @endif
    </div></div>
</main>
@endsection
