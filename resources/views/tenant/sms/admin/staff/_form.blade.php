{{-- resources/views/tenant/sms/admin/teachers/_form.blade.php --}}
{{-- $record = null on create, User on edit --}}
@php
    $v = fn($field) => old($field, $record?->{$field});
    $color = $color ?? ($record ? 'info' : ($is_adding ? 'success' : 'dark'));
@endphp
<div class="row g-4">

    {{-- ══ LEFT: Profile Photo ══════════════════════════════════════════════ --}}
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-image text-{{ $color }}" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Profile Photo</h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center gap-3 py-4">
                <div class="position-relative">
                    <img id="avatarPreview"
                        src="{{ $record ? $record->profileUrl() : asset('dist/assets/img/user.jpg') }}"
                        class="rounded-circle shadow"
                        style="width:100px;height:100px;object-fit:cover;border:3px solid #e9ecef">
                    <label for="profile_pic"
                        class="position-absolute bottom-0 end-0 btn btn-{{ $color }} btn-sm rounded-circle p-1"
                        style="width:28px;height:28px;cursor:pointer">
                        <i class="bi bi-camera-fill" style="font-size:.7rem"></i>
                    </label>
                </div>
                <div class="text-center">
                    <div class="small fw-semibold text-dark">{{ $record ? 'Change Photo' : 'Upload Photo' }}</div>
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

        {{-- ── Personal Information ───────────────────────────────────── --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-vcard text-{{ $color }}" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Personal Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-input name="name" label="First Name" :required="true" :value="$v('name')"
                            placeholder="First name" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="middle_name" label="Middle Name" :value="$v('middle_name')"
                            placeholder="Middle name" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="last_name" label="Last Name" :required="true" :value="$v('last_name')"
                            placeholder="Last name" />
                    </div>
                    <div class="col-md-6">
                        <x-form-select name="gender" label="Gender" :required="true" :options="[
                            ['id' => 'Male', 'name' => 'Male'],
                            ['id' => 'Female', 'name' => 'Female'],
                            ['id' => 'Other', 'name' => 'Other'],
                        ]"
                            :selected="$v('gender')" />
                    </div>

                    {{-- Date of Birth (Removed the nested row) --}}
                    <div class="col-md-4">
                        <x-bs-date-input name="date_of_birth" label="Date of Birth" :required="true"
                            :value="$record ? $record->date_of_birth : ''" />
                    </div>

                    {{-- Marital Status --}}
                    <div class="col-md-4">
                        <x-form-select name="marital_status" label="Marital Status" :options="[['id' => '0', 'name' => 'Unmarried'], ['id' => '1', 'name' => 'Married']]"
                            :selected="old('marital_status', $record?->marital_status ?? '0')" />
                    </div>

                    {{-- Mobile --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-phone me-1"></i>Mobile Number <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                            <input type="text" name="mobile_number" required value="{{ $v('mobile_number') }}"
                                class="form-control @error('mobile_number') is-invalid @enderror"
                                placeholder="e.g. 9800000000">
                        </div>
                        @error('mobile_number')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Date of Joining (Fixed Name & Label) --}}
                    <div class="col-md-4">
                        <x-bs-date-input name="date_of_joining" label="Date of Joining" :required="true"
                            :value="$record ? $record->date_of_joining : date('Y-m-d')" />
                    </div>

                    {{-- Status --}}
                    <div class="col-md-4">
                        <x-form-select name="status" label="Status" :required="true" :options="[['id' => '0', 'name' => 'Active'], ['id' => '01', 'name' => 'Inactive']]"
                            :selected="old('status', $record?->status ?? '0')" />
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Address & Qualifications ─────────────────────────────────── --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt-fill text-{{ $color }}" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Address &amp; Qualifications</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    {{-- Current Address - textarea --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Current Address</label>
                        <textarea name="current_address" rows="3" class="form-control" placeholder="Street, City, State…">{{ $v('current_address') }}</textarea>
                    </div>

                    {{-- Permanent Address - textarea --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Permanent Address</label>
                        <textarea name="permanent_address" rows="3" class="form-control" placeholder="Permanent address if different…">{{ $v('permanent_address') }}</textarea>
                    </div>

                    {{-- Qualification --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Qualification</label>
                        <textarea name="qualification" rows="2" class="form-control" placeholder="e.g. B.Ed, M.Sc…">{{ $v('qualification') }}</textarea>
                    </div>

                    {{-- Work Experience --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Work Experience</label>
                        <textarea name="work_experience" rows="2" class="form-control" placeholder="e.g. 5 years at City School…">{{ $v('work_experience') }}</textarea>
                    </div>

                    {{-- Note --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Note</label>
                        <textarea name="note" rows="2" class="form-control" placeholder="Any additional notes…">{{ $v('note') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Login Credentials ───────────────────────────────────────── --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill text-{{ $color }}" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Login Credentials</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form-input name="email" type="email" label="Email Address" :required="true"
                            :value="$v('email')" placeholder="{{ $record ? '' : 'teacher@school.com' }}" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-lock me-1"></i>Password
                            @if ($record)
                                <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"
                                    style="font-size:.6rem">Optional</span>
                            @else
                                <span class="text-danger">*</span>
                            @endif
                        </label>
                        <div class="input-group">
                            <input type="password" name="password" id="teacherPwd" {{ $record ? '' : 'required' }}
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="{{ $record ? 'Leave blank to keep current' : 'Set a strong password' }}">
                            <button type="button" class="btn btn-outline-secondary px-3"
                                onclick="togglePwd('teacherPwd',this)" tabindex="-1">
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
