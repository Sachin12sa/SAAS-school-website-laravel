@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header"><div class="container-fluid"><h4 class="mb-4 fw-semibold text-dark"><i class="bi bi-house-door text-danger me-2"></i>Exam Term</h4></div></div>
        <div class="app-content"><div class="container-fluid"><x-alert />
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-pencil-square me-1"></i>{{ $editRecord ? 'Edit' : 'Add' }} Exam Term</strong></div>
                        <form method="POST" action="{{ route('admin.examination.exam-term.store') }}">
                            @csrf
                            <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">
                            <div class="card-body">
                                <label class="form-label small fw-semibold text-secondary">Name <span class="text-danger">*</span></label>
                                <input class="form-control mb-3" name="name" value="{{ old('name', $editRecord->name ?? '') }}" required>
                                <label class="form-label small fw-semibold text-secondary">Order</label>
                                <input class="form-control" type="number" name="sort_order" value="{{ old('sort_order', $editRecord->sort_order ?? 0) }}" min="0">
                            </div>
                            <div class="card-footer text-end"><button class="btn btn-danger px-4"><i class="bi bi-floppy-fill me-1"></i>Save</button></div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-list-ul me-1"></i>Exam Term List</strong></div>
                        <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                            <thead><tr class="table-light text-uppercase text-secondary small"><th class="ps-4">#</th><th>Name</th><th>Order</th><th class="text-center pe-4">Action</th></tr></thead>
                            <tbody>
                            @forelse($getRecord as $row)
                                <tr><td class="ps-4">{{ $loop->iteration }}</td><td class="fw-semibold text-dark">{{ $row->name }}</td><td>{{ $row->sort_order }}</td><td class="text-center pe-4"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.exam-term', ['edit' => $row->id]) }}"><i class="bi bi-pencil"></i></a> <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this term?')" href="{{ route('admin.examination.exam-term.delete', $row->id) }}"><i class="bi bi-trash3"></i></a></td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-5">No terms added yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table></div>
                    </div>
                </div>
            </div>
        </div></div>
    </main>
@endsection
