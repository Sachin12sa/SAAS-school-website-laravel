@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Students" :rows="$getRecord" :columns="['#', 'Student', 'Admission No', 'Class / Section', 'Contact', 'Status', 'Actions']" :create-url="route('admin.students.create')" create-text="Add student"
        createIcon="bi-person-plus-fill" createColor="warning" :search-url="route('admin.students.index')" :export-url="route('admin.students.export')" :search-fields="[
            ['name' => 'name', 'label' => 'Name', 'icon' => 'bi-person', 'placeholder' => 'Search name…'],
            [
                'name' => 'admission_number',
                'label' => 'Admission no',
                'icon' => 'bi-hash',
                'placeholder' => 'ADM-2082-…',
                'col' => 'col-md-2',
            ],
            [
                'name' => 'class_id',
                'label' => 'Class',
                'icon' => 'bi-building',
                'type' => 'select',
                'options' => $getClass->pluck('name', 'id')->toArray(),
                'col' => 'col-md-2',
            ],
            [
                'name' => 'session_id',
                'label' => 'Session',
                'icon' => 'bi-calendar3',
                'type' => 'select',
                'options' => $getSessions->pluck('name', 'id')->toArray(),
                'col' => 'col-md-2',
            ],
        ]">
        @forelse($getRecord as $key => $value)
            <tr>
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                {{-- Student avatar + name --}}
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if (!empty($value->profile_pic))
                                <img src="{{ asset('storage/' . $value->profile_pic) }}" class="rounded-circle shadow-sm"
                                    style="width:42px;height:42px;object-fit:cover" alt="{{ $value->name }}">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success fw-bold shadow-sm"
                                    style="width:42px;height:42px;font-size:.9rem;flex-shrink:0">
                                    {{ strtoupper(substr($value->name, 0, 1)) }}{{ strtoupper(substr($value->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold text-dark small">{{ $value->name }} {{ $value->last_name }}</div>
                            <div class="text-muted" style="font-size:.72rem">{{ $value->gender ?? '—' }} ·
                                {{ $value->session_name ?? '—' }}</div>
                        </div>
                    </div>
                </td>

                {{-- Admission --}}
                <td>
                    <span class="badge bg-primary bg-opacity-10 text-primary small fw-semibold">
                        {{ $value->admission_number ?? '—' }}
                    </span>
                    @if ($value->roll_number)
                        <div class="text-muted mt-1" style="font-size:.72rem">Roll: {{ $value->roll_number }}</div>
                    @endif
                </td>

                {{-- Class / Section --}}
                <td>
                    <div class="small fw-semibold text-dark">{{ $value->class_name ?? '—' }}</div>
                    <div class="text-muted" style="font-size:.72rem">{{ $value->section_name ?? 'No section' }}</div>
                </td>

                {{-- Contact --}}
                <td>
                    <div class="small text-muted">
                        <i class="bi bi-envelope me-1"></i>{{ $value->email }}
                    </div>
                    @if ($value->mobile_number)
                        <div class="small text-muted mt-1">
                            <i class="bi bi-phone me-1"></i>{{ $value->mobile_number }}
                        </div>
                    @endif
                </td>

                {{-- Status --}}
                <td><x-status :value="$value->status ?? 0" /></td>

                {{-- Actions --}}
                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <a href="{{ route('admin.students.edit', $value->id) }}"
                            class="btn btn-sm btn-outline-secondary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>
                        <x-confirm-modal :action="route('sms.admin.students.destroy', $value->id)" :message="'Delete ' . $value->name . ' ' . $value->last_name . '? This cannot be undone.'" method="DELETE">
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
