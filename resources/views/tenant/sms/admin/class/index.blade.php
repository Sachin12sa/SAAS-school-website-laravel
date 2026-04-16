@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Classes" subtitle="Manage school classes">
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sms.sections.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-diagram-3 me-1"></i> Manage Sections
        </a>
        <a href="{{ route('admin.sms.classes.create') }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add Class
        </a>
    </div>
</x-page-header>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Class Name</th>
                        <th>Sections</th>
                        <th>Created By</th>
                        <th>Status</th>
                        <th class="text-center pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($getRecord as $key => $class)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                            <td>
                                <div class="fw-semibold text-dark">{{ $class->name }}</div>
                            </td>

                            <td>
                                @php $sectionCount = $class->sections->count(); @endphp
                                <span class="badge bg-info bg-opacity-15 text-info fw-semibold">
                                    {{ $sectionCount }} {{ Str::plural('section', $sectionCount) }}
                                </span>
                            </td>

                            <td class="small text-muted">{{ $class->created_by_name ?? '—' }}</td>

                            <td>
                                @if($class->status == 0)
                                    <span class="badge bg-success bg-opacity-15 text-success">Active</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-15 text-secondary">Inactive</span>
                                @endif
                            </td>

                            <td class="text-center pe-4">
                                <div class="d-flex align-items-center justify-content-center gap-2">
                                    <a href="{{ route('admin.sms.classes.edit', $class->id) }}"
                                       class="btn btn-xs btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST" action="{{ route('admin.sms.classes.destroy', $class->id) }}"
                                          onsubmit="return confirm('Delete class \'{{ $class->name }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-building-x fs-2 d-block mb-2"></i>
                                No classes found.
                                <a href="{{ route('admin.sms.classes.create') }}">Add the first class</a>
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
