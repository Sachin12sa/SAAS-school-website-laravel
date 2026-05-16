@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="$student->name . ' - ' . $meta['plural']" :subtitle="$type === 'assignment' ? 'Track graded work, files, and submission deadlines.' : 'Daily homework diary so parents can follow routine practice.'" :icon="$meta['icon']">
        @if ($type === 'assignment')
            <x-slot:actions>
                <a href="{{ url('parent/my_student/submitted_assignments/' . $student->id) }}"
                    class="btn btn-outline-success">
                    <i class="bi bi-check2-square me-1"></i>Submitted
                </a>
            </x-slot:actions>
        @endif

        <x-operations.panel title="Pending {{ $meta['plural'] }}" icon="bi-list-task" padding="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Title</th>
                            <th>Subject</th>
                            <th>Due Date</th>
                            <th>{{ $type === 'assignment' ? 'Marks' : 'Type' }}</th>
                            <th>Status</th>
                            <th class="text-end pe-4">File</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tasks as $task)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $task->title ?: $meta['single'] }}</div>
                                    <div class="small text-muted">{{ Str::limit(strip_tags($task->description), 80) }}</div>
                                </td>
                                <td>{{ $task->subject_name }}</td>
                                <td>{{ date('d M Y', strtotime($task->submission_date)) }}</td>
                                <td>{{ $type === 'assignment' ? ($task->max_marks ?: '-') : 'Daily practice' }}</td>
                                <td><x-tasks.status-badge :date="$task->submission_date" /></td>
                                <td class="text-end pe-4"><x-tasks.file-link :file="$task->document_file" label="Instructions" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">No {{ strtolower($meta['plural']) }} assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $tasks->links() }}</div>
        </x-operations.panel>
    </x-operations.page>
@endsection
