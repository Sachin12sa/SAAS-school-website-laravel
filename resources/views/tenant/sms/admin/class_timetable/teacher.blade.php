@extends('tenant.sms.layouts.app')

@php
    $teacherName = $selectedTeacher ? trim($selectedTeacher->name.' '.($selectedTeacher->last_name ?? '')) : null;

    // Deterministic soft colour per subject so the same subject always looks the same.
    $palette = [
        ['#e0f2fe', '#0369a1'], ['#dcfce7', '#15803d'], ['#fef3c7', '#b45309'],
        ['#fae8ff', '#a21caf'], ['#ffe4e6', '#be123c'], ['#e0e7ff', '#4338ca'],
        ['#d1fae5', '#047857'], ['#fee2e2', '#b91c1c'], ['#ede9fe', '#6d28d9'],
        ['#cffafe', '#0e7490'],
    ];
    $colorFor = function ($name) use ($palette) {
        if (! $name) return ['#f1f5f9', '#475569'];
        return $palette[abs(crc32($name)) % count($palette)];
    };

    $fmt = fn ($hm) => \Carbon\Carbon::createFromFormat('H:i', $hm)->format('h:i A');

    $mins = $summary['minutes'] ?? 0;
    $hoursLabel = intdiv($mins, 60).'h'.($mins % 60 ? ' '.($mins % 60).'m' : '');
@endphp

