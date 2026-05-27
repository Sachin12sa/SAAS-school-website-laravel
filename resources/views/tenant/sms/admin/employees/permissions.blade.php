@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row align-items-center mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                        style="width:46px;height:46px;font-size:1.4rem">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Designation Permissions</h4>
                        <span class="text-muted small">
                            Assign permissions to each designation — employees inherit access from their designation
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 text-end">
                <a href="{{ route('admin.employees.designation') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-diagram-3 me-2"></i>Manage Designations
                </a>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-shield-fill-check text-primary"></i>
                <span class="fw-semibold">Designations</span>
                <span class="badge bg-primary bg-opacity-10 text-primary ms-1">{{ $designations->count() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-uppercase text-secondary" style="font-size:.72rem;letter-spacing:.05em">
                                <th class="ps-4">#</th>
                                <th>Designation</th>
                                <th>Permissions Granted</th>
                                <th>Employees</th>
                                <th class="text-center pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($designations as $i => $designation)
                            <tr>
                                <td class="ps-4 text-muted small">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $designation->name }}</div>
                                </td>
                                <td>
                                    @php
                                        $activePermissionKeys = array_keys(\App\Support\PermissionList::all());
                                        $storedPermissions = $designation->permissions ?? [];
                                        $storedPermissionKeys = is_array($storedPermissions)
                                            ? (array_is_list($storedPermissions) ? array_values($storedPermissions) : array_keys(array_filter($storedPermissions)))
                                            : [];
                                        $currentPermissions = array_values(array_intersect($storedPermissionKeys, $activePermissionKeys));
                                        $legacyCount = count(array_diff($storedPermissionKeys, $activePermissionKeys));
                                        $count = count($currentPermissions);
                                    @endphp
                                    @if($count > 0)
                                        <span class="badge bg-success bg-opacity-10 text-success">
                                            {{ $count }} permission{{ $count === 1 ? '' : 's' }}
                                        </span>
                                        @if($legacyCount > 0)
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1">
                                                {{ $legacyCount }} old removed
                                            </span>
                                        @endif
                                    @else
                                        <span class="badge bg-warning bg-opacity-10 text-warning">
                                            No permissions set
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                        {{ $designation->employees_count }} employee{{ $designation->employees_count === 1 ? '' : 's' }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <a href="{{ route('admin.employees.permissions.edit', $designation->id) }}"
                                        class="btn btn-sm btn-outline-primary px-3">
                                        <i class="bi bi-shield-check me-1"></i>Set Permissions
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <i class="bi bi-diagram-3 d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                                    <div class="fw-semibold small">No designations yet</div>
                                    <p class="text-muted small mt-1">Create designations first, then assign permissions to them.</p>
                                    <a href="{{ route('admin.employees.designation') }}" class="btn btn-sm btn-primary mt-1">
                                        Go to Designations
                                    </a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="alert alert-info border-0 mt-4 d-flex align-items-start gap-3" style="background:rgba(56,189,248,.08)">
            <i class="bi bi-info-circle-fill text-info mt-1" style="font-size:1.1rem;flex-shrink:0"></i>
            <div class="small">
                <strong>How it works:</strong> Each employee is assigned a Designation (e.g. "Accountant", "Class Teacher").
                The permissions you set here automatically apply to every employee with that designation.
                School Admin (user_type=1) always has full access regardless of designation.
                All other staff accounts use user_type=2; job titles like Accountant or Librarian are designations only.
            </div>
        </div>
    </div>
</div>
@endsection
