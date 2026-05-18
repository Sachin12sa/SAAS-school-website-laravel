@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h4 class="mb-0 fw-semibold text-dark">
                    <i class="bi bi-journal-check text-info me-2"></i>Edit Subject Assignment
                </h4>
                <a href="{{ route('admin.assign-subjects.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>
            </div>

            {{-- K-12 / HE Tab Switch --}}
            @if($heEnabled ?? false)
            <ul class="nav nav-tabs border-0 mb-0" style="gap:.25rem">
                <li class="nav-item">
                    <a href="{{ route('admin.assign-subjects.index') }}"
                       class="nav-link fw-semibold px-4 active"
                       style="background:#fff;border-color:#dee2e6 #dee2e6 #fff;color:#0dcaf0">
                        <i class="bi bi-building me-1"></i>K-12 Classes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.assign-subjects.he-manage') }}"
                       class="nav-link fw-semibold px-4"
                       style="color:#6c757d">
                        <i class="bi bi-mortarboard me-1"></i>Higher Education
                    </a>
                </li>
            </ul>
            @endif
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-alert />

            <form method="POST" action="{{ route('admin.assign-subjects.update', $assignment->id) }}">
                @csrf
                @method('PUT')
                @include('tenant.sms.admin.assign_subject._form')

                <div class="d-flex justify-content-end gap-3 mt-4">
                    <a href="{{ route('admin.assign-subjects.index') }}" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-x-lg me-1"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-info text-white px-5 fw-semibold">
                        <i class="bi bi-floppy-fill me-2"></i>Update Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>

</main>
@endsection
