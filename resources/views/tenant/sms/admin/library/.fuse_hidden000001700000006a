@extends('tenant.sms.layouts.app')
@section('content')

<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Library Return Policy"
            :breadcrumbs="[['label'=>'Library','url'=>url('admin/library/book/list')],['label'=>'Return Policy','url'=>'#']]"/>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header py-3 border-bottom">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-file-text me-2 text-primary"></i>Return Policy</h6>
                    </div>
                    <div class="card-body">
                        <h6 class="fw-bold">1. Loan Period</h6>
                        <p class="text-muted small">Standard loan period is 14 days from the issue date.</p>

                        <h6 class="fw-bold">2. Late Returns</h6>
                        <p class="text-muted small">A fine is charged per day after the due date. The rate is set per book and shown at issue time.</p>

                        <h6 class="fw-bold">3. Book Condition on Return</h6>
                        <ul class="text-muted small">
                            <li><strong>Good</strong> — Book returned to available stock. No damage charge.</li>
                            <li><strong>Damaged</strong> — Book returned to stock. A damage charge is applied on top of any late fine.</li>
                            <li><strong>Torn / Lost</strong> — Book is removed permanently from stock. Full replacement cost is charged.</li>
                        </ul>

                        <h6 class="fw-bold">4. Fine Payment</h6>
                        <p class="text-muted small">Fines must be paid to the librarian or accountant. Payment can be made by cash, bank transfer, or online/QR. A receipt is generated on payment.</p>

                        <h6 class="fw-bold">5. Fine Waiver</h6>
                        <p class="text-muted small">The school admin or librarian may waive a fine at their discretion. Waived fines are logged with a reason.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
