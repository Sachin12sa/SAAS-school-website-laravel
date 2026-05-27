@extends('tenant.sms.layouts.app')

@section('style')
    <style>
        /* ── Summary stats ────────────────────────────────────────── */
        .fee-stat {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: transform .15s, box-shadow .15s;
        }

        .fee-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
        }

        .fs-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .fs-label {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #6b7280;
            font-weight: 600;
        }

        .fs-value {
            font-size: 1.2rem;
            font-weight: 700;
            margin-top: 2px;
        }

        /* ── Filter card ──────────────────────────────────────────── */
        .filter-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 16px;
        }

        /* ── Table ────────────────────────────────────────────────── */
        .fee-table-wrap {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
        }

        .fee-table-wrap table {
            margin-bottom: 0;
        }

        .fee-table-wrap thead th {
            background: #f8faff;
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 14px;
            white-space: nowrap;
        }

        .fee-table-wrap tbody td {
            padding: 12px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }

        .fee-table-wrap tbody tr:last-child td {
            border-bottom: none;
        }

        .fee-table-wrap tbody tr:hover {
            background: #fafbff;
        }

        /* Row status highlights */
        .fee-table-wrap tbody tr.row-overdue {
            border-left: 3px solid #dc2626;
        }

        .fee-table-wrap tbody tr.row-paid {
            opacity: .75;
        }

        /* Student cell */
        .stu-name {
            font-size: .85rem;
            font-weight: 600;
            color: #111827;
            text-decoration: none;
        }

        .stu-name:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        .stu-adm {
            font-size: .68rem;
            color: #9ca3af;
            margin-top: 1px;
        }

        /* Amount display */
        .amt-cell {
            font-variant-numeric: tabular-nums;
        }

        /* Progress bar for payment */
        .pay-progress {
            height: 5px;
            border-radius: 3px;
            background: #e5e7eb;
            margin-top: 4px;
            overflow: hidden;
        }

        .pay-progress-fill {
            height: 100%;
            border-radius: 3px;
            background: #16a34a;
            transition: width .3s;
        }

        /* Status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .03em;
            white-space: nowrap;
        }

        .sb-paid {
            background: #dcfce7;
            color: #15803d;
        }

        .sb-partial {
            background: #fef9c3;
            color: #92400e;
        }

        .sb-pending {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Action buttons */
        .act-btn {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .8rem;
            cursor: pointer;
            transition: all .12s;
            text-decoration: none;
        }

        .act-ledger {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
        }

        .act-ledger:hover {
            background: #dbeafe;
            color: #1e40af;
        }

        .act-collect {
            background: #dcfce7;
            border-color: #86efac;
            color: #15803d;
        }

        .act-collect:hover {
            background: #bbf7d0;
            color: #14532d;
        }

        .act-edit {
            background: #f3f4f6;
            border-color: #d1d5db;
            color: #374151;
        }

        .act-edit:hover {
            background: #e5e7eb;
            color: #111827;
        }

        .act-delete {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #be123c;
        }

        .act-delete:hover {
            background: #ffe4e6;
            color: #9f1239;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }

        .empty-state .es-icon {
            font-size: 3rem;
            opacity: .3;
            margin-bottom: 12px;
        }

        .empty-state .es-title {
            font-weight: 600;
            color: #6b7280;
            font-size: .95rem;
        }

        /* ── Grouped student row ──────────────────────────────────── */
        .student-summary-row:hover {
            background: #f0f7ff !important;
        }

        .student-summary-row.row-overdue {
            border-left: 3px solid #dc2626;
        }

        .student-summary-row.row-paid {
            opacity: .8;
        }

        .expand-icon {
            transition: transform .2s ease;
        }
    </style>
@endsection

@section('content')
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center py-1">
                    <div class="col-sm-6">
                        <h4 class="mb-0 fw-semibold">
                            <i class="bi bi-cash-coin me-2 text-primary"></i>Student Fees
                        </h4>
                        <span class="text-muted small">Manage and collect student fee payments</span>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <a href="{{ url('admin/fee/add') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i> Assign Fee
                        </a>
                        <a href="{{ url('admin/fee_group/allocate') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i> Allocate Fee
                        </a>
                    </div>

                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {!! session('success') !!}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- ── Summary Stats (always reflects full tenant totals, not current filter) ── --}}
                @php
                    $statTotal   = $summary['total_collected'] >= 0 ? \App\Models\StudentFee::where('is_delete', 0)->count() : 0;
                    $statPending = \App\Models\StudentFee::where('is_delete', 0)->where('status', 'pending')->count();
                    $statPartial = \App\Models\StudentFee::where('is_delete', 0)->where('status', 'partial')->count();
                    $statPaid    = \App\Models\StudentFee::where('is_delete', 0)->where('status', 'paid')->count();
                    $statOverdue = \App\Models\StudentFee::where('is_delete', 0)
                                    ->whereIn('status', ['pending', 'partial'])
                                    ->where('due_date', '<', now()->toDateString())
                                    ->count();
                    $statCollected = $summary['total_collected'];
                @endphp
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-2">
                        <a href="{{ url('admin/fee/list') }}" class="text-decoration-none d-block">
                            <div class="fee-stat">
                                <div class="fs-icon" style="background:#eff6ff;color:#1d4ed8;">
                                    <i class="bi bi-list-check"></i>
                                </div>
                                <div>
                                    <div class="fs-label">Total Records</div>
                                    <div class="fs-value text-primary">{{ number_format($statTotal) }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-xl-2">
                        <a href="{{ url('admin/fee/list?status=pending') }}" class="text-decoration-none d-block">
                            <div class="fee-stat">
                                <div class="fs-icon" style="background:#fff1f2;color:#be123c;">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                                <div>
                                    <div class="fs-label">Pending</div>
                                    <div class="fs-value" style="color:#dc2626;">{{ number_format($statPending) }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-xl-2">
                        <a href="{{ url('admin/fee/list?status=partial') }}" class="text-decoration-none d-block">
                            <div class="fee-stat">
                                <div class="fs-icon" style="background:#fefce8;color:#ca8a04;">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <div>
                                    <div class="fs-label">Partial</div>
                                    <div class="fs-value" style="color:#ca8a04;">{{ number_format($statPartial) }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-xl-2">
                        <a href="{{ url('admin/fee/list?status=paid') }}" class="text-decoration-none d-block">
                            <div class="fee-stat">
                                <div class="fs-icon" style="background:#dcfce7;color:#15803d;">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                                <div>
                                    <div class="fs-label">Paid</div>
                                    <div class="fs-value" style="color:#16a34a;">{{ number_format($statPaid) }}</div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-xl-2">
                        <div class="fee-stat">
                            <div class="fs-icon" style="background:#fee2e2;color:#dc2626;">
                                <i class="bi bi-alarm-fill"></i>
                            </div>
                            <div>
                                <div class="fs-label">Overdue</div>
                                <div class="fs-value" style="color:#dc2626;">{{ number_format($statOverdue) }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-2">
                        <div class="fee-stat">
                            <div class="fs-icon" style="background:#dcfce7;color:#15803d;">
                                <i class="bi bi-currency-rupee"></i>
                            </div>
                            <div>
                                <div class="fs-label">Collected</div>
                                <div class="fs-value" style="color:#16a34a;font-size:1rem;">
                                    Rs. {{ number_format($statCollected, 0) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Fee Defaulter Prediction Widget ── --}}
                @if(isset($defaulterProfiles) && $defaulterProfiles->isNotEmpty())
                @php
                    $highRisk   = $defaulterProfiles->where('risk_level', 'high')->count();
                    $medRisk    = $defaulterProfiles->where('risk_level', 'medium')->count();
                    $lowRisk    = $defaulterProfiles->where('risk_level', 'low')->count();
                @endphp
                <div class="card border-0 mb-4" style="background:linear-gradient(135deg,#fff8f1,#fff);border-left:4px solid #f97316 !important;border-left-style:solid !important;">
                    <div class="card-body py-3 px-4">
                        {{-- Header --}}
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                                <h6 class="fw-bold mb-0" style="color:#ea580c;">
                                    <i class="bi bi-graph-up-arrow me-1"></i>Fee Risk Prediction
                                </h6>
                                <div class="text-muted small">Students with fees due in the next 14 days — based on payment history</div>
                            </div>
                            <button class="btn btn-sm btn-outline-secondary" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#defaulterList" aria-expanded="false">
                                <i class="bi bi-chevron-down me-1"></i>Show {{ $defaulterProfiles->count() }} students
                            </button>
                        </div>

                        {{-- Risk summary pills --}}
                        <div class="d-flex gap-2 mb-2">
                            @if($highRisk > 0)
                            <span class="badge rounded-pill" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;font-size:.8rem;padding:5px 12px;">
                                🔴 {{ $highRisk }} High Risk
                            </span>
                            @endif
                            @if($medRisk > 0)
                            <span class="badge rounded-pill" style="background:#fffbeb;color:#d97706;border:1px solid #fde68a;font-size:.8rem;padding:5px 12px;">
                                🟡 {{ $medRisk }} Medium Risk
                            </span>
                            @endif
                            @if($lowRisk > 0)
                            <span class="badge rounded-pill" style="background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;font-size:.8rem;padding:5px 12px;">
                                🟢 {{ $lowRisk }} Low Risk
                            </span>
                            @endif
                        </div>

                        {{-- Collapsible student list --}}
                        <div class="collapse" id="defaulterList">
                            <div class="table-responsive mt-2">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size:.85rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Class</th>
                                            <th>Risk</th>
                                            <th>Due Date</th>
                                            <th>Amount (NPR)</th>
                                            <th>Reason</th>
                                            @canFeature('smart_triggers')
                                            <th>Action</th>
                                            @endcanFeature
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($defaulterProfiles as $p)
                                        <tr>
                                            <td class="fw-semibold">{{ $p['student_name'] }}</td>
                                            <td class="text-muted">{{ $p['class_name'] }}</td>
                                            <td>
                                                @if($p['risk_level'] === 'high')
                                                    <span class="badge" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;">🔴 High</span>
                                                @elseif($p['risk_level'] === 'medium')
                                                    <span class="badge" style="background:#fffbeb;color:#d97706;border:1px solid #fde68a;">🟡 Medium</span>
                                                @else
                                                    <span class="badge" style="background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;">🟢 Low</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="{{ $p['days_until_due'] <= 3 ? 'text-danger fw-semibold' : '' }}">
                                                    {{ \Carbon\Carbon::parse($p['upcoming_due_date'])->format('d M Y') }}
                                                </span>
                                                <div class="text-muted" style="font-size:.75rem;">in {{ $p['days_until_due'] }} day(s)</div>
                                            </td>
                                            <td class="fw-semibold">{{ number_format($p['upcoming_amount'], 0) }}</td>
                                            <td class="text-muted">{{ $p['reason_text'] }}</td>
                                            @canFeature('smart_triggers')
                                            <td>
                                                <a href="{{ route('admin.smart-triggers.inbox.index', ['status' => 'pending']) }}"
                                                   class="btn btn-xs btn-outline-warning" style="font-size:.75rem;padding:2px 8px;">
                                                    <i class="bi bi-send me-1"></i>Send Reminder
                                                </a>
                                            </td>
                                            @endcanFeature
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- ── Filters ── --}}
                <div class="filter-card">
                    <form method="GET">
                        {{-- K-12 / Higher Ed filter toggle --}}
                        @if(isset($programs) && $programs->isNotEmpty())
                        <div class="mb-2">
                            @include('tenant.sms.admin._partials.he_filter', [
                                'heClasses'  => $getClasses,
                                'hePrograms' => $programs,
                                'heBatches'  => $heBatches ?? collect(),
                            ])
                        </div>
                        @endif
                        <div class="row g-2 align-items-end">

                        <div class="col-md-2 he-k12-field {{ request('he_mode') === 'higher_ed' ? 'd-none' : '' }}">
                            <label class="form-label fw-semibold small mb-1">Class</label>
                            <select name="class_id" id="classFilter" class="form-select form-select-sm">
                                <option value="">All Classes</option>
                                @foreach ($getClasses as $c)
                                    <option value="{{ $c->id }}"
                                        {{ request('class_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 he-k12-field {{ request('he_mode') === 'higher_ed' ? 'd-none' : '' }}">
                            <label class="form-label fw-semibold small mb-1">Section</label>
                            <select name="section_id" id="sectionFilter" class="form-select form-select-sm">
                                <option value="">All Sections</option>
                                @foreach ($getSections as $sec)
                                    <option value="{{ $sec->id }}" data-class="{{ $sec->class_id }}"
                                        {{ request('section_id') == $sec->id ? 'selected' : '' }}>
                                        {{ $sec->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold small mb-1">Student</label>
                            {{-- inside the Student <select> --}}
                            <select name="student_id" class="form-select form-select-sm">
                                <option value="">All Students</option>
                                @foreach ($getStudents as $s)
                                    <option value="{{ $s->id }}" data-class="{{ $s->class_id }}"
                                        {{ request('student_id') == $s->id ? 'selected' : '' }}>
                                        {{ $s->name }} {{ $s->last_name }}
                                        @if ($s->admission_number)
                                            ({{ $s->admission_number }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold small mb-1">Fee Type</label>
                            <select name="fee_type_id" class="form-select form-select-sm">
                                <option value="">All Types</option>
                                @foreach ($getFeeTypes as $ft)
                                    <option value="{{ $ft->id }}"
                                        {{ request('fee_type_id') == $ft->id ? 'selected' : '' }}>
                                        {{ $ft->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold small mb-1">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="">All Statuses</option>
                                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>🔴 Pending
                                </option>
                                <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>🟡 Partial
                                </option>
                                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>🟢 Paid
                                </option>
                                <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>🚨 Overdue
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                <i class="bi bi-funnel me-1"></i>Filter
                            </button>
                            <a href="{{ url('admin/fee/list') }}" class="btn btn-outline-secondary btn-sm"
                                title="Reset">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        </div>

                        </div>{{-- end row g-2 --}}
                        @if (request()->hasAny(['class_id', 'section_id', 'student_id', 'fee_type_id', 'status', 'program_id', 'batch_id']))
                            <div class="col-12">
                                <div style="font-size:.72rem;color:#6b7280;">
                                    <i class="bi bi-funnel-fill text-primary me-1"></i>Filters active —
                                    @if (request('status'))
                                        <span class="badge bg-primary">{{ ucfirst(request('status')) }}</span>
                                    @endif
                                    @if (request('class_id'))
                                        <span class="badge bg-secondary">Class filtered</span>
                                    @endif
                                    @if (request('section_id'))
                                        <span class="badge bg-secondary">Section filtered</span>
                                    @endif
                                    @if (request('student_id'))
                                        <span class="badge bg-secondary">Student filtered</span>
                                    @endif
                                    @if (request('fee_type_id'))
                                        <span class="badge bg-secondary">Fee type filtered</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                    </form>
                </div>

                {{-- ── Grouped Student Table ── --}}
                <div class="fee-table-wrap">
                    {{-- Table header --}}
                    <div style="padding:12px 16px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;background:#fff;">
                        <span style="font-size:.78rem;color:#6b7280;font-weight:500;">
                            Showing {{ $getRecord->firstItem() ?? 0 }}–{{ $getRecord->lastItem() ?? 0 }}
                            of {{ number_format($getRecord->total()) }} students
                        </span>
                        <span style="font-size:.72rem;color:#9ca3af;">Click a row to expand individual fees</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:36px;">#</th>
                                    <th>Student</th>
                                    <th>Class / Section</th>
                                    <th class="text-center">Fees</th>
                                    <th class="text-end">Total Due</th>
                                    <th class="text-end">Paid</th>
                                    <th class="text-end">Balance</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getRecord as $i => $row)
                                    @php
                                        $pct = $row->total_amount > 0
                                            ? min(100, round(($row->total_paid / $row->total_amount) * 100))
                                            : 0;
                                        $hasUnpaid = $row->pending_count + $row->partial_count > 0;
                                        $rowClass  = $row->overdue_count > 0 ? 'row-overdue' : ($hasUnpaid ? '' : 'row-paid');
                                    @endphp

                                    {{-- ── Student summary row (clickable) ── --}}
                                    <tr class="student-summary-row {{ $rowClass }}"
                                        style="cursor:pointer;"
                                        onclick="toggleFees({{ $row->student_id }}, this)">

                                        <td class="small text-muted">{{ $getRecord->firstItem() + $i }}</td>

                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="expand-icon" id="icon-{{ $row->student_id }}"
                                                    style="width:20px;height:20px;border-radius:5px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;font-size:.65rem;color:#6b7280;flex-shrink:0;transition:transform .2s;">
                                                    <i class="bi bi-chevron-right"></i>
                                                </div>
                                                <div>
                                                    <div class="stu-name">
                                                        {{ $row->student_name }} {{ $row->student_last_name }}
                                                    </div>
                                                    <div class="stu-adm">{{ $row->admission_number }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="small text-muted">
                                            <span style="font-weight:600;color:#374151;">{{ $row->class_name ?? '—' }}</span>
                                            @if($row->section_name)
                                                <span style="color:#9ca3af;"> · {{ $row->section_name }}</span>
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            <span style="font-size:.78rem;background:#eff6ff;color:#1d4ed8;padding:3px 10px;border-radius:20px;font-weight:700;">
                                                {{ $row->fee_count }}
                                            </span>
                                        </td>

                                        <td class="text-end amt-cell">
                                            <span style="font-weight:600;font-size:.85rem;">Rs. {{ number_format($row->total_amount, 0) }}</span>
                                        </td>

                                        <td class="text-end amt-cell">
                                            <span style="color:#16a34a;font-weight:600;font-size:.85rem;">Rs. {{ number_format($row->total_paid, 0) }}</span>
                                            <div class="pay-progress" style="margin-top:4px;">
                                                <div class="pay-progress-fill"
                                                    style="width:{{ $pct }}%;background:{{ $pct == 100 ? '#16a34a' : ($pct > 0 ? '#f59e0b' : '#dc2626') }};"></div>
                                            </div>
                                        </td>

                                        <td class="text-end amt-cell">
                                            <span style="color:{{ $row->total_balance > 0 ? '#dc2626' : '#16a34a' }};font-weight:700;font-size:.9rem;">
                                                Rs. {{ number_format($row->total_balance, 0) }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if($row->paid_count > 0)
                                                    <span class="status-badge sb-paid" title="{{ $row->paid_count }} paid">
                                                        <i class="bi bi-check-circle-fill"></i> {{ $row->paid_count }}
                                                    </span>
                                                @endif
                                                @if($row->partial_count > 0)
                                                    <span class="status-badge sb-partial" title="{{ $row->partial_count }} partial">
                                                        <i class="bi bi-clock-history"></i> {{ $row->partial_count }}
                                                    </span>
                                                @endif
                                                @if($row->pending_count > 0)
                                                    <span class="status-badge sb-pending" title="{{ $row->pending_count }} pending">
                                                        <i class="bi bi-hourglass-split"></i> {{ $row->pending_count }}
                                                    </span>
                                                @endif
                                                @if($row->overdue_count > 0)
                                                    <span class="status-badge" style="background:#fee2e2;color:#991b1b;" title="{{ $row->overdue_count }} overdue">
                                                        <i class="bi bi-alarm-fill"></i> {{ $row->overdue_count }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td onclick="event.stopPropagation()">
                                            <div class="d-flex gap-1">
                                                <a href="{{ url('admin/fee/student/' . $row->student_id) }}"
                                                    class="act-btn act-ledger" title="Full Ledger">
                                                    <i class="bi bi-person-lines-fill"></i>
                                                </a>
                                                @if($hasUnpaid)
                                                    <a href="{{ url('admin/fee/collect/' . $row->student_id) }}"
                                                        class="act-btn act-collect" title="Collect Payment">
                                                        <i class="bi bi-cash-stack"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ url('admin/fee/invoice/' . $row->student_id) }}"
                                                    class="act-btn act-edit" title="Print Invoice" target="_blank">
                                                    <i class="bi bi-printer"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- ── Expanded fee detail row (hidden by default) ── --}}
                                    <tr id="expand-{{ $row->student_id }}" style="display:none;">
                                        <td colspan="9" style="padding:0;background:#f8faff;border-bottom:2px solid #dbeafe;">
                                            <div id="detail-{{ $row->student_id }}" style="padding:12px 24px 16px;">
                                                <div class="text-muted small" style="padding:12px 0;">
                                                    <i class="bi bi-arrow-clockwise me-1"></i> Loading fees…
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                @empty
                                    <tr>
                                        <td colspan="9">
                                            <div class="empty-state">
                                                <div class="es-icon"><i class="bi bi-inbox"></i></div>
                                                <div class="es-title">No fee records found</div>
                                                <div class="small mt-1">Try adjusting your filters or
                                                    <a href="{{ url('admin/fee/add') }}">assign a new fee</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($getRecord->hasPages())
                        <div style="padding:12px 16px;border-top:1px solid #f3f4f6;">
                            {{ $getRecord->withQueryString()->links() }}
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </main>
@endsection

@section('script')
    <script>
        // ── Filter dropdowns ──────────────────────────────────────────────────────
        const classFilter  = document.getElementById('classFilter');
        const sectionFilter = document.getElementById('sectionFilter');
        const studentSelect = document.querySelector('select[name="student_id"]');

        const allStudentOptions = studentSelect
            ? [...studentSelect.options].map(opt => ({ value: opt.value, text: opt.text, cls: opt.dataset.class ?? '' }))
            : [];

        function filterSections(clsId) {
            [...sectionFilter.options].forEach(opt => {
                if (!opt.value) return;
                opt.hidden = clsId ? opt.dataset.class !== clsId : false;
            });
            const sel = sectionFilter.options[sectionFilter.selectedIndex];
            if (sel.value && clsId && sel.dataset.class !== clsId) sectionFilter.value = '';
        }

        function filterStudents(clsId) {
            const current = studentSelect.value;
            studentSelect.innerHTML = '<option value="">All Students</option>';
            allStudentOptions.forEach(s => {
                if (!s.value) return;
                if (clsId && s.cls !== clsId) return;
                const opt = document.createElement('option');
                opt.value = s.value; opt.text = s.text; opt.dataset.class = s.cls;
                if (s.value === current && (!clsId || s.cls === clsId)) opt.selected = true;
                studentSelect.appendChild(opt);
            });
        }

        classFilter.addEventListener('change', function () {
            filterSections(this.value);
            filterStudents(this.value);
            sectionFilter.value = '';
            studentSelect.value = '';
        });

        (function init() {
            const clsId = classFilter.value;
            if (clsId) { filterSections(clsId); filterStudents(clsId); }
        })();

        // ── Expandable fee detail rows ────────────────────────────────────────────
        const loaded = {}; // cache fetched student fee data

        function statusBadge(s, isOverdue) {
            if (s === 'paid')    return '<span class="status-badge sb-paid"><i class="bi bi-check-circle-fill"></i> Paid</span>';
            if (s === 'partial') return '<span class="status-badge sb-partial"><i class="bi bi-clock-history"></i> Partial</span>';
            const over = isOverdue ? ' <span class="status-badge" style="background:#fee2e2;color:#991b1b;font-size:.62rem;"><i class="bi bi-alarm-fill"></i> Overdue</span>' : '';
            return '<span class="status-badge sb-pending"><i class="bi bi-hourglass-split"></i> Pending</span>' + over;
        }

        function renderFees(studentId, fees) {
            if (!fees.length) {
                return '<p class="small text-muted mb-0">No fee records.</p>';
            }
            const today = new Date().toISOString().slice(0, 10);
            let rows = fees.map(f => {
                const bal = f.final_amount - f.paid_amount;
                const isOverdue = f.status !== 'paid' && f.due_date && f.due_date < today;
                const fmt = v => 'Rs. ' + Number(v).toLocaleString('en-IN', {minimumFractionDigits:0});
                return `<tr style="font-size:.8rem;${isOverdue ? 'border-left:3px solid #dc2626;' : ''}">
                    <td style="padding:8px 10px;font-weight:600;color:#374151;">${f.fee_type}</td>
                    <td style="padding:8px 10px;text-align:right;">${fmt(f.final_amount)}</td>
                    <td style="padding:8px 10px;text-align:right;color:#16a34a;">${fmt(f.paid_amount)}</td>
                    <td style="padding:8px 10px;text-align:right;color:${bal > 0 ? '#dc2626' : '#16a34a'};font-weight:700;">${fmt(bal)}</td>
                    <td style="padding:8px 10px;color:${isOverdue ? '#dc2626' : '#6b7280'};">${f.due_date ?? '—'}</td>
                    <td style="padding:8px 10px;">${statusBadge(f.status, isOverdue)}</td>
                    <td style="padding:8px 10px;">
                        <div class="d-flex gap-1">
                            <a href="{{ url('admin/fee/edit') }}/${f.id}" class="act-btn act-edit" title="Edit"><i class="bi bi-pencil"></i></a>
                            <a href="{{ url('admin/fee/delete') }}/${f.id}" class="act-btn act-delete" title="Delete" onclick="return confirm('Delete this fee?')"><i class="bi bi-trash"></i></a>
                        </div>
                    </td>
                </tr>`;
            }).join('');

            return `<table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;">
                        <th style="padding:6px 10px;font-weight:700;">Fee Type</th>
                        <th style="padding:6px 10px;text-align:right;">Amount</th>
                        <th style="padding:6px 10px;text-align:right;">Paid</th>
                        <th style="padding:6px 10px;text-align:right;">Balance</th>
                        <th style="padding:6px 10px;">Due Date</th>
                        <th style="padding:6px 10px;">Status</th>
                        <th style="padding:6px 10px;">Actions</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>`;
        }

        function toggleFees(studentId, summaryRow) {
            const expandRow = document.getElementById('expand-' + studentId);
            const detail    = document.getElementById('detail-' + studentId);
            const icon      = document.getElementById('icon-' + studentId);
            const isOpen    = expandRow.style.display !== 'none';

            // Close all others
            document.querySelectorAll('[id^="expand-"]').forEach(r => r.style.display = 'none');
            document.querySelectorAll('[id^="icon-"]').forEach(ic => {
                ic.style.transform = '';
                ic.querySelector('i')?.classList.replace('bi-chevron-down', 'bi-chevron-right');
            });

            if (isOpen) return; // was open → just close

            expandRow.style.display = '';
            icon.style.transform = 'rotate(90deg)';
            icon.querySelector('i')?.classList.replace('bi-chevron-right', 'bi-chevron-down');

            if (loaded[studentId]) {
                detail.innerHTML = renderFees(studentId, loaded[studentId]);
                return;
            }

            fetch('{{ url("admin/fee/ajax/student") }}/' + studentId + '/fees')
                .then(r => r.json())
                .then(fees => {
                    loaded[studentId] = fees;
                    detail.innerHTML = renderFees(studentId, fees);
                })
                .catch(() => {
                    detail.innerHTML = '<p class="small text-danger">Failed to load fees.</p>';
                });
        }
    </script>
@endsection
