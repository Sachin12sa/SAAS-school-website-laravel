@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $fullName = trim(($getRecord->name ?? '') . ' ' . ($getRecord->last_name ?? ''));
        $initials = strtoupper(substr($getRecord->name ?? 'U', 0, 1) . substr($getRecord->last_name ?? '', 0, 1));
        $isStaff = in_array((int) $getRecord->user_type, [1, 2], true);
    @endphp

    <x-account.shell title="My Account" :subtitle="'Manage your profile, contact details, and account identity.'"
        :icon="$portal['icon']" :accent="$portal['accent']" :back-url="$portal['dashboard']">

        <form method="POST" action="{{ $portal['account'] }}" enctype="multipart/form-data" autocomplete="off">
            @csrf

            <div class="row g-4">
                <div class="col-lg-3">
                    <x-account.panel body-class="account-avatar-card">
                        <div class="position-relative d-inline-block">
                            @if ($getRecord->getProfile())
                                <img src="{{ $getRecord->getProfile() }}" id="avatarPreview" class="account-avatar"
                                    alt="{{ $fullName }}">
                            @else
                                <div id="avatarFallback" class="account-avatar-fallback"
                                    style="background: {{ $portal['accent'] }};">{{ $initials ?: 'U' }}</div>
                                <img src="" id="avatarPreview" class="account-avatar d-none" alt="{{ $fullName }}">
                            @endif

                            <label for="profile_pic" class="account-avatar-upload"
                                style="background: {{ $portal['accent'] }};" title="Change photo">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                        </div>

                        <input type="file" name="profile_pic" id="profile_pic" class="d-none" accept="image/*"
                            onchange="previewAccountAvatar(this)">

                        <h5 class="mt-3 mb-1 fw-bold">{{ $fullName ?: $getRecord->username }}</h5>
                        <div class="text-muted small">{{ $getRecord->email ?: $getRecord->username }}</div>
                        <span class="badge mt-3 px-3 py-2"
                            style="background: {{ $portal['accent'] }}22;color: {{ $portal['accent'] }};border:1px solid {{ $portal['accent'] }}44;">
                            <i class="bi {{ $portal['icon'] }} me-1"></i>{{ $portal['label'] }}
                        </span>

                        <div class="mt-4 text-start">
                            <div class="account-meta-row">
                                <span class="text-muted">Mobile</span>
                                <strong>{{ $getRecord->mobile_number ?: '-' }}</strong>
                            </div>
                            <div class="account-meta-row">
                                <span class="text-muted">Status</span>
                                <strong>{{ (int) $getRecord->status === 1 ? 'Active' : 'Inactive' }}</strong>
                            </div>
                            <div class="account-meta-row">
                                <span class="text-muted">Username</span>
                                <strong class="text-truncate">{{ $getRecord->username ?: '-' }}</strong>
                            </div>
                            @foreach (($academic['rows'] ?? []) as $metaLabel => $metaValue)
                                <div class="account-meta-row">
                                    <span class="text-muted">{{ $metaLabel }}</span>
                                    <strong class="text-truncate">{{ $metaValue }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <a href="{{ $portal['password'] }}" class="btn btn-outline-secondary w-100 mt-3">
                            <i class="bi bi-shield-lock me-1"></i>Change Password
                        </a>
                        @if (in_array((int) auth()->user()->user_type, [1, 2, 5, 6], true))
                            <a href="{{ route('security.two-factor') }}" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="bi bi-shield-check me-1"></i>Two-Factor Auth
                                @if (auth()->user()->hasTwoFactorEnabled())
                                    <span class="badge bg-success ms-1">On</span>
                                @else
                                    <span class="badge bg-secondary ms-1">Off</span>
                                @endif
                            </a>
                        @endif
                    </x-account.panel>
                </div>

                <div class="col-lg-9">
                    <x-account.panel title="Personal Information" icon="bi-person-lines-fill" :accent="$portal['accent']" class="mb-4">
                            <div class="account-section-grid">
                                <x-form-input name="name" label="First Name" :value="$getRecord->name" required />
                                <x-form-input name="middle_name" label="Middle Name" :value="$getRecord->middle_name" />
                                <x-form-input name="last_name" label="Last Name" :value="$getRecord->last_name" />
                                <x-form-input name="email" label="Email Address" type="email" :value="$getRecord->email" />
                                <x-form-input name="mobile_number" label="Mobile Number" :value="$getRecord->mobile_number" />
                                <x-form-select name="gender" label="Gender" :selected="$getRecord->gender"
                                    :options="['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']" />
                                <x-form-input name="date_of_birth" label="Date of Birth" type="date"
                                    :value="optional($getRecord->date_of_birth)->format('Y-m-d')" />
                                <x-form-input name="blood_group" label="Blood Group" :value="$getRecord->blood_group" />
                                <x-form-input name="religion" label="Religion" :value="$getRecord->religion" />
                                <x-form-input name="occupation" label="Occupation" :value="$getRecord->occupation" />
                            </div>
                    </x-account.panel>

                    <x-account.panel title="Address Details" icon="bi-geo-alt-fill" :accent="$portal['accent']" class="mb-4">
                            <div class="account-section-grid">
                                <x-form-textarea name="current_address" label="Current Address" :value="$getRecord->current_address"
                                    rows="3" />
                                <x-form-textarea name="permanent_address" label="Permanent Address" :value="$getRecord->permanent_address"
                                    rows="3" />
                            </div>
                    </x-account.panel>

                    @if ($isStaff)
                        <x-account.panel title="Bank Details" icon="bi-bank2" :accent="$portal['accent']" class="mb-4">
                                <div class="account-section-grid">
                                    <x-form-input name="bank_name" label="Bank Name" :value="$getRecord->bank_name" />
                                    <x-form-input name="holder_name" label="Account Holder" :value="$getRecord->holder_name" />
                                    <x-form-input name="bank_branch" label="Bank Branch" :value="$getRecord->bank_branch" />
                                    <x-form-input name="account_no" label="Account Number" :value="$getRecord->account_no" />
                                    <x-form-input name="ifsc_code" label="IFSC / Bank Code" :value="$getRecord->ifsc_code" />
                                    <x-form-input name="qualification" label="Qualification" :value="$getRecord->qualification" />
                                </div>
                        </x-account.panel>
                    @endif

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ $portal['dashboard'] }}" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-success px-5 fw-bold">
                            <i class="bi bi-check2-circle me-1"></i>Save Account
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </x-account.shell>
@endsection

@section('script')
    <script>
        function previewAccountAvatar(input) {
            if (!input.files || !input.files[0]) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('avatarPreview');
                const fallback = document.getElementById('avatarFallback');
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                fallback?.classList.add('d-none');
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
@endsection
