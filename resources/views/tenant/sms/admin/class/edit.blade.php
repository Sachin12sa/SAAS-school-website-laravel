@extends('tenant.sms.layouts.app')

@section('content')
    {{-- Header with a clean "Back" button and breadcrumb feel --}}
    <x-page-header title="Edit Class" subtitle="Modify class details and manage associated sections">
        <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm px-3"
            style="border-radius: 8px;">
            <i class="bi bi-arrow-left me-1"></i> Back to List
        </a>
    </x-page-header>

    <div class="row g-4">
        {{-- Edit form: Shifted to a 4-column layout for better balance --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-transparent fw-bold border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-primary bg-opacity-10 p-2 rounded"
                            style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-pencil-square text-primary"></i>
                        </div>
                        <span>Class Details</span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.sms.classes.update', $class->id) }}">
                        @csrf
                        @method('PUT')

                        <x-form-input name="name" label="Class Name" :value="old('name', $class->name)" placeholder="e.g. Grade 10"
                            required />

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">Status</label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="0" @selected(old('status', $class->status) == '0')>Active</option>
                                <option value="1" @selected(old('status', $class->status) == '1')>Inactive</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary shadow-sm py-2" style="border-radius: 8px;">
                                <i class="bi bi-save me-1"></i> Update Class
                            </button>
                            <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-light text-muted py-2"
                                style="border-radius: 8px;">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Sections panel: More modern list with dot indicators --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div
                    class="card-header bg-transparent fw-bold border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-info bg-opacity-10 p-2 rounded"
                            style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-diagram-3 text-info"></i>
                        </div>
                        <span>Assigned Sections</span>
                    </div>
                    <a href="{{ route('admin.sms.sections.create', ['class_id' => $class->id]) }}"
                        class="btn btn-sm btn-success px-3 shadow-sm d-flex align-items-center gap-1"
                        style="border-radius: 8px;">
                        <i class="bi bi-plus-lg"></i> Add Section
                    </a>
                </div>
                <div class="card-body p-0">
                    @if ($sections->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr class="small text-muted text-uppercase">
                                        <th class="ps-4 border-0" style="font-size: 0.7rem; letter-spacing: 0.05em;">Section
                                            Name</th>
                                        <th class="border-0" style="font-size: 0.7rem; letter-spacing: 0.05em;">Capacity</th>
                                        <th class="border-0" style="font-size: 0.7rem; letter-spacing: 0.05em;">Status</th>
                                        <th class="text-end pe-4 border-0"
                                            style="font-size: 0.7rem; letter-spacing: 0.05em;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($sections as $section)
                                        <tr>
                                            <td class="ps-4">
                                                <span class="fw-bold text-dark">{{ $section->name }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border px-2 py-1">
                                                    {{ $section->capacity ?? '—' }}
                                                </span>
                                            </td>
                                            <td>
                                                <x-status :value="$section->status" :map="[
                                                    0 => ['label' => 'Active', 'bg' => '#E1F5EE', 'color' => '#085041'],
                                                    1 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                                                ]" />
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-1">
                                                    <a href="{{ route('admin.sms.sections.edit', $section->id) }}"
                                                        class="btn btn-sm btn-outline-primary border p-1 px-2"
                                                        style="border-radius: 6px;">
                                                        <i class="bi bi-pencil" style="font-size: 0.85rem;"></i>
                                                    </a>
                                                    <x-confirm-modal :action="route('admin.sms.sections.destroy', $section->id)" :message="'Delete section ' . $section->name . '?'" method="DELETE">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-danger border p-1 px-2"
                                                            style="border-radius: 6px;">
                                                            <i class="bi bi-trash3" style="font-size: 0.85rem;"></i>
                                                        </button>
                                                    </x-confirm-modal>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-diagram-3 fs-3"></i>
                            </div>
                            <p class="mb-0">No sections assigned to this class yet.</p>
                            <a href="{{ route('admin.sms.sections.create', ['class_id' => $class->id]) }}"
                                class="small text-decoration-none">Click here to add the first one</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
