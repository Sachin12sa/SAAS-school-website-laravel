@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .annex3 { border: 1.5px solid #111; }
    .annex3 th, .annex3 td { border: 1px solid #111 !important; font-size: .78rem; padding: .35rem .45rem; vertical-align: middle; }
    .annex3 thead th { text-align: center; font-weight: 700; background: #fff; }
    .annex3 .num { text-align: center; width: 2.4rem; }
    .annex3 .rating { text-align: center; width: 3.4rem; font-weight: 800; }
    .annex3 .datec { text-align: center; width: 5.6rem; white-space: nowrap; }
    .a3-head { font-size: .85rem; }
    .a3-formula { font-size: .8rem; }
    .a3-formula .frac { display: inline-block; text-align: center; vertical-align: middle; margin: 0 .3rem; }
    .a3-formula .frac .top { border-bottom: 1px solid #111; padding: 0 .3rem; display: block; }
    @media print {
        .no-print, .app-sidebar, .app-header, .app-content-header { display: none !important; }
        .annex3 th, .annex3 td { font-size: 11px; }
        .card { border: 0 !important; box-shadow: none !important; }
    }
    html.dark .annex3 th, html.dark .annex3 td { border-color: rgba(255,255,255,.4) !important; }
    html.dark .annex3 thead th { background: transparent; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header no-print"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-journal-check text-danger me-2"></i>Unit Record Sheet <small class="text-muted fs-6">(अनुसूची ३ — सिकाइ उपलब्धि मूल्याङ्कन अभिलेख)</small></h4>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        {{-- Picker --}}
        <div class="card border-0 shadow-sm mb-4 no-print"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Class</label>
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select class…</option>
                        @foreach($getClass as $c)
                            <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Subject</label>
                    <select name="subject_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select subject…</option>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}" @selected($subjectId == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Student</label>
                    <select name="student_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select student…</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}" @selected($studentId == $st->id)>{{ trim($st->name . ' ' . ($st->last_name ?? '')) }} (Roll {{ $st->roll_number ?? '—' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    @if($result)
                        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
                    @endif
                </div>
            </form>
        </div></div>

        @if($result && $student)
            <div class="card border-0 shadow-sm"><div class="card-body">
                {{-- Sheet header (official format) --}}
                <div class="d-flex flex-wrap justify-content-between a3-head mb-3">
                    <span><strong>कक्षा :</strong> {{ $getClass->firstWhere('id', $classId)?->name }}</span>
                    <span><strong>विषय :</strong> {{ $subjects->firstWhere('id', $subjectId)?->name }}</span>
                    <span><strong>विद्यार्थीको नाम :</strong> {{ trim($student->name . ' ' . ($student->last_name ?? '')) }}</span>
                    <span><strong>रोल नम्बर :</strong> {{ $student->roll_number ?? '—' }}</span>
                </div>

                {{-- Subject summary --}}
                <div class="alert alert-light border d-flex flex-wrap gap-4 py-2 no-print">
                    <span><strong>{{ $result['assessed'] }}</strong>/{{ $result['total'] }} indicators assessed</span>
                    <span>Subject achievement: <strong>{{ $result['percent'] !== null ? $result['percent'] . '%' : '—' }}</strong></span>
                    @if($result['grade'])
                        <span>Grade: <strong>{{ $result['grade']['letter'] }}</strong> (GPA {{ number_format($result['grade']['gpa'], 1) }}) — {{ $result['grade']['remark'] }}</span>
                    @endif
                </div>

                @foreach($result['units'] as $u)
                    <div class="mb-4">
                        <div class="fw-semibold mb-1">{{ $u['unit']->content_domain ? $u['unit']->content_domain . ': ' : '' }}{{ $u['unit']->title }}</div>
                        <table class="table mb-1 annex3">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="num">क्र.स.</th>
                                    <th rowspan="2" style="width:7.5rem">विषयवस्तु</th>
                                    <th rowspan="2">सिकाइ उपलब्धि सूचक</th>
                                    <th colspan="2">नियमित पठनपाठनपछिको मूल्याङ्कन</th>
                                    <th colspan="2">थप सहायतापछिको मूल्याङ्कन</th>
                                    <th rowspan="2" style="width:6rem">कैफियत</th>
                                </tr>
                                <tr>
                                    <th class="datec">मिति</th><th class="rating">अङ्कन</th>
                                    <th class="datec">मिति</th><th class="rating">अङ्कन</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($u['rows'] as $row)
                                @php $a = $row['assessment']; @endphp
                                <tr>
                                    <td class="num">{{ $loop->iteration }}</td>
                                    <td>{{ $row['outcome']->content_area }}</td>
                                    <td>{{ $row['outcome']->description }}</td>
                                    <td class="datec">{{ $a?->regular_date ? bs_date($a->regular_date) : '' }}</td>
                                    <td class="rating">{{ $a?->regular_rating }}</td>
                                    <td class="datec">{{ $a?->support_date ? bs_date($a->support_date) : '' }}</td>
                                    <td class="rating">{{ $a?->support_rating }}</td>
                                    <td class="small">{{ $a?->remarks }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="fw-semibold">विषयक्षेत्रगत उपलब्धि</td>
                                    <td colspan="5" class="a3-formula">
                                        उपलब्धि प्रतिशत =
                                        <span class="frac"><span class="top">सिकाइ उपलब्धिको अङ्कको जोड ({{ $u['sum'] }})</span>४ × {{ max($u['assessed'], 1) }}</span>
                                        × १०० = <strong>{{ $u['percent'] !== null ? $u['percent'] . '%' : '—' }}</strong>
                                        @if($u['level'])<span class="ms-2">({{ $u['level'] }})</span>@endif
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endforeach

                <div class="d-flex justify-content-between flex-wrap mt-5 pt-3 a3-head">
                    <span>शिक्षकको दस्तखत ………………………</span>
                    <span>मिति ………………</span>
                    <span>अभिभावकको दस्तखत ………………………</span>
                    <span>मिति ………………</span>
                </div>
            </div></div>
        @elseif($classId && $subjectId)
            <div class="alert alert-info no-print"><i class="bi bi-info-circle me-1"></i>Pick a student to view their unit record sheet.</div>
        @endif
    </div></div>
</main>
@endsection
