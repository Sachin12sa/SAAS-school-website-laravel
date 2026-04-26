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

                            {{-- Admission Number --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-hash me-1"></i>Admission Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="admission_number" id="admission_number"
                                    value="{{ old('admission_number', $getRecord->admission_number) }}" required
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
                                <input type="text" name="roll_number" id="roll_number"
                                    value="{{ old('roll_number', $getRecord->roll_number) }}"
                                    class="form-control" placeholder="e.g. 01">
                            </div>

                            {{-- Class --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-building me-1"></i>Class <span class="text-danger">*</span>
                                </label>
                                <select name="class_id" id="class_id" required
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
                                <x-bs-date-input name="admission_date" label="Admission Date" :required="true"
                                    :value="old('admission_date', $getRecord->admission_date?->format('Y-m-d'))" />
                            </div>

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
                                                {{ old('blood_group', $getRecord->blood_group) == $bg ? 'checked' : '' }}>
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
                                ]" :selected="old('religion', $getRecord->religion)" />
                            </div>

                            {{-- Height --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Height</label>
                                <div class="input-group">
                                    <input type="text" name="height" value="{{ old('height', $getRecord->height) }}"
                                        class="form-control" placeholder="e.g. 150">
                                    <span class="input-group-text text-muted small">cm</span>
                                </div>
                            </div>

                            {{-- Weight --}}
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">Weight</label>
                                <div class="input-group">
                                    <input type="text" name="weight" value="{{ old('weight', $getRecord->weight) }}"
                                        class="form-control" placeholder="e.g. 45">
                                    <span class="input-group-text text-muted small">kg</span>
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

                {{-- ── Siblings Info (From Image 1) ────────────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill text-warning" style="font-size:14px"></i>
                        <h6 class="mb-0 fw-semibold">Siblings Info</h6>
                    </div>
                    <div class="card-body">
                        <div class="input-group" style="max-width: 500px;">
                            <input type="text" id="sibling_search" class="form-control"
                                placeholder="Enter Student Name or Username">
                            <button class="btn btn-info text-white" type="button"
                                style="background-color: #5bc0de; border-color: #46b8da;">
                                <i class="bi bi-search"></i>
                            </button>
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

                        {{-- Auto-Generate Options --}}
                        <div class="mb-4">
                            <div class="small fw-semibold text-secondary mb-2">
                                <i class="bi bi-magic me-1"></i>Auto-Generated Username Options
                                <span class="text-muted fw-normal">(click Use to fill the field)</span>
                            </div>
                            <div class="row g-3">
                                {{-- Type 1: Code --}}
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 h-100" style="background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1.5px solid #fde68a;">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width:32px;height:32px;background:#b45309;">
                                                <i class="bi bi-hash text-white" style="font-size:.8rem;"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-dark" style="font-size:.82rem;">Type 1 — Code Username</div>
                                                <div class="text-muted" style="font-size:.71rem;">System-generated sequential format</div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <code class="px-3 py-2 rounded-2 fw-bold"
                                                  style="background:#b45309;color:#fff;font-size:1rem;letter-spacing:.04em;">{{ $stuCodeUsername }}</code>
                                            <button type="button" class="btn btn-warning btn-sm px-3 fw-semibold"
                                                    onclick="stuUseUsername('{{ $stuCodeUsername }}')">
                                                <i class="bi bi-check2 me-1"></i>Use
                                            </button>
                                        </div>
                                        <div class="text-muted mt-2" style="font-size:.7rem;">
                                            Format: <span class="font-monospace">{{ $stuSubdomain }}s001, {{ $stuSubdomain }}s002…</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Type 2: Name-based --}}
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 h-100" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1.5px solid #bbf7d0;">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width:32px;height:32px;background:#16a34a;">
                                                <i class="bi bi-person-fill text-white" style="font-size:.8rem;"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-dark" style="font-size:.82rem;">Type 2 — Name Username</div>
                                                <div class="text-muted" style="font-size:.71rem;">Based on first + last name</div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <code class="px-3 py-2 rounded-2 fw-bold"
                                                  id="stuNameUsername"
                                                  style="background:#15803d;color:#fff;font-size:1rem;letter-spacing:.04em;">—</code>
                                            <button type="button" class="btn btn-success btn-sm px-3 fw-semibold"
                                                    id="stuUseNameBtn" onclick="stuUseUsernameFromName()" disabled>
                                                <i class="bi bi-check2 me-1"></i>Use
                                            </button>
                                        </div>
                                        <div class="text-muted mt-2" style="font-size:.7rem;">
                                            Fill First &amp; Last Name above to generate
                                        </div>
                                    </div>
                                </div>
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
                        function stuUseUsernameFromName() {
                            const val = document.getElementById('stuNameUsername').textContent.trim();
                            if (val && val !== '—') stuUseUsername(val);
                        }
                        (function () {
                            const nameEl    = document.querySelector('input[name="name"]');
                            const lastEl    = document.querySelector('input[name="last_name"]');
                            const displayEl = document.getElementById('stuNameUsername');
                            const useBtn    = document.getElementById('stuUseNameBtn');
                            if (!nameEl || !displayEl) return;
                            function slugify(s) { return s.toLowerCase().replace(/\s+/g, '').replace(/[^a-z0-9.]/g, ''); }
                            function update() {
                                const fn = slugify(nameEl.value);
                                const ln = lastEl ? slugify(lastEl.value) : '';
                                const suggested = fn && ln ? fn + '.' + ln : (fn || ln);
                                displayEl.textContent = suggested || '—';
                                if (useBtn) useBtn.disabled = !suggested;
                            }
                            nameEl.addEventListener('input', update);
                            if (lastEl) lastEl.addEventListener('input', update);
                            update();
                        })();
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

        function openAddParentModal() {
            window.open('{{ route('admin.parents.create') }}', '_blank');
        }
    </script>
@endpush
