@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $pageUser = auth()->user();
        $canAddParent = $pageUser?->canAccessAny(['student_add_update', 'create_user']) ?? false;
        $canEditParent = $canAddParent;
    @endphp

    <x-people.directory
        title="Parents"
        mode="parent"
        :rows="$getRecord"
        :search-url="route('admin.parents.index')"
        :export-url="route('admin.parents.export')"
        :create-url="$canAddParent ? route('admin.parents.create') : null"
        :create-permission="['student_add_update', 'create_user']"
        :export-permission="['student_record_report', 'students_records', 'create_user']"
        create-text="Add Parent"
        accent="danger">

        <x-slot name="filters">
            <div class="row g-2">
                <div class="col-md-4">
                    <input name="mobile_number" value="{{ request('mobile_number') }}" class="form-control" placeholder="Filter by mobile number">
                </div>
                <div class="col-md-4">
                    <input name="email" value="{{ request('email') }}" class="form-control" placeholder="Filter by email">
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.parents.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </div>
        </x-slot>

        <x-slot name="head">
            <tr>
                <th style="width:40px;"><input type="checkbox" class="form-check-input people-check people-master-check"></th>
                <th>Parent Identity</th>
                <th>Contact</th>
                <th>Occupation</th>
                <th>Students</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </x-slot>

        @forelse($getRecord as $parent)
            <tr>
                <td><input type="checkbox" value="{{ $parent->id }}" class="form-check-input people-check people-row-check"></td>
                <td>
                    <div class="d-flex align-items-center gap-3">
                        @if($parent->profile_pic)
                            <img src="{{ url(Storage::url($parent->profile_pic)) }}" class="people-avatar" alt="{{ $parent->name }}">
                        @else
                            <span class="people-avatar-fallback">{{ strtoupper(substr($parent->name, 0, 1)) }}{{ strtoupper(substr($parent->last_name ?? '', 0, 1)) }}</span>
                        @endif
                        <div>
                            <div class="people-name">{{ $parent->name }} {{ $parent->last_name }}</div>
                            <div class="people-muted d-flex align-items-center gap-2 flex-wrap">
                                <span>{{ $parent->gender ?: '—' }}</span>
                                @if($parent->username)
                                    <span class="people-chip" style="font-size:.68rem;min-height:22px;padding:0 8px;"><i class="bi bi-person-badge me-1"></i>{{ $parent->username }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div><i class="bi bi-envelope text-muted me-1"></i>{{ $parent->email ?: '—' }}</div>
                    <div class="people-muted"><i class="bi bi-telephone me-1"></i>{{ $parent->mobile_number ?: '—' }}</div>
                    @if($parent->perm_address)
                        <div class="people-muted"><i class="bi bi-geo-alt me-1"></i>{{ \Illuminate\Support\Str::limit($parent->perm_address, 40) }}</div>
                    @endif
                </td>
                <td>{{ $parent->occupation ?: '—' }}</td>
                <td>
                    <a href="{{ route('admin.parents.my-students', $parent->id) }}" class="people-chip green text-decoration-none">
                        <i class="bi bi-people me-1"></i>{{ $parent->students_count }} {{ \Illuminate\Support\Str::plural('Student', $parent->students_count) }}
                    </a>
                </td>
                <td>
                    <span class="people-chip green">{{ ($parent->status ?? 1) ? 'Enabled' : 'Disabled' }}</span>
                </td>
                <td>
                    <div class="people-row-actions">
                        <a href="{{ route('admin.parents.my-students', $parent->id) }}" class="btn btn-sm btn-outline-success people-mini-btn"><i class="bi bi-people-fill"></i>Students</a>
                        @if($canEditParent)
                            <a href="{{ route('admin.parents.edit', $parent->id) }}" class="btn btn-sm btn-primary people-mini-btn"><i class="bi bi-pencil-fill"></i>Edit</a>
                            <x-confirm-modal :action="route('admin.parents.destroy', $parent->id)" :message="'Delete ' . $parent->name . ' ' . $parent->last_name . '? This cannot be undone.'" method="DELETE">
                                <button type="button" class="btn btn-sm btn-outline-danger people-mini-btn">
                                    <i class="bi bi-trash3-fill"></i>Delete
                                </button>
                            </x-confirm-modal>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
        @endforelse
    </x-people.directory>
@endsection
