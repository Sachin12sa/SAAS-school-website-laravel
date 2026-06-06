{{-- resources/views/tenant/sms/admin/employees/_form.blade.php --}}
{{-- $record = null on create, User on edit --}}
@php $v = fn($field) => old($field, $record?->{$field}); @endphp

{{-- ══════════════════════════════════════════════════════════════════
     SECTION 1 — Academic / Job Details
═══════════════════════════════════════════════════════════════════ --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi bi-briefcase-fill text-primary" style="font-size:14px"></i>
        <h6 class="mb-0 fw-semibold">Job Details</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <input type="hidden" name="user_type" value="{{ isset($record) ? $record->user_type : 2 }}">

            {{-- Joining Date --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold small text-secondary">
                    Joining Date <span class="text-danger">*</span>
                </label>
                <x-bs-date-input type="date" name="joining_date" required value="{{ $v('joining_date') }}"
                    class="form-control @error('joining_date') is-invalid @enderror">
                </x-bs-date-input>
                @error('joining_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Status --}}
            <div class="col-md-3">
                <x-form-select name="status" label="Status" :required="true" :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]" :selected="old('status', $record?->status ?? '1')" />
            </div>

            {{-- Designation --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold small text-secondary">Designation</label>
                <select name="designation_id" class="form-select @error('designation_id') is-invalid @enderror">
                    <option value="">-- Select Designation --</option>
                    @foreach ($designations as $d)
                        <option value="{{ $d->id }}" {{ $v('designation_id') == $d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>
                @error('designation_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Department --}}
            <div class="col-md-3">
                <label class="form-label fw-semibold small text-secondary">Department</label>
                <select name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                    <option value="">-- Select Department --</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $v('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Qualification --}}
            <div class="col-md-4">
                <x-form-input name="qualification" label="Qualification" :value="$v('qualification')"
                    placeholder="e.g. M.Ed, B.Sc, MBA" />
            </div>

            {{-- Work Experience --}}
            <div class="col-md-4">
                <x-form-input name="work_experience" label="Experience Details" :value="$v('work_experience')"
                    placeholder="e.g. 3 years at ABC School" />
            </div>

            {{-- Total Experience --}}
            <div class="col-md-4">
                <x-form-input name="total_experience" label="Total Experience" :value="$v('total_experience')"
                    placeholder="e.g. 5 Years" />
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     SECTION 2 — Employee Personal Details + Photo
═══════════════════════════════════════════════════════════════════ --}}
<div class="row g-4 mb-4">

    {{-- Profile Photo --}}
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-image text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Profile Photo</h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center gap-3 py-4">
                <div class="position-relative">
                    <img id="avatarPreview"
                        src="{{ $record && $record->profile_pic ? url(Storage::url($record->profile_pic)) : asset('dist/assets/img/user.jpg') }}"
                        class="rounded-circle shadow"
                        style="width:110px;height:110px;object-fit:cover;border:3px solid #e9ecef">
                    <label for="profile_pic"
                        class="position-absolute bottom-0 end-0 btn btn-primary btn-sm rounded-circle p-1"
                        style="width:30px;height:30px;cursor:pointer">
                        <i class="bi bi-camera-fill" style="font-size:.75rem"></i>
                    </label>
                </div>
                <div class="text-center">
                    <div class="small fw-semibold text-dark">{{ $record ? 'Change Photo' : 'Upload Photo' }}</div>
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

    {{-- Personal Details --}}
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-vcard text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Employee Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    {{-- Name --}}
                    <div class="col-md-6">
                        <x-form-input name="name" label="Full Name" :required="true" :value="$v('name')"
                            placeholder="First name" />
                    </div>

                    {{-- Gender --}}
                    <div class="col-md-3">
                        <x-form-select name="gender" label="Gender" :options="[
                            ['id' => 'Male', 'name' => 'Male'],
                            ['id' => 'Female', 'name' => 'Female'],
                            ['id' => 'Other', 'name' => 'Other'],
                        ]" :selected="$v('gender')" />
                    </div>

                    {{-- Religion --}}
                    <div class="col-md-3">
                        <x-form-input name="religion" label="Religion" :value="$v('religion')"
                            placeholder="e.g. Hindu, Buddhist" />
                    </div>

                    {{-- Blood Group --}}
                    <div class="col-md-3">
                        <x-form-select name="blood_group" label="Blood Group" :options="[
                            ['id' => 'A+', 'name' => 'A+'],
                            ['id' => 'A-', 'name' => 'A-'],
                            ['id' => 'B+', 'name' => 'B+'],
                            ['id' => 'B-', 'name' => 'B-'],
                            ['id' => 'O+', 'name' => 'O+'],
                            ['id' => 'O-', 'name' => 'O-'],
                            ['id' => 'AB+', 'name' => 'AB+'],
                            ['id' => 'AB-', 'name' => 'AB-'],
                        ]" :selected="$v('blood_group')" />
                    </div>

                    {{-- Date of Birth --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Date of Birth</label>
                        <input type="date" name="date_of_birth" value="{{ $v('date_of_birth') }}"
                            class="form-control @error('date_of_birth') is-invalid @enderror">
                        @error('date_of_birth')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Mobile --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small text-secondary">
                            Mobile No
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                            <input type="text" name="mobile_number" value="{{ $v('mobile_number') }}"
                                class="form-control @error('mobile_number') is-invalid @enderror"
                                placeholder="98XXXXXXXX">
                        </div>
                        @error('mobile_number')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- ══ ADDRESS SECTION ══════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
            <i class="bi bi-geo-alt-fill text-primary" style="font-size:14px"></i>
            <h6 class="mb-0 fw-semibold">Address Information</h6>
        </div>
        <div class="card-body">

            {{-- Permanent Address --}}
            <h6 class="fw-bold mb-3" style="font-size:15px">Permanent Address</h6>
            <x-nepal-address prefix="perm" :saved="$record
                ? [
                    'province' => $record->perm_province ?? '',
                    'district' => $record->perm_district ?? '',
                    'municipality' => $record->perm_municipality ?? '',
                    'address' => $record->perm_address ?? '',
                ]
                : []" />

            <hr class="my-4">

            {{-- Current / Present Address --}}
            <div class="d-flex align-items-center gap-3 mb-3">
                <h6 class="fw-bold mb-0" style="font-size:15px">Present (Current) Address</h6>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="emp_same_as_permanent"
                        onchange="empCopyAddress()">
                    <label class="form-check-label fw-bold small" for="emp_same_as_permanent">
                        Same as Permanent Address
                    </label>
                </div>
            </div>
            <x-nepal-address prefix="temp" :saved="$record
                ? [
                    'province' => $record->temp_province ?? '',
                    'district' => $record->temp_district ?? '',
                    'municipality' => $record->temp_municipality ?? '',
                    'address' => $record->temp_address ?? '',
                ]
                : []" />

        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     SECTION 3 — Login Details
═══════════════════════════════════════════════════════════════════ --}}
@php
    $subdomain = tenant('subdomain');
    $codeUsername = $suggestedUsername ?? ($record?->username ?? $subdomain . 'e001');
    $recentUsernameList = $recentUsernames ?? collect();
@endphp
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi bi-shield-lock-fill text-primary" style="font-size:14px"></i>
        <h6 class="mb-0 fw-semibold">Login Details</h6>
    </div>
    <div class="card-body">

        {{-- Recently Assigned Usernames --}}
        @if ($recentUsernameList->isNotEmpty())
            <div class="mb-4 p-3 rounded-3" style="background:#f8f9fa;border:1px solid #e9ecef;">
                <div class="small fw-semibold text-secondary mb-2">
                    <i class="bi bi-clock-history me-1"></i>Recently Assigned Usernames
                    <span class="text-muted fw-normal ms-1">(last {{ $recentUsernameList->count() }})</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($recentUsernameList as $uname)
                        <span class="badge rounded-pill px-3 py-2 font-monospace"
                            style="background:#e8f0fe;color:#1a56db;font-size:.8rem;border:1px solid #c7d9f8;">
                            <i class="bi bi-person-badge me-1" style="font-size:.7rem;"></i>{{ $uname }}
                        </span>
                    @endforeach
                </div>
                <div class="text-muted mt-2" style="font-size:.72rem;">
                    <i class="bi bi-info-circle me-1"></i>These usernames are already taken. The next available ones
                    are suggested below.
                </div>
            </div>
        @endif

        {{-- Auto-Generate Username Options (create only) --}}
        @if (!$record)
            <div class="mb-4">
                <div class="small fw-semibold text-secondary mb-2">
                    <i class="bi bi-magic me-1"></i>Auto-Generated Username Options
                    <span class="text-muted fw-normal">(click Use to fill the field)</span>
                </div>
                <div class="row g-3">
                    {{-- Type 1: Code username --}}
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100"
                            style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border:1.5px solid #bfdbfe;">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width:32px;height:32px;background:#2563eb;">
                                    <i class="bi bi-hash text-white" style="font-size:.8rem;"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size:.82rem;">Type 1 — Code
                                        Username</div>
                                    <div class="text-muted" style="font-size:.71rem;">System-generated sequential
                                        format</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <code class="px-3 py-2 rounded-2 fw-bold"
                                    style="background:#1e40af;color:#fff;font-size:1rem;letter-spacing:.04em;">{{ $codeUsername }}</code>
                                <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold"
                                    onclick="empUseUsername('{{ $codeUsername }}')">
                                    <i class="bi bi-check2 me-1"></i>Use
                                </button>
                            </div>
                            <div class="text-muted mt-2" style="font-size:.7rem;">
                                Format: <span class="font-monospace">{{ $subdomain }}e001,
                                    {{ $subdomain }}e002…</span>
                            </div>
                        </div>
                    </div>

                    {{-- Type 2: Name-based username --}}
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100"
                            style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1.5px solid #bbf7d0;">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width:32px;height:32px;background:#16a34a;">
                                    <i class="bi bi-person-fill text-white" style="font-size:.8rem;"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size:.82rem;">Type 2 — Name
                                        Username</div>
                                    <div class="text-muted" style="font-size:.71rem;">Based on first + last name</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <code class="px-3 py-2 rounded-2 fw-bold" id="empNameUsername"
                                    style="background:#15803d;color:#fff;font-size:1rem;letter-spacing:.04em;">—</code>
                                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold"
                                    id="empUseNameBtn" onclick="empUseUsernameFromName()" disabled>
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
        @endif

        <div class="row g-3">
            {{-- Username --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-person-badge me-1"></i>Username
                </label>
                <div class="input-group">
                    <span
                        class="input-group-text bg-primary bg-opacity-10 text-primary border-primary border-opacity-25">
                        <i class="bi bi-at"></i>
                    </span>
                    <input type="text" name="username" id="empUsernameField"
                        value="{{ old('username', $record?->username ?? $codeUsername) }}"
                        class="form-control font-monospace fw-semibold @error('username') is-invalid @enderror"
                        placeholder="{{ $codeUsername }}">
                </div>
                @error('username')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Email (optional) --}}
            <div class="col-md-4">
                <x-form-input name="email" type="email" label="Email Address (Optional)" :value="$v('email')"
                    placeholder="employee@school.com" />
            </div>

            {{-- Password --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-lock me-1"></i>Password
                    @if ($record)
                        <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"
                            style="font-size:.65rem">Optional</span>
                    @else
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <div class="input-group">
                    <input type="password" name="password" id="empPwd"
                        {{ $record ? '' : 'required' }}
                        autocomplete="new-password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="{{ $record ? 'Leave blank to keep current' : 'Min 6 characters' }}"
                        value="">
                    <button type="button" class="btn btn-outline-secondary px-3" onclick="togglePwd('empPwd', this)"
                        tabindex="-1"><i class="bi bi-eye"></i></button>
                </div>
                @if($record)
                    <div class="form-text text-muted small">
                        <i class="bi bi-info-circle me-1"></i>Leave blank to keep the current password.
                    </div>
                @endif
                @error('password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Confirm Password --}}
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-lock-fill me-1"></i>Retype Password
                    @if (!$record)
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <div class="input-group">
                    <input type="password" name="password_confirmation" id="empPwdConfirm"
                        {{ $record ? '' : 'required' }}
                        autocomplete="new-password"
                        class="form-control"
                        placeholder="{{ $record ? 'Leave blank to keep current' : 'Repeat password' }}"
                        value="">
                    <button type="button" class="btn btn-outline-secondary px-3"
                        onclick="togglePwd('empPwdConfirm', this)" tabindex="-1"><i class="bi bi-eye"></i></button>
                </div>
            </div>
        </div>

        <script>
            function empUseUsername(val) {
                document.getElementById('empUsernameField').value = val;
            }

            function empUseUsernameFromName() {
                const val = document.getElementById('empNameUsername').textContent.trim();
                if (val && val !== '—') empUseUsername(val);
            }
            (function() {
                const nameEl = document.querySelector('input[name="name"]');
                const lastEl = document.querySelector('input[name="last_name"]');
                const displayEl = document.getElementById('empNameUsername');
                const useBtn = document.getElementById('empUseNameBtn');
                if (!nameEl || !displayEl) return;

                function slugify(s) {
                    return s.toLowerCase().replace(/\s+/g, '').replace(/[^a-z0-9.]/g, '');
                }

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

{{-- ══════════════════════════════════════════════════════════════════
     SECTION 4 — Social Links
═══════════════════════════════════════════════════════════════════ --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi bi-share-fill text-primary" style="font-size:14px"></i>
        <h6 class="mb-0 fw-semibold">Social Links</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-facebook me-1 text-primary"></i>Facebook
                </label>
                <input type="url" name="facebook" value="{{ $v('facebook') }}"
                    class="form-control @error('facebook') is-invalid @enderror"
                    placeholder="https://facebook.com/username">
                @error('facebook')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-twitter-x me-1"></i>Twitter / X
                </label>
                <input type="url" name="twitter" value="{{ $v('twitter') }}"
                    class="form-control @error('twitter') is-invalid @enderror"
                    placeholder="https://twitter.com/username">
                @error('twitter')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">
                    <i class="bi bi-linkedin me-1 text-info"></i>LinkedIn
                </label>
                <input type="url" name="linkedin" value="{{ $v('linkedin') }}"
                    class="form-control @error('linkedin') is-invalid @enderror"
                    placeholder="https://linkedin.com/in/username">
                @error('linkedin')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════
     SECTION 5 — Bank Details
═══════════════════════════════════════════════════════════════════ --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi bi-bank2 text-primary" style="font-size:14px"></i>
        <h6 class="mb-0 fw-semibold">Bank Details</h6>
        <div class="ms-auto form-check mb-0">
            <input class="form-check-input" type="checkbox" id="skip_bank_details" name="skip_bank_details"
                value="1" {{ $v('skip_bank_details') ? 'checked' : '' }} onchange="toggleBankFields(this)">
            <label class="form-check-label fw-semibold small" for="skip_bank_details">
                Skip Bank Details
            </label>
        </div>
    </div>
    <div class="card-body" id="bankFields" style="{{ $v('skip_bank_details') ? 'display:none' : '' }}">
        <div class="row g-3">
            <div class="col-md-4">
                <x-form-input name="bank_name" label="Bank Name" :value="$v('bank_name')"
                    placeholder="e.g. NIC Asia Bank" />
            </div>
            <div class="col-md-4">
                <x-form-input name="holder_name" label="Account Holder Name" :value="$v('holder_name')"
                    placeholder="Full name as per bank" />
            </div>
            <div class="col-md-4">
                <x-form-input name="bank_branch" label="Branch" :value="$v('bank_branch')"
                    placeholder="e.g. Kathmandu, New Road" />
            </div>
            <div class="col-md-4">
                <x-form-input name="bank_address" label="Bank Address" :value="$v('bank_address')"
                    placeholder="Bank full address" />
            </div>
            <div class="col-md-4">
                <x-form-input name="ifsc_code" label="SWIFT / IFSC Code" :value="$v('ifsc_code')"
                    placeholder="e.g. NICBNPKA" />
            </div>
            <div class="col-md-4">
                <x-form-input name="account_no" label="Account Number" :value="$v('account_no')"
                    placeholder="e.g. 0012345678901" />
            </div>
        </div>
    </div>
</div>
