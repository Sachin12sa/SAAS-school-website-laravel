@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Edit Class" subtitle="{{ $class->name }}">
    <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

<div class="row">
    {{-- Edit form --}}
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-transparent fw-semibold border-bottom py-3">
                <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Details
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.sms.classes.update', $class->id) }}">
                    @csrf
                    @method('PUT')

                    <x-form-input
                        name="name"
                        label="Class Name"
                        :value="old('name', $class->name)"
                        required
                    />

                    <x-form-select name="status" label="Status" required>
                        <option value="0" @selected(old('status', $class->status) == '0')>Active</option>
                        <option value="1" @selected(old('status', $class->status) == '1')>Inactive</option>
                    </x-form-select>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Save
                        </button>
                        <a href="{{ route('admin.sms.classes.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Sections panel --}}
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-transparent fw-semibold border-bottom py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-diagram-3 me-2 text-info"></i>Sections in this class</span>
                <a href="{{ route('admin.sms.sections.create') }}?class_id={{ $class->id }}"
                   class="btn btn-sm btn-outline-success">
                    <i class="bi bi-plus"></i> Add Section
                </a>
            </div>
            <div class="card-body p-0">
                @if($sections->count())
                    <ul class="list-group list-group-flush">
                        @foreach($sections as $section)
                            <li class="list-group-item d-flex align-items-center justify-content-between px-4 py-3">
                                <div>
                                    <span class="fw-semibold">{{ $section->name }}</span>
                                    @if($section->status == 1)
                                        <span class="badge bg-secondary bg-opacity-15 text-secondary ms-2 small">Inactive</span>
                                    @endif
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.sms.sections.edit', $section->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.sms.sections.destroy', $section->id) }}"
                                          onsubmit="return confirm('Delete section?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-diagram-3 fs-3 d-block mb-2"></i>
                        No sections yet. <a href="{{ route('admin.sms.sections.create') }}?class_id={{ $class->id }}">Add one</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
