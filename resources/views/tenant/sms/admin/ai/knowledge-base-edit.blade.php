@php
    $pageTitle    = 'Edit Knowledge Entry';
    $header_title = 'Edit Knowledge Entry';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex align-items-center mb-4 gap-3">
        <a href="{{ route('admin.ai.knowledge-base') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        <h4 class="mb-0 fw-bold">
            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Knowledge Entry
        </h4>
    </div>

    <div class="card border-0 shadow-sm" style="max-width: 680px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.ai.knowledge-base.update', $entry) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $entry->title) }}"
                           maxlength="255" required>
                    @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="category" class="form-select">
                        <option value="">— No category —</option>
                        @foreach($categories as $slug => $label)
                        <option value="{{ $slug }}" {{ old('category', $entry->category) === $slug ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Content <span class="text-danger">*</span></label>
                    <textarea name="content" class="form-control @error('content') is-invalid @enderror"
                              rows="8" maxlength="5000" required>{{ old('content', $entry->content) }}</textarea>
                    @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Max 5,000 characters.</div>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active"
                               id="is_active" value="1"
                               {{ old('is_active', $entry->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">
                            Active — include in AI answers
                        </label>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Save Changes
                    </button>
                    <a href="{{ route('admin.ai.knowledge-base') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