@section('style')
<style>
    #teacher-timetable-page .tt-stat {
        border: 1px solid var(--vs-border, #e5e7eb);
        border-radius: 14px;
        padding: .85rem 1rem;
        background: var(--vs-card, #fff);
    }
    #teacher-timetable-page .tt-stat .v { font-size: 1.45rem; font-weight: 700; line-height: 1; }
    #teacher-timetable-page .tt-stat .l { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--vs-text-muted, #6b7280); }

    #teacher-timetable-page .tt-grid { border-collapse: separate; border-spacing: 0; width: 100%; }
    #teacher-timetable-page .tt-grid th,
    #teacher-timetable-page .tt-grid td {
        border: 1px solid var(--vs-border, #e5e7eb);
        padding: 0;
        vertical-align: top;
    }
    #teacher-timetable-page .tt-grid thead th {
        background: var(--vs-bg-soft, #f8fafc);
        color: var(--vs-text, #111827);
        font-weight: 600;
        text-align: center;
        padding: .6rem .5rem;
        position: sticky; top: 0; z-index: 2;
    }
    #teacher-timetable-page .tt-grid .tt-time {
        background: var(--vs-bg-soft, #f8fafc);
        font-weight: 600;
        white-space: nowrap;
        text-align: center;
        padding: .55rem .6rem;
        font-size: .8rem;
        color: var(--vs-text, #111827);
        min-width: 110px;
    }
    #teacher-timetable-page .tt-cell { min-width: 150px; height: 100%; }
    #teacher-timetable-page .tt-chip {
        margin: 5px;
        padding: .5rem .6rem;
        border-radius: 10px;
        border-left: 4px solid currentColor;
    }
    #teacher-timetable-page .tt-chip .s { font-weight: 700; font-size: .85rem; line-height: 1.15; }
    #teacher-timetable-page .tt-chip .m { font-size: .72rem; opacity: .85; margin-top: 2px; }
    #teacher-timetable-page .tt-free {
        height: 100%; min-height: 46px;
        display: flex; align-items: center; justify-content: center;
        color: var(--vs-text-muted, #cbd5e1); font-size: .72rem;
    }

    @media print {
        .app-sidebar, .app-header, .no-print, .app-content-header form { display: none !important; }
        .app-main, .app-content, .container-fluid { margin: 0 !important; padding: 0 !important; }
        #teacher-timetable-page .tt-grid th, #teacher-timetable-page .tt-grid td { border-color: #cbd5e1 !important; }
        #teacher-timetable-page .tt-chip { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        a[href]:after { content: ''; }
    }
</style>
@endsection

@section('content')
<main class="app-main" id="teacher-timetable-page">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-person-video3"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold">Teacher Timetable</h4>
                            <span class="text-muted small">Weekly schedule at a glance — generated from the class timetable.</span>
                        </div>
                    </div>
                </div>
                <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
                    <a href="{{ route('admin.class-timetables.index') }}" class="btn btn-outline-secondary no-print">
                        <i class="bi bi-calendar3-week me-1"></i>Class Timetable
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4 no-print">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.class-timetables.teacher') }}" class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <x-form-select
                                name="teacher_id"
                                label="Teacher"
                                :options="$getTeacher"
                                :selected="request('teacher_id')"
                                placeholder="Select teacher"
                                required
                            />
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel-fill me-1"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            @if(! $selectedTeacher)
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-person-badge d-block mb-2" style="font-size:2.6rem;opacity:.3"></i>
                        <p class="mb-0 fw-semibold">Select a teacher to view their weekly timetable.</p>
                        <p class="small mb-0">Use the filter above.</p>
                    </div>
                </div>
            @elseif(($summary['periods'] ?? 0) === 0)
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-calendar-x d-block mb-2" style="font-size:2.6rem;opacity:.3"></i>
                        <p class="mb-0 fw-semibold">{{ $teacherName }} has no periods scheduled yet.</p>
                        <p class="small mb-0">Assign them to periods from the Class Timetable screen.</p>
                    </div>
                </div>
            @else
                {{-- Summary --}}
                <div class="row g-3 mb-4">
                    @foreach([
                        ['Periods / week', $summary['periods'], 'bi-collection'],
                        ['Teaching time', $hoursLabel, 'bi-clock-history'],
                        ['Subjects', $summary['subjects'], 'bi-book'],
                        ['Classes', $summary['classes'], 'bi-mortarboard'],
                        ['Active days', $summary['days_active'], 'bi-calendar-week'],
                        ['Busiest day', $summary['busiest_day'] ?? '—', 'bi-graph-up-arrow'],
                    ] as [$label, $value, $icon])
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="tt-stat h-100 d-flex align-items-center gap-2">
                                <i class="bi {{ $icon }} text-primary fs-5"></i>
                                <div>
                                    <div class="v">{{ $value }}</div>
                                    <div class="l">{{ $label }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h6 class="mb-0 fw-semibold">
                            <i class="bi bi-table me-2 text-primary"></i>{{ $teacherName }}
                        </h6>
                        <div class="btn-group btn-group-sm no-print" role="group">
                            <button onclick="window.print()" class="btn btn-outline-secondary">
                                <i class="bi bi-printer me-1"></i>Print
                            </button>
                            <a href="{{ route('admin.class-timetables.teacher.export', ['teacher_id' => $selectedTeacher->id, 'format' => 'pdf']) }}"
                               class="btn btn-outline-danger">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                            </a>
                            <a href="{{ route('admin.class-timetables.teacher.export', ['teacher_id' => $selectedTeacher->id, 'format' => 'excel']) }}"
                               class="btn btn-outline-success">
                                <i class="bi bi-file-earmark-excel me-1"></i>Excel
                            </a>
                            <a href="{{ route('admin.class-timetables.teacher.export', ['teacher_id' => $selectedTeacher->id, 'format' => 'csv']) }}"
                               class="btn btn-outline-primary">
                                <i class="bi bi-filetype-csv me-1"></i>CSV
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="tt-grid">
                                <thead>
                                    <tr>
                                        <th class="tt-time">Time</th>
                                        @foreach($getWeeks as $week)
                                            <th>{{ $week->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($timeRows as $row)
                                        <tr>
                                            <td class="tt-time">
                                                {{ $fmt($row['start']) }}<br>
                                                <span class="text-muted">{{ $fmt($row['end']) }}</span>
                                            </td>
                                            @foreach($getWeeks as $week)
                                                @php $cellSlots = $grid[$row['key']][$week->id] ?? []; @endphp
                                                <td class="tt-cell">
                                                    @forelse($cellSlots as $slot)
                                                        @php [$bg, $fg] = $colorFor($slot->subject_name); @endphp
                                                        <div class="tt-chip" style="background:{{ $bg }};color:{{ $fg }};">
                                                            <div class="s">{{ $slot->subject_name }}</div>
                                                            <div class="m">
                                                                {{ $slot->class_name }}{{ $slot->section_name ? ' · Sec '.$slot->section_name : '' }}
                                                                @if($slot->room_number)<br><i class="bi bi-geo-alt"></i> {{ $slot->room_number }}@endif
                                                            </div>
                                                        </div>
                                                    @empty
                                                        <div class="tt-free">—</div>
                                                    @endforelse
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</main>
@endsection
