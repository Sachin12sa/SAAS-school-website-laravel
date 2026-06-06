@extends('tenant.sms.layouts.app')
@section('content')

<x-data-table
    title="Class Teacher Assignments"
    :rows="$getRecord"
    createUrl="{{ url('admin/assign_class_teacher/add') }}"
    createText="New Assignment"
    createIcon="bi-person-check-fill"
    createColor="success"
    searchUrl="{{ url('admin/assign_class_teacher/list') }}"
    emptyMsg="No class-teacher assignments yet."
    :columns="['#', 'Teacher', 'Class', 'Section', 'Status', 'Assigned By', 'Date', 'Actions']"
    :searchFields="[
        ['name' => 'class_name',        'label' => 'Class Name',         'icon' => 'bi-building',      'placeholder' => 'Search class…'],
        ['name' => 'teacher_name',      'label' => 'Teacher First Name', 'icon' => 'bi-person',        'placeholder' => 'First name…'],
        ['name' => 'teacher_last_name', 'label' => 'Teacher Last Name',  'icon' => 'bi-person',        'placeholder' => 'Last name…'],
        ['name' => 'date',              'label' => 'Date',               'icon' => 'bi-calendar',      'type'  => 'date'],
    ]"
>
    @forelse ($getRecord as $key => $row)
    <tr>
        <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

        <td>
            <div class="fw-semibold">{{ $row->teacher_name }} {{ $row->teacher_last_name }}</div>
        </td>

        <td>
            <span class="badge bg-success bg-opacity-10 text-success fw-semibold">
                {{ $row->class_name }}
            </span>
        </td>

        <td class="text-muted">{{ $row->section_name ?? '—' }}</td>

        <td>
            @if ($row->status == 0)
                <span class="badge bg-success bg-opacity-10 text-success">
                    <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Active
                </span>
            @else
                <span class="badge bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Inactive
                </span>
            @endif
        </td>

        <td class="text-muted small">{{ $row->created_by_name ?? '—' }}</td>

        <td class="text-muted small">
            {{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d') }}
        </td>

        <td class="text-center pe-4">
            <div class="d-flex gap-1 justify-content-center">
                <a href="{{ url('admin/assign_class_teacher/edit/' . $row->id) }}"
                    class="btn btn-sm btn-outline-success rounded-2" title="Edit">
                    <i class="bi bi-pencil-fill"></i>
                </a>
                <a href="{{ url('admin/assign_class_teacher/edit_single/' . $row->id) }}"
                    class="btn btn-sm btn-outline-secondary rounded-2" title="Toggle Status">
                    <i class="bi bi-toggles"></i>
                </a>
                <form method="POST" action="{{ route('admin.assign_class_teacher.delete', $row->id) }}"
                    onsubmit="return confirm('Remove this class teacher assignment?')" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Delete">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </form>
            </div>
        </td>
    </tr>
    @empty
    <tr>
        <td colspan="8" class="text-center py-5">
            <i class="bi bi-person-x d-block mb-2" style="font-size:2.5rem;opacity:.3"></i>
            <div class="fw-semibold small text-muted">No assignments found.</div>
            <a href="{{ url('admin/assign_class_teacher/add') }}"
                class="btn btn-sm btn-success mt-3">
                <i class="bi bi-plus-circle me-1"></i>Add First Assignment
            </a>
        </td>
    </tr>
    @endforelse
</x-data-table>

@endsection
