@extends('layouts.app')

@php
    $userType = (int) Auth::user()->user_type;
    $isTeacher = $userType === 2;
    $isAccountant = false;
    $isLibrarian = false;

    // Role meta
    $roleMeta = match ($userType) {
        2 => ['label' => 'Employee', 'color' => 'success', 'icon' => 'bi-person-badge', 'bgHex' => '25,135,84'],
        default => [
            'label' => 'Employee',
            'color' => 'secondary',
            'icon' => 'bi-person-badge',
            'bgHex' => '108,117,125',
        ],
    };
    $rc = $roleMeta['color'];
@endphp

@section('style')
    <style>
        .action-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            padding: 1rem .5rem;
            border-radius: .7rem;
            border: 1.5px solid #e9ecef;
            text-decoration: none;
            background: #f8f9fa;
            text-align: center;
            transition: all .18s ease;
        }

        .action-tile:hover {
            background: #fff;
            transform: translateY(-3px);
            box-shadow: 0 .35rem .9rem rgba(0, 0, 0, .1);
            border-color: rgba({{ $roleMeta['bgHex'] }}, .45);
        }

        .action-tile i {
            font-size: 1.35rem;
        }

        .action-tile span {
            font-size: .71rem;
            font-weight: 600;
            line-height: 1.2;
            color: #334;
        }

        .section-card {
            border: none;
            border-radius: .85rem;
        }

        .section-card .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, .07);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: .5rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, .05);
            font-size: .82rem;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        @if ($isAccountant)
            /* Accountant-specific */
            .pay-progress {
                height: 4px;
                border-radius: 3px;
                background: #e5e7eb;
                margin-top: 3px;
                overflow: hidden;
            }

            .pay-progress-fill {
                height: 100%;
                border-radius: 3px;
            }

            .status-badge {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 2px 8px;
                border-radius: 20px;
                font-size: .65rem;
                font-weight: 700;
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
        @endif

        @if ($isLibrarian)
            .book-row:hover {
                background: #f8f9fa;
            }
        @endif
    </style>
@endsection

@section('content')
    <main class="app-main">

        {{-- ══ PAGE HEADER ════════════════════════════════════════════════ --}}
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center py-1">
                    <div class="col-sm-8">
                        <div class="d-flex align-items-center gap-3">
                            @if (!empty(Auth::user()->getProfile()))
                                <img src="{{ Auth::user()->getProfile() }}" class="rounded-circle shadow flex-shrink-0"
                                    style="width:54px;height:54px;object-fit:cover;border:3px solid rgba({{ $roleMeta['bgHex'] }},.4);">
                            @else
                                <div class="rounded-circle bg-{{ $rc }} bg-opacity-15 text-{{ $rc }} d-flex align-items-center justify-content-center fw-bold shadow flex-shrink-0"
                                    style="width:54px;height:54px;font-size:1.3rem;">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}{{ strtoupper(substr(Auth::user()->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                @php
                                    $h = now()->hour;
                                    $greet = $h < 12 ? 'Good Morning' : ($h < 17 ? 'Good Afternoon' : 'Good Evening');
                                @endphp
                                <p class="mb-0 text-muted small">{{ $greet }},</p>
                                <h4 class="mb-0 fw-bold text-dark">{{ Auth::user()->name }} {{ Auth::user()->last_name }}
                                </h4>
                                <span
                                    class="badge bg-{{ $rc }} bg-opacity-10 text-{{ $rc }} px-2 py-1 small mt-1">
                                    <i class="bi {{ $roleMeta['icon'] }} me-1"></i>{{ $roleMeta['label'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4 text-end">
                        <div class="text-muted small mb-1">
                            <i class="bi bi-calendar3 me-1"></i>{{ now()->format('l, d F Y') }}
                        </div>
                        @if ($isAccountant)
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ url('accountant/fee/list') }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-cash-stack me-1"></i>Fee Collection
                                </a>
                                <a href="{{ url('accountant/fee/report') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-bar-chart-line me-1"></i>Report
                                </a>
                            </div>
                        @elseif($isLibrarian)
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ url('librarian/library/book/add') }}" class="btn btn-outline-info btn-sm">
                                    <i class="bi bi-plus-circle me-1"></i>Add Book
                                </a>
                                <a href="{{ url('librarian/library/issue/add') }}" class="btn btn-info btn-sm text-white">
                                    <i class="bi bi-journal-arrow-up me-1"></i>Issue Book
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                {{-- ════════════════════════════════════════════════════════
                 TEACHER SECTION
            ═══════════════════════════════════════════════════════════ --}}
                @if ($isTeacher)
                    {{-- Stat Cards --}}
                    <div class="row g-3 mb-4">
                        <div class="col-xl-3 col-md-6">
                            <x-sms.stat-card icon="bi-people-fill" :value="$TotalStudent ?? '0'" label="My Students" color="success"
                                :href="url('teacher/my_student')" />
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <x-sms.stat-card icon="bi-journal-bookmark-fill" :value="$TotalSubject ?? '0'" label="My Subjects"
                                color="info" :href="url('teacher/my_class_subject')" />
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <x-sms.stat-card icon="bi-clipboard2-check-fill" :value="$TotalHomework ?? '0'" label="Homework Given"
                                color="warning" :href="url('teacher/homework/homework')" />
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <x-sms.stat-card icon="bi-megaphone-fill" :value="$TotalNotice ?? '0'" label="Notices" color="danger"
                                :href="url('teacher/my_notice_board')" />
                        </div>
                    </div>

                    <div class="row g-4">
                        {{-- Quick Actions --}}
                        <div class="col-lg-8">
                            <div class="card section-card shadow-sm">
                                <div class="card-header py-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-lightning-charge-fill text-success"></i>
                                    <h6 class="mb-0 fw-semibold">Quick Actions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        @php
                                            $teacherActions = [
                                                [
                                                    'url' => 'teacher/my_student',
                                                    'icon' => 'bi-people-fill',
                                                    'color' => 'success',
                                                    'label' => 'My Students',
                                                ],
                                                [
                                                    'url' => 'teacher/my_class_subject',
                                                    'icon' => 'bi-journal-bookmark-fill',
                                                    'color' => 'info',
                                                    'label' => 'Class & Subject',
                                                ],
                                                [
                                                    'url' => 'teacher/my_exam_timetable',
                                                    'icon' => 'bi-calendar3-week-fill',
                                                    'color' => 'warning',
                                                    'label' => 'Exam Timetable',
                                                ],
                                                [
                                                    'url' => 'teacher/my_calender',
                                                    'icon' => 'bi-calendar-event-fill',
                                                    'color' => 'primary',
                                                    'label' => 'My Calendar',
                                                ],
                                                [
                                                    'url' => 'teacher/marks_register',
                                                    'icon' => 'bi-pencil-square',
                                                    'color' => 'danger',
                                                    'label' => 'Marks Register',
                                                ],
                                                [
                                                    'url' => 'teacher/attendance/student_attendance',
                                                    'icon' => 'bi-person-check-fill',
                                                    'color' => 'success',
                                                    'label' => 'Take Attendance',
                                                ],
                                                [
                                                    'url' => 'teacher/attendance/attendance_report',
                                                    'icon' => 'bi-bar-chart-fill',
                                                    'color' => 'info',
                                                    'label' => 'Attendance Report',
                                                ],
                                                [
                                                    'url' => 'teacher/homework/homework',
                                                    'icon' => 'bi-clipboard2-fill',
                                                    'color' => 'warning',
                                                    'label' => 'Homework',
                                                ],
                                                [
                                                    'url' => 'teacher/homework/homework_report',
                                                    'icon' => 'bi-clipboard2-check-fill',
                                                    'color' => 'primary',
                                                    'label' => 'HW Report',
                                                ],
                                                [
                                                    'url' => 'teacher/my_notice_board',
                                                    'icon' => 'bi-megaphone-fill',
                                                    'color' => 'danger',
                                                    'label' => 'Notice Board',
                                                ],
                                                [
                                                    'url' => 'sms/employee/leaves',
                                                    'icon' => 'bi-calendar2-check-fill',
                                                    'color' => 'success',
                                                    'label' => 'Leave Request',
                                                ],
                                                [
                                                    'url' => 'employee/account',
                                                    'icon' => 'bi-person-circle',
                                                    'color' => 'secondary',
                                                    'label' => 'My Account',
                                                ],
                                                [
                                                    'url' => 'employee/change_password',
                                                    'icon' => 'bi-lock-fill',
                                                    'color' => 'secondary',
                                                    'label' => 'Change Password',
                                                ],
                                            ];
                                        @endphp
                                        @foreach ($teacherActions as $a)
                                            <div class="col-md-3 col-6">
                                                <a href="{{ url($a['url']) }}"
                                                    class="action-tile h-100 text-decoration-none">
                                                    <div class="rounded-circle bg-{{ $a['color'] }} bg-opacity-10 text-{{ $a['color'] }} d-flex align-items-center justify-content-center"
                                                        style="width:44px;height:44px;font-size:1.1rem;">
                                                        <i class="bi {{ $a['icon'] }}"></i>
                                                    </div>
                                                    <span>{{ $a['label'] }}</span>
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Profile --}}
                        <div class="col-lg-4">
                            <x-sms.profile-card accent-color="success" :edit-url="url('employee/account')" role-label="Employee"
                                role-icon="bi-person-badge">
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-phone me-1"></i>Mobile</span>
                                    <span class="fw-semibold text-dark">{{ Auth::user()->mobile_number ?? '—' }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-calendar3 me-1"></i>Joined</span>
                                    <span class="fw-semibold text-dark">
                                        {{ Auth::user()->joining_date ? \Carbon\Carbon::parse(Auth::user()->joining_date)->format('d M Y') : '—' }}
                                    </span>
                                </div>
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-geo-alt me-1"></i>Address</span>
                                    <span class="fw-semibold text-dark text-end text-truncate ms-2"
                                        style="max-width:140px;">
                                        {{ Auth::user()->current_address ?? '—' }}
                                    </span>
                                </div>
                            </x-sms.profile-card>
                        </div>
                    </div>

                    {{-- ════════════════════════════════════════════════════════
                 ACCOUNTANT SECTION
            ═══════════════════════════════════════════════════════════ --}}
                @elseif($isAccountant)
                    @php
                        $statPending = \App\Models\StudentFee::where('is_delete', 0)
                            ->where('status', 'pending')
                            ->count();
                        $statPartial = \App\Models\StudentFee::where('is_delete', 0)
                            ->where('status', 'partial')
                            ->count();
                        $statPaid = \App\Models\StudentFee::where('is_delete', 0)->where('status', 'paid')->count();
                        $statOverdue = \App\Models\StudentFee::where('is_delete', 0)
                            ->where('status', '!=', 'paid')
                            ->where('due_date', '<', now()->toDateString())
                            ->count();
                        $statCollected = \App\Models\StudentFee::where('is_delete', 0)->sum('paid_amount');
                        $statDue = \App\Models\StudentFee::where('is_delete', 0)
                            ->where('status', '!=', 'paid')
                            ->sum(\DB::raw('amount - paid_amount'));
                        $todayCollected = \App\Models\StudentFee::where('is_delete', 0)
                            ->whereDate('payment_date', today())
                            ->sum('paid_amount');
                        $recentFees = \App\Models\StudentFee::with(['student', 'feeType'])
                            ->where('is_delete', 0)
                            ->latest()
                            ->take(8)
                            ->get();
                        $overdueFees = \App\Models\StudentFee::with(['student', 'feeType'])
                            ->where('is_delete', 0)
                            ->where('status', '!=', 'paid')
                            ->where('due_date', '<', now()->toDateString())
                            ->orderBy('due_date')
                            ->take(8)
                            ->get();
                    @endphp

                    {{-- Fee Summary Stats --}}
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-cash-coin" value="Rs. {{ number_format($statCollected, 0) }}"
                                label="Total Collected" color="success" />
                        </div>
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-calendar-check" value="Rs. {{ number_format($todayCollected, 0) }}"
                                label="Today's Collection" color="primary" />
                        </div>
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-hourglass-split" :value="number_format($statPending)" label="Pending" color="danger"
                                :href="url('accountant/fee/list?status=pending')" link-label="View" />
                        </div>
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-clock-history" :value="number_format($statPartial)" label="Partial" color="warning"
                                :href="url('accountant/fee/list?status=partial')" link-label="View" />
                        </div>
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-alarm-fill" :value="number_format($statOverdue)" label="Overdue" color="danger" />
                        </div>
                        <div class="col-6 col-xl-2">
                            <x-sms.stat-card icon="bi-exclamation-circle-fill"
                                value="Rs. {{ number_format($statDue, 0) }}" label="Total Due" color="warning" />
                        </div>
                    </div>

                    {{-- Tables --}}
                    <div class="row g-3">
                        {{-- Recent Fees --}}
                        <div class="col-lg-7">
                            <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;overflow:hidden;">
                                <div
                                    class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                                    <h6 class="mb-0 fw-semibold">
                                        <i class="bi bi-clock-history me-2 text-primary"></i>Recent Fee Records
                                    </h6>
                                    <a href="{{ url('accountant/fee/list') }}" class="btn btn-outline-primary btn-sm"
                                        style="font-size:.72rem;">
                                        View All →
                                    </a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr
                                                style="font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;">
                                                <th class="ps-3">Student</th>
                                                <th>Fee Type</th>
                                                <th class="text-end">Amount</th>
                                                <th>Payment</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($recentFees as $fee)
                                                @php $pct = $fee->amount > 0 ? min(100, round(($fee->paid_amount/$fee->amount)*100)) : 0; @endphp
                                                <tr>
                                                    <td class="ps-3">
                                                        <a href="{{ url('accountant/fee/student/' . $fee->student_id) }}"
                                                            class="fw-semibold text-decoration-none text-dark small">
                                                            {{ $fee->student->name ?? '—' }}
                                                            {{ $fee->student->last_name ?? '' }}
                                                        </a>
                                                        <div class="text-muted" style="font-size:.65rem;">
                                                            {{ $fee->student->admission_number ?? '' }}</div>
                                                    </td>
                                                    <td class="small fw-semibold">{{ $fee->feeType->name ?? '—' }}</td>
                                                    <td class="text-end small">Rs. {{ number_format($fee->amount, 2) }}
                                                    </td>
                                                    <td style="min-width:100px;">
                                                        <div
                                                            style="font-size:.65rem;color:#6b7280;display:flex;justify-content:space-between;">
                                                            <span>Rs. {{ number_format($fee->paid_amount, 2) }}</span>
                                                            <span>{{ $pct }}%</span>
                                                        </div>
                                                        <div class="pay-progress">
                                                            <div class="pay-progress-fill"
                                                                style="width:{{ $pct }}%;background:{{ $pct == 100 ? '#16a34a' : ($pct > 0 ? '#f59e0b' : '#dc2626') }};">
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        @if ($fee->status === 'paid')
                                                            <span class="status-badge sb-paid"><i
                                                                    class="bi bi-check-circle-fill"></i> Paid</span>
                                                        @elseif($fee->status === 'partial')
                                                            <span class="status-badge sb-partial"><i
                                                                    class="bi bi-clock-history"></i> Partial</span>
                                                        @else
                                                            <span class="status-badge sb-pending"><i
                                                                    class="bi bi-hourglass-split"></i> Pending</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-1">
                                                            <a href="{{ url('accountant/fee/student/' . $fee->student_id) }}"
                                                                class="btn btn-sm btn-outline-primary py-0 px-2"
                                                                style="font-size:.7rem;" title="Ledger">
                                                                <i class="bi bi-person-lines-fill"></i>
                                                            </a>
                                                            @if ($fee->status !== 'paid')
                                                                <a href="{{ url('accountant/fee/collect/' . $fee->id) }}"
                                                                    class="btn btn-sm btn-outline-success py-0 px-2"
                                                                    style="font-size:.7rem;" title="Collect">
                                                                    <i class="bi bi-cash-stack"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4 small">No recent
                                                        records.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Overdue + Profile --}}
                        <div class="col-lg-5">
                            <div class="card border-0 shadow-sm mb-3" style="border-radius:.85rem;overflow:hidden;">
                                <div
                                    class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                                    <h6 class="mb-0 fw-semibold">
                                        <i class="bi bi-alarm-fill me-2 text-danger"></i>Overdue Fees
                                    </h6>
                                    <a href="{{ url('accountant/fee/list?status=pending') }}"
                                        class="btn btn-outline-danger btn-sm" style="font-size:.72rem;">
                                        View All →
                                    </a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr
                                                style="font-size:.65rem;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;">
                                                <th class="ps-3">Student</th>
                                                <th>Due Date</th>
                                                <th class="text-end pe-3">Balance</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($overdueFees as $fee)
                                                <tr>
                                                    <td class="ps-3">
                                                        <a href="{{ url('accountant/fee/student/' . $fee->student_id) }}"
                                                            class="fw-semibold text-decoration-none text-dark"
                                                            style="font-size:.82rem;">
                                                            {{ $fee->student->name ?? '—' }}
                                                            {{ $fee->student->last_name ?? '' }}
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <div class="small text-danger fw-semibold">
                                                            {{ \Carbon\Carbon::parse($fee->due_date)->format('d M Y') }}
                                                        </div>
                                                        <div style="font-size:.6rem;color:#dc2626;font-weight:700;">OVERDUE
                                                        </div>
                                                    </td>
                                                    <td class="text-end pe-3 small text-danger fw-semibold">
                                                        Rs. {{ number_format($fee->amount - $fee->paid_amount, 2) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="text-center py-3 small">
                                                        <i class="bi bi-check-circle-fill text-success me-1"></i>No overdue
                                                        fees!
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <x-sms.profile-card accent-color="primary" :edit-url="url('employee/account')" role-label="Accountant"
                                role-icon="bi-calculator-fill">
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-phone me-1"></i>Mobile</span>
                                    <span class="fw-semibold text-dark">{{ Auth::user()->mobile_number ?? '—' }}</span>
                                </div>
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-calendar3 me-1"></i>Joined</span>
                                    <span class="fw-semibold text-dark">
                                        {{ Auth::user()->joining_date ? \Carbon\Carbon::parse(Auth::user()->joining_date)->format('d M Y') : '—' }}
                                    </span>
                                </div>
                            </x-sms.profile-card>
                        </div>
                    </div>

                    {{-- ════════════════════════════════════════════════════════
                 LIBRARIAN SECTION
            ═══════════════════════════════════════════════════════════ --}}
                @elseif($isLibrarian)
                    @php
                        $libSummary = [
                            'total_books' => \App\Models\Book::where('is_delete', 0)->count(),
                            'total_copies' => \App\Models\Book::where('is_delete', 0)->sum('total_copies'),
                            'available_copies' => \App\Models\Book::where('is_delete', 0)->sum('available_copies'),
                            'total_issued' => \App\Models\BookIssue::where('status', 'issued')->count(),
                            'overdue' => \App\Models\BookIssue::where('status', 'issued')
                                ->where('due_date', '<', now()->toDateString())
                                ->count(),
                        ];
                        $libOverdue = \App\Models\BookIssue::with(['book', 'member'])
                            ->where('status', 'issued')
                            ->where('due_date', '<', now()->toDateString())
                            ->orderBy('due_date')
                            ->take(8)
                            ->get();
                        $libRecent = \App\Models\BookIssue::with(['book', 'member'])
                            ->latest('issue_date')
                            ->take(8)
                            ->get();
                    @endphp

                    {{-- Library Stats --}}
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-xl-3">
                            <x-sms.stat-card icon="bi-journals" :value="$libSummary['total_books']" label="Total Books" color="primary"
                                :href="url('librarian/library/book/list')" />
                        </div>
                        <div class="col-6 col-xl-3">
                            <x-sms.stat-card icon="bi-book" :value="$libSummary['available_copies']" label="Available Copies"
                                color="success" />
                        </div>
                        <div class="col-6 col-xl-3">
                            <x-sms.stat-card icon="bi-journal-arrow-up" :value="$libSummary['total_issued']" label="Currently Issued"
                                color="info" :href="url('librarian/library/issue/list')" />
                        </div>
                        <div class="col-6 col-xl-3">
                            <x-sms.stat-card icon="bi-exclamation-triangle-fill" :value="$libSummary['overdue']" label="Overdue"
                                color="danger" :href="url('librarian/library/issue/list?status=overdue')" />
                        </div>
                    </div>

                    <div class="row g-3">
                        {{-- Overdue Books --}}
                        <div class="col-lg-5">
                            <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;overflow:hidden;">
                                <div
                                    class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                                    <h6 class="mb-0 fw-semibold">
                                        <i class="bi bi-exclamation-circle-fill me-2 text-danger"></i>Overdue Books
                                    </h6>
                                    <a href="{{ url('librarian/library/issue/list?status=overdue') }}"
                                        class="btn btn-outline-danger btn-sm" style="font-size:.72rem;">View All</a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr style="font-size:.65rem;">
                                                <th>Book</th>
                                                <th>Member</th>
                                                <th>Due</th>
                                                <th>Days Late</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($libOverdue as $issue)
                                                <tr class="book-row">
                                                    <td class="small fw-semibold">
                                                        {{ \Illuminate\Support\Str::limit($issue->book->title ?? '', 18) }}
                                                    </td>
                                                    <td class="small">{{ $issue->member->name ?? '' }}
                                                        {{ $issue->member->last_name ?? '' }}</td>
                                                    <td class="small text-danger fw-semibold">
                                                        {{ \Carbon\Carbon::parse($issue->due_date)->format('d M') }}
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-danger">{{ \Carbon\Carbon::parse($issue->due_date)->diffInDays(now()) }}d</span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ url('librarian/library/issue/return/' . $issue->id) }}"
                                                            class="btn btn-sm btn-success py-0 px-2"
                                                            style="font-size:.7rem;">Return</a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-3 small">
                                                        <i class="bi bi-check-circle text-success me-1"></i>No overdue
                                                        books!
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Recently Issued --}}
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;overflow:hidden;">
                                <div
                                    class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
                                    <h6 class="mb-0 fw-semibold">
                                        <i class="bi bi-clock-history me-2 text-info"></i>Recently Issued
                                    </h6>
                                    <a href="{{ url('librarian/library/issue/list') }}"
                                        class="btn btn-outline-info btn-sm" style="font-size:.72rem;">View All</a>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr style="font-size:.65rem;">
                                                <th>Book</th>
                                                <th>Member</th>
                                                <th>Due</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($libRecent as $issue)
                                                <tr class="book-row">
                                                    <td class="small fw-semibold">
                                                        {{ \Illuminate\Support\Str::limit($issue->book->title ?? '', 18) }}
                                                    </td>
                                                    <td class="small">{{ $issue->member->name ?? '' }}</td>
                                                    <td
                                                        class="small {{ \Carbon\Carbon::parse($issue->due_date)->isPast() && $issue->status !== 'returned' ? 'text-danger fw-semibold' : '' }}">
                                                        {{ \Carbon\Carbon::parse($issue->due_date)->format('d M') }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $bs = match ($issue->status) {
                                                                'returned' => [
                                                                    'success',
                                                                    'check-circle-fill',
                                                                    'Returned',
                                                                ],
                                                                'overdue' => ['danger', 'alarm-fill', 'Overdue'],
                                                                default => ['primary', 'journal-arrow-up', 'Issued'],
                                                            };
                                                        @endphp
                                                        <span
                                                            class="badge bg-{{ $bs[0] }} bg-opacity-15 text-{{ $bs[0] }}"
                                                            style="font-size:.65rem;">
                                                            <i
                                                                class="bi bi-{{ $bs[1] }} me-1"></i>{{ $bs[2] }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center py-3 text-muted small">No recent
                                                        issues.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Profile + Quick Actions --}}
                        <div class="col-lg-3">
                            <x-sms.profile-card accent-color="info" :edit-url="url('employee/account')" role-label="Librarian"
                                role-icon="bi-book-fill">
                                <div class="info-row">
                                    <span class="text-muted"><i class="bi bi-phone me-1"></i>Mobile</span>
                                    <span class="fw-semibold text-dark">{{ Auth::user()->mobile_number ?? '—' }}</span>
                                </div>
                            </x-sms.profile-card>
                            <div class="card border-0 shadow-sm mt-3" style="border-radius:.85rem;">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h6 class="mb-0 fw-semibold">
                                        <i class="bi bi-lightning-fill text-warning me-2"></i>Quick Actions
                                    </h6>
                                </div>
                                <div class="card-body d-flex flex-column gap-2">
                                    <a href="{{ url('librarian/library/book/add') }}"
                                        class="btn btn-outline-primary d-flex align-items-center gap-2">
                                        <i class="bi bi-plus-circle"></i>Add New Book
                                    </a>
                                    <a href="{{ url('librarian/library/issue/add') }}"
                                        class="btn btn-outline-success d-flex align-items-center gap-2">
                                        <i class="bi bi-journal-arrow-up"></i>Issue Book
                                    </a>
                                    <a href="{{ url('librarian/library/issue/list?status=issued') }}"
                                        class="btn btn-outline-info d-flex align-items-center gap-2">
                                        <i class="bi bi-list-ul"></i>Active Issues
                                    </a>
                                    <a href="{{ url('librarian/library/book/list') }}"
                                        class="btn btn-outline-secondary d-flex align-items-center gap-2">
                                        <i class="bi bi-journals"></i>All Books
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </main>
@endsection
