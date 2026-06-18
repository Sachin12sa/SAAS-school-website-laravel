@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $stuSubdomain = tenant('subdomain');
        $stuCodeUsername = old('username', $getRecord->username ?: ($suggestedUsername ?? $stuSubdomain . 's001'));
        $stuRecentList = $recentUsernames ?? collect();
        $selectedParentNames = $getParent->whereIn('id', $selectedParents)->mapWithKeys(
            fn ($parent) => [$parent->id => trim($parent->name . ' ' . $parent->last_name)]
        );
    @endphp

    <x-form-page title="Edit Student" subtitle="Back to Student List" :back-url="route('admin.students.index')" :action="route('admin.students.update', $getRecord->id)"
        method="PUT" :enctype="true" icon="bi-person-lines-fill" icon-color="warning" submit-text="Update Student"
        submit-icon="bi-floppy-fill" submit-color="btn-warning text-dark" :record="$getRecord">

        <div class="row g-4">

            {{-- ══ LEFT: Profile Photo ══════════════════════════════════════════════ --}}
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-image text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Profile Photo</h6>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center gap-3 py-4">
                        <div class="position-relative">
                            <img id="avatarPreview" src="{{ $getRecord->profileUrl() }}"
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
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-mortarboard text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Enrollment Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <x-form-input name="name" label="First Name" :required="true"
                                    :value="old('name', $getRecord->name)" placeholder="First name" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="middle_name" label="Middle Name"
                                    :value="old('middle_name', $getRecord->middle_name)" placeholder="Middle name" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="last_name" label="Last Name" :required="true"
                                    :value="old('last_name', $getRecord->last_name)" placeholder="Last name" />
                            </div>

                            @if($isHE ?? false)
                            {{-- Higher-Ed placement — read-only here; managed in Enrollments. K-12 columns
                                 (admission no / roll / class / section / admission date) are preserved as
                                 hidden values so saving the profile never blanks them. --}}
                            <div class="col-12">
                                <div class="alert alert-info d-flex flex-wrap gap-4 align-items-center mb-0 py-2">
                                    <div><div class="small text-muted">Enrollment No</div><div class="fw-semibold">{{ $heEnrollment->enrollment_number ?? '—' }}</div></div>
                                    <div><div class="small text-muted">Programme</div><div class="fw-semibold">{{ $heEnrollment->program->name ?? '—' }}</div></div>
                                    <div><div class="small text-muted">Batch</div><div class="fw-semibold">{{ $heEnrollment->batch->name ?? '—' }}</div></div>
                                    <div><div class="small text-muted">Section</div><div class="fw-semibold">{{ $heEnrollment->heSection->name ?? '—' }}</div></div>
                                    @if($heEnrollment)
                                        <a href="{{ route('admin.higher-ed.enrollments.edit', $heEnrollment->id) }}" class="btn btn-sm btn-outline-primary ms-auto"><i class="bi bi-pencil me-1"></i>Edit in Enrollments</a>
                                    @endif
                                </div>
                            </div>
                            <input type="hidden" name="admission_number" value="{{ old('admission_number', $getRecord->admission_number) }}">
                            <input type="hidden" name="roll_number" value="{{ old('roll_number', $getRecord->roll_number) }}">
                            <input type="hidden" name="class_id" value="{{ old('class_id', $getRecord->class_id) }}">
                            <input type="hidden" name="section_id" value="{{ old('section_id', $getRecord->section_id) }}">
                            <input type="hidden" name="admission_date" value="{{ old('admission_date', $getRecord->admission_date?->format('Y-m-d')) }}">
                            @else
                            {{-- Admission / Enrollment Number --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-hash me-1"></i>{{ ($isHE ?? false) ? 'Admission No.' : 'Admission Number' }}
                                    @unless($isHE ?? false)<span class="text-danger">*</span>@endunless
                                </label>
                                <input type="text" name="admission_number" id="admission_number"
                                    value="{{ old('admission_number', $getRecord->admission_number) }}" @unless($isHE ?? false) required @endunless
                                    class="form-control @error('admission_number') is-invalid @enderror">
                                @if(($isHE ?? false) && ($heEnrollment->enrollment_number ?? null))
                                    <div class="form-text">Enrollment No: <strong>{{ $heEnrollment->enrollment_number }}</strong> —
                                        change it in <a href="{{ route('admin.higher-ed.enrollments.edit', $heEnrollment->id) }}">Enrollments</a>.</div>
                                @endif
                                @error('admission_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Roll Number --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-list-ol me-1"></i>Roll Number
                                </label>
                                <input type="text" name="roll_number" id="roll_number"
                                    value="{{ old('roll_number', $getRecord->roll_number) }}"
                                    class="form-control" placeholder="e.g. 01">
                            </div>

                            {{-- Class --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-building me-1"></i>Class @unless($isHE ?? false)<span class="text-danger">*</span>@endunless
                                </label>
                                <select name="class_id" id="class_id" @unless($isHE ?? false) required @endunless
                                    class="form-select @error('class_id') is-invalid @enderror"
                                    onchange="loadSections(this.value)">
                                    <option value="">-- Select Class --</option>
                                    @foreach ($getClass as $class)
                                        <option value="{{ $class->id }}"
                                            {{ old('class_id', $getRecord->class_id) == $class->id ? 'selected' : '' }}>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($isHE ?? false)
                                    <div class="form-text">
                                        Higher-Ed student — Programme <strong>{{ $heEnrollment->program->name ?? '—' }}</strong>,
                                        Batch <strong>{{ $heEnrollment->batch->name ?? '—' }}</strong>,
                                        Section <strong>{{ $heEnrollment->heSection->name ?? '—' }}</strong>.
                                        Manage in <a href="{{ route('admin.higher-ed.enrollments.edit', $heEnrollment->id) }}">Enrollments</a>.
                                    </div>
                                @endif
                                @error('class_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Section --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-diagram-3 me-1"></i>Section
                                </label>
                                <select name="section_id" id="section_id" class="form-select"
                                    data-selected="{{ old('section_id', $getRecord->section_id) }}">
                                    <option value="">-- Select Class first --</option>
                                    @foreach ($getSections as $section)
                                        <option value="{{ $section->id }}"
                                            {{ old('section_id', $getRecord->section_id) == $section->id ? 'selected' : '' }}>
                                            {{ $section->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text text-muted small">Select a class to see available sections.</div>
                            </div>

                            {{-- Admission Date --}}
                            <div class="col-md-4">
                                <x-bs-date-input name="admission_date" label="Admission Date" :required="!($isHE ?? false)"
                                    :value="old('admission_date', $getRecord->admission_date?->format('Y-m-d'))" />
                            </div>
                            @endif

                            {{-- Session --}}
                            <div class="col-md-4">
                                <x-form-select name="session_id" label="Academic Session" :options="$getSessions"
                                    :selected="old('session_id', $getRecord->session_id)" />
                            </div>

                            {{-- Status --}}
                            <div class="col-md-4">
                                <x-form-select name="status" label="Status" :required="true" :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]"
                                    :selected="old('status', $getRecord->status)" />
                            </div>

                            {{-- Category --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-diagram-3 me-1"></i>Category
                                </label>
                                <select name="category_id" id="category_id" class="form-select">
                                    <option value="">-- Select Category --</option>
                                    @foreach ($getCategories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ old('category_id', $getRecord->category_id) == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text text-muted small">Select a category.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Personal Details ────────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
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
                                ]" :selected="old('gender', $getRecord->gender)" />
                            </div>

                            {{-- Date of Birth --}}
                            <div class="col-md-4">
                                <x-bs-date-input name="date_of_birth" label="Date of Birth" :required="true"
                                    :value="old('date_of_birth', $getRecord->date_of_birth?->format('Y-m-d'))" />
                            </div>

                            {{-- Mobile --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-phone me-1"></i>Mobile Number
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                    <input type="text" name="mobile_number"
                                        value="{{ old('mobile_number', $getRecord->mobile_number) }}"
                                        class="form-control @error('mobile_number') is-invalid @enderror"
                                        placeholder="e.g. 9800000000">
                                    @error('mobile_number')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Blood Group --}}
                            <div class="col-md-12">
                                <label class="form-label fw-semibold small text-secondary">Blood Group</label>
                                <div class="d-flex gap-3 flex-wrap">
                                    @foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                        <div class="form-check">
                                            <input class="form-check-input @error('blood_group') is-invalid @enderror"
                                                type="radio" name="blood_group"
                                                id="bg_{{ str_replace('+', 'p', str_replace('-', 'm', $bg)) }}"
                                                value="{{ $bg }}"
                                                {{ old('blood_group', $getRecord->blood_group) == $bg ? 'checked' : '' }}>
                                            <label class="form-check-label small fw-semibold"
                                                for="bg_{{ str_replace('+', 'p', str_replace('-', 'm', $bg)) }}">
                                                {{ $bg }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('blood_group')
                                    <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Religion --}}
                            <div class="col-md-4">
                                <x-form-select name="religion" label="Religion" :options="[
                                    ['id' => 'Hindu', 'name' => 'Hindu'],
                                    ['id' => 'Buddhist', 'name' => 'Buddhist'],
                                    ['id' => 'Christian', 'name' => 'Christian'],
                                    ['id' => 'Muslim', 'name' => 'Muslim'],
                                    ['id' => 'Other', 'name' => 'Other'],
                                ]" :selected="old('religion', $getRecord->religion)" />
                            </div>

                            {{-- Height --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Height</label>
                                <div class="input-group">
                                    <input type="text" name="height" value="{{ old('height', $getRecord->height) }}"
                                        class="form-control @error('height') is-invalid @enderror" placeholder="e.g. 150">
                                    <span class="input-group-text text-muted small">cm</span>
                                    @error('height')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            {{-- Weight --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Weight</label>
                                <div class="input-group">
                                    <input type="text" name="weight" value="{{ old('weight', $getRecord->weight) }}"
                                        class="form-control @error('weight') is-invalid @enderror" placeholder="e.g. 45">
                                    <span class="input-group-text text-muted small">kg</span>
                                    @error('weight')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Address Information (From Image 1) ──────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt-fill text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Address Information</h6>
                    </div>
                    <div class="card-body">

                        {{-- Permanent Address --}}
                        <h6 class="fw-bold mb-3 text-dark" style="font-size: 15px;">Permanent Address</h6>
                        <div class="mb-4">
                            <x-nepal-address prefix="perm" :saved="[
                                'province' => old('perm_province', $getRecord->perm_province),
                                'district' => old('perm_district', $getRecord->perm_district),
                                'municipality' => old('perm_municipality', $getRecord->perm_municipality),
                                'address' => old('perm_address', $getRecord->perm_address),
                            ]" />
                        </div>

                        {{-- Current Address --}}
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Current Address</h6>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="same_as_permanent"
                                    onchange="copyAddress()">
                                <label class="form-check-label fw-bold small" for="same_as_permanent">Same as Permanent
                                    Address</label>
                            </div>
                        </div>
                        <x-nepal-address prefix="temp" :saved="[
                            'province' => old('temp_province', $getRecord->temp_province),
                            'district' => old('temp_district', $getRecord->temp_district),
                            'municipality' => old('temp_municipality', $getRecord->temp_municipality),
                            'address' => old('temp_address', $getRecord->temp_address),
                        ]" />
                    </div>
                </div>

                {{-- ── Siblings Info ──────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Siblings Info</h6>
                    </div>
                    <div class="card-body">
                        <div class="position-relative" style="max-width:500px">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="sibling_search" class="form-control border-start-0"
                                    placeholder="Search by student name or admission number…"
                                    oninput="siblingSearch(this.value)" autocomplete="off">
                            </div>
                            <div id="sibling_results"
                                class="position-absolute w-100 shadow rounded-3 d-none"
                                style="z-index:1000;top:calc(100% + 4px);background:var(--vs-card-bg,#fff);border:1px solid rgba(0,0,0,.1);max-height:220px;overflow-y:auto">
                            </div>
                        </div>
                        @php
                            // Siblings = other students who share at least one parent with this student
                            $existingSiblings = $getRecord->parents
                                ->flatMap(fn($p) => $p->students)
                                ->where('id', '!=', $getRecord->id)
                                ->unique('id')
                                ->values();
                        @endphp
                        <div id="sibling_selected" class="d-flex flex-wrap gap-2 mt-3">
                            @foreach($existingSiblings as $sib)
                                <span class="badge rounded-pill d-flex align-items-center gap-1 px-3 py-2"
                                    style="background:rgba(6,182,212,.15);color:#0e7490;font-size:12px;border:1px solid rgba(6,182,212,.3)"
                                    id="sib_badge_{{ $sib->id }}">
                                    <i class="bi bi-person-fill"></i>
                                    {{ $sib->name }} {{ $sib->last_name }}
                                    <button type="button" onclick="removeSibling({{ $sib->id }})"
                                        class="btn-close btn-close-sm ms-1" style="font-size:.55rem"></button>
                                </span>
                            @endforeach
                        </div>
                        <div id="sibling_inputs">
                            @foreach($existingSiblings as $sib)
                                <input type="hidden" name="sibling_id[]" value="{{ $sib->id }}"
                                    id="sib_input_{{ $sib->id }}">
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ── Parent / Guardian ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4" id="parent-section">
                    <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-people-fill text-warning" style="font-size:14px"></i>
                            <h6 class="mb-0 fw-semibold">Parent / Guardian</h6>
                            <span class="badge bg-warning bg-opacity-10 text-warning small" id="assigned-count">
                                {{ count($selectedParents) }} assigned
                            </span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-warning"
                            data-bs-toggle="modal" data-bs-target="#addParentModal">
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
                                                    <img src="{{ url(Storage::url($parent->profile_pic)) }}"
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
                                                    onclick="assignParent({{ $parent->id }}, @js(trim($parent->name . ' ' . $parent->last_name)))"
                                                    {{ in_array($parent->id, $selectedParents) ? 'disabled' : '' }}>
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
                                <div class="text-muted small" id="noParentMsg"
                                    style="{{ count($selectedParents) ? 'display:none' : '' }}">
                                    <i class="bi bi-people me-1"></i>No parent assigned yet
                                </div>
                                @foreach ($selectedParentNames as $parentId => $parentName)
                                    <span class="badge rounded-pill d-flex align-items-center gap-1 px-3 py-2"
                                        id="badge_{{ $parentId }}"
                                        style="background:#FFF3CD;color:#856404;font-size:12px">
                                        <i class="bi bi-person-fill"></i>{{ $parentName }}
                                        <button type="button" onclick="removeParent({{ $parentId }})"
                                            class="btn-close btn-close-sm ms-1" style="font-size:.6rem"></button>
                                    </span>
                                @endforeach
                            </div>
                            {{-- Hidden inputs for assigned parent IDs --}}
                            <div id="parentInputs">
                                @foreach ($selectedParents as $parentId)
                                    <input type="hidden" name="user_id[]" value="{{ $parentId }}"
                                        id="input_{{ $parentId }}">
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Login Credentials ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Login Credentials</h6>
                    </div>
                    <div class="card-body">

                        {{-- Recently Assigned --}}
                        @if ($stuRecentList->isNotEmpty())
                            <div class="mb-4 p-3 rounded-3" style="background:#f8f9fa;border:1px solid #e9ecef;">
                                <div class="small fw-semibold text-secondary mb-2">
                                    <i class="bi bi-clock-history me-1"></i>Recently Assigned Usernames
                                    <span class="text-muted fw-normal ms-1">(last {{ $stuRecentList->count() }})</span>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($stuRecentList as $uname)
                                        <span class="badge rounded-pill px-3 py-2 font-monospace"
                                              style="background:#fef3c7;color:#92400e;font-size:.8rem;border:1px solid #fde68a;">
                                            <i class="bi bi-person-badge me-1" style="font-size:.7rem;"></i>{{ $uname }}
                                        </span>
                                    @endforeach
                                </div>
                                <div class="text-muted mt-2" style="font-size:.72rem;">
                                    <i class="bi bi-info-circle me-1"></i>Already taken — next available ones are suggested below.
                                </div>
                            </div>
                        @endif

                        {{-- Auto-Generate Username --}}
                        <div class="mb-4">
                            <div class="small fw-semibold text-secondary mb-2">
                                <i class="bi bi-magic me-1"></i>Auto-Generated Username
                                <span class="text-muted fw-normal">(click Use to fill the field)</span>
                            </div>
                            <div class="p-3 rounded-3 d-inline-flex align-items-center gap-3"
                                style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1.5px solid #fde68a;max-width:360px">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width:32px;height:32px;background:#b45309;">
                                    <i class="bi bi-hash text-white" style="font-size:.8rem;"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="fw-semibold text-dark" style="font-size:.82rem;">Code Username</div>
                                    <code class="px-2 py-1 rounded-2 fw-bold mt-1 d-inline-block"
                                        style="background:#b45309;color:#fff;font-size:.9rem;letter-spacing:.04em;">{{ $stuCodeUsername }}</code>
                                </div>
                                <button type="button" class="btn btn-warning btn-sm px-3 fw-semibold"
                                    onclick="stuUseUsername('{{ $stuCodeUsername }}')">
                                    <i class="bi bi-check2 me-1"></i>Use
                                </button>
                            </div>
                            <div class="text-muted mt-2" style="font-size:.7rem;">
                                Format: <span class="font-monospace">{{ $stuSubdomain }}s001, {{ $stuSubdomain }}s002…</span>
                            </div>
                        </div>

                        <div class="row g-3">
                            {{-- Username --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-person-badge me-1"></i>Username
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-warning bg-opacity-10 text-warning border-warning border-opacity-25">
                                        <i class="bi bi-at"></i>
                                    </span>
                                    <input type="text" name="username" id="stuUsernameField"
                                           value="{{ $stuCodeUsername }}"
                                           class="form-control font-monospace fw-semibold @error('username') is-invalid @enderror"
                                           placeholder="{{ $stuCodeUsername }}">
                                </div>
                                @error('username')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Email --}}
                            <div class="col-md-4">
                                <x-form-input name="email" type="email" label="Email Address (Optional)"
                                    :value="old('email', $getRecord->email)" placeholder="student@school.com" />
                            </div>

                            {{-- Password --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-lock me-1"></i>New Password
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"
                                        style="font-size:.65rem">Optional</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" name="password" id="studentPwd"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Leave blank to keep current">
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

                        <script>
                        function stuUseUsername(val) {
                            document.getElementById('stuUsernameField').value = val;
                        }
                        </script>
                    </div>
                </div>

                {{-- ── Previous School Detail (From Image 2) ───────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3">
                        <h6 class="mb-0 fw-bold fs-5 text-dark" style="text-decoration: underline;">Previous School Detail
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="fs-6 text-secondary">Previous School <small class="text-muted">(If
                                    any)</small></span>
                            <button type="button"
                                class="btn btn-sm text-primary p-0 d-flex align-items-center gap-1 fw-semibold"
                                onclick="addSchoolRow()">
                                <i class="bi bi-plus-square text-primary"></i> Add Next
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="previousSchoolTable">
                                <thead class="table-light small fw-bold">
                                    <tr>
                                        <th style="min-width: 150px;">Name<span class="text-danger">*</span></th>
                                        <th style="min-width: 100px;">Level</th>
                                        <th style="min-width: 150px;">University/Board</th>
                                        <th style="min-width: 100px;">Type</th>
                                        <th style="min-width: 120px;">Symbol number</th>
                                        <th style="min-width: 150px;">Registration Number</th>
                                        <th style="min-width: 100px;">Passed Year</th>
                                        <th style="min-width: 100px;">Percentage</th>
                                        <th style="width: 40px;" class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="previousSchoolBody">
                                    <tr>
                                        <td><input type="text" name="prev_school_name[]"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="prev_school_level[]"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="prev_school_board[]"
                                                class="form-control form-control-sm"></td>
                                        <td>
                                            <select name="prev_school_type[]" class="form-select form-select-sm">
                                                <option value=""></option>
                                                <option value="Government">Government</option>
                                                <option value="Private">Private</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="prev_school_symbol[]"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="prev_school_reg[]"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="prev_school_year[]"
                                                class="form-control form-control-sm"></td>
                                        <td><input type="text" name="prev_school_percentage[]"
                                                class="form-control form-control-sm"></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm text-danger p-0"
                                                onclick="removeSchoolRow(this)">
                                                <i class="bi bi-trash-fill fs-5"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ── Services & Facilities ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-bus-front-fill text-success" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Services & Facilities</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            {{-- Transport Mode --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-bus-front-fill text-primary me-1"></i>Transport Mode
                                </label>
                                <select name="transport_mode" class="form-select form-select-sm">
                                    <option value="">— Not set —</option>
                                    <option value="bus"               {{ old('transport_mode', $getRecord->transport_mode) === 'bus'               ? 'selected' : '' }}>🚌 Bus</option>
                                    <option value="walking"           {{ old('transport_mode', $getRecord->transport_mode) === 'walking'           ? 'selected' : '' }}>🚶 Walking</option>
                                    <option value="dropped_by_parent" {{ old('transport_mode', $getRecord->transport_mode) === 'dropped_by_parent' ? 'selected' : '' }}>🚗 Dropped by Parent</option>
                                    <option value="personal_vehicle"  {{ old('transport_mode', $getRecord->transport_mode) === 'personal_vehicle'  ? 'selected' : '' }}>🛵 Personal Vehicle</option>
                                    <option value="other"             {{ old('transport_mode', $getRecord->transport_mode) === 'other'             ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                            {{-- Accommodation / Hostel --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-house-fill text-warning me-1"></i>Accommodation / Hostel
                                </label>
                                <select name="accommodation_type" class="form-select form-select-sm">
                                    <option value="">— Not set —</option>
                                    <option value="day_scholar" {{ old('accommodation_type', $getRecord->accommodation_type) === 'day_scholar' ? 'selected' : '' }}>Day Scholar</option>
                                    <option value="hostel"      {{ old('accommodation_type', $getRecord->accommodation_type) === 'hostel'      ? 'selected' : '' }}>🏠 Hostel</option>
                                    <option value="boarding"    {{ old('accommodation_type', $getRecord->accommodation_type) === 'boarding'    ? 'selected' : '' }}>Boarding</option>
                                    <option value="other"       {{ old('accommodation_type', $getRecord->accommodation_type) === 'other'       ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                            {{-- Coaching Center --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-mortarboard-fill text-info me-1"></i>Coaching Center
                                </label>
                                <select name="coaching_center" class="form-select form-select-sm">
                                    <option value="">— Not set —</option>
                                    <option value="none"            {{ old('coaching_center', $getRecord->coaching_center) === 'none'            ? 'selected' : '' }}>None</option>
                                    <option value="school_coaching" {{ old('coaching_center', $getRecord->coaching_center) === 'school_coaching' ? 'selected' : '' }}>📚 School Coaching</option>
                                    <option value="external"        {{ old('coaching_center', $getRecord->coaching_center) === 'external'        ? 'selected' : '' }}>External Coaching</option>
                                </select>
                            </div>
                            {{-- Canteen --}}
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-cup-hot-fill text-danger me-1"></i>Canteen Enrolled
                                </label>
                                <div class="d-flex align-items-center gap-3 mt-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            name="canteen_enrolled" value="1" id="canteenSwitchEdit"
                                            {{ old('canteen_enrolled', $getRecord->canteen_enrolled) ? 'checked' : '' }}>
                                        <label class="form-check-label small text-muted" for="canteenSwitchEdit">
                                            Enrolled in canteen
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Admin Remarks ───────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-chat-left-text-fill text-secondary" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Admin Remarks <span class="badge bg-secondary-subtle text-secondary fw-normal ms-1" style="font-size:.68rem;">Not visible to student</span></h6>
                    </div>
                    <div class="card-body">
                        <textarea name="remarks" rows="3"
                            class="form-control @error('remarks') is-invalid @enderror"
                            placeholder="Internal notes about this student…"
                            maxlength="1000">{{ old('remarks', $getRecord->remarks) }}</textarea>
                        <div class="form-text text-muted small mt-1">Max 1000 characters. Only visible to admin and staff.</div>
                        @error('remarks')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>

            </div>{{-- end col-lg-9 --}}
        </div>{{-- end row --}}

    </x-form-page>

    {{-- ── Add New Parent Modal ────────────────────────────────────── --}}
    @php $modalParentUsername = $suggestedParentUsername ?? (tenant('subdomain') . 'p001'); @endphp
    <div class="modal fade" id="addParentModal" tabindex="-1" aria-labelledby="addParentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-semibold d-flex align-items-center gap-2" id="addParentModalLabel">
                        <i class="bi bi-person-plus-fill text-warning"></i> Add New Parent
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addParentForm">
                    <div class="modal-body">
                        <div id="parentModalErrors" class="alert alert-danger border-0 py-2 px-3 mb-3 d-none small"></div>

                        <div class="small fw-semibold text-secondary mb-2 mt-1">
                            <i class="bi bi-person-vcard me-1"></i>Parent Information
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="modalParentFirstName" class="form-control" required placeholder="First name">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Middle Name</label>
                                <input type="text" name="middle_name" class="form-control" placeholder="Middle name">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Last Name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" id="modalParentLastName" class="form-control" required placeholder="Last name">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select" required>
                                    <option value="">— Select —</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile_number" class="form-control" required placeholder="98XXXXXXXX">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">— Select —</option>
                                    @foreach(['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg)
                                        <option value="{{ $bg }}">{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-secondary">Occupation</label>
                                <input type="text" name="occupation" class="form-control" placeholder="e.g. Farmer, Business">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-secondary">Address</label>
                                <input type="text" name="address" class="form-control" placeholder="Home address">
                            </div>
                        </div>

                        <div class="small fw-semibold text-secondary mb-2">
                            <i class="bi bi-shield-lock me-1"></i>Login Credentials
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-warning bg-opacity-10 text-warning border-warning border-opacity-25">
                                        <i class="bi bi-at"></i>
                                    </span>
                                    <input type="text" name="username" id="modalParentUsername"
                                           value="{{ $modalParentUsername }}"
                                           class="form-control font-monospace fw-semibold"
                                           placeholder="{{ $modalParentUsername }}">
                                </div>
                                <div class="text-muted mt-1" style="font-size:.7rem;">
                                    Auto: <code>{{ tenant('subdomain') }}p001, {{ tenant('subdomain') }}p002…</code>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Email <span class="text-muted fw-normal">(Optional)</span></label>
                                <input type="email" name="email" class="form-control" placeholder="parent@email.com">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="password" class="form-control" value="parent123" required placeholder="Min 5 characters">
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="status" value="1">
                    </div>
                    <div class="modal-footer border-top py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="createParentBtn" class="btn btn-sm btn-warning fw-semibold px-4">
                            <i class="bi bi-check2-circle me-1"></i>Create Parent
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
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
            const selected = select.dataset.selected || '';
            select.innerHTML = '<option value="">Loading…</option>';
            if (!classId) {
                select.innerHTML = '<option value="">-- Select Class first --</option>';
                return;
            }
            fetch(`{{ route('admin.students.sections') }}?class_id=${classId}`)
                .then(r => r.json())
                .then(sections => {
                    select.innerHTML = '<option value="">-- No section --</option>';
                    sections.forEach(s => {
                        const isSelected = String(s.id) === String(selected) ? 'selected' : '';
                        select.innerHTML += `<option value="${s.id}" ${isSelected}>${s.name}</option>`;
                    });
                });
        }

        // ── Address Checkbox Logic ───────────────────────────────────────────────
        function copyAddress() {
            const isChecked = document.getElementById('same_as_permanent').checked;

            if (isChecked) {
                const permProv = document.getElementById('perm_province');
                const tempProv = document.getElementById('temp_province');
                tempProv.value = permProv.value;
                tempProv.dispatchEvent(new Event('change'));

                setTimeout(() => {
                    const permDist = document.getElementById('perm_district');
                    const tempDist = document.getElementById('temp_district');
                    tempDist.value = permDist.value;
                    tempDist.dispatchEvent(new Event('change'));

                    setTimeout(() => {
                        document.getElementById('temp_municipality').value =
                            document.getElementById('perm_municipality').value;
                        document.getElementById('temp_address').value =
                            document.getElementById('perm_address').value;

                        ['temp_province', 'temp_district', 'temp_municipality', 'temp_address']
                            .forEach(id => {
                                const el = document.getElementById(id);
                                if (el.tagName === 'SELECT') el.setAttribute('disabled', true);
                                else el.setAttribute('readonly', true);
                            });
                    }, 50);
                }, 50);
            } else {
                ['temp_province', 'temp_district', 'temp_municipality'].forEach(id => {
                    const el = document.getElementById(id);
                    el.innerHTML = '<option value="">Select ' + id.replace('temp_', '').charAt(0).toUpperCase() + id
                        .replace('temp_', '').slice(1) + '</option>';
                    el.removeAttribute('disabled');
                });
                const addr = document.getElementById('temp_address');
                addr.value = '';
                addr.removeAttribute('readonly');
            }
        }

        // ── Dynamic Previous School Rows ─────────────────────────────────────────
        function addSchoolRow() {
            const tbody = document.getElementById('previousSchoolBody');
            const tr = document.createElement('tr');

            tr.innerHTML = `
        <td><input type="text" name="prev_school_name[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="prev_school_level[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="prev_school_board[]" class="form-control form-control-sm"></td>
        <td>
            <select name="prev_school_type[]" class="form-select form-select-sm">
                <option value=""></option>
                <option value="Government">Government</option>
                <option value="Private">Private</option>
            </select>
        </td>
        <td><input type="text" name="prev_school_symbol[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="prev_school_reg[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="prev_school_year[]" class="form-control form-control-sm"></td>
        <td><input type="text" name="prev_school_percentage[]" class="form-control form-control-sm"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm text-danger p-0" onclick="removeSchoolRow(this)">
                <i class="bi bi-trash-fill fs-5"></i>
            </button>
        </td>
    `;

            tbody.appendChild(tr);
        }

        function removeSchoolRow(btn) {
            const tbody = document.getElementById('previousSchoolBody');
            if (tbody.children.length > 1) {
                btn.closest('tr').remove();
            } else {
                const inputs = btn.closest('tr').querySelectorAll('input, select');
                inputs.forEach(input => input.value = '');
            }
        }

        // Ensure form submission doesn't drop disabled "Current Address" select values
        document.querySelector('form').addEventListener('submit', function() {
            const selects = document.querySelectorAll('#temp_province, #temp_district, #temp_municipality');
            selects.forEach(select => select.removeAttribute('disabled'));
        });

        const assignedIds = new Set(@json(array_values($selectedParents)));

        function assignParent(id, name) {
            if (assignedIds.has(id)) return;
            assignedIds.add(id);

            document.getElementById('noParentMsg').style.display = 'none';

            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill d-flex align-items-center gap-1 px-3 py-2';
            badge.style.cssText = 'background:#FFF3CD;color:#856404;font-size:12px';
            badge.id = `badge_${id}`;
            badge.innerHTML =
                `<i class="bi bi-person-fill"></i>${name}<button type="button" onclick="removeParent(${id})" class="btn-close btn-close-sm ms-1" style="font-size:.6rem"></button>`;
            document.getElementById('assignedParents').appendChild(badge);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'user_id[]';
            input.value = id;
            input.id = `input_${id}`;
            document.getElementById('parentInputs').appendChild(input);

            const rowButton = document.querySelector(`#parentTableBody tr[data-id="${id}"] button`);
            if (rowButton) rowButton.disabled = true;

            updateCount();
        }

        function removeParent(id) {
            assignedIds.delete(id);
            document.getElementById(`badge_${id}`)?.remove();
            document.getElementById(`input_${id}`)?.remove();
            if (assignedIds.size === 0) document.getElementById('noParentMsg').style.display = '';

            const rowButton = document.querySelector(`#parentTableBody tr[data-id="${id}"] button`);
            if (rowButton) rowButton.disabled = false;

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

        // ── Sibling search ───────────────────────────────────────
        let siblingDebounce;
        const selectedSiblingIds = new Set(@json($existingSiblings->pluck('id')->values()->toArray()));

        function siblingSearch(q) {
            clearTimeout(siblingDebounce);
            const results = document.getElementById('sibling_results');
            if (!q.trim()) { results.classList.add('d-none'); return; }
            siblingDebounce = setTimeout(() => {
                fetch(`{{ route('admin.students.search-sibling') }}?search=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(data => {
                        if (!data.results.length) {
                            results.innerHTML = '<div class="px-3 py-2 text-muted small">No students found.</div>';
                        } else {
                            results.innerHTML = data.results.map(s => {
                                const loc = s.section ? `${s.class} – ${s.section}` : s.class;
                                const already = selectedSiblingIds.has(s.id) ? ' opacity-50 pe-none' : '';
                                return `<div class="px-3 py-2 d-flex align-items-center justify-content-between sibling-row${already}"
                                    style="cursor:pointer;border-bottom:1px solid rgba(0,0,0,.05)"
                                    onmouseenter="this.style.background='rgba(6,182,212,.08)'"
                                    onmouseleave="this.style.background=''"
                                    onclick="addSibling(${s.id},'${s.name.replace(/'/g,"\\'")}','${loc.replace(/'/g,"\\'")}')">
                                    <div>
                                        <div class="fw-semibold small">${s.name}</div>
                                        <div class="text-muted" style="font-size:.75rem;">${loc}</div>
                                    </div>
                                    <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size:.7rem;">${s.adm}</span>
                                </div>`;
                            }).join('');
                        }
                        results.classList.remove('d-none');
                    });
            }, 300);
        }

        function addSibling(id, name, loc) {
            if (selectedSiblingIds.has(id)) return;
            selectedSiblingIds.add(id);
            document.getElementById('sibling_results').classList.add('d-none');
            document.getElementById('sibling_search').value = '';

            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill d-flex align-items-center gap-1 px-3 py-2';
            badge.style.cssText = 'background:rgba(6,182,212,.15);color:#0e7490;font-size:12px;border:1px solid rgba(6,182,212,.3)';
            badge.id = `sib_badge_${id}`;
            badge.innerHTML = `<i class="bi bi-person-fill"></i>${name} <span class="text-muted fw-normal">(${loc})</span>
                <button type="button" onclick="removeSibling(${id})" class="btn-close btn-close-sm ms-1" style="font-size:.55rem"></button>`;
            document.getElementById('sibling_selected').appendChild(badge);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'sibling_id[]';
            input.value = id;
            input.id = `sib_input_${id}`;
            document.getElementById('sibling_inputs').appendChild(input);
        }

        function removeSibling(id) {
            selectedSiblingIds.delete(id);
            document.getElementById(`sib_badge_${id}`)?.remove();
            document.getElementById(`sib_input_${id}`)?.remove();
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#sibling_search') && !e.target.closest('#sibling_results')) {
                document.getElementById('sibling_results')?.classList.add('d-none');
            }
        });

        // ── Add Parent via modal ─────────────────────────────────────
        document.getElementById('addParentForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('[type=submit]');
            const errDiv = document.getElementById('parentModalErrors');
            errDiv.classList.add('d-none');
            errDiv.innerHTML = '';
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';

            const fd = new FormData(this);
            const res = await fetch('{{ route('admin.parents.store-ajax') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json();

            if (data.success) {
                const p = data.parent;
                const fullName = p.name + (p.last_name ? ' ' + p.last_name : '');

                const tbody = document.getElementById('parentTableBody');
                const emptyRow = tbody.querySelector('td[colspan]');
                if (emptyRow) emptyRow.closest('tr').remove();
                const tr = document.createElement('tr');
                tr.dataset.id = p.id;
                tr.dataset.name = fullName;
                tr.dataset.email = p.email || '';
                tr.dataset.mobile = p.mobile || '';
                tr.innerHTML = `
                    <td><div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center fw-bold" style="width:30px;height:30px;font-size:.7rem">${fullName.charAt(0).toUpperCase()}</div></td>
                    <td class="fw-semibold">${fullName}</td>
                    <td class="text-muted">${p.email || ''}</td>
                    <td class="text-muted">${p.mobile || ''}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-success px-3" onclick="assignParent(${p.id},'${fullName.replace(/'/g,"\\'")}')"><i class="bi bi-check2 me-1"></i>Assign</button></td>
                `;
                tbody.prepend(tr);

                assignParent(p.id, fullName);

                bootstrap.Modal.getInstance(document.getElementById('addParentModal')).hide();
                this.reset();
            } else {
                const msgs = Object.values(data.errors || {}).flat();
                errDiv.innerHTML = msgs.map(m => `<div>${m}</div>`).join('');
                errDiv.classList.remove('d-none');
            }
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Create Parent';
            document.getElementById('modalParentUsername').value = '';
        });
    </script>
@endpush
