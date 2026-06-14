@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $pageUser = auth()->user();

        // ── Teacher isolation flags ────────────────────────────────────────────
        // user_type=2 = Teacher/Employee. Principals (designation=principal) can
        // see ALL students. Regular teachers only see their assigned classes.
        $isTeacher     = (int) ($pageUser?->user_type ?? 0) === 2;
        $isPrincipal   = $isTeacher && in_array(
            \Illuminate\Support\Str::of($pageUser?->getAttribute('designation') ?? '')->lower()->replace(['-',' '],'_')->toString(),
            ['principal', 'vice_principal', 'principle', 'vice_principle'], true
        );
        // Teacher mode: user_type=2 AND NOT principal/vice-principal
        $teacherMode   = $isTeacher && ! $isPrincipal;

        // Build "Grade 1A, Grade 2B" string for the restriction banner
        $assignedClassNames = '';
        if ($teacherMode) {
            try {
                $classIds = $pageUser->teacherScope()->assignedClassIds();
                $assignedClassNames = \App\Models\ClassModel::whereIn('id', $classIds)
                    ->orderBy('name')
                    ->pluck('name')
                    ->implode(', ');
            } catch (\Throwable) {}
        }

        $canAddStudent    = (! $teacherMode) && ($pageUser?->canAccessAny(['student_add_update']) ?? false);
        $canEditStudent   = (! $teacherMode) && ($pageUser?->canAccessAny(['student_add_update']) ?? false);
        $studentDetailAssignedIds = [];
        if ($isTeacher && ! $canEditStudent && $pageUser->canAccess('student_profile_detail')) {
            $studentDetailAssignedIds = array_map('intval', $pageUser->teacherScope()->assignedStudentIds());
        }
        $canViewStudentDetail = $canEditStudent
            || (
                ($pageUser?->canAccess('student_profile_detail') ?? false)
                && ((int) ($pageUser->user_type ?? 0) !== 2 || ! empty($studentDetailAssignedIds))
            );
        // Teachers cannot see login details (username/password)
        $canViewStudentLogin = (! $teacherMode)
            && ($pageUser?->canAccessAny(['student_password_view', 'student_reset_password', 'student_add_update']) ?? false);
        $canDeleteStudent = (! $teacherMode) && ($pageUser?->canAccessAny(['student_delete']) ?? false);
        $showStudentActions = $canEditStudent || $canViewStudentDetail || $canDeleteStudent;
    @endphp
    <x-people.directory
        title="{{ $teacherMode ? 'My Students' : 'Students' }}"
        mode="student"
        :rows="$getRecord"
        :search-url="route('admin.students.index')"
        :export-url="$teacherMode ? null : route('admin.students.export')"
        :create-url="$canAddStudent ? route('admin.students.create') : null"
        :create-permission="['student_add_update']"
        :export-permission="['student_record_report', 'students_records']"
        create-text="Add Student"
        accent="warning"
        :id-card-templates="$idCardTemplates"
        :certificate-templates="$certificateTemplates"
        :certificate-print-url="url('admin/certificate/student-print')"
        certificate-ids-name="student_ids"
        :teacher-mode="$teacherMode"
        :assigned-class-names="$assignedClassNames">

        <x-slot name="filters">
            <div class="row g-2">
                <div class="col-md-3">
                    <select name="session_id" class="form-select">
                        <option value="">Select Session</option>
                        @foreach($getSessions as $session)
                            <option value="{{ $session->id }}" {{ request('session_id') == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="class_id" class="form-select" id="filter_class_id">
                        <option value="">All Classes (K-12)</option>
                        @foreach($getClass as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Enabled</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="order_by" class="form-select">
                        <option value="">Order By Name</option>
                        <option value="roll_number" {{ request('order_by') === 'roll_number' ? 'selected' : '' }}>Order By Roll</option>
                        <option value="admission_number" {{ request('order_by') === 'admission_number' ? 'selected' : '' }}>Order By Admission</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </div>

            {{-- Higher Ed filters (program + batch) — only rendered if programs exist --}}
            @if(isset($programs) && $programs->isNotEmpty())
            <div class="row g-2 mt-1">
                <div class="col-12">
                    <div class="d-flex align-items-center gap-1 mb-1">
                        <i class="bi bi-mortarboard-fill text-warning" style="font-size:11px"></i>
                        <span class="text-muted fw-semibold" style="font-size:.75rem;letter-spacing:.03em">Higher Education Filters</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="program_id" id="filter_program_id" class="form-select"
                            onchange="filterLoadBatches(this.value)">
                        <option value="">All Programs</option>
                        @foreach($programs as $program)
                            <option value="{{ $program->id }}" {{ request('program_id') == $program->id ? 'selected' : '' }}>
                                {{ $program->name }} ({{ $program->affiliation }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="batch_id" id="filter_batch_id" class="form-select">
                        <option value="">All Batches</option>
                        @foreach($batches as $batch)
                            <option value="{{ $batch->id }}" {{ request('batch_id') == $batch->id ? 'selected' : '' }}>
                                {{ $batch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <script>
            function filterLoadBatches(programId) {
                const select = document.getElementById('filter_batch_id');
                select.innerHTML = '<option value="">Loading…</option>';
                if (!programId) { select.innerHTML = '<option value="">All Batches</option>'; return; }
                fetch(`{{ route('admin.higher-ed.api.batches', ':p') }}`.replace(':p', programId))
                    .then(r => r.json())
                    .then(data => {
                        select.innerHTML = '<option value="">All Batches</option>';
                        (Array.isArray(data) ? data : (data.batches || [])).forEach(b => {
                            select.innerHTML += `<option value="${b.id}">${b.name}</option>`;
                        });
                    });
            }
            </script>
            @endif
        </x-slot>

        <x-slot name="head">
            <tr>
                <th style="width:40px;"><input type="checkbox" class="form-check-input people-check people-master-check"></th>
                <th>Student Identity <i class="bi bi-info-circle-fill text-muted"></i></th>
                <th>Academics <i class="bi bi-info-circle-fill text-muted"></i></th>
                {{-- Teachers see contact but NOT login details --}}
                <th>Contact <i class="bi bi-info-circle-fill text-muted"></i></th>
                @if($canViewStudentLogin)
                    <th>Login Details <i class="bi bi-info-circle-fill text-muted"></i></th>
                @endif
                @if(! $teacherMode)
                    <th>Status <i class="bi bi-info-circle-fill text-muted"></i></th>
                @endif
                @if($showStudentActions)
                    <th>Action <i class="bi bi-info-circle-fill text-muted"></i></th>
                @endif
            </tr>
        </x-slot>

        @forelse($getRecord as $student)
            @php
                $canViewThisStudentDetail = $canEditStudent
                    || (
                        $canViewStudentDetail
                        && ((int) ($pageUser->user_type ?? 0) !== 2 || in_array((int) $student->id, $studentDetailAssignedIds, true))
                    );
            @endphp
            <tr>
                <td><input type="checkbox" value="{{ $student->id }}" class="form-check-input people-check people-row-check"></td>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        @if($student->profile_pic)
                            <img src="{{ url(Storage::url($student->profile_pic)) }}" class="people-avatar" alt="{{ $student->name }}">
                        @else
                            <span class="people-avatar-fallback">{{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}</span>
                        @endif
                        <div>
                            <div class="people-name">{{ $student->name }} {{ $student->last_name }}</div>
                            <div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
                                <span class="people-chip orange">{{ $student->accommodation_type ? \Illuminate\Support\Str::headline($student->accommodation_type) : 'Student' }}</span>
                                <span class="people-muted">• {{ $student->gender ?: '—' }}</span>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="people-muted">Roll <span class="px-2">:</span><strong>{{ $student->roll_number ?: '—' }}</strong></div>
                    @if(empty($student->class_name) && !empty($student->he_program_name))
                        @php $heEditUrl = $student->he_enrollment_id ? route('admin.higher-ed.enrollments.edit', $student->he_enrollment_id) : null; @endphp
                        <div class="people-muted">Program <span class="px-1">:</span>
                            @if($heEditUrl)
                                <a href="{{ $heEditUrl }}" class="text-decoration-none fw-bold" title="Edit Higher-Ed enrollment (batch, section, symbol no.)">{{ $student->he_program_name }} <i class="bi bi-pencil-square" style="font-size:.7rem;"></i></a>
                            @else
                                <strong>{{ $student->he_program_name }}</strong>
                            @endif
                            <span class="people-chip" style="font-size:.6rem;min-height:18px;padding:0 6px;margin-left:4px;">Higher Ed</span>
                        </div>
                        <div class="people-muted">Batch <span>:</span><strong>{{ $student->he_batch_name ?: '—' }}</strong></div>
                    @else
                        <div class="people-muted">Class <span class="px-1">:</span><strong>{{ $student->class_name ?: '—' }}</strong></div>
                        <div class="people-muted">Section <span>:</span><strong>{{ $student->section_name ?: '—' }}</strong></div>
                    @endif
                    <div class="people-muted">Adm <span class="px-2">:</span><strong>{{ $student->admission_number ?: '—' }}</strong></div>
                </td>
                <td>
                    @if($student->mobile_number)<div><a href="tel:{{ $student->mobile_number }}" class="text-primary text-decoration-none">S: {{ $student->mobile_number }}</a></div>@endif
                    @if($student->email)<div class="people-muted">{{ $student->email }}</div>@endif
                </td>
                @if($canViewStudentLogin)
                    <td>
                        <div class="people-name" style="font-size:.88rem;">{{ $student->username ?: '—' }}</div>
                        <div class="people-login-mask mt-2">
                            <span>***</span>
                            @if($pageUser?->canAccess('student_reset_password'))
                                <button type="button" class="btn btn-sm btn-link p-0 ms-1 text-primary"
                                        data-reset-pw-url="{{ route('admin.students.reset-password', $student->id) }}"
                                        data-reset-pw-name="{{ $student->name }}"
                                        title="Reset password — generates a new one, shown once">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            @endif
                        </div>
                    </td>
                @endif
                @if(! $teacherMode)
                <td>
                    <div class="d-grid gap-2" style="min-width:140px;">
                        @php $stOn = (int) ($student->status ?? 1) === 1; $resOn = (int) ($student->result_status ?? 1) === 1; @endphp
                        @if($canEditStudent)
                            <button type="button"
                                class="people-chip toggle-chip justify-content-center {{ $stOn ? 'green' : 'red' }}"
                                data-toggle-url="{{ route('admin.students.toggle-status', $student->id) }}"
                                title="Click to {{ $stOn ? 'disable' : 'enable' }} this student's account">
                                {{ $stOn ? 'Enabled' : 'Disabled' }}
                            </button>
                            <button type="button"
                                class="people-chip toggle-chip justify-content-center {{ $resOn ? 'green' : 'red' }}"
                                data-toggle-url="{{ route('admin.students.toggle-result', $student->id) }}"
                                title="Click to {{ $resOn ? 'hide' : 'show' }} this student's results on the public portal">
                                {{ $resOn ? 'Result Enabled' : 'Result Disabled' }}
                            </button>
                        @else
                            <span class="people-chip justify-content-center {{ $stOn ? 'green' : 'red' }}">{{ $stOn ? 'Enabled' : 'Disabled' }}</span>
                            <span class="people-chip justify-content-center {{ $resOn ? 'green' : 'red' }}">{{ $resOn ? 'Result Enabled' : 'Result Disabled' }}</span>
                        @endif
                    </div>
                </td>
                @endif
                @if($showStudentActions)
                    <td>
                        <div class="people-row-actions">
                            @if($canEditStudent)
                                @php $isHeStudent = empty($student->class_name) && !empty($student->he_enrollment_id); @endphp
                                @if($isHeStudent)
                                    <a href="{{ route('admin.higher-ed.enrollments.edit', $student->he_enrollment_id) }}" class="btn btn-sm btn-primary people-mini-btn" title="Edit Higher-Ed enrollment"><i class="bi bi-pencil-fill"></i>Edit</a>
                                @else
                                    <a href="{{ route('admin.students.edit', $student->id) }}" class="btn btn-sm btn-primary people-mini-btn"><i class="bi bi-pencil-fill"></i>Edit</a>
                                @endif
                            @endif
                            @if($canViewThisStudentDetail)
                                <a href="{{ route('admin.students.show', $student->id) }}" class="btn btn-sm btn-outline-primary people-mini-btn"><i class="bi bi-eye-fill"></i>View</a>
                            @endif
                            @if($canDeleteStudent)
                                <form method="POST" action="{{ route('admin.students.destroy', $student->id) }}" class="d-inline"
                                      onsubmit="return confirm('Delete {{ addslashes($student->name) }}? Records are retained (soft delete) but the student is removed from lists.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger people-mini-btn"><i class="bi bi-trash-fill"></i>Delete</button>
                                </form>
                            @endif
                        </div>
                    </td>
                @endif
            </tr>
        @empty
        @endforelse
    </x-people.directory>

    @include('tenant.sms.admin.partials._password_reset')

    {{-- Status / Result toggle chips (AJAX, no reload) --}}
    <script>
    (function () {
        const token = '{{ csrf_token() }}';
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.toggle-chip');
            if (! btn || btn.classList.contains('is-busy')) return;

            const prev = btn.textContent.trim();
            btn.classList.add('is-busy');
            try {
                const res = await fetch(btn.dataset.toggleUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (! res.ok || ! data.ok) throw new Error(data.message || 'Failed');

                btn.textContent = data.label;
                btn.classList.toggle('green', data.value === 1);
                btn.classList.toggle('red',   data.value === 0);
                const verb = data.label.includes('Result')
                    ? (data.value ? 'hide' : 'show')
                    : (data.value ? 'disable' : 'enable');
                btn.title = 'Click to ' + verb + " this student's " + (data.label.includes('Result') ? 'results' : 'account');
            } catch (err) {
                btn.textContent = prev;
                alert('Could not update: ' + (err.message || 'please try again.'));
            } finally {
                btn.classList.remove('is-busy');
            }
        });
    })();
    </script>
@endsection
