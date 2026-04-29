@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="$meta['single'] . ' Submissions'" :subtitle="$task ? ($task->title ?: $meta['single']) : 'Review submitted work, marks, and feedback.'" :icon="$meta['icon']">
        <x-slot:actions>
            <a href="{{ $type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework') }}"
                class="btn btn-outline-success"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </x-slot:actions>

        <x-operations.panel title="Submitted Work" icon="bi-check2-circle" padding="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>{{ $meta['single'] }}</th>
                            <th>Submitted</th>
                            <th>File</th>
                            <th>Marks / Feedback</th>
                            <th class="text-end pe-4">Evaluate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions as $submission)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ trim($submission->student_name . ' ' . $submission->student_last_name) }}</div>
                                    <div class="small text-muted">{{ $submission->class_name }} / {{ $submission->subject_name }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $submission->title ?: $meta['single'] }}</div>
                                    <div class="small text-muted">Due {{ date('d M Y', strtotime($submission->submission_date)) }}</div>
                                </td>
                                <td>{{ $submission->created_at?->format('d M Y') }}</td>
                                <td><x-tasks.file-link :file="$submission->document_file" /></td>
                                <td>
                                    <x-tasks.status-badge :status="$submission->status" />
                                    <div class="small mt-2">
                                        Marks: <strong>{{ $submission->marks ?? '-' }}</strong>
                                        @if ($submission->max_marks)
                                            / {{ $submission->max_marks }}
                                        @endif
                                    </div>
                                    @if ($submission->feedback)
                                        <div class="small text-muted">{{ Str::limit($submission->feedback, 80) }}</div>
                                    @endif
                                </td>
                                <td class="text-end pe-4" style="min-width:330px;">
                                    <form method="POST" action="{{ url('admin/' . ($type === 'assignment' ? 'assignments' : 'homework/homework') . '/submissions/' . $submission->id . '/evaluate') }}"
                                        class="row g-2 justify-content-end">
                                        @csrf
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="marks" class="form-control form-control-sm"
                                                value="{{ $submission->marks }}" placeholder="Marks">
                                        </div>
                                        <div class="col-4">
                                            <select name="status" class="form-select form-select-sm">
                                                @foreach (['submitted' => 'Submitted', 'reviewed' => 'Reviewed', 'accepted' => 'Accepted', 'needs_revision' => 'Needs revision'] as $key => $label)
                                                    <option value="{{ $key }}" @selected($submission->status === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4">
                                            <input type="text" name="feedback" class="form-control form-control-sm"
                                                value="{{ $submission->feedback }}" placeholder="Feedback">
                                        </div>
                                        <div class="col-1">
                                            <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i></button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No submissions yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $submissions->links() }}</div>
        </x-operations.panel>
    </x-operations.page>
@endsection
