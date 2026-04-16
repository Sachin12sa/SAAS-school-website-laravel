@extends('tenant.sms.layouts.app')

@section('content')

<x-form-page
    title="Edit Admin"
    subtitle="Back to Admin List"
    :back-url="route('admin.admins.index')"
    :action="route('admin.admins.update.by-id', $getRecord->id)"
    method="PUT"
    :enctype="true"
    icon="bi-person-badge-fill"
    icon-color="warning"
    submit-text="Update Admin"
    submit-icon="bi-floppy-fill"
    submit-color="btn-warning text-dark"
    :record="$getRecord"
>

    <div class="row g-4">

        {{-- ── LEFT: Profile Photo ─────────────────────────────────── --}}
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-image text-warning"></i>
                    <h6 class="mb-0 fw-semibold">Profile Photo</h6>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center gap-3 py-4">
                    <div class="position-relative">
                        {{-- profileUrl() from HasProfilePic trait (Day 3) --}}
                        <img id="avatarPreview"
                             src="{{ $getRecord->profileUrl() }}"
                             alt="Profile"
                             class="rounded-circle shadow"
                             style="width:110px;height:110px;object-fit:cover;border:3px solid #e9ecef;">
                        <label for="profile_pic"
                               class="position-absolute bottom-0 end-0 btn btn-warning btn-sm rounded-circle p-1"
                               style="width:30px;height:30px;cursor:pointer;" title="Change photo">
                            <i class="bi bi-camera-fill" style="font-size:.75rem;"></i>
                        </label>
                    </div>
                    <div class="text-center">
                        <div class="small fw-semibold text-dark">Change Photo</div>
                        <div class="text-muted" style="font-size:.72rem;">JPG, PNG · Max 2MB</div>
                    </div>
                    <input type="file" id="profile_pic" name="profile_pic"
                           class="d-none" accept="image/*"
                           onchange="previewAvatar(this,'avatarPreview')">
                    @error('profile_pic')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── RIGHT: Account Details ───────────────────────────────── --}}
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock-fill text-warning"></i>
                    <h6 class="mb-0 fw-semibold">Account Details</h6>
                </div>
                <div class="card-body">
                    <div class="row g-4">

                        {{-- Name --}}
                        <div class="col-md-6">
                            <x-form-input
                                name="name"
                                label="Full Name"
                                :value="old('name', $getRecord->name)"
                                placeholder="Full name"
                            />
                        </div>

                        {{-- Email --}}
                        <div class="col-md-6">
                            <x-form-input
                                name="email"
                                type="email"
                                label="Email Address"
                                :value="old('email', $getRecord->email)"
                                :required="true"
                            />
                        </div>

                        {{-- Password (optional on edit) --}}
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-lock me-1"></i>New Password
                                <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1"
                                      style="font-size:.65rem;">Optional</span>
                            </label>
                            <div class="input-group">
                                <input type="password" name="password" id="adminEditPassword"
                                       placeholder="Leave blank to keep current"
                                       class="form-control @error('password') is-invalid @enderror">
                                <button type="button" class="btn btn-outline-secondary px-3"
                                        onclick="togglePwd('adminEditPassword',this)" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text text-muted">
                                <i class="bi bi-info-circle me-1"></i>Leave blank to keep current password.
                            </div>
                            @error('password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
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
    const icon  = btn.querySelector('i');
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
function previewAvatar(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById(previewId).src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endpush