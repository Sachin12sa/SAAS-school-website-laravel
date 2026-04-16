@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Edit Student" subtitle="Back to Student List" :back-url="route('sms.admin.students.index')" :action="route('sms.admin.students.update', $getRecord->id)" method="PUT"
        :enctype="true" icon="bi-person-lines-fill" icon-color="warning" submit-text="Update Student"
        submit-icon="bi-floppy-fill" submit-color="btn-warning text-dark" :record="$getRecord">
        <div class="row g-4">

            {{-- ══ LEFT: Photo ══════════════════════════════════════════════ --}}
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-image text-warning"></i>
                        <h6 class="mb-0 fw-semibold">Profile Photo</h6>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center gap-3 py-4">
                        <div class="position-relative">
                            <img id="avatarPreview" src="{{ $getRecord->profileUrl() }}" class="rounded-circle shadow"
                                style="width:110px;height:110px;object-fit:cover;border:3px solid #e9ecef">
                            <label for="profile_pic"
                                class="position-absolute bottom-0 end-0 btn btn-warning btn-sm rounded-circle p-1"
                                style="width:30px;height:30px;cursor:pointer">
                                <i class="bi bi-camera-fill" style="font-size:.75rem"></i>
                            </label>
                        </div>
                        <div class="text-center">
                            <div class="small fw-semibold text-dark">Change Photo</div>
                            <div class="text-muted" style="font-size:.72rem">JPG, PNG · Max 2MB</div>
                        </div>
                        <input type="file" id="profile_pic" name="profile_pic" class="d-none" accept="image/*"
                            onchange="previewAvatar(this,'avatarPreview')">
                        @error('profile_pic')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ══ RIGHT: Details ═══════════════════════════════════════════ --}}
            <div class="col-lg-9">

                {{-- Personal Info --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-person-vcard text-warning"></i>
                        <h6 class="mb-0 fw-semibold">Personal Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <x-form-input name="name" label="First Name" :required="true" :value="old('name', $getRecord->name)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="middle_name" label="Middle Name" :value="old('middle_name', $getRecord->middle_name)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="last_name" label="Last Name" :required="true" :value="old('last_name', $getRecord->last_name)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-select name="gender" label="Gender" :required="true" :options="[
                                    ['id' => 'Male', 'name' => 'Male'],
                                    ['id' => 'Female', 'name' => 'Female'],
                                    ['id' => 'Other', 'name' => 'Other'],
                                ]"
                                    :selected="old('gender', $getRecord->gender)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="date_of_birth" label="Date of Birth" type="date" :required="true"
                                    :value="old('date_of_birth', $getRecord->date_of_birth?->format('Y-m-d'))" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="admission_date" label="Admission Date" type="date" :required="true"
                                    :value="old('admission_date', $getRecord->admission_date?->format('Y-m-d'))" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="mobile_number" label="Mobile Number" :value="old('mobile_number', $getRecord->mobile_number)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-select name="blood_group" label="Blood Group" :options="[
                                    ['id' => 'A+', 'name' => 'A+'],
                                    ['id' => 'A-', 'name' => 'A-'],
                                    ['id' => 'B+', 'name' => 'B+'],
                                    ['id' => 'B-', 'name' => 'B-'],
                                    ['id' => 'O+', 'name' => 'O+'],
                                    ['id' => 'O-', 'name' => 'O-'],
                                    ['id' => 'AB+', 'name' => 'AB+'],
                                    ['id' => 'AB-', 'name' => 'AB-'],
                                ]"
                                    :selected="old('blood_group', $getRecord->blood_group)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="religion" label="Religion" :value="old('religion', $getRecord->religion)" />
                            </div>
                            <div class="col-md-3">
                                <x-form-input name="height" label="Height (cm)" :value="old('height', $getRecord->height)" />
                            </div>
                            <div class="col-md-3">
                                <x-form-input name="weight" label="Weight (kg)" :value="old('weight', $getRecord->weight)" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Academic --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-mortarboard text-warning"></i>
                        <h6 class="mb-0 fw-semibold">Academic Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <x-form-input name="admission_number" label="Admission Number" :required="true"
                                    :value="old('admission_number', $getRecord->admission_number)" />
                            </div>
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
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-diagram-3 me-1"></i>Section
                                </label>
                                <select name="section_id" id="section_id" class="form-select">
                                    <option value="">-- No section --</option>
                                    @foreach ($getSections as $section)
                                        <option value="{{ $section->id }}"
                                            {{ old('section_id', $getRecord->section_id) == $section->id ? 'selected' : '' }}>
                                            {{ $section->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <x-form-input name="roll_number" label="Roll Number" :value="old('roll_number', $getRecord->roll_number)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-select name="session_id" label="Academic Session" :options="$getSessions"
                                    :selected="old('session_id', $getRecord->session_id)" />
                            </div>
                            <div class="col-md-4">
                                <x-form-select name="status" label="Status" :required="true" :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]"
                                    :selected="old('status', $getRecord->status)" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Login Credentials --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                        <h6 class="mb-0 fw-semibold">Login Credentials</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-form-input name="email" type="email" label="Email Address" :required="true"
                                    :value="old('email', $getRecord->email)" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-secondary">
                                    <i class="bi bi-lock me-1"></i>New Password
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"
                                        style="font-size:.65rem">Optional</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" name="password" id="studentPwd" class="form-control"
                                        placeholder="Leave blank to keep current">
                                    <button type="button" class="btn btn-outline-secondary px-3"
                                        onclick="togglePwd('studentPwd',this)" tabindex="-1">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Parent Assignment --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill text-warning"></i>
                        <h6 class="mb-0 fw-semibold">Assigned Parents</h6>
                    </div>
                    <div class="card-body">
                        <select name="user_id[]" class="form-select" multiple style="min-height:80px">
                            @foreach ($getParent as $parent)
                                <option value="{{ $parent->id }}"
                                    {{ in_array($parent->id, $selectedParents) ? 'selected' : '' }}>
                                    {{ $parent->name }} {{ $parent->last_name }} — {{ $parent->mobile_number }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted">Hold Ctrl/Cmd to select multiple</div>
                    </div>
                </div>

            </div>
        </div>
    </x-form-page>
@endsection

@push('scripts')
    <script>
        function togglePwd(id, btn) {
            const input = document.getElementById(id);
            const icon = btn.querySelector('i');
            input.type = input.type === 'password' ? 'text' : 'password';
            icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }

        function previewAvatar(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => document.getElementById(previewId).src = e.target.result;
                reader.readAsDataURL(input.files[0]);
            }
        }

        function loadSections(classId) {
            const select = document.getElementById('section_id');
            select.innerHTML = '<option value="">Loading…</option>';
            if (!classId) {
                select.innerHTML = '<option value="">-- No section --</option>';
                return;
            }
            fetch(`{{ route('sms.admin.students.sections') }}?class_id=${classId}`)
                .then(r => r.json())
                .then(sections => {
                    select.innerHTML = '<option value="">-- No section --</option>';
                    sections.forEach(s => select.innerHTML += `<option value="${s.id}">${s.name}</option>`);
                });
        }
    </script>
@endpush
