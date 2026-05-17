@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Timetable View'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar3-week me-2 text-primary"></i>
                @if($section)
                    {{ $section->program->name ?? '' }} · {{ $section->programLevel->label ?? '' }} · {{ $section->name }}
                @else
                    Select a Section
                @endif
            </h4>
            @if($section)
            <p class="text-muted small mb-0">Batch: {{ $section->batch->name ?? '—' }}</p>
            @endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ url('admin/higher-ed/timetable') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil-square me-1"></i>Manage
            </a>
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i>Print
            </button>
        </div>
    </div>

    {{-- Section selector --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary mb-1">Select Section</label>
                    <select name="section_id" class="form-select" onchange="this.form.submit()">
                        <option value="">— Choose a section —</option>
                        @foreach($sections as $s)
                            <option value="{{ $s->id }}" {{ $sectionId == $s->id ? 'selected' : '' }}>
                                {{ $s->program->name ?? '' }} › {{ $s->programLevel->label ?? '' }} › {{ $s->name }} ({{ $s->batch->name ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
    </div>

    @if($section && $timetable->isNotEmpty())
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 small">
                <thead class="table-primary">
                    <tr>
                        <th class="text-center" style="width:100px">Time</th>
                        @foreach($weeks as $w)
                            <th class="text-center">{{ $w->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php
                        // Collect all unique time slots
                        $timeSlots = collect();
                        foreach ($timetable as $day => $entries) {
                            foreach ($entries as $e) {
                                $key = substr($e->start_time,0,5).'–'.substr($e->end_time,0,5);
                                $timeSlots[$key] = ['start' => substr($e->start_time,0,5), 'end' => substr($e->end_time,0,5)];
                            }
                        }
                        $timeSlots = $timeSlots->sortBy('start');
                    @endphp
                    @foreach($timeSlots as $slotKey => $slot)
                    <tr>
                        <td class="text-center fw-semibold text-muted small bg-light">
                            {{ $slot['start'] }}<br><span style="font-size:.7rem">{{ $slot['end'] }}</span>
                        </td>
                        @foreach($weeks as $w)
                            @php
                                $match = ($timetable[$w->name] ?? collect())->first(function ($e) use ($slot) {
                                    return substr($e->start_time,0,5) === $slot['start'];
                                });
                            @endphp
                            <td class="text-center">
                                @if($match)
                                    @php
                                        $ltColors = ['lecture'=>'primary','tutorial'=>'info','lab'=>'warning','practical'=>'danger','seminar'=>'secondary'];
                                        $lt = $match->lecture_type ?? 'lecture';
                                    @endphp
                                    <div class="fw-semibold" style="font-size:.82rem">{{ $match->subject_name }}</div>
                                    <div class="text-muted" style="font-size:.72rem">{{ $match->teacher_name }}</div>
                                    <div class="d-flex justify-content-center gap-1 flex-wrap mt-1">
                                        <span class="badge bg-{{ $ltColors[$lt] ?? 'secondary' }} bg-opacity-15 text-{{ $ltColors[$lt] ?? 'secondary' }}" style="font-size:.62rem">{{ ucfirst($lt) }}</span>
                                        @if($match->room)
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.62rem">{{ $match->room }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @elseif($section)
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar-x d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
            No timetable entries for this section yet.
            <a href="{{ url('admin/higher-ed/timetable?section_id='.$section->id.'&program_id='.$section->program_id.'&level_id='.$section->program_level_id.'&batch_id='.$section->batch_id) }}"
               class="btn btn-sm btn-primary mt-3 d-block w-auto mx-auto" style="width:fit-content!important">
                <i class="bi bi-plus-circle me-1"></i>Add Schedule
            </a>
        </div>
    @else
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar3-week d-block mb-3" style="font-size:3rem;opacity:.25"></i>
            <h6 class="fw-semibold">Select a section above to view its timetable</h6>
        </div>
    @endif

</div>
@endsection
