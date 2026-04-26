@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Employees" :rows="$employees"
        :columns="['#', 'Employee', 'Contact', 'Role', 'Designation', 'Department', 'Status', 'Actions']"
        :create-url="route('admin.employees.create')" create-text="Add Employee"
        create-icon="bi-person-badge-fill" createColor="primary">

        @forelse($employees as $key => $emp)
            <tr>
                <td class="ps-4 text-muted small">{{ $employees->firstItem() + $key }}</td>

                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if ($emp->profile_pic)
                                <img src="{{ asset('storage/' . $emp->profile_pic) }}" class="rounded-circle shadow-sm"
                                    style="width:42px;height:42px;object-fit:cover">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary fw-bold shadow-sm"
                                    style="width:42px;height:42px;font-size:.9rem">
                                    {{ strtoupper(substr($emp->name, 0, 1)) }}{{ strtoupper(substr($emp->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold text-dark small">{{ $emp->name }} {{ $emp->last_name }}</div>
                            <div class="text-muted" style="font-size:.72rem">{{ $emp->email }}</div>
                        </div>
                    </div>
                </td>

                <td>
                    <div class="small text-muted"><i class="bi bi-phone me-1"></i>{{ $emp->mobile_number ?? '—' }}</div>
                </td>

                <td>
                    @php $roles = [1 => 'Admin', 2 => 'Employee', 3 => 'Student', 4 => 'Parent']; @endphp
                    <span class="badge bg-primary bg-opacity-10 text-primary">
                        {{ $roles[$emp->user_type] ?? 'Staff' }}
                    </span>
                </td>

                <td class="small text-muted">{{ $emp->designation?->name ?? '—' }}</td>

                <td class="small text-muted">{{ $emp->department?->name ?? '—' }}</td>

                <td><x-status :value="$emp->status ?? 1" /></td>

                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <a href="{{ route('admin.employees.edit', $emp->id) }}"
                            class="btn btn-sm btn-outline-primary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>
                        <x-confirm-modal :action="route('admin.employees.destroy', $emp->id)"
                            :message="'Delete ' . $emp->name . '? This cannot be undone.'" method="DELETE">
                            <button type="button" class="btn btn-sm btn-outline-danger px-2">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
        @endforelse
    </x-data-table>
@endsection
