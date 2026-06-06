@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Financial Reports</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <div class="row g-3">
                @php
                $reports = [
                    ['route' => 'admin.finance.reports.revenue-by-class',       'icon' => 'bi-building', 'color' => 'primary',  'title' => 'Revenue by Class',       'desc' => 'Billed, collected, discount & outstanding broken down by class'],
                    ['route' => 'admin.finance.reports.revenue-by-category',    'icon' => 'bi-tags-fill','color' => 'info',     'title' => 'Revenue by Category',    'desc' => 'Fee revenue by category: academic, transport, hostel, etc.'],
                    ['route' => 'admin.finance.reports.receipt-ledger',         'icon' => 'bi-receipt',  'color' => 'success',  'title' => 'Receipt Ledger',         'desc' => 'Chronological list of all payment receipts in a date range'],
                    ['route' => 'admin.finance.reports.student-statement',      'icon' => 'bi-person-lines-fill','color' => 'warning','title' => 'Student Statement','desc' => 'Complete fee history, payments, and balance for one student'],
                    ['route' => 'admin.finance.reports.trial-balance',          'icon' => 'bi-journal-text','color' => 'dark',   'title' => 'Trial Balance',         'desc' => 'Debit/credit totals per account from the Chart of Accounts'],
                    ['route' => 'admin.finance.reports.day-book',               'icon' => 'bi-calendar-day','color' => 'secondary','title' => 'Day Book',             'desc' => 'All transactions for a specific date with BS/AD dual display'],
                    ['route' => 'admin.finance.reports.outstanding',            'icon' => 'bi-hourglass-split','color' => 'danger','title' => 'Outstanding Summary', 'desc' => 'Unpaid invoice balances grouped by class, with overdue breakdown'],
                    ['route' => 'admin.finance.reports.collection-efficiency',  'icon' => 'bi-graph-up-arrow','color' => 'primary','title' => 'Collection Efficiency','desc' => 'Month-by-month collection rate vs billed — track performance'],
                ];
                @endphp

                @foreach($reports as $r)
                <div class="col-md-3 col-sm-6">
                    <a href="{{ route($r['route']) }}" class="text-decoration-none">
                        <div class="card border-0 shadow-sm rounded-3 h-100 hover-lift">
                            <div class="card-body text-center py-4">
                                <div class="rounded-circle bg-{{ $r['color'] }} bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:56px;height:56px">
                                    <i class="bi {{ $r['icon'] }} fs-4 text-{{ $r['color'] }}"></i>
                                </div>
                                <h6 class="fw-semibold mb-1">{{ $r['title'] }}</h6>
                                <small class="text-muted">{{ $r['desc'] }}</small>
                            </div>
                        </div>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</main>
<style>.hover-lift{transition:transform .15s ease,box-shadow .15s ease}.hover-lift:hover{transform:translateY(-4px);box-shadow:0 .5rem 1.5rem rgba(0,0,0,.08)!important}</style>
@endsection
