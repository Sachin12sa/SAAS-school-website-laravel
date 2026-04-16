@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add New Student" subtitle="Back to Student List" :back-url="route('sms.admin.students.index')" :action="route('sms.admin.students.store')" method="POST"
        :enctype="true" icon="bi-person-plus-fill" icon-color="warning" submit-text="Create Student"
        submit-icon="bi-person-plus-fill" submit-color="btn-warning">

        <div class="row g-4">

            {{-- ══ LEFT: Profile Photo ══════════════════════════════════════════════ --}}
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-image text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Profile Photo</h6>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center gap-3 py-4">
                        <div class="position-relative">
                            <img id="avatarPreview" src="{{ asset('dist/assets/img/user.jpg') }}"
                                class="rounded-circle shadow"
                                style="width:100px;height:100px;object-fit:cover;border:3px solid #e9ecef">
                            <label for="profile_pic"
                                class="position-absolute bottom-0 end-0 btn btn-warning btn-sm rounded-circle p-1"
                                style="width:28px;height:28px;cursor:pointer">
                                <i class="bi bi-camera-fill" style="font-size:.7rem"></i>
                            </label>
                        </div>
                        <div class="text-center">
                            <div class="small fw-semibold text-dark">Upload Photo</div>
                            <div class="text-muted" style="font-size:.7rem">JPG, PNG · Max 2MB</div>
                        </div>
                        <input type="file" id="profile_pic" name="profile_pic" class="d-none" accept="image/*"
                            onchange="previewAvatar(this,'avatarPreview')">
                        @error('profile_pic')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ══ RIGHT: All sections ══════════════════════════════════════════════ --}}
            <div class="col-lg-9">

                {{-- ── Enrollment Information ──────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-mortarboard text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Enrollment Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <x-form-input name="name" label="First Name" :required="true"
                                    placeholder="First name" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="middle_name" label="Middle Name" placeholder="Middle name" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="last_name" label="Last Name" :required="true"
                                    placeholder="Last name" />
                            </div>

                            {{-- Admission Number --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-hash me-1"></i>Admission Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="admission_number" id="admission_number"
                                    value="{{ old('admission_number', $suggestedId) }}" required
                                    class="form-control @error('admission_number') is-invalid @enderror">
                                @error('admission_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Roll Number --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-list-ol me-1"></i>Roll Number
                                </label>
                                <input type="text" name="roll_number" id="roll_number" value="{{ old('roll_number') }}"
                                    class="form-control" placeholder="e.g. 01">
                            </div>

                            {{-- Class --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-building me-1"></i>Class <span class="text-danger">*</span>
                                </label>
                                <select name="class_id" id="class_id" required
                                    class="form-select @error('class_id') is-invalid @enderror"
                                    onchange="loadSections(this.value); loadRollNumber(this.value)">
                                    <option value="">-- Select Class --</option>
                                    @foreach ($getClass as $class)
                                        <option value="{{ $class->id }}"
                                            {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('class_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Section --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-diagram-3 me-1"></i>Section
                                </label>
                                <select name="section_id" id="section_id" class="form-select">
                                    <option value="">-- Select Class first --</option>
                                </select>
                                <div class="form-text text-muted small">Select a class to see available sections.</div>
                            </div>

                            {{-- Admission Date --}}
                            <div class="col-md-4">
                                <x-bs-date-input name="admission_date" label="Admission Date" :required="true" />
                            </div>

                            {{-- Session --}}
                            <div class="col-md-4">
                                <x-form-select name="session_id" label="Academic Session" :options="$getSessions"
                                    :selected="$getCurrentSession?->id ?? null" />
                            </div>

                            {{-- Status --}}
                            <div class="col-md-4">
                                <x-form-select name="status" label="Status" :required="true" :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]"
                                    :selected="'1'" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Personal Details ────────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-person-vcard text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Personal Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Gender --}}
                            <div class="col-md-4">
                                <x-form-select name="gender" label="Gender" :required="true" :options="[
                                    ['id' => 'Male', 'name' => 'Male'],
                                    ['id' => 'Female', 'name' => 'Female'],
                                    ['id' => 'Other', 'name' => 'Other'],
                                ]" />
                            </div>

                            {{-- Date of Birth --}}
                            <div class="col-md-4">
                                <x-bs-date-input name="date_of_joining" label="Date of Joining" :required="true" />
                            </div>

                            {{-- Mobile --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-phone me-1"></i>Mobile Number
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                    <input type="text" name="mobile_number" value="{{ old('mobile_number') }}"
                                        class="form-control" placeholder="e.g. 9800000000">
                                </div>
                            </div>

                            {{-- Blood Group --}}
                            <div class="col-md-12">
                                <label class="form-label fw-semibold small text-secondary">Blood Group</label>
                                <div class="d-flex gap-3 flex-wrap">
                                    @foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="blood_group"
                                                id="bg_{{ str_replace('+', 'p', str_replace('-', 'm', $bg)) }}"
                                                value="{{ $bg }}"
                                                {{ old('blood_group') == $bg ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-semibold"
                                                for="bg_{{ str_replace('+', 'p', str_replace('-', 'm', $bg)) }}">
                                                {{ $bg }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Religion --}}
                            <div class="col-md-4">
                                <x-form-select name="religion" label="Religion" :options="[
                                    ['id' => 'Hindu', 'name' => 'Hindu'],
                                    ['id' => 'Buddhist', 'name' => 'Buddhist'],
                                    ['id' => 'Christian', 'name' => 'Christian'],
                                    ['id' => 'Muslim', 'name' => 'Muslim'],
                                    ['id' => 'Other', 'name' => 'Other'],
                                ]" />
                            </div>

                            {{-- Height --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Height</label>
                                <div class="input-group">
                                    <input type="text" name="height" value="{{ old('height') }}"
                                        class="form-control" placeholder="e.g. 150">
                                    <span class="input-group-text text-muted small">cm</span>
                                </div>
                            </div>

                            {{-- Weight --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Weight</label>
                                <div class="input-group">
                                    <input type="text" name="weight" value="{{ old('weight') }}"
                                        class="form-control" placeholder="e.g. 45">
                                    <span class="input-group-text text-muted small">kg</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Parent / Guardian ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4" id="parent-section">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-people-fill text-warning" style="font-size:14px"></i>
                            <h6 class="mb-0 fw-semibold">Parent / Guardian</h6>
                            <span class="badge bg-warning bg-opacity-10 text-warning small" id="assigned-count">
                                0 assigned
                            </span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="openAddParentModal()">
                            <i class="bi bi-person-plus me-1"></i>Add New Parent
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="alert border-0 py-2 px-3 mb-3"
                            style="background:#FFFBEA;color:#854F0B;font-size:13px">
                            <i class="bi bi-lightbulb me-2"></i>
                            Search for an existing registered parent below and assign them to this student.
                            If the parent isn't registered yet, click Add New Parent above, then use Refresh List to find
                            them.
                        </div>

                        {{-- Search --}}
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="parentSearch" class="form-control border-start-0"
                                placeholder="Type name, email or mobile to filter parents…"
                                oninput="filterParents(this.value)">
                            <button type="button" class="btn btn-outline-secondary" onclick="refreshParentList()">
                                <i class="bi bi-arrow-clockwise me-1"></i>Refresh List
                            </button>
                        </div>

                        {{-- Parent list table --}}
                        <div style="max-height:250px;overflow-y:auto;border:1px solid #dee2e6;border-radius:8px">
                            <table class="table table-hover align-middle mb-0 small" id="parentTable">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width:36px"></th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Mobile</th>
                                        <th class="text-center" style="width:90px">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="parentTableBody">
                                    @forelse($getParent as $parent)
                                        <tr data-id="{{ $parent->id }}"
                                            data-name="{{ $parent->name }} {{ $parent->last_name }}"
                                            data-email="{{ $parent->email }}"
                                            data-mobile="{{ $parent->mobile_number }}">
                                            <td>
                                                @if ($parent->profile_pic)
                                                    <img src="{{ asset('storage/' . $parent->profile_pic) }}"
                                                        class="rounded-circle"
                                                        style="width:30px;height:30px;object-fit:cover">
                                                @else
                                                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center fw-bold"
                                                        style="width:30px;height:30px;font-size:.7rem">
                                                        {{ strtoupper(substr($parent->name, 0, 1)) }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="fw-semibold">{{ $parent->name }} {{ $parent->last_name }}</td>
                                            <td class="text-muted">{{ $parent->email }}</td>
                                            <td class="text-muted">{{ $parent->mobile_number }}</td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-success px-3"
                                                    onclick="assignParent({{ $parent->id }}, '{{ $parent->name }} {{ $parent->last_name }}')">
                                                    <i class="bi bi-check2 me-1"></i>Assign
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">No parents registered
                                                yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Assigned Parents display --}}
                        <div class="mt-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="fw-semibold small text-secondary">Assigned Parent(s)</div>
                                <div class="text-muted small text-end">Click Assign on a row above to link a parent</div>
                            </div>
                            <div id="assignedParents" class="d-flex flex-wrap gap-2">
                                <div class="text-muted small" id="noParentMsg">
                                    <i class="bi bi-people me-1"></i>No parent assigned yet
                                </div>
                            </div>
                            {{-- Hidden inputs for assigned parent IDs --}}
                            <div id="parentInputs"></div>
                        </div>
                    </div>
                </div>

                {{-- ── Login Credentials ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Login Credentials</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-form-input name="email" type="email" label="Email Address" :required="true"
                                    placeholder="student@school.com" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-lock me-1"></i>Password <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" name="password" id="studentPwd" required
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Set a strong password">
                                    <button type="button" class="btn btn-outline-secondary px-3"
                                        onclick="togglePwd('studentPwd',this)" tabindex="-1">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- end col-lg-9 --}}
        </div>{{-- end row --}}

    </x-form-page>
@endsection

@push('scripts')
    <script>
        // ── Password toggle ──────────────────────────────────────────────
        function togglePwd(id, btn) {
            const input = document.getElementById(id);
            const icon = btn.querySelector('i');
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }

        // ── Avatar preview ───────────────────────────────────────────────
        function previewAvatar(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => document.getElementById(previewId).src = e.target.result;
                reader.readAsDataURL(input.files[0]);
            }
        }

        // ── Load sections by class ───────────────────────────────────────
        function loadSections(classId) {
            const select = document.getElementById('section_id');
            select.innerHTML = '<option value="">Loading…</option>';
            if (!classId) {
                select.innerHTML = '<option value="">-- Select Class first --</option>';
                return;
            }
            fetch(`{{ route('sms.admin.students.sections') }}?class_id=${classId}`)
                .then(r => r.json())
                .then(sections => {
                    select.innerHTML = '<option value="">-- No section --</option>';
                    sections.forEach(s => select.innerHTML += `<option value="${s.id}">${s.name}</option>`);
                });
        }

        // ── Auto-fill roll number ────────────────────────────────────────
        function loadRollNumber(classId) {
            if (!classId) return;
            fetch(`{{ route('sms.admin.students.roll-number') }}?class_id=${classId}`)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('roll_number').value = data.roll_number;
                });
        }

        // ── Parent assignment ────────────────────────────────────────────
        const assignedIds = new Set();

        function assignParent(id, name) {
            if (assignedIds.has(id)) return;
            assignedIds.add(id);

            // Hide "no parent" message
            document.getElementById('noParentMsg').style.display = 'none';

            // Add badge
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill d-flex align-items-center gap-1 px-3 py-2';
            badge.style.cssText = 'background:#FFF3CD;color:#856404;font-size:12px';
            badge.id = `badge_${id}`;
            badge.innerHTML =
                `<i class="bi bi-person-fill"></i>${name}<button type="button" onclick="removeParent(${id},'${name}')" class="btn-close btn-close-sm ms-1" style="font-size:.6rem"></button>`;
            document.getElementById('assignedParents').appendChild(badge);

            // Add hidden input
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'user_id[]';
            input.value = id;
            input.id = `input_${id}`;
            document.getElementById('parentInputs').appendChild(input);

            updateCount();
        }

        function removeParent(id, name) {
            assignedIds.delete(id);
            document.getElementById(`badge_${id}`)?.remove();
            document.getElementById(`input_${id}`)?.remove();
            if (assignedIds.size === 0) document.getElementById('noParentMsg').style.display = '';
            updateCount();
        }

        function updateCount() {
            const badge = document.getElementById('assigned-count');
            badge.textContent = assignedIds.size + (assignedIds.size === 1 ? ' assigned' : ' assigned');
        }

        function filterParents(q) {
            const rows = document.querySelectorAll('#parentTableBody tr[data-id]');
            q = q.toLowerCase();
            rows.forEach(row => {
                const text = (row.dataset.name + row.dataset.email + row.dataset.mobile).toLowerCase();
                row.style.display = text.includes(q) ? '' : 'none';
            });
        }

        function refreshParentList() {
            window.location.reload();
        }

        function openAddParentModal() {
            // Opens in a new tab — simplest approach
            window.open('{{ route('sms.admin.parents.create') }}', '_blank');
        }
    </script>
@endpush
