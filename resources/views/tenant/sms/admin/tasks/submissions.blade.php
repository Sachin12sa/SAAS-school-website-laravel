@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="$type === 'assignment' ? $meta['single'] . ' Submissions' : 'Homework Completion Checklist'" :subtitle="$task ? ($task->title ?: $meta['single']) : ($type === 'assignment' ? 'Review submitted work, marks, and feedback.' : 'Track daily completion without grading it into marks.')" :icon="$meta['icon']">
        <x-slot:actions>
            <a href="{{ $type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework') }}"
                class="btn btn-outline-success"><i class="bi bi-arrow-left me-1"></i>Back</a>
            @if ($type === 'homework' && $task)
                <form method="POST" action="{{ url('admin/homework/homework/' . $task->id . '/check-all') }}">
                    @csrf
                    <input type="hidden" name="status" value="completed">
                    <button class="btn btn-success"><i class="bi bi-check-all me-1"></i>Mark All Completed</button>
                </form>
                <form method="POST" action="{{ url('admin/homework/homework/' . $task->id . '/check-all') }}">
                    @csrf
                    <input type="hidden" name="status" value="incomplete">
                    <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Mark All Incomplete</button>
                </form>
            @endif
        </x-slot:actions>

        <x-operations.panel title="Submitted Work" icon="bi-check2-circle" padding="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>{{ $meta['single'] }}</th>
                            <th>{{ $type === 'assignment' ? 'Submitted' : 'Checked On' }}</th>
                            <th>File</th>
                            <th>{{ $type === 'assignment' ? 'Marks / Feedback' : 'Completion' }}</th>
                            <th class="text-end pe-4">{{ $type === 'assignment' ? 'Evaluate' : 'Update' }}</th>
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
                                <td>{{ ($type === 'assignment' ? $submission->created_at : $submission->evaluated_at)?->format('d M Y') ?? '-' }}</td>
                                <td>
                                    @if ($type === 'assignment')
                                        <x-tasks.file-link :file="$submission->document_file" />
                                    @else
                                        <span class="small text-muted">Notebook check</span>
                                    @endif
                                </td>
                                <td>
                                    <x-tasks.status-badge :status="$submission->status" />
                                    @if ($type === 'assignment')
                                        <div class="small mt-2">
                                            Marks: <strong>{{ $submission->marks ?? '-' }}</strong>
                                            @if ($submission->max_marks)
                                                / {{ $submission->max_marks }}
                                            @endif
                                        </div>
                                    @endif
                                    @if ($submission->feedback)
                                        <div class="small text-muted">{{ Str::limit($submission->feedback, 80) }}</div>
                                    @endif
                                </td>
                                <td class="text-end pe-4" style="min-width:330px;">
                                    <form method="POST" action="{{ url('admin/' . ($type === 'assignment' ? 'assignments' : 'homework/homework') . '/submissions/' . $submission->id . '/evaluate') }}"
                                        class="row g-2 justify-content-end">
                                        @csrf
                                        @if ($type === 'assignment')
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="marks" class="form-control form-control-sm"
                                                value="{{ $submission->marks }}" placeholder="Marks">
                                        </div>
                                        @endif
                                        <div class="col-4">
                                            <select name="status" class="form-select form-select-sm">
                                                @foreach (($type === 'assignment'
                                                    ? ['submitted' => 'Submitted', 'reviewed' => 'Reviewed', 'accepted' => 'Accepted', 'needs_revision' => 'Needs revision']
                                                    : ['pending' => 'Pending', 'completed' => 'Completed', 'incomplete' => 'Incomplete']) as $key => $label)
                                                    <option value="{{ $key }}" @selected($submission->status === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="{{ $type === 'assignment' ? 'col-4' : 'col-7' }}">
                                            <input type="text" name="feedback" class="form-control form-control-sm"
                                                value="{{ $submission->feedback }}" placeholder="{{ $type === 'assignment' ? 'Feedback' : 'Optional note' }}">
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
