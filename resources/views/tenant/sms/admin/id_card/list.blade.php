@extends('tenant.sms.layouts.app')

@section('content')
    <x-operations.page
        title="ID Card Templates"
        subtitle="Design reusable ID cards and generate them by class or designation."
        icon="bi-person-badge-fill"
    >
        <x-slot:actions>
            <a href="{{ url('admin/id_card/student_generate') }}" class="btn btn-outline-success">
                <i class="bi bi-people-fill me-1"></i>Student IDs
            </a>
            <a href="{{ url('admin/id_card/staff_generate') }}" class="btn btn-outline-info">
                <i class="bi bi-person-workspace me-1"></i>Staff IDs
            </a>
            <a href="{{ url('admin/id_card/add') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Add Template
            </a>
        </x-slot:actions>

        @if ($getRecord->isEmpty())
            <x-operations.panel padding="p-5">
                <div class="text-center py-4">
                    <i class="bi bi-person-badge d-block mb-3 text-success" style="font-size:3rem;opacity:.6;"></i>
                    <h5 class="fw-bold">No ID card templates yet</h5>
                    <p class="text-muted mb-3">Create the first template, then generate cards for students or staff.</p>
                    <a href="{{ url('admin/id_card/add') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Create Template
                    </a>
                </div>
            </x-operations.panel>
        @else
            <div class="row g-4">
                @foreach ($getRecord as $tpl)
                    <div class="col-md-6 col-xl-4">
                        <x-operations.panel class="h-100" padding="p-0">
                            <div class="position-relative overflow-hidden" style="height:170px;background:{{ $tpl->accent_color ?: '#0f9f8f' }};">
                                @if ($tpl->background_image)
                                    <img src="{{ asset('storage/' . $tpl->background_image) }}" alt="" class="w-100 h-100 position-absolute top-0 start-0" style="object-fit:cover;opacity:.32;">
                                @endif
                                <span class="position-absolute top-0 end-0 m-3 badge bg-light text-dark border">
                                    {{ $tpl->applicable_user_label }}
                                </span>
                                <div class="position-absolute top-50 start-50 translate-middle bg-white shadow" style="width:96px;height:132px;border-radius:10px;overflow:hidden;">
                                    <div style="height:40px;background:{{ $tpl->accent_color ?: '#0f9f8f' }};"></div>
                                    <div class="d-flex flex-column align-items-center gap-1 px-2">
                                        <div class="rounded-circle bg-light border border-white" style="width:34px;height:34px;margin-top:-17px;"></div>
                                        <div class="bg-secondary-subtle rounded-pill" style="height:6px;width:64px;"></div>
                                        <div class="bg-secondary-subtle rounded-pill" style="height:4px;width:46px;"></div>
                                        <div class="bg-secondary-subtle rounded-pill mt-2" style="height:4px;width:64px;"></div>
                                        <div class="bg-secondary-subtle rounded-pill" style="height:4px;width:50px;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="fw-bold fs-5 mb-1">{{ $tpl->name }}</div>
                                <div class="text-muted small mb-3">{{ $tpl->layout_label }}</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ ucfirst($tpl->photo_style) }} Photo</span>
                                    @if ($tpl->logo_image)
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">Logo</span>
                                    @endif
                                    @if ($tpl->signature_image)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Signature</span>
                                    @endif
                                </div>
                            </div>
                            <div class="px-4 pb-4 d-flex gap-2">
                                <a href="{{ url('admin/id_card/edit/' . $tpl->id) }}" class="btn btn-outline-primary btn-sm flex-fill">
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                                <a href="{{ $tpl->applicable_user === 'student' ? url('admin/id_card/student_generate?template_id=' . $tpl->id) : url('admin/id_card/staff_generate?template_id=' . $tpl->id) }}" class="btn btn-outline-success btn-sm flex-fill">
                                    <i class="bi bi-printer me-1"></i>Generate
                                </a>
                                <a href="{{ url('admin/id_card/delete/' . $tpl->id) }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this template?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </x-operations.panel>
                    </div>
                @endforeach
            </div>
        @endif
    </x-operations.page>
@endsection
