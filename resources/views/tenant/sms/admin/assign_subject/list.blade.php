@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $canManageAssignments = auth()->user()?->canAccessAny(['assign_subject_manage', 'subject_manage']) ?? false;
        $columns = ['#', 'Class', 'Section', 'Subjects'];
        if ($canManageAssignments) {
            $columns[] = 'Actions';
        }
    @endphp
    <x-data-table
        title="Assign Subjects"
        :rows="$getRecord"
        :columns="$columns"
        :search-url="route('admin.assign-subjects.index')"
        :create-url="$canManageAssignments ? route('admin.assign-subjects.create') : null"
        create-text="Assign Subjects"
        create-icon="bi-journal-plus"
        create-color="info"
        empty-msg="No subject assignments found"
    >
        <x-slot name="search">
            <div class="col-md-3">
                <x-form-select
                    name="class_id"
                    label="Class"
                    :options="$getClass"
                    :selected="request('class_id')"
                    placeholder="All classes"
                />
            </div>
            <div class="col-md-3">
                <x-form-input
                    name="subject_name"
                    label="Subject"
                    :value="request('subject_name')"
                    placeholder="Search subject"
                />
            </div>
        </x-slot>

        @foreach($getRecord as $key => $value)
            @php $subjects = collect(explode('||', $value->subject_names ?? ''))->filter(); @endphp
            <tr>
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>
                <td>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1">
                        <i class="bi bi-building me-1"></i>{{ $value->class_name }}
                    </span>
                </td>
                <td>
                    @if($value->section_name)
                        <span class="badge bg-info bg-opacity-10 text-info px-2 py-1">
                            <i class="bi bi-grid me-1"></i>Section {{ $value->section_name }}
                        </span>
                    @else
                        <span class="text-muted small">General</span>
                    @endif
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($subjects->take(8) as $subject)
                            <span class="badge bg-light text-dark border fw-semibold">{{ $subject }}</span>
                        @endforeach
                        @if($subjects->count() > 8)
                            <span class="badge bg-secondary bg-opacity-10 text-secondary">+{{ $subjects->count() - 8 }} more</span>
                        @endif
                    </div>
                    <div class="text-muted small mt-1">{{ $value->subject_count }} subject(s)</div>
                </td>
                @if($canManageAssignments)
                    <td class="text-center pe-4">
                        <div class="d-flex align-items-center justify-content-center gap-2">
                            <a href="{{ route('admin.assign-subjects.edit', $value->id) }}"
                               class="btn btn-sm btn-outline-primary" title="Edit assignment">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.assign-subjects.destroy', $value->id) }}"
                                  onsubmit="return confirm('Remove all subjects from this class/section?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove assignment">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-data-table>
@endsection
