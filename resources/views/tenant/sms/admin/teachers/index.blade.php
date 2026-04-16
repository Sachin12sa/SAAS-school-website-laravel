@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Teachers" :rows="$getRecord" :columns="['#', 'Teacher', 'Contact', 'Qualification', 'Joined', 'Status', 'Actions']" :create-url="route('admin.teachers.create')" create-text="Add teacher"
        createIcon="bi-person-workspace" createColor="success" :search-url="route('admin.teachers.index')" :export-url="route('admin.teachers.export')" :search-fields="[
            ['name' => 'name', 'label' => 'Name', 'icon' => 'bi-person', 'placeholder' => 'Search name…'],
            ['name' => 'email', 'label' => 'Email', 'icon' => 'bi-envelope', 'placeholder' => 'Search email…'],
        ]">
        @forelse($getRecord as $key => $value)
            <tr>
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                {{-- Teacher avatar + name --}}
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if (!empty($value->profile_pic))
                                <img src="{{ asset('storage/' . $value->profile_pic) }}" class="rounded-circle shadow-sm"
                                    style="width:42px;height:42px;object-fit:cover">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info fw-bold shadow-sm"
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

                <td>
                    <div class="small">{{ $value->qualification ?? '—' }}</div>
                    @if ($value->work_experience)
                        <div class="text-muted" style="font-size:.72rem">{{ $value->work_experience }} exp.</div>
                    @endif
                </td>

                <td>
                    @if ($value->date_of_joining)
                        <div class="small text-dark">{{ \Carbon\Carbon::parse($value->date_of_joining)->format('d M Y') }}
                        </div>
                    @else
                        <span class="text-muted small">—</span>
                    @endif
                </td>

                <td><x-status :value="$value->status ?? 1" /></td>

                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <a href="{{ route('admin.teachers.edit', $value->id) }}"
                            class="btn btn-sm btn-outline-primary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>
                        <x-confirm-modal :action="route('admin.teachers.destroy', $value->id)" :message="'Delete ' . $value->name . ' ' . $value->last_name . '? This cannot be undone.'" method="DELETE">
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
