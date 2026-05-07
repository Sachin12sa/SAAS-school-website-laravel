@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Class List" :rows="$getRecord" :columns="['#', 'Class Name', 'Sections', 'Status', 'Created By', 'Created Date', 'Actions']"
        :search-url="route('admin.sms.classes.index')" :create-url="route('admin.sms.classes.create')" create-text="Add New Class"
        create-icon="bi-building-fill" create-color="primary" :search-fields="[
        ['name' => 'name', 'label' => 'Class Name', 'icon' => 'bi-search', 'placeholder' => 'Search by class name…'],
        ['name' => 'date', 'label' => 'Created Date', 'type' => 'date', 'icon' => 'bi-calendar-event'],
    ]">

        @forelse($getRecord as $key => $value)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                {{-- Class Name with Icon --}}
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            <div class="rounded d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary shadow-sm"
                                style="width:38px;height:38px; border-radius: 10px !important;">
                                <i class="bi bi-building-fill" style="font-size: 1.1rem;"></i>
                            </div>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $value->name }}</div>
                    </div>
                </td>

                {{-- Sections as Pill Badges --}}
                <td>
                    @if ($value->sections && $value->sections->count() > 0)
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($value->sections as $section)
                                <span class="badge bg-purple bg-opacity-10 text-purple border-0"
                                    style="color: #6f42c1; background-color: #f3f0ff; font-size: 0.7rem; padding: 4px 8px;">
                                    {{ $section->name }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <span class="text-muted small">No sections</span>
                    @endif
                </td>

                <td>
                    <x-status :value="$value->status" :map="[
                        0 => ['label' => 'Active', 'bg' => '#E1F5EE', 'color' => '#085041'],
                        1 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                    ]" />
                </td>

                {{-- Created By --}}
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center"
                            style="width: 24px; height: 24px;">
                            <i class="bi bi-person text-secondary" style="font-size: 0.75rem;"></i>
                        </div>
                        <span class="small fw-medium text-dark">{{ $value->created_by_name ?? 'Admin' }}</span>
                    </div>
                </td>

                {{-- Created Date --}}
                <td>
                    <div class="small text-dark fw-medium">{{ date('d M Y', strtotime($value->created_at)) }}</div>
                    <div class="text-muted" style="font-size: 0.7rem;">{{ date('h:i A', strtotime($value->created_at)) }}
                    </div>
                </td>

                {{-- Action Buttons --}}
                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-1">
                        {{-- <a href="{{ route('admin.sms.classes.students', $value->id) }}"
                            class="btn btn-sm btn-outline-info border p-1 px-2 d-flex align-items-center gap-1"
                            style="border-radius: 6px; font-size: 0.75rem;">
                            <i class="bi bi-people"></i> Students
                        </a>
                        <a href="{{ route('admin.sms.classes.subjects', $value->id) }}"
                            class="btn btn-sm btn-outline-purple border p-1 px-2 d-flex align-items-center gap-1"
                            style="border-radius: 6px; font-size: 0.75rem; color: #6f42c1; border-color: #6f42c1;">
                            <i class="bi bi-book"></i> Subjects
                        </a> --}}
                        <a href="{{ route('admin.sms.classes.edit', $value->id) }}"
                            class="btn btn-sm btn-outline-primary border p-1 px-2" style="border-radius: 6px;">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <x-confirm-modal :action="route('admin.sms.classes.destroy', $value->id)" :message="'Delete ' . $value->name . '?'" method="DELETE">
                            <button type="button" class="btn btn-sm btn-outline-danger border p-1 px-2"
                                style="border-radius: 6px;">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center py-4 text-muted">No classes found.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
