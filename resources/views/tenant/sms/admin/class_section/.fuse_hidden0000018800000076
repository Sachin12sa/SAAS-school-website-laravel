@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Section List" :rows="$getRecord" :columns="['#', 'Section Name', 'Class', 'Capacity', 'Students', 'Status', 'Actions']"
        :search-url="route('admin.sms.sections.index')" :search-fields="[
        [
            'name' => 'class_id',
            'label' => 'Filter by Class',
            'type' => 'select',
            'options' => $getClass->pluck('name', 'id'),
        ],
        [
            'name' => 'section_name',
            'label' => 'Section Name',
            'placeholder' => 'Search by section...',
        ],
    ]" :create-url="route('admin.sms.sections.create')" create-text="Add New Section" create-icon="bi-diagram-3-fill"
        create-color="success">

        @forelse($getRecord as $key => $section)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                {{-- Section Name with Icon Style --}}
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center"
                            style="width: 32px; height: 32px; border-radius: 8px !important;">
                            <i class="bi bi-grid-fill" style="font-size: 0.85rem;"></i>
                        </div>
                        <span class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $section->name }}</span>
                    </div>
                </td>

                <td>
                    <span class="badge bg-primary bg-opacity-10 text-primary border-0"
                        style="font-size: 0.75rem; padding: 5px 10px; border-radius: 6px;">
                        {{ $section->class_name }}
                    </span>
                </td>

                <td>
                    <span class="badge bg-purple bg-opacity-10 text-purple border-0"
                        style="color: #6f42c1; background-color: #f3f0ff; font-size: 0.75rem; padding: 5px 10px; border-radius: 6px;">
                        {{ $section->capacity ?? '—' }}
                    </span>
                </td>

                {{-- Students Count --}}
                <td>
                    <span class="badge bg-light text-dark fw-medium border px-2 py-1"
                        style="font-size: 0.75rem; border-radius: 6px;">
                        {{ $section->students_count ?? 0 }}
                    </span>
                </td>

                {{-- Using your x-status component --}}
                <td>
                    <x-status :value="$section->status" :map="[
                        0 => ['label' => 'Active', 'bg' => '#E1F5EE', 'color' => '#085041'],
                        1 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                    ]" />
                </td>

                {{-- Actions using x-confirm-modal --}}
                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-1">
                        <a href="{{ route('admin.sms.sections.edit', $section->id) }}"
                            class="btn btn-sm btn-outline-primary border p-1 px-2" style="border-radius: 6px;">
                            <i class="bi bi-pencil" style="font-size: 0.85rem;"></i>
                        </a>

                        <x-confirm-modal :action="route('admin.sms.sections.destroy', $section->id)" :message="'Delete section ' . $section->name . '?'" method="DELETE">
                            <button type="button" class="btn btn-sm btn-outline-danger border p-1 px-2"
                                style="border-radius: 6px;">
                                <i class="bi bi-trash3" style="font-size: 0.85rem;"></i>
                            </button>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center py-5 text-muted">No sections found.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
