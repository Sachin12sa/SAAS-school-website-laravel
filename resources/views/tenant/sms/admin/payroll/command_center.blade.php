@extends('tenant.sms.layouts.app')

@section('style')
<style>
.pc-hero { background:linear-gradient(135deg,#7c2d12,#9a3412); border-radius:16px; padding:1.4rem 1.6rem; margin-bottom:1.2rem; color:#fff; }
.pc-hero h5 { color:#fff; font-weight:800; margin:0 0 .2rem; }
.pc-hero p { color:rgba(255,255,255,.65); font-size:.83rem; margin:0; }
.kpi { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1rem 1.1rem; height:100%; }
.kpi-label { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700; }
.kpi-val { font-size:1.4rem; font-weight:800; line-height:1.15; margin-top:.2rem; }
.kpi-sub { font-size:.72rem; color:#94a3b8; }
.mod-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.85rem 1rem; display:flex; align-items:center; gap:.8rem; text-decoration:none; transition:.12s; height:100%; }
.mod-card:hover { border-color:#9a3412; transform:translateY(-1px); }
.mod-ic { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content"><div class="container-fluid" style="padding-top:.5rem">

        <div class="pc-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5><i class="bi bi-people-fill me-2"></i>Payroll &amp; HR Command Center</h5>
                <p>Headcount, payroll, advances, loans &amp; leave — every salary expense posts to the General Ledger.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.payroll.runs.index') }}" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-play-circle me-1"></i>Run Payroll</a>
                <a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-light btn-sm"><i class="bi bi-bank2 me-1"></i>Finance</a>
            </div>
        </div>

        {{-- KPI ROW --}}
        <div class="row g-2 mb-3">
            <div class="col-md-3 col-6"><div class="kpi">
                <div class="kpi-label">Total Staff</div>
                <div class="kpi-val text-dark">{{ $headcount }}</div>
                <div class="kpi-sub">{{ $assigned }} with salary assigned</div>
            </div></div>
            <div class="col-md-3 col-6"><div class="kpi">
                <div class="kpi-label">Paid This Month</div>
                <div class="kpi-val text-success">Rs. {{ number_format($paidThisMonth,0) }}</div>
                <div class="kpi-sub">{{ bs_date(now(), 'F Y') }}</div>
            </div></div>
            <div class="col-md-3 col-6"><div class="kpi">
                <div class="kpi-label">Pending Payslips</div>
                <div class="kpi-val text-warning">{{ $pendingPayslips }}</div>
                <div class="kpi-sub">Rs. {{ number_format($pendingAmount,0) }} to pay</div>
            </div></div>
            <div class="col-md-3 col-6"><div class="kpi">
                <div class="kpi-label">Leaves Pending</div>
                <div class="kpi-val text-primary">{{ $leavesPending }}</div>
                <div class="kpi-sub">awaiting approval</div>
            </div></div>
        </div>

        {{-- CONTRACT EXPIRY ALERT — only when something needs attention --}}
        @if($contractsExpired > 0 || $contractsExpiringSoon > 0)
        <div class="alert {{ $contractsExpired > 0 ? 'alert-danger' : 'alert-warning' }} d-flex align-items-start gap-3 mb-3">
            <i class="bi bi-file-earmark-medical-fill fs-4 flex-shrink-0"></i>
            <div class="flex-grow-1">
                <strong>
                    @if($contractsExpired > 0){{ $contractsExpired }} contract(s) expired &amp; still active.@endif
                    @if($contractsExpiringSoon > 0){{ $contractsExpiringSoon }} expiring within 30 days.@endif
                </strong>
                <div class="mt-1 d-flex flex-wrap gap-2">
                    @foreach($expiringList as $ct)
                        @php $end = \Carbon\Carbon::parse($ct->contract_end_date); $past = $end->isPast(); @endphp
                        <span class="badge bg-{{ $past ? 'danger' : 'warning' }} {{ $past ? 'text-white' : 'text-dark' }}">
                            {{ $ct->staff?->name ?? 'Staff' }} — {{ $past ? 'expired' : 'ends' }} {{ bs_date($end, 'd M Y') }}
                        </span>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('admin.staff.contracts.index') }}" class="btn btn-sm {{ $contractsExpired > 0 ? 'btn-danger' : 'btn-warning' }} flex-shrink-0">Review</a>
        </div>
        @endif

        {{-- MODULE CARDS --}}
        <h6 class="fw-bold text-muted mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.05em">Modules</h6>
        <div class="row g-2 mb-4">
            <div class="col-md-3 col-6"><a href="{{ route('admin.staff-payslips.index') }}" class="mod-card">
                <div class="mod-ic" style="background:#dcfce7;color:#16a34a"><i class="bi bi-receipt"></i></div>
                <div><div class="kpi-label">Payslips</div><div class="fw-bold">{{ $pendingPayslips }} pending</div></div>
            </a></div>
            <div class="col-md-3 col-6"><a href="{{ route('admin.payroll.advances') }}" class="mod-card">
                <div class="mod-ic" style="background:#fef9c3;color:#ca8a04"><i class="bi bi-cash-stack"></i></div>
                <div><div class="kpi-label">Advances</div><div class="fw-bold" style="color:#ca8a04">Rs. {{ number_format($advancesOutstanding,0) }}</div><div class="kpi-sub">{{ $advancesCount }} active</div></div>
            </a></div>
            <div class="col-md-3 col-6"><a href="{{ route('admin.staff.loans.index') }}" class="mod-card">
                <div class="mod-ic" style="background:#fee2e2;color:#dc2626"><i class="bi bi-bank"></i></div>
                <div><div class="kpi-label">Loans Outstanding</div><div class="fw-bold text-danger">Rs. {{ number_format($loansOutstanding,0) }}</div></div>
            </a></div>
            <div class="col-md-3 col-6"><a href="{{ route('admin.payroll.leaves') }}" class="mod-card">
                <div class="mod-ic" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-calendar-check"></i></div>
                <div><div class="kpi-label">Leave Applications</div><div class="fw-bold text-primary">{{ $leavesPending }} pending</div></div>
            </a></div>
        </div>

        <div class="row g-3">
            {{-- Payroll trend --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white border-0 py-2 px-3" style="border-bottom:1px solid #f1f5f9!important"><h6 class="mb-0 fw-bold">Payroll Trend (6 months)</h6></div>
                    <div class="card-body"><canvas id="pcTrend" height="170"></canvas></div>
                </div>
            </div>
            {{-- Recent payslips --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="border-bottom:1px solid #f1f5f9!important">
                        <h6 class="mb-0 fw-bold">Recent Payslips</h6>
                        <a href="{{ route('admin.staff-payslips.index') }}" class="btn btn-sm btn-outline-secondary">All</a>
                    </div>
                    <div class="table-responsive"><table class="table table-sm table-hover mb-0" style="font-size:.84rem">
                        <tbody>
                            @forelse($recent as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p->employee?->name ?? '—' }}<small class="text-muted d-block">{{ $p->payroll_period }}</small></td>
                                <td class="text-end">Rs. {{ number_format($p->net_salary,0) }}</td>
                                <td><span class="badge bg-{{ $p->status==='paid'?'success':'warning' }}">{{ ucfirst($p->status) }}</span></td>
                            </tr>
                            @empty<tr><td colspan="3" class="text-center text-muted py-3">No payslips yet.</td></tr>@endforelse
                        </tbody>
                    </table></div>
                </div>
            </div>
        </div>

        {{-- Quick links --}}
        <div class="d-flex gap-2 mt-3 flex-wrap">
            <a href="{{ route('admin.payroll.templates') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-ruled me-1"></i>Salary Templates</a>
            <a href="{{ route('admin.payroll.assignments') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-check me-1"></i>Assignments</a>
            <a href="{{ route('admin.payroll.tax-config.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-percent me-1"></i>Tax Config</a>
            <a href="{{ route('admin.payroll.adjustments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-sliders me-1"></i>Adjustments</a>
            <a href="{{ route('admin.payroll.awards') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-trophy me-1"></i>Awards</a>
        </div>

    </div></div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('pcTrend'),{type:'bar',data:{labels:@json($trend['labels']),datasets:[{label:'Net Salary Paid',data:@json($trend['data']),backgroundColor:'#9a3412',borderRadius:4}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
</script>
@endsection
