@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Parents" :rows="$getRecord" :columns="['#', 'Parent', 'Contact', 'Occupation', 'Students', 'Status', 'Actions']" :create-url="route('sms.admin.parents.create')" create-text="Add parent"
        create-icon="bi-people-fill" createColor="danger" :search-url="route('sms.admin.parents.index')" :export-url="route('sms.admin.parents.export')" :search-fields="[
            ['name' => 'name', 'label' => 'Name', 'icon' => 'bi-person', 'placeholder' => 'Search name…'],
            [
                'name' => 'mobile_number',
                'label' => 'Mobile',
                'icon' => 'bi-phone',
                'placeholder' => 'Search mobile…',
                'col' => 'col-md-2',
            ],
            ['name' => 'email', 'label' => 'Email', 'icon' => 'bi-envelope', 'placeholder' => 'Search email…'],
        ]">
        @forelse($getRecord as $key => $value)
            <tr>
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if (!empty($value->profile_pic))
                                <img src="{{ asset('storage/' . $value->profile_pic) }}" class="rounded-circle shadow-sm"
                                    style="width:42px;height:42px;object-fit:cover">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger fw-bold shadow-sm"
                                    style="width:42px;height:42px;font-size:.9rem;flex-shrink:0">
                                    {{ strtoupper(substr($value->name, 0, 1)) }}{{ strtoupper(substr($value->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold text-dark small">{{ $value->name }} {{ $value->last_name }}</div>
                            <div class="text-muted" style="font-size:.72rem">{{ $value->gender ?? '—' }}</div>
                        </div>
                    </div>
                </td>

                <td>
                    <div class="small text-muted"><i class="bi bi-envelope me-1"></i>{{ $value->email }}</div>
                    @if ($value->mobile_number)
                        <div class="small text-muted mt-1"><i class="bi bi-phone me-1"></i>{{ $value->mobile_number }}</div>
                    @endif
                </td>

                <td class="small text-muted">{{ $value->occupation ?? '—' }}</td>

                {{-- Assigned students count --}}
                <td class="text-center">
                    <a href="{{ route('sms.admin.parents.my-students', $value->id) }}"
                        class="badge bg-success bg-opacity-10 text-success text-decoration-none">
                        <i class="bi bi-people me-1"></i>View students
                    </a>
                </td>

                <td><x-status :value="$value->status ?? 1" /></td>

                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <a href="{{ route('sms.admin.parents.edit', $value->id) }}"
                            class="btn btn-sm btn-outline-primary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>
                        <x-confirm-modal :action="route('sms.admin.parents.destroy', $value->id)" :message="'Delete ' . $value->name . ' ' . $value->last_name . '? This cannot be undone.'" method="DELETE">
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
