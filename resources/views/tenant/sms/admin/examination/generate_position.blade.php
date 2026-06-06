@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h4 class="mb-4 fw-semibold text-dark"><i class="bi bi-people-fill text-danger me-2"></i>Generate Position</h4></div></div>
        <div class="app-content"><div class="container-fluid"><x-alert />
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3"><strong>Select Ground</strong></div>
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Exam</label>
                            <select name="exam_id" class="form-select">
                                @foreach($getExam as $exam)
                                    <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-8">
                            @include('tenant.sms.admin._partials.he_filter', [
                                'heClasses'  => $getClass,
                                'hePrograms' => $programs ?? collect(),
                                'heBatches'  => $heBatches ?? collect(),
                            ])
                            <script>
                            function heOnClassChange(classId) {
                                const $section = $('#position_section_id').html('<option value="">Loading…</option>');
                                if (!classId) { $section.html('<option value="">All Sections</option>'); return; }
                                $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                                    let html = '<option value="">All Sections</option>';
                                    rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                                    $section.html(html);
                                });
                            }
                            </script>
                        </div>
                        <div class="col-md-3 he-k12-field">
                            <label class="form-label small fw-semibold text-secondary">Section</label>
                            <select name="section_id" id="position_section_id" class="form-select"><option value="">All Sections</option></select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-danger w-100"><i class="bi bi-funnel-fill me-1"></i>Filter</button></div>
                    </form>
                </div>
            </div>
            {{-- Generate Button (only when exam + class are selected) --}}
            @if(request('exam_id') && request('class_id'))
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div>
                        <strong>Generate / Refresh Ranks</strong>
                        <div class="text-muted small">Calculates class rank, section rank, pass/fail, GPA for all students in the selected class.</div>
                    </div>
                    <form method="POST" action="{{ route('admin.examination.generate-position.run') }}" onsubmit="return confirm('This will recalculate all positions for this class. Continue?')">
                        @csrf
                        <input type="hidden" name="exam_id" value="{{ request('exam_id') }}">
                        <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                        <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                        <button type="submit" class="btn btn-danger px-4 fw-semibold">
                            <i class="bi bi-trophy-fill me-2"></i>Generate Positions
                        </button>
                    </form>
                </div>
            </div>
            @endif

            {{-- Position Results Table --}}
            @if($positions !== null)
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                    <strong><i class="bi bi-trophy-fill text-warning me-2"></i>Class Rankings — {{ $positions->count() }} student(s)</strong>
                    <span class="text-muted small">Ranks update automatically when marks change and you regenerate.</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Rank</th>
                                    <th>Student</th>
                                    <th>Adm. No.</th>
                                    <th class="text-center">Obtained</th>
                                    <th class="text-center">Full Marks</th>
                                    <th class="text-center">%</th>
                                    <th class="text-center">GPA</th>
                                    <th class="text-center">Grade</th>
                                    <th class="text-center">Status</th>
                                    @if(request('section_id') == null)
                                    <th class="text-center">Section Rank</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($positions as $pos)
                                <tr>
                                    <td class="ps-4">
                                        @if($pos->is_absent)
                                            <span class="badge bg-secondary">AB</span>
                                        @elseif($pos->class_rank)
                                            <span class="fw-bold fs-5 text-{{ $pos->class_rank <= 3 ? 'warning' : 'dark' }}">
                                                {{ $pos->class_rank }}
                                                @if($pos->class_rank == 1) 🥇 @elseif($pos->class_rank == 2) 🥈 @elseif($pos->class_rank == 3) 🥉 @endif
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="fw-semibold">{{ $pos->name }} {{ $pos->last_name }}</td>
                                    <td class="text-muted small">{{ $pos->admission_number }}</td>
                                    <td class="text-center">{{ number_format($pos->total_obtained, 1) }}</td>
                                    <td class="text-center text-muted">{{ number_format($pos->total_full_marks, 0) }}</td>
                                    <td class="text-center fw-semibold">{{ number_format($pos->percentage, 1) }}%</td>
                                    <td class="text-center">{{ $pos->gpa ?? '—' }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $pos->overall_grade === 'A+' || $pos->overall_grade === 'A' ? 'bg-success' : ($pos->is_pass ? 'bg-primary' : 'bg-danger') }}">
                                            {{ $pos->overall_grade ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($pos->is_absent)
                                            <span class="badge bg-secondary">Absent</span>
                                        @elseif($pos->is_pass)
                                            <span class="badge bg-success">Pass</span>
                                        @else
                                            <span class="badge bg-danger">Fail ({{ $pos->failed_subjects }} sub.)</span>
                                        @endif
                                    </td>
                                    @if(request('section_id') == null)
                                    <td class="text-center text-muted">{{ $pos->section_rank ?? '—' }}</td>
                                    @endif
                                </tr>
                                @empty
                                <tr><td colspan="10" class="text-center py-5 text-muted">No positions generated yet. Click "Generate Positions" above.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @else
            <div class="alert alert-info mt-3">
                <i class="bi bi-info-circle me-2"></i>
                Select an Exam and Class above, then click <strong>Filter</strong> to view existing positions, or <strong>Generate Positions</strong> to calculate ranks.
            </div>
            @endif
        </div></div>
    </main>
@endsection

@section('script')
    <script>
        $('#position_class_id').on('change', function() {
            const classId = $(this).val();
            const $section = $('#position_section_id').html('<option value="">Loading…</option>');
            if (!classId) {
                $section.html('<option value="">All Sections</option>');
                return;
            }
            $.get('{{ route('admin.examination.ajax.sections') }}', { class_id: classId }, function(rows) {
                let html = '<option value="">All Sections</option>';
                rows.forEach(row => html += `<option value="${row.id}">Section ${row.name}</option>`);
                $section.html(html);
            });
        });
    </script>
@endsection
