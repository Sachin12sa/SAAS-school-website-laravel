@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="$meta['plural']" :subtitle="$type === 'assignment' ? 'Formal assessment tasks with marks, files, submissions, and gradebook-ready results.' : 'Daily homework diary entries for routine practice and quick teacher checking.'" :icon="$meta['icon']">
        <x-slot:actions>
            <x-tasks.tabs :active="$type" />
            <a href="{{ $type === 'assignment' ? url('admin/assignments/create') : url('admin/homework/homework/add') }}"
                class="btn btn-success">
                <i class="bi bi-plus-circle me-1"></i>Create {{ $meta['single'] }}
            </a>
        </x-slot:actions>

        <x-operations.panel title="Filter {{ $meta['plural'] }}" icon="bi-funnel-fill">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Class</label>
                    <input type="text" name="class_name" value="{{ request('class_name') }}" class="form-control"
                        placeholder="Search class">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject_name" value="{{ request('subject_name') }}" class="form-control"
                        placeholder="Search subject">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Given Date</label>
                    <input type="date" name="homework_date" value="{{ request('homework_date') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="submission_date" value="{{ request('submission_date') }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-success flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ $type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework') }}"
                        class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                </div>
            </form>
        </x-operations.panel>

        <x-operations.panel title="{{ $meta['single'] }} Records" icon="bi-table" padding="p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Title</th>
                            <th>Class / Section</th>
                            <th>Subject</th>
                            <th>Dates</th>
                            <th>{{ $type === 'assignment' ? 'Marks' : 'Checking' }}</th>
                            <th>Status</th>
                            <th>File</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tasks as $task)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $task->title ?: $meta['single'] }}</div>
                                    <div class="small text-muted">{{ Str::limit(strip_tags($task->description), 70) }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $task->class_name }}</div>
                                    <div class="small text-muted">{{ $task->class_section_name ? 'Section ' . $task->class_section_name : 'All sections' }}</div>
                                </td>
                                <td>{{ $task->subject_name }}</td>
                                <td>
                                    <div class="small">Given: {{ $task->homework_date ? date('d M Y', strtotime($task->homework_date)) : '-' }}</div>
                                    <div class="small text-muted">Due: {{ $task->submission_date ? date('d M Y', strtotime($task->submission_date)) : '-' }}</div>
                                </td>
                                <td>
                                    @if ($type === 'assignment')
                                        <strong>{{ (int) $task->max_marks }}</strong>
                                        <span class="small text-muted">marks</span>
                                    @else
                                        <span class="small text-muted">Completed / Incomplete</span>
                                    @endif
                                </td>
                                <td><x-tasks.status-badge :date="$task->submission_date" /></td>
                                <td><x-tasks.file-link :file="$task->document_file" /></td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <a href="{{ $type === 'assignment' ? url('admin/assignments/' . $task->id . '/submissions') : url('admin/homework/homework/submitted/' . $task->id) }}"
                                            class="btn btn-sm btn-outline-success">
                                            <i class="bi {{ $type === 'assignment' ? 'bi-check2-circle' : 'bi-ui-checks-grid' }}"></i>
                                        </a>
                                        <a href="{{ $type === 'assignment' ? url('admin/assignments/' . $task->id . '/edit') : url('admin/homework/homework/edit/' . $task->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                            action="{{ $type === 'assignment' ? url('admin/assignments/' . $task->id) : url('admin/homework/homework/delete/' . $task->id) }}"
                                            onsubmit="return confirm('Delete this {{ strtolower($meta['single']) }}?')">
                                            @csrf
                                            @if ($type === 'assignment')
                                                @method('DELETE')
                                            @endif
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="bi {{ $meta['icon'] }} d-block text-muted mb-2" style="font-size:2.4rem;"></i>
                                    <div class="fw-bold">No {{ strtolower($meta['plural']) }} found</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center p-3">
                <span class="text-muted small">Showing {{ $tasks->firstItem() ?? 0 }}-{{ $tasks->lastItem() ?? 0 }} of {{ $tasks->total() }}</span>
                {{ $tasks->links() }}
            </div>
        </x-operations.panel>
    </x-operations.page>
@endsection
