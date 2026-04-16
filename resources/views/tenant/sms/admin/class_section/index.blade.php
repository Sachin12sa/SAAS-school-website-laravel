@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Class Sections" subtitle="Manage sections within each class">
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-building me-1"></i> Manage Classes
        </a>
        <a href="{{ route('admin.sms.sections.create') }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add Section
        </a>
    </div>
</x-page-header>

{{-- Filter by class --}}
<form method="GET" class="mb-3 d-flex gap-2 align-items-center">
    <select name="class_name" class="form-select form-select-sm w-auto">
        <option value="">All Classes</option>
        @foreach($getClass as $class)
            <option value="{{ $class->name }}" @selected(request('class_name') === $class->name)>
                {{ $class->name }}
            </option>
        @endforeach
    </select>
    <button class="btn btn-outline-secondary btn-sm">Filter</button>
    @if(request('class_name'))
        <a href="{{ route('admin.sms.sections.index') }}" class="btn btn-sm btn-ghost text-muted">Clear</a>
    @endif
</form>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Section Name</th>
                        <th>Class</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th class="text-center pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($getRecord as $key => $section)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                            <td class="fw-semibold">{{ $section->name }}</td>

                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary">
                                    {{ $section->class_name }}
                                </span>
                            </td>

                            <td>
                                <span class="badge bg-info bg-opacity-10 text-info fw-semibold">
                                    {{ $section->students_count }}
                                </span>
                            </td>

                            <td>
                                @if($section->status == 0)
                                    <span class="badge bg-success bg-opacity-15 text-success">Active</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-15 text-secondary">Inactive</span>
                                @endif
                            </td>

                            <td class="text-center pe-4">
                                <div class="d-flex align-items-center justify-content-center gap-2">
                                    <a href="{{ route('admin.sms.sections.edit', $section->id) }}"
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.sms.sections.destroy', $section->id) }}"
                                          onsubmit="return confirm('Delete section \'{{ $section->name }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-diagram-3 fs-2 d-block mb-2"></i>
                                No sections found.
                                <a href="{{ route('admin.sms.sections.create') }}">Add the first section</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($getRecord->hasPages())
            <div class="p-3 border-top">
                {{ $getRecord->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
