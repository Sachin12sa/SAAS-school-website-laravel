@extends('tenant.sms.layouts.student')

@section('content')
    <x-operations.page :title="'Submit ' . $meta['single']" :subtitle="$task->title ?: $meta['single']" :icon="$meta['icon']">
        <x-slot:actions>
            <a href="{{ $meta['student_list'] }}" class="btn btn-outline-success"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </x-slot:actions>

        <div class="row g-4">
            <div class="col-lg-5">
                <x-operations.panel title="Task Details" icon="bi-info-circle">
                    <div class="mb-3">
                        <div class="small text-muted">Subject</div>
                        <div class="fw-bold">{{ $task->subject_name }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="small text-muted">Due Date</div>
                        <div class="fw-bold">{{ date('d M Y', strtotime($task->submission_date)) }}</div>
                    </div>
                    @if ($type === 'assignment')
                        <div class="mb-3">
                            <div class="small text-muted">Max Marks</div>
                            <div class="fw-bold">{{ $task->max_marks }}</div>
                        </div>
                    @endif
                    <div class="mb-3">{!! nl2br(e($task->description)) !!}</div>
                    <x-tasks.file-link :file="$task->document_file" label="Instructions" />
                </x-operations.panel>
            </div>
            <div class="col-lg-7">
                <x-operations.panel title="Your Submission" icon="bi-upload">
                    <form method="POST"
                        action="{{ url(($type === 'assignment' ? 'student/my_assignments/submit/' : 'student/my_homework/submit_homework/') . $task->id) }}"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Notes / Answer</label>
                            <textarea name="message" rows="6" class="form-control" placeholder="Write your answer or note for the teacher.">{{ old('message', $submission->description ?? '') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload File</label>
                            <input type="file" name="document_file" class="form-control"
                                accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.zip">
                            @if ($submission?->document_file)
                                <div class="mt-2"><x-tasks.file-link :file="$submission->document_file" label="Current file" /></div>
                            @endif
                        </div>
                        <button class="btn btn-success px-5 fw-bold"><i class="bi bi-check2-circle me-1"></i>Submit</button>
                    </form>
                </x-operations.panel>
            </div>
        </div>
    </x-operations.page>
@endsection
