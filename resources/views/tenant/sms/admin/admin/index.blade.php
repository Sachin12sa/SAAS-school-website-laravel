@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Admins" :rows="$getRecord" :columns="['#', 'Name', 'Email', 'Status', 'Created', 'Actions']" :create-url="route('admin.admins.create')" create-text="Add new admin"
        create-icon="bi-person-plus-fill" :search-url="route('admin.admins.index')" :export-url="route('admin.admins.export')" :search-fields="[
            ['name' => 'name', 'label' => 'Name', 'icon' => 'bi-person', 'placeholder' => 'Search by name…'],
            ['name' => 'email', 'label' => 'Email', 'icon' => 'bi-envelope', 'placeholder' => 'Search by email…'],
            [
                'name' => 'date',
                'label' => 'Created Date',
                'icon' => 'bi-calendar3',
                'type' => 'date',
                'col' => 'col-md-3',
            ],
        ]">
        @forelse($getRecord as $key => $value)
            <tr>
                {{-- # --}}
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                {{-- Avatar + Name --}}
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if (!empty($value->profile_pic))
                                <img src="{{ asset('storage/' . $value->profile_pic) }}" alt="{{ $value->name }}"
                                    class="rounded-circle shadow-sm" style="width:42px;height:42px;object-fit:cover;">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary text-white fw-bold shadow-sm"
                                    style="width:42px;height:42px;font-size:.95rem;">
                                    {{ strtoupper(substr($value->name, 0, 1)) }}{{ strtoupper(substr($value->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold text-dark small">
                                {{ $value->name }} {{ $value->last_name ?? '' }}
                            </div>
                            <div class="text-muted" style="font-size:.75rem;">Administrator</div>
                        </div>
                    </div>
                </td>

                {{-- Email --}}
                <td>
                    <a href="mailto:{{ $value->email }}" class="text-muted small text-decoration-none">
                        <i class="bi bi-envelope me-1"></i>{{ $value->email }}
                    </a>
                </td>

                {{-- Status --}}
                <td>
                    {{-- status=0 means active in your DB, x-status expects 1=active --}}
                    <x-status :value="$value->status ?? 0" />
                </td>

                {{-- Created --}}
                <td>
                    <div class="small text-dark">{{ date('d M Y', strtotime($value->created_at)) }}</div>
                    <div class="text-muted" style="font-size:.72rem;">{{ date('h:i A', strtotime($value->created_at)) }}
                    </div>
                </td>

                {{-- Actions --}}
                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">

                        {{-- Edit --}}
                        <a href="{{ route('admin.admins.edit', $value->id) }}" class="btn btn-sm btn-outline-primary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>

                        {{-- Delete — correct route, correct method --}}
                        <x-confirm-modal :action="route('admin.admins.destroy', $value->id)" :message="'Delete ' . $value->name . '? This cannot be undone.'" method="DELETE">
                            <button type="button" class="btn btn-sm btn-outline-danger px-2" title="Delete">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </x-confirm-modal>

                    </div>
                </td>
            </tr>
        @empty
            {{-- empty handled by component --}}
        @endforelse

    </x-data-table>
@endsection
