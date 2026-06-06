@extends('tenant.sms.layouts.app')
@section('content')
@php $isEdit = $template !== null; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-layout-text-window me-2 text-info"></i>{{ $isEdit ? 'Edit' : 'Create' }} Template</h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ route('admin.finance.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
                </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            <form action="{{ $isEdit ? route('admin.finance.templates.update', $template) : route('admin.finance.templates.store') }}" method="POST">
                @csrf @if($isEdit) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-3 mb-3">
                            <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Template Info</h6></div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name', $template?->name) }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Template Type <span class="text-danger">*</span></label>
                                    <select name="template_type" class="form-select" required>
                                        @foreach(['invoice','receipt','statement','credit_note','debit_note'] as $t)
                                            <option value="{{ $t }}" @selected(old('template_type', $template?->template_type) === $t)>{{ ucfirst(str_replace('_',' ',$t)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input type="hidden" name="is_default" value="0">
                                    <input type="checkbox" name="is_default" value="1" class="form-check-input" id="isDefault" @checked(old('is_default', $template?->is_default))>
                                    <label class="form-check-label" for="isDefault">Set as default for this type</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="isActive" @checked(old('is_active', $template?->is_active ?? true))>
                                    <label class="form-check-label" for="isActive">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-3">
                            <div class="card-header bg-warning bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-warning">Layout Options</h6></div>
                            <div class="card-body">
                                @php $cfg = old('layout_config', $template?->layout_config ?? $defaults); @endphp
                                @foreach(['show_logo' => 'Show School Logo', 'show_school_address' => 'Show School Address', 'show_student_photo' => 'Show Student Photo', 'show_bank_details' => 'Show Bank Details', 'show_qr_code' => 'Show QR Code'] as $key => $label)
                                <div class="form-check form-switch mb-2">
                                    <input type="hidden" name="layout_config[{{ $key }}]" value="0">
                                    <input type="checkbox" name="layout_config[{{ $key }}]" value="1" class="form-check-input" @checked($cfg[$key] ?? false)>
                                    <label class="form-check-label">{{ $label }}</label>
                                </div>
                                @endforeach
                                <div class="mb-3 mt-3">
                                    <label class="form-label small">Primary Color</label>
                                    <input type="color" name="layout_config[primary_color]" class="form-control form-control-color" value="{{ $cfg['primary_color'] ?? '#1d4ed8' }}">
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small">Footer Text</label>
                                    <textarea name="layout_config[footer_text]" class="form-control form-control-sm" rows="2">{{ $cfg['footer_text'] ?? 'Thank you for your payment.' }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>{{ $isEdit ? 'Update' : 'Create' }} Template</button>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection
