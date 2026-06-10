@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $pageUser = auth()->user();
        $canEditEmployee = $pageUser?->canAccess('create_user') ?? false;
        $canViewEmployeeLogin = $pageUser?->canAccessAny(['staff_password_view', 'create_user']) ?? false;
        $sections = [
            [
                'title' => 'Employee Identity',
                'icon' => 'bi-person-badge',
                'fields' => [
                    'Full Name' => trim($employee->name . ' ' . $employee->last_name),
                    'Gender' => $employee->gender,
                    'Date of Birth' => optional($employee->date_of_birth)->format('d M Y'),
                    'Blood Group' => $employee->blood_group,
                    'Religion' => $employee->religion,
                    'Status' => ($employee->status ?? 1) ? 'Enabled' : 'Disabled',
                ],
            ],
            [
                'title' => 'Job Details',
                'icon' => 'bi-briefcase',
                'fields' => [
                    'Role' => $roleLabels[$employee->user_type] ?? 'Staff',
                    'Designation' => $employee->designation?->name,
                    'Department' => $employee->department?->name,
                    'Joining Date' => $employee->joining_date ? \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') : null,
                    'Qualification' => $employee->qualification,
                    'Experience' => $employee->total_experience ?: $employee->work_experience,
                ],
            ],
            [
                'title' => 'Contact',
                'icon' => 'bi-telephone',
                'fields' => [
                    'Mobile' => $employee->mobile_number,
                    'Email' => $employee->email,
                    'Facebook' => $employee->facebook,
                    'Twitter' => $employee->twitter,
                    'LinkedIn' => $employee->linkedin,
                ],
            ],
            [
                'title' => 'Address',
                'icon' => 'bi-geo-alt',
                'fields' => [
                    'Permanent Province' => $employee->perm_province,
                    'Permanent District' => $employee->perm_district,
                    'Permanent Municipality' => $employee->perm_municipality,
                    'Permanent Address' => $employee->perm_address,
                    'Temporary Province'     => $employee->temp_province,
                    'Temporary District'     => $employee->temp_district,
                    'Temporary Municipality' => $employee->temp_municipality,
                    'Temporary Address'      => $employee->temp_address,
                ],
            ],
        ];

        if ($canViewEmployeeLogin) {
            $sections[] = [
                'title' => 'Login Details',
                'icon' => 'bi-shield-lock',
                'fields' => [
                    'Username' => $employee->username,
                    'Email Login' => $employee->email,
                    'Access Level' => $roleLabels[$employee->user_type] ?? 'Staff',
                    'Permission Source' => $employee->designation?->name ? 'Designation: ' . $employee->designation->name : 'No designation',
                ],
            ];
        }

        $sections[] = [
            'title' => 'Bank Details',
            'icon' => 'bi-bank',
            'fields' => [
                'Bank Name' => $employee->bank_name,
                'Account Holder' => $employee->holder_name,
                'Branch' => $employee->bank_branch,
                'Account No.' => $employee->account_no,
                'IFSC Code' => $employee->ifsc_code,
                'Bank Address' => $employee->bank_address,
            ],
        ];

        $statusColor = function ($s) {
            $s = strtolower((string) $s);
            return match (true) {
                in_array($s, ['paid', 'approved', 'active', 'completed', 'present', 'closed', '1']) => 'success',
                in_array($s, ['pending', 'processing', 'draft', 'on_leave', 'half day', 'ongoing']) => 'warning',
                in_array($s, ['rejected', 'cancelled', 'canceled', 'inactive', 'unpaid', 'absent', 'defaulted', '0']) => 'danger',
                default => 'secondary',
            };
        };
    @endphp

    <x-people.detail
        :person="$employee"
        :title="trim($employee->name . ' ' . $employee->last_name)"
        :subtitle="'Employee details • ' . ($employee->designation?->name ?: 'Staff')"
        :back-url="route('admin.employees.index')"
        :edit-url="$canEditEmployee ? route('admin.employees.edit', $employee->id) : null">

        <style>
            .staff-extra{margin-top:16px}
            .sx-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:6px;border:1px solid var(--profile-border);border-radius:10px;background:var(--profile-surface);margin-bottom:16px}
            .sx-tab{display:inline-flex;align-items:center;gap:7px;border:1px solid transparent;background:transparent;color:var(--profile-muted);border-radius:8px;padding:8px 13px;font-size:.82rem;font-weight:800;cursor:pointer;transition:background .15s,color .15s}
            .sx-tab:hover{background:var(--profile-surface-2);color:var(--profile-text)}
            .sx-tab.active{background:#2774ff;color:#fff;box-shadow:0 6px 16px rgba(39,116,255,.25)}
            .sx-section{display:none}
            .sx-section.active{display:block;animation:sxFade .25s ease}
            @keyframes sxFade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
            .sx-grid{display:grid;gap:16px}
            .sx-profile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
            .sx-card{border:1px solid var(--profile-border);border-radius:8px;background:var(--profile-surface);overflow:hidden}
            .sx-head{padding:12px 15px;background:var(--profile-surface-2);border-bottom:1px solid var(--profile-soft-border);font-weight:850;color:var(--profile-text);display:flex;align-items:center;gap:8px;font-size:.95rem}
            .sx-head .sx-count{margin-left:auto;font-size:.72rem;font-weight:800;color:var(--profile-muted)}
            .sx-body{padding:15px}
            .sx-identity{display:flex;gap:24px;align-items:center;flex-wrap:wrap}
            .sx-qr img{width:148px;height:148px;background:#fff;border-radius:8px;padding:6px;object-fit:contain}
            .sx-barcode{flex:1;min-width:220px}
            .sx-barcode img{width:100%;height:72px;background:#fff;border-radius:8px;padding:6px;object-fit:fill}
            .sx-id-meta{font-size:.8rem;color:var(--profile-muted);margin-top:8px}
            .sx-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}
            .sx-stat{border:1px solid var(--profile-soft-border);border-radius:8px;padding:12px;text-align:center;background:var(--profile-surface-2)}
            .sx-stat-n{font-size:1.5rem;font-weight:900;line-height:1}
            .sx-stat-l{font-size:.7rem;font-weight:800;color:var(--profile-muted);text-transform:uppercase;letter-spacing:.03em;margin-top:5px;display:flex;align-items:center;justify-content:center;gap:5px}
            .sx-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
            .sx-kv > div{border:1px solid var(--profile-soft-border);border-radius:8px;padding:10px 12px;background:var(--profile-surface-2)}
            .sx-kv .k{font-size:.68rem;font-weight:800;color:var(--profile-muted);text-transform:uppercase;letter-spacing:.04em}
            .sx-kv .v{margin-top:4px;font-weight:800;color:var(--profile-text);overflow-wrap:anywhere}
            .sx-subhead{font-weight:850;color:var(--profile-text);font-size:.85rem;margin:4px 2px 10px;display:flex;align-items:center;gap:7px}
            .sx-table{width:100%;border-collapse:collapse;font-size:.85rem}
            .sx-table th{text-align:left;padding:8px 10px;color:var(--profile-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--profile-soft-border);white-space:nowrap}
            .sx-table td{padding:9px 10px;border-bottom:1px solid var(--profile-soft-border);color:var(--profile-text);vertical-align:middle}
            .sx-table tr:last-child td{border-bottom:none}
            .sx-empty{color:var(--profile-muted);font-size:.85rem;padding:6px 2px}
            @media (max-width:760px){.sx-stats{grid-template-columns:repeat(2,1fr)}.sx-profile-grid{grid-template-columns:1fr}.sx-table{display:block;overflow-x:auto;white-space:nowrap}}
        </style>

        <div class="staff-extra">

            {{-- ── Section navigation ──────────────────────────────────────── --}}
            <div class="sx-tabs">
                <button type="button" class="sx-tab active" data-detail-target="profile"><i class="bi bi-person-vcard-fill"></i> Profile</button>
                <button type="button" class="sx-tab" data-detail-target="identity"><i class="bi bi-qr-code"></i> Identity</button>
                <button type="button" class="sx-tab" data-detail-target="attendance"><i class="bi bi-calendar-check"></i> Attendance</button>
                <button type="button" class="sx-tab" data-detail-target="payroll"><i class="bi bi-cash-stack"></i> Payroll</button>
                <button type="button" class="sx-tab" data-detail-target="leave"><i class="bi bi-calendar2-x"></i> Leave</button>
                <button type="button" class="sx-tab" data-detail-target="homework"><i class="bi bi-journal-text"></i> Homework</button>
                <button type="button" class="sx-tab" data-detail-target="duties"><i class="bi bi-clipboard-check"></i> Duties</button>
                <button type="button" class="sx-tab" data-detail-target="health"><i class="bi bi-heart-pulse"></i> Health</button>
                <button type="button" class="sx-tab" data-detail-target="finance"><i class="bi bi-bank2"></i> Loans &amp; Advances</button>
                <button type="button" class="sx-tab" data-detail-target="awards"><i class="bi bi-award"></i> Awards</button>
            </div>

            {{-- ── PROFILE ──────────────────────────────────────────────────── --}}
            <section class="sx-section active" data-detail-section="profile">
                <div class="sx-profile-grid">
                    @foreach($sections as $section)
                        <section class="profile-section">
                            <h6><i class="bi {{ $section['icon'] ?? 'bi-info-circle' }}"></i>{{ $section['title'] }}</h6>
                            <div class="profile-fields">
                                @foreach($section['fields'] as $label => $value)
                                    <div class="profile-field">
                                        <div class="profile-label">{{ $label }}</div>
                                        <div class="profile-value">{{ filled($value) ? $value : '—' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </section>

            {{-- ── IDENTITY ─────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="identity">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-qr-code"></i> Identity Codes</div>
                    <div class="sx-body">
                        <div class="sx-identity">
                            <div class="sx-qr">
                                <img src="{{ route('admin.employees.identity.qr', $employee->id) }}" alt="Staff QR code">
                            </div>
                            <div class="sx-barcode">
                                <img src="{{ route('admin.employees.identity.barcode', $employee->id) }}" alt="Staff barcode">
                                <div class="sx-id-meta">Scan code: <strong>{{ $employee->username ?: 'STAFF-'.$employee->id }}</strong> — usable for attendance scanning and the staff ID card.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── ATTENDANCE ───────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="attendance">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-calendar-check"></i> Attendance
                        <span class="sx-count">{{ $attendanceSummary->sum() }} total records</span>
                    </div>
                    <div class="sx-body">
                        <div class="sx-stats">
                            @foreach([1,2,3,4] as $type)
                                @php $m = \App\Models\TeacherAttendanceModel::typeMeta($type); @endphp
                                <div class="sx-stat">
                                    <div class="sx-stat-n text-{{ $m['color'] }}">{{ $attendanceSummary[$type] ?? 0 }}</div>
                                    <div class="sx-stat-l"><i class="bi {{ $m['icon'] }}"></i>{{ $m['label'] }}</div>
                                </div>
                            @endforeach
                        </div>
                        @if($recentAttendance->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
                                <tbody>
                                    @foreach($recentAttendance as $a)
                                        @php $m = \App\Models\TeacherAttendanceModel::typeMeta($a->attendance_type); @endphp
                                        <tr>
                                            <td>{{ optional($a->attendance_date)->format('d M Y') }}</td>
                                            <td><span class="badge bg-{{ $m['color'] }}">{{ $m['label'] }}</span></td>
                                            <td>{{ $a->remarks ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">No attendance has been recorded for this staff member yet.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── PAYROLL ──────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="payroll">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-cash-stack"></i> Payroll &amp; Salary</div>
                    <div class="sx-body">
                        <div class="sx-kv" style="margin-bottom:14px">
                            <div><div class="k">Current Salary Template</div><div class="v">{{ $salaryAssignment?->template?->name ?? '—' }}</div></div>
                            <div><div class="k">Effective From</div><div class="v">{{ $salaryAssignment?->effective_from ? \Carbon\Carbon::parse($salaryAssignment->effective_from)->format('d M Y') : '—' }}</div></div>
                            <div><div class="k">Contract</div><div class="v">{{ $activeContract?->paymentBasisLabel() ?? '—' }}</div></div>
                            <div><div class="k">Base Salary</div><div class="v">{{ $activeContract && $activeContract->base_salary !== null ? number_format((float) $activeContract->base_salary) : '—' }}</div></div>
                            <div><div class="k">Employment Type</div><div class="v">{{ $activeContract?->employment_type ? ucfirst(str_replace('_',' ',$activeContract->employment_type)) : '—' }}</div></div>
                            <div><div class="k">Contract Period</div><div class="v">{{ $activeContract?->contract_start_date ? \Carbon\Carbon::parse($activeContract->contract_start_date)->format('d M Y') : '—' }} → {{ $activeContract?->contract_end_date ? \Carbon\Carbon::parse($activeContract->contract_end_date)->format('d M Y') : 'Ongoing' }}</div></div>
                        </div>
                        @if($payslips->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Payslip</th><th>Month</th><th>Net Salary</th><th>Status</th><th>Paid</th></tr></thead>
                                <tbody>
                                    @foreach($payslips as $p)
                                        <tr>
                                            <td>{{ $p->payslip_no ?: '—' }}</td>
                                            <td>{{ $p->month_name }}</td>
                                            <td><strong>{{ number_format((float) $p->net_salary) }}</strong></td>
                                            <td><span class="badge bg-{{ $statusColor($p->status) }}">{{ ucfirst($p->status ?: 'draft') }}</span></td>
                                            <td>{{ $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d M Y') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">No payslips have been generated for this staff member yet.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── LEAVE ────────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="leave">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-calendar2-x"></i> Leave Applications</div>
                    <div class="sx-body">
                        @if($leaveApplications->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Reason</th></tr></thead>
                                <tbody>
                                    @foreach($leaveApplications as $lv)
                                        <tr>
                                            <td>{{ $lv->category?->name ?? '—' }}</td>
                                            <td>{{ $lv->start_date ? \Carbon\Carbon::parse($lv->start_date)->format('d M Y') : '—' }}</td>
                                            <td>{{ $lv->end_date ? \Carbon\Carbon::parse($lv->end_date)->format('d M Y') : '—' }}</td>
                                            <td>{{ $lv->days ?: '—' }}</td>
                                            <td><span class="badge bg-{{ $statusColor($lv->status) }}">{{ ucfirst($lv->status ?: 'pending') }}</span></td>
                                            <td>{{ \Illuminate\Support\Str::limit($lv->reason, 40) ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">No leave applications on record.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── HOMEWORK ─────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="homework">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-journal-text"></i> Homework Assigned</div>
                    <div class="sx-body">
                        @if($homeworkCreated->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Assigned</th><th>Due</th></tr></thead>
                                <tbody>
                                    @foreach($homeworkCreated as $hw)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Str::limit($hw->title, 40) ?: '—' }}</td>
                                            <td>{{ $hw->classRoom?->name ?? '—' }}</td>
                                            <td>{{ $hw->subject?->name ?? '—' }}</td>
                                            <td>{{ $hw->homework_date ? \Carbon\Carbon::parse($hw->homework_date)->format('d M Y') : '—' }}</td>
                                            <td>{{ $hw->submission_date ? \Carbon\Carbon::parse($hw->submission_date)->format('d M Y') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">This staff member has not assigned any homework.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── DUTIES ───────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="duties">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-clipboard-check"></i> Duties</div>
                    <div class="sx-body">
                        @if($duties->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Title</th><th>Type</th><th>Date</th><th>Time</th><th>Payable</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach($duties as $d)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Str::limit($d->title, 36) ?: '—' }}</td>
                                            <td>{{ $d->duty_type ? ucfirst(str_replace('_',' ',$d->duty_type)) : '—' }}</td>
                                            <td>{{ $d->duty_date ? \Carbon\Carbon::parse($d->duty_date)->format('d M Y') : '—' }}</td>
                                            <td>{{ $d->start_time ? \Illuminate\Support\Str::of((string) $d->start_time)->limit(5, '') : '—' }}{{ $d->end_time ? ' – '.\Illuminate\Support\Str::of((string) $d->end_time)->limit(5, '') : '' }}</td>
                                            <td>{{ $d->payable_amount !== null ? number_format((float) $d->payable_amount) : '—' }}</td>
                                            <td><span class="badge bg-{{ $statusColor($d->status) }}">{{ ucfirst($d->status ?: '—') }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">No duties have been assigned to this staff member.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── HEALTH ───────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="health">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-heart-pulse"></i> Health Record</div>
                    <div class="sx-body">
                        @if($healthRecord)
                            <div class="sx-kv" style="margin-bottom:14px">
                                <div><div class="k">Blood Group</div><div class="v">{{ $healthRecord->blood_group ?: '—' }}</div></div>
                                <div><div class="k">Height</div><div class="v">{{ $healthRecord->height ?: '—' }}</div></div>
                                <div><div class="k">Weight</div><div class="v">{{ $healthRecord->weight ?: '—' }}</div></div>
                                <div><div class="k">BMI</div><div class="v">{{ $healthRecord->bmi ?: '—' }}</div></div>
                                <div><div class="k">Vision (L / R)</div><div class="v">{{ ($healthRecord->vision_left ?: '—') }} / {{ ($healthRecord->vision_right ?: '—') }}</div></div>
                                <div><div class="k">Examined</div><div class="v">{{ $healthRecord->examined_date ? \Carbon\Carbon::parse($healthRecord->examined_date)->format('d M Y') : '—' }}</div></div>
                            </div>
                            <div class="sx-subhead"><i class="bi bi-exclamation-triangle"></i> Medical Notes</div>
                            <div class="sx-kv" style="margin-bottom:14px">
                                <div><div class="k">Allergies</div><div class="v">{{ $healthRecord->allergies ?: '—' }}</div></div>
                                <div><div class="k">Chronic Conditions</div><div class="v">{{ $healthRecord->chronic_conditions ?: '—' }}</div></div>
                                <div><div class="k">Physical Disability</div><div class="v">{{ $healthRecord->physical_disability ?: '—' }}</div></div>
                            </div>
                            <div class="sx-subhead"><i class="bi bi-telephone-plus"></i> Emergency Contact</div>
                            <div class="sx-kv">
                                <div><div class="k">Name</div><div class="v">{{ $healthRecord->emergency_contact_name ?: '—' }}</div></div>
                                <div><div class="k">Phone</div><div class="v">{{ $healthRecord->emergency_contact_phone ?: '—' }}</div></div>
                                <div><div class="k">Relation</div><div class="v">{{ $healthRecord->emergency_contact_relation ?: '—' }}</div></div>
                            </div>
                        @else
                            <div class="sx-empty">No health record has been added for this staff member.</div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ── LOANS & ADVANCES ─────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="finance">
                <div class="sx-grid">
                    <div class="sx-card">
                        <div class="sx-head"><i class="bi bi-bank2"></i> Loans</div>
                        <div class="sx-body">
                            @if($loans->isNotEmpty())
                                <table class="sx-table">
                                    <thead><tr><th>Amount</th><th>EMI</th><th>Disbursed</th><th>Remaining</th><th>Status</th><th>Purpose</th></tr></thead>
                                    <tbody>
                                        @foreach($loans as $ln)
                                            <tr>
                                                <td><strong>{{ number_format((float) $ln->loan_amount) }}</strong></td>
                                                <td>{{ $ln->emi_amount !== null ? number_format((float) $ln->emi_amount) : '—' }}</td>
                                                <td>{{ $ln->disbursed_date ? \Carbon\Carbon::parse($ln->disbursed_date)->format('d M Y') : '—' }}</td>
                                                <td>{{ $ln->remaining_balance !== null ? number_format((float) $ln->remaining_balance) : '—' }}</td>
                                                <td><span class="badge bg-{{ $statusColor($ln->status) }}">{{ ucfirst($ln->status ?: '—') }}</span></td>
                                                <td>{{ \Illuminate\Support\Str::limit($ln->purpose, 30) ?: '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="sx-empty">No loans on record.</div>
                            @endif
                        </div>
                    </div>
                    <div class="sx-card">
                        <div class="sx-head"><i class="bi bi-cash-coin"></i> Salary Advances</div>
                        <div class="sx-body">
                            @if($advances->isNotEmpty())
                                <table class="sx-table">
                                    <thead><tr><th>Deduct Month</th><th>Amount</th><th>Applied</th><th>Status</th><th>Reason</th></tr></thead>
                                    <tbody>
                                        @foreach($advances as $adv)
                                            <tr>
                                                <td>{{ ($adv->deduct_year && $adv->deduct_month) ? \Carbon\Carbon::createFromDate((int) $adv->deduct_year, (int) $adv->deduct_month, 1)->format('M Y') : '—' }}</td>
                                                <td><strong>{{ number_format((float) $adv->amount) }}</strong></td>
                                                <td>{{ $adv->applied_on ? \Carbon\Carbon::parse($adv->applied_on)->format('d M Y') : '—' }}</td>
                                                <td><span class="badge bg-{{ $statusColor($adv->status) }}">{{ ucfirst($adv->status ?: '—') }}</span></td>
                                                <td>{{ \Illuminate\Support\Str::limit($adv->reason, 30) ?: '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="sx-empty">No salary advances on record.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── AWARDS ───────────────────────────────────────────────────── --}}
            <section class="sx-section" data-detail-section="awards">
                <div class="sx-card">
                    <div class="sx-head"><i class="bi bi-award"></i> Awards &amp; Recognition</div>
                    <div class="sx-body">
                        @if($awards->isNotEmpty())
                            <table class="sx-table">
                                <thead><tr><th>Award</th><th>Date</th><th>Cash Prize</th><th>Gift</th><th>Reason</th></tr></thead>
                                <tbody>
                                    @foreach($awards as $aw)
                                        <tr>
                                            <td><strong>{{ $aw->award_name ?: '—' }}</strong></td>
                                            <td>{{ $aw->given_date ? \Carbon\Carbon::parse($aw->given_date)->format('d M Y') : '—' }}</td>
                                            <td>{{ $aw->cash_price ? number_format((float) $aw->cash_price) : '—' }}</td>
                                            <td>{{ $aw->gift_item ?: '—' }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($aw->award_reason, 40) ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="sx-empty">No awards or recognitions recorded.</div>
                        @endif
                    </div>
                </div>
            </section>

        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const scope = document.querySelector('.staff-extra');
                if (!scope) return;
                const links = scope.querySelectorAll('[data-detail-target]');
                const sections = scope.querySelectorAll('[data-detail-section]');
                const show = (target) => {
                    sections.forEach(s => s.classList.toggle('active', s.dataset.detailSection === target));
                    links.forEach(l => l.classList.toggle('active', l.dataset.detailTarget === target));
                };
                links.forEach(l => l.addEventListener('click', () => show(l.dataset.detailTarget)));
            });
        </script>
    </x-people.detail>
@endsection
