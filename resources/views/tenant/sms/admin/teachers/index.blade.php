@extends('tenant.sms.layouts.app')
@php $header_title = 'Teachers'; @endphp

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="fw-semibold mb-0"><i class="bi bi-person-workspace me-2 text-primary"></i>Teachers</h4>
                    <p class="text-muted small mb-0">Manage all teaching staff</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i>Add Teacher
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            {{-- Search --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('admin.teachers.index') }}" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small mb-1">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, email or mobile…">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small mb-1">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="0" @selected(request('status') === '0')>Active</option>
                                <option value="1" @selected(request('status') === '1')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-auto d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Search</button>
                            <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Table --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-secondary text-uppercase" style="font-size:.7rem">
                                <tr>
                                    <th class="ps-4" style="width:50px">#</th>
                                    <th>Teacher</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>Gender</th>
                                    <th>Joining Date</th>
                                    <th>Qualification</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getRecord as $i => $teacher)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $getRecord->firstItem() + $i }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @if($teacher->profile_pic)
                                                <img src="{{ url('storage/'.$teacher->profile_pic) }}" class="rounded-circle object-fit-cover" width="36" height="36" alt="{{ $teacher->name }}">
                                            @else
                                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                                     style="width:36px;height:36px;font-size:.85rem;font-weight:700">
                                                    {{ strtoupper(substr($teacher->name,0,1)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $teacher->name }} {{ $teacher->last_name }}</div>
                                                @if($teacher->work_experience)
                                                    <div class="text-muted" style="font-size:.72rem">{{ $teacher->work_experience }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-muted">{{ $teacher->email }}</td>
                                    <td class="text-muted">{{ $teacher->mobile_number ?? '—' }}</td>
                                    <td class="text-muted">{{ $teacher->gender ?? '—' }}</td>
                                    <td class="text-muted">{{ $teacher->date_of_joining ? date('d M Y', strtotime($teacher->date_of_joining)) : '—' }}</td>
                                    <td class="text-muted">{{ $teacher->qualification ?? '—' }}</td>
                                    <td class="text-center">
                                        @if($teacher->status == 0)
                                            <span class="badge bg-success bg-opacity-10 text-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <a href="{{ route('admin.teachers.edit', $teacher->id) }}" class="btn btn-sm btn-outline-primary px-2" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('admin.teachers.destroy', $teacher->id) }}" method="POST"
                                                  onsubmit="return confirm('Delete {{ addslashes($teacher->name) }}? This cannot be undone.')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger px-2" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-x d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                                        No teachers found.
                                        <a href="{{ route('admin.teachers.create') }}" class="d-block mt-2 btn btn-primary btn-sm">Add First Teacher</a>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($getRecord->hasPages())
                <div class="card-footer border-0 bg-transparent d-flex justify-content-center py-3">
                    {{ $getRecord->appends(request()->query())->links() }}
                </div>
                @endif
            </div>

        </div>
    </div>
</main>
@endsection
