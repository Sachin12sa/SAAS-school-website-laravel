@extends('tenant.sms.layouts.app')
@php $header_title = 'Edit Teacher'; @endphp

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center gap-2 mb-3">
                <a href="{{ route('admin.teachers.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
                <h5 class="fw-semibold mb-0">
                    <i class="bi bi-pencil-square me-2 text-primary"></i>
                    Edit — {{ $getRecord->name }} {{ $getRecord->last_name }}
                </h5>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            <form action="{{ route('admin.teachers.update', $getRecord->id) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-person me-2 text-primary"></i>Personal Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $getRecord->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Middle Name</label>
                                <input type="text" name="middle_name" class="form-control"
                                       value="{{ old('middle_name', $getRecord->middle_name) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Last Name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                                       value="{{ old('last_name', $getRecord->last_name) }}" required>
                                @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                                    @foreach(['Male','Female','Other'] as $g)
                                        <option value="{{ $g }}" @selected(old('gender', $getRecord->gender) === $g)>{{ $g }}</option>
                                    @endforeach
                                </select>
                                @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror"
                                       value="{{ old('date_of_birth', $getRecord->date_of_birth) }}" required>
                                @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Marital Status</label>
                                <select name="marital_status" class="form-select">
                                    <option value="">— Select —</option>
                                    <option value="0" @selected(old('marital_status', $getRecord->marital_status) == '0')>Single</option>
                                    <option value="1" @selected(old('marital_status', $getRecord->marital_status) == '1')>Married</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Current Address</label>
                                <input type="text" name="current_address" class="form-control"
                                       value="{{ old('current_address', $getRecord->current_address) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Permanent Address</label>
                                <input type="text" name="permanent_address" class="form-control"
                                       value="{{ old('permanent_address', $getRecord->permanent_address) }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-briefcase me-2 text-success"></i>Professional Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Date of Joining <span class="text-danger">*</span></label>
                                <input type="date" name="date_of_joining" class="form-control @error('date_of_joining') is-invalid @enderror"
                                       value="{{ old('date_of_joining', $getRecord->date_of_joining) }}" required>
                                @error('date_of_joining')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Qualification</label>
                                <input type="text" name="qualification" class="form-control"
                                       value="{{ old('qualification', $getRecord->qualification) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Work Experience</label>
                                <input type="text" name="work_experience" class="form-control"
                                       value="{{ old('work_experience', $getRecord->work_experience) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="0" @selected(old('status', $getRecord->status) == 0)>Active</option>
                                    <option value="1" @selected(old('status', $getRecord->status) == 1)>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Profile Photo</label>
                                @if($getRecord->profile_pic)
                                    <div class="mb-2">
                                        <img src="{{ url('storage/'.$getRecord->profile_pic) }}" class="rounded" height="60" alt="Current photo">
                                        <div class="text-muted" style="font-size:.72rem">Current photo</div>
                                    </div>
                                @endif
                                <input type="file" name="profile_pic" class="form-control @error('profile_pic') is-invalid @enderror" accept="image/*">
                                @error('profile_pic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-lock me-2 text-warning"></i>Login Credentials</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile_number" class="form-control @error('mobile_number') is-invalid @enderror"
                                       value="{{ old('mobile_number', $getRecord->mobile_number) }}" required>
                                @error('mobile_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $getRecord->email) }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">
                                    New Password
                                    <span class="text-muted fw-normal" style="font-size:.7rem">(leave blank to keep current)</span>
                                </label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-floppy-fill me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection
