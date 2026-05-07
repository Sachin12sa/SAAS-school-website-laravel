@extends('tenant.sms.layouts.app')

@section('content')
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                        style="width:46px;height:46px;font-size:1.35rem;">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">Exam Hall</h4>
                        <span class="text-muted small">Hall and seat capacity for admit card and seat planning</span>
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
                                    <i class="bi bi-pencil-square text-primary me-2"></i>{{ $editRecord ? 'Edit' : 'Add' }} Exam Hall
                                </h6>
                            </div>
                            <form method="POST" action="{{ route('admin.examination.exam-hall.store') }}">
                                @csrf
                                <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small text-secondary">Hall No <span class="text-danger">*</span></label>
                                        <input type="text" name="hall_no" value="{{ old('hall_no', $editRecord->hall_no ?? '') }}"
                                            class="form-control @error('hall_no') is-invalid @enderror" placeholder="e.g. 201" required>
                                        @error('hall_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold small text-secondary">No. of Seats <span class="text-danger">*</span></label>
                                        <input type="number" name="no_of_seats" value="{{ old('no_of_seats', $editRecord->no_of_seats ?? '') }}"
                                            class="form-control @error('no_of_seats') is-invalid @enderror" min="1" placeholder="70" required>
                                        @error('no_of_seats') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="card-footer border-top text-end">
                                    <button class="btn btn-primary px-4 fw-semibold" type="submit">
                                        <i class="bi bi-floppy-fill me-1"></i>Save
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-bottom py-3 d-flex justify-content-between">
                                <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ul text-primary me-2"></i>Exam Hall List</h6>
                                <span class="badge bg-primary bg-opacity-10 text-primary">{{ $getRecord->count() }} hall(s)</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr class="table-light text-uppercase text-secondary" style="font-size:.72rem;">
                                            <th class="ps-4">#</th>
                                            <th>Hall No</th>
                                            <th>No. of Seats</th>
                                            <th class="text-center pe-4">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($getRecord as $row)
                                            <tr>
                                                <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                                <td class="fw-semibold text-dark">{{ $row->hall_no }}</td>
                                                <td>{{ $row->no_of_seats }}</td>
                                                <td class="text-center pe-4">
                                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.exam-hall', ['edit' => $row->id]) }}"><i class="bi bi-pencil"></i></a>
                                                    <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this hall?')" href="{{ route('admin.examination.exam-hall.delete', $row->id) }}"><i class="bi bi-trash3"></i></a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center text-muted py-5">No exam halls added yet.</td></tr>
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
