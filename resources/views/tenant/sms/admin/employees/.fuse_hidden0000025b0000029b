@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                    style="width:46px;height:46px;font-size:1.4rem">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <h4 class="mb-0 fw-semibold">
                        Permissions &mdash; <span class="text-primary">{{ $designation->name }}</span>
                    </h4>
                    <a href="{{ route('admin.employees.permissions') }}" class="text-muted small text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i>Back to Designations
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        <form method="POST" action="{{ route('admin.employees.permissions.update', $designation->id) }}">
            @csrf
            @method('PUT')

            {{-- Global toggle bar --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="small text-muted">
                        Select which actions employees with the
                        <strong class="text-dark">{{ $designation->name }}</strong> designation can perform.
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm px-3" onclick="toggleAll(true)">
                            <i class="bi bi-check-all me-1"></i>Select All
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="toggleAll(false)">
                            <i class="bi bi-x-circle me-1"></i>Clear All
                        </button>
                    </div>
                </div>
            </div>

            {{-- Permission Groups --}}
            @foreach($groups as $groupName => $perms)
            @php $groupKey = Str::slug($groupName, '_'); @endphp
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header d-flex align-items-center justify-content-between py-2"
                    style="border-left:4px solid #0D9488;cursor:pointer"
                    onclick="toggleGroup('group_{{ $groupKey }}')">
                    <div class="d-flex align-items-center gap-2">
                        <input type="checkbox"
                            class="form-check-input group-master"
                            id="master_{{ $groupKey }}"
                            onclick="event.stopPropagation(); masterToggle('{{ $groupKey }}', this.checked)"
                            {{ collect($designation->permissions ?? [])->intersect(array_keys($perms))->count() === count($perms) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold mb-0"
                            for="master_{{ $groupKey }}"
                            onclick="event.stopPropagation()">
                            {{ $groupName }}
                        </label>
                        <span class="badge bg-primary bg-opacity-10 text-primary small">{{ count($perms) }}</span>
                    </div>
                    <i class="bi bi-chevron-down text-muted" id="chevron_{{ $groupKey }}"></i>
                </div>
                <div class="card-body" id="group_{{ $groupKey }}">
                    <div class="row g-2">
                        @foreach($perms as $key => $label)
                        <div class="col-md-3 col-sm-6">
                            <div class="form-check">
                                <input class="form-check-input perm-check perm-group-{{ $groupKey }}"
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $key }}"
                                    id="perm_{{ $key }}"
                                    {{ in_array($key, $designation->permissions ?? old('permissions', [])) ? 'checked' : '' }}
                                    onchange="updateMaster('{{ $groupKey }}')">
                                <label class="form-check-label small" for="perm_{{ $key }}">{{ $label }}</label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach

            {{-- Submit --}}
            <div class="d-flex gap-3 mt-4 mb-5">
                <button type="submit" class="btn btn-primary px-5">
                    <i class="bi bi-save me-2"></i>Save Permissions
                </button>
                <a href="{{ route('admin.employees.permissions') }}" class="btn btn-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleAll(checked) {
    document.querySelectorAll('.perm-check').forEach(cb => cb.checked = checked);
    document.querySelectorAll('.group-master').forEach(cb => {
        cb.checked = checked;
        cb.indeterminate = false;
    });
}

function masterToggle(groupKey, checked) {
    document.querySelectorAll('.perm-group-' + groupKey).forEach(cb => cb.checked = checked);
}

function updateMaster(groupKey) {
    const all     = document.querySelectorAll('.perm-group-' + groupKey);
    const checked = document.querySelectorAll('.perm-group-' + groupKey + ':checked');
    const master  = document.getElementById('master_' + groupKey);
    master.checked       = all.length === checked.length;
    master.indeterminate = checked.length > 0 && checked.length < all.length;
}

function toggleGroup(groupId) {
    const el      = document.getElementById(groupId);
    const key     = groupId.replace('group_', '');
    const chevron = document.getElementById('chevron_' + key);
    if (el.style.display === 'none') {
        el.style.display = '';
        chevron.className = 'bi bi-chevron-down text-muted';
    } else {
        el.style.display = 'none';
        chevron.className = 'bi bi-chevron-right text-muted';
    }
}

// Init indeterminate on load
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.group-master').forEach(master => {
        const groupKey = master.id.replace('master_', '');
        const all      = document.querySelectorAll('.perm-group-' + groupKey);
        const checked  = document.querySelectorAll('.perm-group-' + groupKey + ':checked');
        if (checked.length > 0 && checked.length < all.length) {
            master.indeterminate = true;
            master.checked = false;
        }
    });
});
</script>
@endpush
