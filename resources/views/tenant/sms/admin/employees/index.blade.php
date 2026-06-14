@extends('tenant.sms.layouts.app')

@section('style')
    @parent
    <style>
        .employee-permission-modal {
            --perm-modal-bg:#ffffff;
            --perm-modal-soft:#f6f8fb;
            --perm-modal-border:#dfe5ee;
            --perm-modal-text:#26303f;
            --perm-modal-muted:#667085;
        }
        html.dark .employee-permission-modal {
            --perm-modal-bg:#0f172a;
            --perm-modal-soft:rgba(255,255,255,.06);
            --perm-modal-border:rgba(255,255,255,.12);
            --perm-modal-text:#f8fafc;
            --perm-modal-muted:rgba(255,255,255,.65);
        }
        .employee-permission-modal .modal-content {
            background:var(--perm-modal-bg);
            color:var(--perm-modal-text);
            border:1px solid var(--perm-modal-border);
            border-radius:12px;
        }
        .employee-permission-modal .modal-header,
        .employee-permission-modal .modal-footer {
            border-color:var(--perm-modal-border);
        }
        .employee-permission-modal .permission-group {
            border:1px solid var(--perm-modal-border);
            border-radius:8px;
            background:var(--perm-modal-soft);
            overflow:hidden;
        }
        .employee-permission-modal .permission-group-title {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            padding:10px 12px;
            border-bottom:1px solid var(--perm-modal-border);
            font-weight:800;
        }
        .employee-permission-modal .permission-grid {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:8px 12px;
            padding:12px;
        }
        .employee-permission-modal .permission-option {
            min-height:34px;
            display:flex;
            align-items:flex-start;
            gap:8px;
            color:var(--perm-modal-text);
        }
        .employee-permission-modal .form-check-input:disabled + label {
            color:var(--perm-modal-muted);
        }
        .employee-permission-modal .permission-note {
            color:var(--perm-modal-muted);
            font-size:.82rem;
        }
    </style>
@endsection

