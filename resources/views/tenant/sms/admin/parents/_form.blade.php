{{-- resources/views/tenant/sms/admin/parents/_form.blade.php --}}
{{-- $record = null on create, User on edit --}}
@php $v = fn($field) => old($field, $record?->{$field}); @endphp

<div class="row g-4">

    {{-- Photo --}}
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-image text-{{ $record ? 'warning' : 'danger' }}"></i>
                <h6 class="mb-0 fw-semibold">Profile Photo</h6>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center gap-3 py-4">
                <div class="position-relative">
                    <img id="avatarPreview"
                        src="{{ $record ? $record->profileUrl() : asset('dist/assets/img/user.jpg') }}"
                        class="rounded-circle shadow"
                        style="width:110px;height:110px;object-fit:cover;border:3px solid #e9ecef">
                    <label for="profile_pic"
                        class="position-absolute bottom-0 end-0 btn btn-{{ $record ? 'warning' : 'danger' }} btn-sm rounded-circle p-1"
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

    {{-- Fields --}}
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-vcard text-{{ $record ? 'warning' : 'danger' }}"></i>
                <h6 class="mb-0 fw-semibold">Parent Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <x-form-input name="name" label="First Name" :required="true" :value="$v('name')" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="middle_name" label="Middle Name" :value="$v('middle_name')" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="last_name" label="Last Name" :required="true" :value="$v('last_name')" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="gender" label="Gender" :required="true" :options="[
                            ['id' => 'Male', 'name' => 'Male'],
                            ['id' => 'Female', 'name' => 'Female'],
                            ['id' => 'Other', 'name' => 'Other'],
                        ]"
                            :selected="$v('gender')" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="mobile_number" label="Mobile Number" :required="true" :value="$v('mobile_number')"
                            placeholder="98XXXXXXXX" />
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
                        ]" :selected="$v('blood_group')" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="occupation" label="Occupation" :value="$v('occupation')"
                            placeholder="e.g. Farmer, Business" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="address" label="Address" :value="old('address', $record?->current_address)" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="status" label="Status" :required="true" :options="[['id' => '1', 'name' => 'Active'], ['id' => '0', 'name' => 'Inactive']]"
                            :selected="old('status', $record?->status ?? '1')" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Credentials --}}
        @php
            $parSubdomain    = tenant('subdomain');
            $parCodeUsername = $suggestedUsername ?? ($record?->username ?? ($parSubdomain . 'p001'));
            $parRecentList   = $recentUsernames ?? collect();
        @endphp
        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill text-{{ $record ? 'warning' : 'danger' }}"></i>
                <h6 class="mb-0 fw-semibold">Login Credentials</h6>
            </div>
            <div class="card-body">

                {{-- Recently Assigned --}}
                @if($parRecentList->isNotEmpty())
                <div class="mb-4 p-3 rounded-3" style="background:#f8f9fa;border:1px solid #e9ecef;">
                    <div class="small fw-semibold text-secondary mb-2">
                        <i class="bi bi-clock-history me-1"></i>Recently Assigned Usernames
                        <span class="text-muted fw-normal ms-1">(last {{ $parRecentList->count() }})</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($parRecentList as $uname)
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

                {{-- Auto-Generate Options (create only) --}}
                @if(!$record)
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
                                          style="background:#b45309;color:#fff;font-size:1rem;letter-spacing:.04em;">{{ $parCodeUsername }}</code>
                                    <button type="button" class="btn btn-warning btn-sm px-3 fw-semibold"
                                            onclick="parUseUsername('{{ $parCodeUsername }}')">
                                        <i class="bi bi-check2 me-1"></i>Use
                                    </button>
                                </div>
                                <div class="text-muted mt-2" style="font-size:.7rem;">
                                    Format: <span class="font-monospace">{{ $parSubdomain }}p001, {{ $parSubdomain }}p002…</span>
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
                                          id="parNameUsername"
                                          style="background:#15803d;color:#fff;font-size:1rem;letter-spacing:.04em;">—</code>
                                    <button type="button" class="btn btn-success btn-sm px-3 fw-semibold"
                                            id="parUseNameBtn" onclick="parUseUsernameFromName()" disabled>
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
                            <span class="input-group-text bg-warning bg-opacity-10 text-warning border-warning border-opacity-25">
                                <i class="bi bi-at"></i>
                            </span>
                            <input type="text" name="username" id="parUsernameField"
                                   value="{{ old('username', $record?->username ?? $parCodeUsername) }}"
                                   class="form-control font-monospace fw-semibold @error('username') is-invalid @enderror"
                                   placeholder="{{ $parCodeUsername }}">
                        </div>
                        @error('username')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="col-md-4">
                        <x-form-input name="email" type="email" label="Email Address (Optional)"
                            :value="$v('email')" placeholder="parent@email.com" />
                    </div>

                    {{-- Password --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary">
                            <i class="bi bi-lock me-1"></i>Password
                            @if ($record)
                                <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1" style="font-size:.65rem">Optional</span>
                            @else
                                <span class="text-danger">*</span>
                            @endif
                        </label>
                        <div class="input-group">
                            <input type="password" name="password" id="parentPwd" {{ $record ? '' : 'required' }}
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="{{ $record ? 'Leave blank to keep current' : 'Min 6 characters' }}">
                            <button type="button" class="btn btn-outline-secondary px-3"
                                onclick="togglePwd('parentPwd',this)" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <script>
                function parUseUsername(val) {
                    document.getElementById('parUsernameField').value = val;
                }
                function parUseUsernameFromName() {
                    const val = document.getElementById('parNameUsername').textContent.trim();
                    if (val && val !== '—') parUseUsername(val);
                }
                (function () {
                    const nameEl    = document.querySelector('input[name="name"]');
                    const lastEl    = document.querySelector('input[name="last_name"]');
                    const displayEl = document.getElementById('parNameUsername');
                    const useBtn    = document.getElementById('parUseNameBtn');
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
    </div>

</div>
