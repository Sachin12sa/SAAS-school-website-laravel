@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center"
                        style="width:46px;height:46px;font-size:1.35rem;">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Mark Distribution</h4>
                        <span class="text-muted small">NEB components: Theory 75 and Internal/Practical 25 with attendance bridge</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-bottom py-3">
                                <h6 class="mb-0 fw-semibold">
                                    <i class="bi bi-pencil-square text-warning me-2"></i>{{ $editRecord ? 'Edit' : 'Add' }} Distribution
                                </h6>
                            </div>
                            <form method="POST" action="{{ route('admin.examination.mark-distribution.store') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small text-secondary">Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" value="{{ old('name', $editRecord->name ?? '') }}" class="form-control" placeholder="Attendance" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small text-secondary">Component <span class="text-danger">*</span></label>
                                        <select name="component" class="form-select" required>
                                            <option value="theory" @selected(old('component', $editRecord->component ?? '') === 'theory')>Theory/Written</option>
                                            <option value="practical" @selected(old('component', $editRecord->component ?? 'practical') === 'practical')>Internal/Practical</option>
                                        </select>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label fw-semibold small text-secondary">Full Marks</label>
                                            <input type="number" step="0.01" min="0" name="full_marks" value="{{ old('full_marks', $editRecord->full_marks ?? '') }}" class="form-control" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-semibold small text-secondary">Pass Marks</label>
                                            <input type="number" step="0.01" min="0" name="pass_marks" value="{{ old('pass_marks', $editRecord->pass_marks ?? '') }}" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label fw-semibold small text-secondary">Order</label>
                                        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $editRecord->sort_order ?? 0) }}" class="form-control">
                                    </div>
                                </div>
                                <div class="card-footer border-top text-end">
                                    <button class="btn btn-warning text-dark px-4 fw-semibold" type="submit">
                                        <i class="bi bi-floppy-fill me-1"></i>Save
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-bottom py-3 d-flex justify-content-between">
                                <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul text-warning me-2"></i>Distribution List</h6>
                                <span class="badge bg-warning bg-opacity-10 text-warning">{{ $getRecord->count() }} item(s)</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="table-light text-uppercase text-secondary" style="font-size:.72rem;">
                                            <th class="ps-4">#</th>
                                            <th>Name</th>
                                            <th>Component</th>
                                            <th>Full</th>
                                            <th>Pass</th>
                                            <th class="text-center pe-4">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($getRecord as $row)
                                            <tr>
                                                <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                                <td class="fw-semibold text-dark">{{ $row->name }}</td>
                                                <td><span class="badge bg-secondary bg-opacity-10 text-secondary">{{ ucfirst($row->component) }}</span></td>
                                                <td>{{ rtrim(rtrim(number_format((float) $row->full_marks, 2), '0'), '.') }}</td>
                                                <td>{{ rtrim(rtrim(number_format((float) $row->pass_marks, 2), '0'), '.') }}</td>
                                                <td class="text-center pe-4">
                                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.mark-distribution', ['edit' => $row->id]) }}"><i class="bi bi-pencil"></i></a>
                                                    <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this item?')" href="{{ route('admin.examination.mark-distribution.delete', $row->id) }}"><i class="bi bi-trash3"></i></a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="text-center text-muted py-5">No mark distribution configured yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
