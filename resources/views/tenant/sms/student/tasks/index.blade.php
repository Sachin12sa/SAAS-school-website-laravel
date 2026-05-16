@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="'My ' . $meta['plural']" :subtitle="$type === 'assignment' ? 'Formal work waiting for your upload before the deadline.' : 'Your daily homework diary from teachers.'" :icon="$meta['icon']">
        @if ($type === 'assignment')
            <x-slot:actions>
                <a href="{{ $meta['student_submitted'] }}" class="btn btn-outline-success">
                    <i class="bi bi-check2-square me-1"></i>Submitted
                </a>
            </x-slot:actions>
        @endif

        <x-operations.panel title="Filter" icon="bi-funnel-fill">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject_name" value="{{ request('subject_name') }}" class="form-control"
                        placeholder="Search subject">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="submission_date" value="{{ request('submission_date') }}" class="form-control">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-success flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ $meta['student_list'] }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                </div>
            </form>
        </x-operations.panel>

        <div class="row g-3">
            @forelse($tasks as $task)
                <div class="col-lg-6">
                    <x-operations.panel :title="$task->title ?: $meta['single']" :icon="$meta['icon']">
                        <div class="d-flex justify-content-between gap-3 flex-wrap mb-3">
                            <div>
                                <div class="fw-bold">{{ $task->subject_name }}</div>
                                <div class="small text-muted">{{ $task->class_name }} {{ $task->class_section_name ? '/ Section ' . $task->class_section_name : '' }}</div>
                            </div>
                            <x-tasks.status-badge :date="$task->submission_date" />
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="small text-muted">Given</div>
                                <div class="fw-semibold">{{ date('d M Y', strtotime($task->homework_date)) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="small text-muted">Due</div>
                                <div class="fw-semibold">{{ date('d M Y', strtotime($task->submission_date)) }}</div>
                            </div>
                        </div>

                        <div class="small mb-3">{{ Str::limit(strip_tags($task->description), 180) }}</div>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <x-tasks.file-link :file="$task->document_file" label="Instructions" />
                            @if ($type === 'assignment')
                                <a href="{{ url('student/my_assignments/submit/' . $task->id) }}" class="btn btn-success">
                                    <i class="bi bi-upload me-1"></i>Submit
                                </a>
                            @else
                                <span class="badge text-bg-light border">Complete in notebook</span>
                            @endif
                        </div>
                    </x-operations.panel>
                </div>
            @empty
                <div class="col-12">
                    <x-operations.panel>
                        <div class="text-center py-5 text-muted">
                            <i class="bi {{ $meta['icon'] }} d-block mb-2" style="font-size:2.5rem;"></i>
                            <div class="fw-bold">No pending {{ strtolower($meta['plural']) }}</div>
                        </div>
                    </x-operations.panel>
                </div>
            @endforelse
        </div>

        <div class="mt-3">{{ $tasks->links() }}</div>
    </x-operations.page>
@endsection
