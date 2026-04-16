@extends('tenant.sms.layouts.app')

@section('content')
<x-page-header title="Edit Section" subtitle="{{ $section->name }}">
    <a href="{{ route('admin.sms.sections.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.sms.sections.update', $section->id) }}">
                    @csrf
                    @method('PUT')

                    <x-form-select name="class_id" label="Class" required>
                        <option value="">— Select Class —</option>
                        @foreach($getClass as $class)
                            <option value="{{ $class->id }}"
                                @selected(old('class_id', $section->class_id) == $class->id)>
                                {{ $class->name }}
                            </option>
                        @endforeach
                    </x-form-select>

                    <x-form-input
                        name="name"
                        label="Section Name"
                        :value="old('name', $section->name)"
                        required
                    />

                    <x-form-select name="status" label="Status" required>
                        <option value="0" @selected(old('status', $section->status) == '0')>Active</option>
                        <option value="1" @selected(old('status', $section->status) == '1')>Inactive</option>
                    </x-form-select>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                        <a href="{{ route('admin.sms.sections.index') }}" class="btn btn-outline-secondary px-4">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