@section('content')
    @php
        $pageUser = auth()->user();
        $canAddEmployee = $pageUser?->canAccess('create_user') ?? false;
        $canEditEmployee = $pageUser?->canAccess('create_user') ?? false;
        $canEditEmployeePermissions = $pageUser?->canAccess('create_user') ?? false;
        $canViewEmployeeDetail = $pageUser?->canAccessAny(['all_staffs', 'staff_view_only', 'staff_assigned', 'create_user']) ?? false;
        $canViewEmployeeLogin = $pageUser?->canAccessAny(['staff_password_view', 'create_user']) ?? false;
        $showEmployeeActions = $canEditEmployee || $canViewEmployeeDetail;
    @endphp
    <x-people.directory
        title="Employees"
        mode="employee"
        :rows="$employees"
        :search-url="route('admin.employees.index')"
        :export-url="route('admin.employees.export')"
        :create-url="$canAddEmployee ? route('admin.employees.create') : null"
        :create-permission="['create_user']"
        :export-permission="['all_staffs', 'staff_view_only', 'staff_assigned', 'create_user']"
        create-text="Add Employee"
        accent="primary"
        :id-card-templates="$idCardTemplates"
        :certificate-templates="$certificateTemplates"
        :certificate-print-url="url('admin/certificate/employee-print')"
        certificate-ids-name="employee_ids">

        <x-slot name="filters">
            <div class="row g-2">
                <div class="col-md-2">
                    <select name="user_type" class="form-select">
                        <option value="">Access Level</option>
                        @foreach($roleLabels as $val => $label)
                            <option value="{{ $val }}" {{ request('user_type') == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="designation_id" class="form-select">
                        <option value="">Filter by Position</option>
                        @foreach($designations as $designation)
                            <option value="{{ $designation->id }}" {{ request('designation_id') == $designation->id ? 'selected' : '' }}>{{ $designation->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="department_id" class="form-select">
                        <option value="">Filter by Department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Enabled</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </div>
        </x-slot>

        <x-slot name="head">
            <tr>
                <th style="width:40px;"><input type="checkbox" class="form-check-input people-check people-master-check"></th>
                <th>Image</th>
                <th>Name</th>
                <th>Department</th>
                <th>Position</th>
                <th>Access Level</th>
                <th>Email/Username</th>
                @if($canViewEmployeeLogin)
                    <th>Dummy Password</th>
                @endif
                <th>Phone No.</th>
                @if($showEmployeeActions)
                    <th>Action</th>
                @endif
            </tr>
        </x-slot>

        @forelse($employees as $employee)
            @php
                $roleLabel = $roleLabels[$employee->user_type] ?? 'Staff';
            @endphp
            <tr>
                <td><input type="checkbox" value="{{ $employee->id }}" class="form-check-input people-check people-row-check"></td>
                <td>
                    @if($employee->profile_pic)
                        <img src="{{ url(Storage::url($employee->profile_pic)) }}" class="people-avatar" alt="{{ $employee->name }}">
                    @else
                        <span class="people-avatar-fallback">{{ strtoupper(substr($employee->name, 0, 1)) }}{{ strtoupper(substr($employee->last_name ?? '', 0, 1)) }}</span>
                    @endif
                </td>
                <td>
                    <div class="people-name">{{ $employee->name }} {{ $employee->last_name }}</div>
                    <div class="people-muted d-flex align-items-center gap-2 flex-wrap">
                        <span>{{ $employee->gender ?: '—' }}</span>
                        @if($employee->qualification)
                            <span class="people-chip" style="font-size:.68rem;min-height:22px;padding:0 8px;"><i class="bi bi-mortarboard me-1"></i>{{ $employee->qualification }}</span>
                        @endif
                    </div>
                    @if($employee->joining_date)
                        <div class="people-muted" style="font-size:.74rem;"><i class="bi bi-calendar-check me-1"></i>Joined {{ bs_date($employee->joining_date) }}</div>
                    @endif
                </td>
                <td>{{ $employee->department?->name ?? '—' }}</td>
                <td>{{ $employee->designationModel()?->name ?? '—' }}</td>
                <td>
                    <div>{{ strtolower($roleLabel) }}</div>
                    @if($canEditEmployeePermissions)
                        <button type="button"
                            class="btn btn-link p-0 text-primary text-decoration-none small fw-bold"
                            data-bs-toggle="modal"
                            data-bs-target="#employeePermissionModal{{ $employee->id }}">
                            <i class="bi bi-pencil-square"></i> Edit
                        </button>
                    @endif
                </td>
                <td>
                    <div>{{ $employee->email ?: '—' }}</div>
                    <div class="people-name" style="font-size:.86rem;">{{ $employee->username ?: '—' }}</div>
                </td>
                @if($canViewEmployeeLogin)
                    <td>
                        <div class="people-login-mask">
                            <span>***</span>
                        </div>
                        @if($canEditEmployee)
                            <button type="button"
                               class="btn btn-sm btn-warning mt-1"
                               data-reset-pw-url="{{ route('admin.employees.reset-password', $employee->id) }}"
                               data-reset-pw-name="{{ $employee->name }}"
                               title="Reset password — generates a new one, shown once">
                               <i class="bi bi-key-fill me-1"></i>Reset
                            </button>
                        @endif
                    </td>
                @endif
                <td>{{ $employee->mobile_number ?: '—' }}</td>
                @if($showEmployeeActions)
                    <td>
                        <div class="people-row-actions">
                            @if($canEditEmployee)
                                <a href="{{ route('admin.employees.edit', $employee->id) }}" class="btn btn-sm btn-primary people-mini-btn"><i class="bi bi-pencil-fill"></i>Edit</a>
                            @endif
                            @if($canViewEmployeeDetail)
                                <a href="{{ route('admin.employees.show', $employee->id) }}" class="btn btn-sm btn-warning people-mini-btn text-white"><i class="bi bi-eye-fill"></i>Detail</a>
                            @endif
                            @if($canEditEmployee && (int) $employee->id !== (int) auth()->id())
                                <x-confirm-modal :action="route('admin.employees.destroy', $employee->id)" :message="'Delete ' . $employee->name . ' ' . ($employee->last_name ?? '') . '? Records are retained (soft delete) and their login is revoked.'" method="DELETE">
                                    <button type="button" class="btn btn-sm btn-outline-danger people-mini-btn"><i class="bi bi-trash3-fill"></i>Delete</button>
                                </x-confirm-modal>
                            @endif
                            <span class="people-chip green">{{ ($employee->status ?? 1) ? 'Shown in app' : 'Hidden' }}</span>
                        </div>
                    </td>
                @endif
            </tr>
        @empty
        @endforelse
    </x-people.directory>

    @if($canEditEmployeePermissions)
    @foreach($employees as $employee)
        @php
            $inheritedPermissions = $employee->inheritedPermissions();
            $personalPermissions = $employee->personalPermissions();
            $effectivePermissions = $employee->effectivePermissions();
        @endphp
        <div class="modal fade employee-permission-modal" id="employeePermissionModal{{ $employee->id }}" tabindex="-1" aria-labelledby="employeePermissionModalLabel{{ $employee->id }}" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <form class="modal-content" method="POST" action="{{ route('admin.employees.personal-permissions.update', $employee->id) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-1" id="employeePermissionModalLabel{{ $employee->id }}">
                                Permissions - {{ $employee->name }} {{ $employee->last_name }}
                            </h5>
                            <div class="permission-note">
                                @php $desigModel = $employee->designationModel(); @endphp
                                {{ $desigModel?->name ? 'Inherited from '.$desigModel->name.' designation' : 'No designation assigned' }}.
                                Add personal permissions here when one employee needs extra access.
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if((int) $employee->user_type === 1)
                            <div class="alert alert-info mb-3">
                                School admin accounts already have full access. Personal permissions are saved for record keeping, but access is not restricted for this user type.
                            </div>
                        @endif

                        <div class="row g-3">
                            @foreach($permissionGroups as $groupName => $perms)
                                <div class="col-12">
                                    <div class="permission-group">
                                        <div class="permission-group-title">
                                            <span>{{ $groupName }}</span>
                                            <span class="badge bg-primary">{{ count($perms) }}</span>
                                        </div>
                                        <div class="permission-grid">
                                            @foreach($perms as $key => $label)
                                                @php
                                                    $isInherited = in_array($key, $inheritedPermissions, true);
                                                    $isPersonal = in_array($key, $personalPermissions, true);
                                                    $isChecked = in_array($key, $effectivePermissions, true);
                                                @endphp
                                                <div class="permission-option">
                                                    <input class="form-check-input"
                                                        type="checkbox"
                                                        id="employee_{{ $employee->id }}_permission_{{ $key }}"
                                                        value="{{ $key }}"
                                                        @if(! $isInherited) name="permissions[]" @endif
                                                        {{ $isChecked ? 'checked' : '' }}
                                                        {{ $isInherited ? 'disabled' : '' }}>
                                                    <label class="form-check-label small" for="employee_{{ $employee->id }}_permission_{{ $key }}">
                                                        {{ $label }}
                                                        @if($isInherited)
                                                            <span class="badge bg-secondary ms-1">Designation</span>
                                                        @elseif($isPersonal)
                                                            <span class="badge bg-success ms-1">Personal</span>
                                                        @endif
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="{{ route('admin.employees.permissions') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-shield-check me-1"></i>Designation Permissions
                        </a>
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Save Personal Access
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
    @endif

    @include('tenant.sms.admin.partials._password_reset')
@endsection
