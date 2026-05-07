@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="$student->name . ' - Submitted ' . $meta['plural']" subtitle="Review submitted work, marks, and feedback." :icon="$meta['icon']">
        <x-slot:actions>
            <a href="{{ url('parent/my_student/' . ($type === 'assignment' ? 'assignments' : 'homework') . '/' . $student->id) }}"
                class="btn btn-outline-success"><i class="bi bi-arrow-left me-1"></i>Pending</a>
        </x-slot:actions>

        <x-operations.panel title="Submitted {{ $meta['plural'] }}" icon="bi-check2-square" padding="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Title</th>
                            <th>Subject</th>
                            <th>Submitted</th>
                            <th>Marks</th>
                            <th>Status</th>
                            <th>Feedback</th>
                            <th class="text-end pe-4">File</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($submissions as $submission)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $submission->title ?: $meta['single'] }}</div>
                                    <div class="small text-muted">Due {{ date('d M Y', strtotime($submission->submission_date)) }}</div>
                                </td>
                                <td>{{ $submission->subject_name }}</td>
                                <td>{{ $submission->created_at?->format('d M Y') }}</td>
                                <td>{{ $submission->marks ?? '-' }} @if($submission->max_marks)/ {{ $submission->max_marks }}@endif</td>
                                <td><x-tasks.status-badge :status="$submission->status" /></td>
                                <td class="small text-muted">{{ $submission->feedback ?: '-' }}</td>
                                <td class="text-end pe-4"><x-tasks.file-link :file="$submission->document_file" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-5 text-muted">No submissions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $submissions->links() }}</div>
        </x-operations.panel>
    </x-operations.page>
@endsection
