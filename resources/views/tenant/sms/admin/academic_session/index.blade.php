@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Academic Sessions" subtitle="Manage academic years for your school">
    <a href="{{ route('admin.sms.academic.index') }}" class="btn btn-outline-secondary btn-sm me-2">
        <i class="bi bi-grid-1x2-fill me-1"></i> Academic Center
    </a>
    <a href="{{ route('admin.sms.academic-sessions.create') }}" class="btn btn-success btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Add Session
    </a>
</x-page-header>

@if($getCurrent)
    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <span>Current working session is <strong>{{ $getCurrent->name }}</strong>{{ $getCurrent->label ? ' - ' . $getCurrent->label : '' }}.</span>
    </div>
@else
    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <span>No current session selected. Set one session as current before admission and academic upgrade.</span>
    </div>
@endif

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Session Name</th>
                        <th>Label</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th class="text-center pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($getRecord as $key => $session)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                            <td>
                                <div class="fw-semibold text-dark">{{ $session->name }}</div>
                            </td>

                            <td class="text-muted small">{{ $session->label ?: '—' }}</td>

                            <td class="small">
                                {{ $session->start_date ? bs_date($session->start_date, 'd M Y') : '—' }}
                            </td>

                            <td class="small">
                                {{ $session->end_date ? bs_date($session->end_date, 'd M Y') : '—' }}
                            </td>

                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold">
                                    {{ \App\Models\AcademicSessionModel::getStudentCount($session->id) }}
                                </span>
                            </td>

                            <td>
                                @if($session->is_current)
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-25 text-secondary">Inactive</span>
                                @endif
                            </td>

                            <td class="text-center pe-4">
                                <div class="d-flex align-items-center justify-content-center gap-2">

                                    {{-- Set as current --}}
                                    @unless($session->is_current)
                                        <form method="POST"
                                              action="{{ route('admin.sms.academic-sessions.set-current', $session->id) }}"
                                              onsubmit="return confirm('Set \'{{ $session->name }}\' as the active session?')">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-success"
                                                    title="Set as Current">
                                                <i class="bi bi-pin-angle"></i>
                                            </button>
                                        </form>
                                    @endunless

                                    {{-- Edit --}}
                                    <a href="{{ route('admin.sms.academic-sessions.edit', $session->id) }}"
                                       class="btn btn-xs btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    {{-- Delete --}}
                                    @unless($session->is_current)
                                        <form method="POST"
                                              action="{{ route('admin.sms.academic-sessions.destroy', $session->id) }}"
                                              onsubmit="return confirm('Delete this session? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endunless

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                No academic sessions found.
                                <a href="{{ route('admin.sms.academic-sessions.create') }}">Add the first one</a>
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
