@extends('tenant.sms.layouts.app')

@section('style')
    <style>
        .grade-ledger th,
        .grade-ledger td {
            white-space: nowrap;
            vertical-align: middle;
        }

        html.dark .grade-ledger .table-light th {
            background: rgba(255, 255, 255, .08) !important;
            color: rgba(255, 255, 255, .78) !important;
        }
    </style>
@endsection

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">SEE-Style Grade Sheet</h4>
                        <span class="text-muted small">
                            {{ $exam->name ?? 'Exam' }} · {{ $class->name ?? 'Class' }}
                        </span>
                    </div>
                    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-printer me-1"></i>Print
                    </button>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered grade-ledger mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        @foreach ($subjects as $subject)
                                            <th class="text-center">
                                                {{ $subject->subject_name }}<br>
                                                <small>T/I/G</small>
                                            </th>
                                        @endforeach
                                        <th>GPA</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($students as $student)
                                        @php $studentResults = collect(); @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $student->name }} {{ $student->last_name }}</strong><br>
                                                <small class="text-muted">{{ $student->admission_number }}</small>
                                            </td>
                                            @foreach ($subjects as $subject)
                                                @php
                                                    // Key must match MarksRegisterModel::getRegisterMarks() keyBy: student_id_examScheduleId
                                                    $key = $student->id . '_' . ($subject->exam_schedule_id ?? $subject->id);
                                                    $mark = $marks[$key] ?? null;
                                                    $result = $grader->gradeSubject(
                                                        (float) ($mark->theory_obtained ?? ($mark->exam ?? 0)),
                                                        (float) ($mark->practical_obtained ?? ($mark->test_work ?? 0)),
                                                        (float) ($subject->theory_full_marks ?? 75),
                                                        (float) ($subject->practical_full_marks ?? 25),
                                                        (float) (($subject->theory_credit_hour ?? 0) +
                                                        ($subject->practical_credit_hour ?? 0) ?:
                                                        $subject->credit_hour ?? 4),
                                                        (bool) ($mark->is_absent ?? false),
                                                        (float) ($subject->theory_pass_marks ??
                                                            ($subject->theory_full_marks ?? 75) * 0.35),
                                                        (float) ($subject->practical_pass_marks ??
                                                            ($subject->practical_full_marks ?? 25) * 0.4),
                                                    );
                                                    $studentResults->push($result);
                                                @endphp
                                                <td class="text-center">
                                                    {{ $mark->theory_obtained ?? ($mark->exam ?? 0) }}/{{ $mark->practical_obtained ?? ($mark->test_work ?? 0) }}
                                                    <br>
                                                    <span
                                                        class="badge {{ $result['passed'] ? 'bg-success' : 'bg-danger' }}">
                                                        {{ $result['letter_grade'] }}
                                                    </span>
                                                </td>
                                            @endforeach
                                            @php $gpa = $grader->calculateGpa($studentResults); @endphp
                                            <td class="fw-bold">
                                                {{ $gpa['status'] === 'NG' ? 'NG' : number_format($gpa['gpa'], 2) }}</td>
                                            <td>
                                                <span
                                                    class="badge {{ $gpa['status'] === 'NG' ? 'bg-danger' : 'bg-success' }}">
                                                    {{ $gpa['status'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
