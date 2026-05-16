@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page :title="($task->exists ? 'Edit ' : 'Create ') . $meta['single']" :subtitle="$type === 'assignment' ? 'Assignments can carry marks, weightage, detailed feedback, and file submissions.' : 'Homework is for practice and daily reinforcement.'" :icon="$meta['icon']">
        <x-slot:actions>
            <x-tasks.tabs :active="$type" />
        </x-slot:actions>

        <x-operations.panel :title="$meta['single'] . ' Details'" icon="bi-pencil-square">
            <form method="POST"
                action="{{ $task->exists ? ($type === 'assignment' ? url('admin/assignments/' . $task->id) : url('admin/homework/homework/edit/' . $task->id)) : ($type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework/add')) }}"
                enctype="multipart/form-data">
                @csrf
                @if ($task->exists && $type === 'assignment')
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="{{ $type === 'assignment' ? 'col-md-8' : 'col-md-12' }}">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $task->title) }}"
                            placeholder="{{ $meta['single'] }} title">
                    </div>
                    @if ($type === 'assignment')
                    <div class="col-md-4">
                        <label class="form-label">Grading Mode</label>
                        <select name="grading_mode" class="form-select">
                            @foreach (['binary' => 'Done / Not Done', 'points' => 'Points / Marks', 'rubric' => 'Rubric / Feedback'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('grading_mode', $task->grading_mode ?: ($type === 'assignment' ? 'points' : 'binary')) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="col-md-4">
                        <label class="form-label">Class <span class="text-danger">*</span></label>
                        <select name="class_id" id="task_class_id" class="form-select" required>
                            <option value="">Select class</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) old('class_id', $task->class_id) === (string) $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Section</label>
                        @if ($task->exists)
                            <select name="section_id" id="task_section_id" class="form-select">
                                <option value="">All sections</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected((string) old('section_id', $task->section_id) === (string) $section->id)>Section {{ $section->name }}</option>
                                @endforeach
                            </select>
                        @else
                            @php $selectedSections = collect(old('section_ids', ['all']))->map(fn ($id) => (string) $id)->all(); @endphp
                            <select name="section_ids[]" id="task_section_ids" class="form-select" multiple size="4">
                                <option value="all" @selected(in_array('all', $selectedSections, true))>All sections</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" @selected(in_array((string) $section->id, $selectedSections, true))>Section {{ $section->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Hold Cmd/Ctrl to choose multiple sections.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <select name="subject_id" id="task_subject_id" class="form-select" required>
                            <option value="">{{ old('class_id', $task->class_id) ? 'Select subject' : 'Select class first' }}</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected((string) old('subject_id', $task->subject_id) === (string) $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="{{ $type === 'assignment' ? 'col-md-3' : 'col-md-6' }}">
                        <label class="form-label">Given Date <span class="text-danger">*</span></label>
                        <input type="date" name="homework_date" class="form-control"
                            value="{{ old('homework_date', $task->homework_date ?: date('Y-m-d')) }}" required>
                    </div>
                    <div class="{{ $type === 'assignment' ? 'col-md-3' : 'col-md-6' }}">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="submission_date" class="form-control"
                            value="{{ old('submission_date', $task->submission_date ?: date('Y-m-d')) }}" required>
                    </div>
                    @if ($type === 'assignment')
                    <div class="col-md-3">
                        <label class="form-label">Max Marks</label>
                        <input type="number" name="max_marks" class="form-control"
                            value="{{ old('max_marks', $task->max_marks ?: ($type === 'assignment' ? 100 : 0)) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Weightage %</label>
                        <input type="number" name="weightage" class="form-control" step="0.01"
                            value="{{ old('weightage', $task->weightage ?: 15) }}" min="0">
                    </div>
                    @endif

                    <div class="col-md-12">
                        <label class="form-label">{{ $type === 'assignment' ? 'Instructions' : 'Homework Diary Note' }} <span class="text-danger">*</span></label>
                        <textarea name="message" rows="5" class="form-control" required>{{ old('message', $task->description) }}</textarea>
                        <div class="form-text">
                            {{ $type === 'assignment'
                                ? 'Use this for formal instructions, submission rules, and marking expectations.'
                                : 'Keep this short and practical, like the work students should complete in their notebook tonight.' }}
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">{{ $type === 'assignment' ? 'Reference File' : 'Optional Reference File' }}</label>
                        <input type="file" name="document_file" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.ppt,.pptx,.zip">
                        @if ($task->document_file)
                            <div class="mt-2"><x-tasks.file-link :file="$task->document_file" /></div>
                        @endif
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ $type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework') }}"
                        class="btn btn-outline-secondary px-4">Cancel</a>
                    <button class="btn btn-success px-5 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i>Save {{ $meta['single'] }}
                    </button>
                </div>
            </form>
        </x-operations.panel>
    </x-operations.page>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const classEl = document.getElementById('task_class_id');
            const sectionSingleEl = document.getElementById('task_section_id');
            const sectionMultiEl = document.getElementById('task_section_ids');
            const subjectEl = document.getElementById('task_subject_id');
            const selectedSection = @json((string) old('section_id', $task->section_id));
            const selectedSections = @json(collect(old('section_ids', $task->exists ? [] : ['all']))->map(fn ($id) => (string) $id)->values());
            const selectedSubject = @json((string) old('subject_id', $task->subject_id));

            function selectedMultiSectionForSubjects() {
                if (!sectionMultiEl) return '';
                const selected = Array.from(sectionMultiEl.selectedOptions).map(option => option.value).filter(Boolean);
                if (selected.length === 1 && selected[0] !== 'all') return selected[0];
                return '';
            }

            function setSubjectPlaceholder(text) {
                subjectEl.innerHTML = '';
                subjectEl.append(new Option(text, ''));
            }

            async function loadSections(classId) {
                if (!sectionSingleEl && !sectionMultiEl) return;

                const target = sectionSingleEl || sectionMultiEl;
                target.innerHTML = '';
                target.append(new Option('All sections', sectionSingleEl ? '' : 'all'));

                if (!classId) return;

                const url = new URL(@json(route('admin.tasks.ajax.sections')), window.location.origin);
                url.searchParams.set('class_id', classId);
                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const sections = await response.json();

                sections.forEach(section => target.append(new Option('Section ' + section.name, section.id)));

                if (sectionSingleEl && selectedSection) {
                    sectionSingleEl.value = selectedSection;
                }

                if (sectionMultiEl) {
                    Array.from(sectionMultiEl.options).forEach(option => {
                        option.selected = selectedSections.includes(String(option.value));
                    });
                    if (!Array.from(sectionMultiEl.selectedOptions).length) {
                        sectionMultiEl.options[0].selected = true;
                    }
                }
            }

            async function loadSubjects() {
                const classId = classEl.value;
                const sectionId = sectionSingleEl ? sectionSingleEl.value : selectedMultiSectionForSubjects();

                setSubjectPlaceholder(classId ? 'Loading subjects...' : 'Select class first');
                subjectEl.disabled = true;

                if (!classId) return;

                const url = new URL(@json(route('admin.tasks.ajax.subjects')), window.location.origin);
                url.searchParams.set('class_id', classId);
                if (sectionId) url.searchParams.set('section_id', sectionId);

                const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const subjects = await response.json();

                setSubjectPlaceholder(subjects.length ? 'Select subject' : 'No subjects assigned to this class/section');
                subjects.forEach(subject => subjectEl.append(new Option(subject.name, subject.id)));
                subjectEl.disabled = subjects.length === 0;

                if (selectedSubject && Array.from(subjectEl.options).some(option => option.value === selectedSubject)) {
                    subjectEl.value = selectedSubject;
                }
            }

            classEl.addEventListener('change', async function() {
                await loadSections(this.value);
                await loadSubjects();
            });

            if (sectionSingleEl) sectionSingleEl.addEventListener('change', loadSubjects);
            if (sectionMultiEl) sectionMultiEl.addEventListener('change', loadSubjects);

            if (!classEl.value) {
                subjectEl.disabled = true;
            } else if (!subjectEl.options.length || subjectEl.options.length === 1) {
                loadSections(classEl.value).then(loadSubjects);
            }
        });
    </script>
@endsection
