@extends('tenant.sms.layouts.student')

@section('content')

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-2">
                <div class="col">
                    <h4 class="vs-page-title mb-0"><i class="bi bi-heart-pulse-fill me-2 text-danger"></i>My Health Records</h4>
                </div>
                <div class="col-auto">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ url('sms/student/dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active">My Health</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="vs-page-body">
        <div class="container-fluid">
            @if($latest)

                {{-- ── STATS ROW ──────────────────────────────────────────────── --}}
                <div class="row g-3 mb-4">
                    @foreach([
                        ['icon' => 'bi-droplet-fill',   'color' => 'danger',  'label' => 'Blood Group', 'value' => $latest->blood_group ?? '—'],
                        ['icon' => 'bi-rulers',          'color' => 'primary', 'label' => 'Height (cm)', 'value' => $latest->height ? $latest->height . ' cm' : '—'],
                        ['icon' => 'bi-speedometer2',    'color' => 'warning', 'label' => 'Weight (kg)', 'value' => $latest->weight ? $latest->weight . ' kg' : '—'],
                        ['icon' => 'bi-heart-pulse-fill','color' => 'success', 'label' => 'BMI Status',  'value' => $latest->bmi ? $latest->bmiStatus : '—'],
                    ] as $stat)
                    <div class="col-6 col-md-3">
                        <div class="card text-center">
                            <div class="card-body py-3">
                                <div class="rounded-circle bg-{{ $stat['color'] }} bg-opacity-10 text-{{ $stat['color'] }} d-inline-flex align-items-center justify-content-center mb-2" style="width:46px;height:46px;font-size:1.1rem;">
                                    <i class="bi {{ $stat['icon'] }}"></i>
                                </div>
                                <div class="fw-bold text-dark fs-5">{{ $stat['value'] }}</div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- ── LATEST RECORD DETAIL ───────────────────────────────────── --}}
                <div class="row g-4 mb-4">

                    {{-- Physical Measurements --}}
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:.9rem;flex-shrink:0;">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <span class="fw-bold">Physical Measurements</span>
                                @if($latest->examined_date)
                                <span class="badge bg-secondary ms-auto" style="font-size:.68rem;">{{ $latest->examined_date->format('d M Y') }}</span>
                                @endif
                            </div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tbody>
                                        <tr>
                                            <td class="text-muted fw-semibold" style="width:50%"><i class="bi bi-rulers me-1"></i>Height</td>
                                            <td>{{ $latest->height ? $latest->height . ' cm' : '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-speedometer2 me-1"></i>Weight</td>
                                            <td>{{ $latest->weight ? $latest->weight . ' kg' : '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-bar-chart-fill me-1"></i>BMI</td>
                                            <td>
                                                @if($latest->bmi)
                                                    {{ $latest->bmi }}
                                                    @php
                                                        $bmiColor = match($latest->bmiStatus) {
                                                            'Underweight' => 'info',
                                                            'Normal'      => 'success',
                                                            'Overweight'  => 'warning',
                                                            default       => 'danger',
                                                        };
                                                    @endphp
                                                    <span class="badge bg-{{ $bmiColor }} ms-1">{{ $latest->bmiStatus }}</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-eye-fill me-1"></i>Vision (L/R)</td>
                                            <td>{{ $latest->vision_left ?? '—' }} / {{ $latest->vision_right ?? '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-soundwave me-1"></i>Hearing (L/R)</td>
                                            <td>{{ $latest->hearing_left ?? '—' }} / {{ $latest->hearing_right ?? '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold"><i class="bi bi-emoji-smile me-1"></i>Dental Status</td>
                                            <td>{{ $latest->dental_status ?? '—' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Medical Info --}}
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:.9rem;flex-shrink:0;">
                                    <i class="bi bi-clipboard2-pulse-fill"></i>
                                </div>
                                <span class="fw-bold">Medical Information</span>
                            </div>
                            <div class="card-body">
                                @if($latest->allergies)
                                <div class="mb-3">
                                    <div class="text-muted fw-semibold small mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>Allergies</div>
                                    <div class="p-2 rounded-2" style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.15);">
                                        <span class="small">{{ $latest->allergies }}</span>
                                    </div>
                                </div>
                                @endif

                                @if($latest->chronic_conditions)
                                <div class="mb-3">
                                    <div class="text-muted fw-semibold small mb-1"><i class="bi bi-heart-pulse text-danger me-1"></i>Chronic Conditions</div>
                                    <div class="p-2 rounded-2" style="background:rgba(239,68,68,.07);border:1px solid rgba(239,68,68,.15);">
                                        <span class="small">{{ $latest->chronic_conditions }}</span>
                                    </div>
                                </div>
                                @endif

                                @if($latest->physical_disability)
                                <div class="mb-3">
                                    <div class="text-muted fw-semibold small mb-1"><i class="bi bi-accessibility me-1"></i>Physical Disability</div>
                                    <div class="p-2 rounded-2" style="background:rgba(107,114,128,.08);border:1px solid rgba(107,114,128,.15);">
                                        <span class="small">{{ $latest->physical_disability }}</span>
                                    </div>
                                </div>
                                @endif

                                @if(!$latest->allergies && !$latest->chronic_conditions && !$latest->physical_disability)
                                <div class="text-center py-3">
                                    <i class="bi bi-check-circle-fill text-success d-block mb-2" style="font-size:2rem;"></i>
                                    <div class="fw-semibold small text-muted">No medical concerns recorded</div>
                                </div>
                                @endif

                                @if($latest->notes)
                                <div class="mt-2">
                                    <div class="text-muted fw-semibold small mb-1"><i class="bi bi-journal-text me-1"></i>Notes</div>
                                    <div class="small text-muted">{{ $latest->notes }}</div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Emergency Contact --}}
                @if($latest->emergency_contact_name || $latest->emergency_contact_phone)
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:.9rem;flex-shrink:0;">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <span class="fw-bold">Emergency Contact</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <div class="text-muted small fw-semibold mb-1">Name</div>
                                <div class="fw-bold">{{ $latest->emergency_contact_name ?? '—' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small fw-semibold mb-1">Relation</div>
                                <div>{{ $latest->emergency_contact_relation ?? '—' }}</div>
                            </div>
                            <div class="col-md-4">
                                @if($latest->emergency_contact_phone)
                                <a href="tel:{{ $latest->emergency_contact_phone }}" class="btn btn-success w-100">
                                    <i class="bi bi-telephone-fill me-2"></i>{{ $latest->emergency_contact_phone }}
                                </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- All Records History --}}
                @if($records->count() > 1)
                <div class="card">
                    <div class="card-header fw-bold"><i class="bi bi-clock-history me-2"></i>Examination History</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="vs-table-head">
                                        <th class="ps-3">Date</th>
                                        <th>Height</th>
                                        <th>Weight</th>
                                        <th>BMI</th>
                                        <th>Status</th>
                                        <th class="pe-3">Examined By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($records as $rec)
                                    <tr>
                                        <td class="ps-3 small fw-semibold">{{ $rec->examined_date ? $rec->examined_date->format('d M Y') : '—' }}</td>
                                        <td class="small">{{ $rec->height ? $rec->height . ' cm' : '—' }}</td>
                                        <td class="small">{{ $rec->weight ? $rec->weight . ' kg' : '—' }}</td>
                                        <td class="small">{{ $rec->bmi ?? '—' }}</td>
                                        <td>
                                            @if($rec->bmi)
                                            @php $s = $rec->bmiStatus; $sc = match($s) { 'Normal' => 'success', 'Underweight' => 'info', 'Overweight' => 'warning', default => 'danger' }; @endphp
                                            <span class="badge bg-{{ $sc }}">{{ $s }}</span>
                                            @else
                                            <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                        <td class="pe-3 small text-muted">{{ $rec->examiner?->name ?? '—' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

            @else
                {{-- ── NO RECORDS ──────────────────────────────────────────── --}}
                <div class="card">
                    <div class="card-body text-center py-5">
                        <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;font-size:2rem;">
                            <i class="bi bi-heart-pulse text-muted"></i>
                        </div>
                        <h5 class="fw-bold text-dark">No Health Records Found</h5>
                        <p class="text-muted mb-0">Your health records will appear here once the school nurse completes your examination.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

@endsection
