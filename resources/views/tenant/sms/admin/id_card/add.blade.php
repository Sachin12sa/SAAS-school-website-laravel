@extends('tenant.sms.layouts.app')

@section('style')
    <style>
        /* ── Live preview ─────────────────────────────────────────── */
        #card-preview-wrap {
            position: sticky;
            top: 80px;
        }

        .id-card-preview {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 40px rgba(0, 0, 0, .18);
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            font-family: 'Arial', sans-serif;
            transition: all .3s;
        }

        .icp-header {
            padding: 16px 14px 12px;
            text-align: center;
            position: relative;
        }

        .icp-logo {
            width: 36px;
            height: 36px;
            object-fit: contain;
            position: absolute;
            top: 12px;
            left: 12px;
        }

        .icp-school-name {
            font-size: .75rem;
            font-weight: 800;
            letter-spacing: .04em;
            line-height: 1.2;
        }

        .icp-school-sub {
            font-size: .55rem;
            opacity: .7;
            margin-top: 1px;
        }

        .icp-photo-wrap {
            display: flex;
            justify-content: center;
            margin-top: -20px;
            position: relative;
            z-index: 2;
        }

        .icp-photo {
            background: #e5e7eb;
            border: 3px solid #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 1.2rem;
        }

        .icp-body {
            padding: 10px 14px 14px;
            text-align: center;
        }

        .icp-name {
            font-size: .85rem;
            font-weight: 800;
            color: #111827;
        }

        .icp-role {
            font-size: .6rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .icp-divider {
            height: 1px;
            background: #f3f4f6;
            margin: 8px 0;
        }

        .icp-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        .icp-info-label {
            font-size: .6rem;
            color: #9ca3af;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .icp-info-val {
            font-size: .65rem;
            color: #374151;
            font-weight: 600;
        }

        .icp-footer {
            padding: 8px 14px;
            text-align: center;
            font-size: .55rem;
        }

        .icp-qr-stub {
            width: 32px;
            height: 32px;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            margin: 6px auto 0;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            padding: 3px;
        }

        .icp-qr-stub span {
            background: #374151;
            border-radius: 1px;
        }

        /* ── Form card ────────────────────────────────────────────── */
        .form-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 16px;
        }

        .form-section .fs-head {
            padding: 12px 18px;
            background: #fafafa;
            border-bottom: 1px solid #f3f4f6;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .form-section .fs-body {
            padding: 18px;
        }
    </style>
@endsection

@section('content')
    <main class="app-main ops-page">
        <x-operations.styles />

        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row align-items-center py-1">
                    <div class="col-sm-6">
                        <h4 class="mb-0 fw-semibold">
                            <i class="bi bi-person-badge-fill me-2 text-primary"></i>
                            {{ isset($getRecord) ? 'Edit Template' : 'New ID Card Template' }}
                        </h4>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <a href="{{ url('admin/id_card/list') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>Back
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form
                    action="{{ isset($getRecord) ? url('admin/id_card/edit/' . $getRecord->id) : url('admin/id_card/add') }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-4">

                        {{-- ── LEFT: Form ── --}}
                        <div class="col-lg-7">

                            {{-- Basic Info --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-info-circle text-primary"></i>Basic Information</div>
                                <div class="fs-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Template Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="name" class="form-control"
                                                value="{{ old('name', $getRecord->name ?? '') }}"
                                                placeholder="e.g. Student Card 2082" required id="inp-name">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Applicable User <span
                                                    class="text-danger">*</span></label>
                                            <select name="applicable_user" class="form-select" required id="inp-user">
                                                @foreach (['student' => 'Student', 'staff' => 'Staff'] as $val => $lbl)
                                                    <option value="{{ $val }}"
                                                        {{ old('applicable_user', $getRecord->applicable_user ?? '') == $val ? 'selected' : '' }}>
                                                        {{ $lbl }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Layout & Design --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-layout-three-columns text-primary"></i>Layout & Design
                                </div>
                                <div class="fs-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Width (mm) <span
                                                    class="text-danger">*</span></label>
                                            <input type="number" name="layout_width" step="0.1" class="form-control"
                                                value="{{ old('layout_width', $getRecord->layout_width ?? '85.60') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Height (mm) <span
                                                    class="text-danger">*</span></label>
                                            <input type="number" name="layout_height" step="0.1" class="form-control"
                                                value="{{ old('layout_height', $getRecord->layout_height ?? '54.00') }}"
                                                required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Accent Color</label>
                                            <div class="input-group">
                                                <input type="color" name="accent_color"
                                                    class="form-control form-control-color"
                                                    value="{{ old('accent_color', $getRecord->accent_color ?? '#1a56a0') }}"
                                                    id="inp-accent" style="width:50px;">
                                                <input type="text" class="form-control" id="accent-hex"
                                                    value="{{ old('accent_color', $getRecord->accent_color ?? '#1a56a0') }}"
                                                    readonly style="font-family:monospace;">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Header Text Color</label>
                                            <div class="input-group">
                                                <input type="color" name="text_color"
                                                    class="form-control form-control-color"
                                                    value="{{ old('text_color', $getRecord->text_color ?? '#ffffff') }}"
                                                    id="inp-text-color" style="width:50px;">
                                                <input type="text" class="form-control" id="text-color-hex"
                                                    value="{{ old('text_color', $getRecord->text_color ?? '#ffffff') }}"
                                                    readonly style="font-family:monospace;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Photo --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-person-circle text-primary"></i>Photo Settings</div>
                                <div class="fs-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Photo Style <span
                                                    class="text-danger">*</span></label>
                                            <select name="photo_style" class="form-select" id="inp-photo-style" required>
                                                @foreach (['circle' => 'Circle', 'square' => 'Square', 'rounded' => 'Rounded'] as $val => $lbl)
                                                    <option value="{{ $val }}"
                                                        {{ old('photo_style', $getRecord->photo_style ?? 'circle') == $val ? 'selected' : '' }}>
                                                        {{ $lbl }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Photo Size (px)</label>
                                            <input type="number" name="photo_size" class="form-control"
                                                value="{{ old('photo_size', $getRecord->photo_size ?? 80) }}"
                                                min="30" max="200" id="inp-photo-size">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Spacing --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-arrows-fullscreen text-primary"></i>Layout Spacing
                                    (px)</div>
                                <div class="fs-body">
                                    <div class="row g-3">
                                        <div class="col-6 col-md-3">
                                            <label class="form-label fw-semibold small">Top</label>
                                            <input type="number" name="top_space" class="form-control"
                                                value="{{ old('top_space', $getRecord->top_space ?? 10) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label fw-semibold small">Bottom</label>
                                            <input type="number" name="bottom_space" class="form-control"
                                                value="{{ old('bottom_space', $getRecord->bottom_space ?? 10) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label fw-semibold small">Left</label>
                                            <input type="number" name="left_space" class="form-control"
                                                value="{{ old('left_space', $getRecord->left_space ?? 10) }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label fw-semibold small">Right</label>
                                            <input type="number" name="right_space" class="form-control"
                                                value="{{ old('right_space', $getRecord->right_space ?? 10) }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Images --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-images text-primary"></i>Images</div>
                                <div class="fs-body">
                                    <div class="row g-3">
                                        @foreach (['logo_image' => ['School Logo', 'bi-building'], 'signature_image' => ['Signature', 'bi-pen'], 'background_image' => ['Background Image', 'bi-image']] as $field => [$label, $icon])
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold small">
                                                    <i class="bi {{ $icon }} me-1"></i>{{ $label }}
                                                </label>
                                                @if (isset($getRecord) && $getRecord->$field)
                                                    <div class="mb-2">
                                                        <img src="{{ url(Storage::url($getRecord->$field)) }}"
                                                            class="rounded border"
                                                            style="height:50px;object-fit:contain;">
                                                    </div>
                                                @endif
                                                <input type="file" name="{{ $field }}"
                                                    class="form-control form-control-sm" accept="image/*">
                                                @error($field)
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Extra content --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-textarea-t text-primary"></i>Footer / Extra Content</div>
                                <div class="fs-body">
                                    <textarea name="extra_content" class="form-control" rows="2"
                                        placeholder="Optional footer text, e.g. school address, hotline…">{{ old('extra_content', $getRecord->extra_content ?? '') }}</textarea>
                                </div>
                            </div>

                            {{-- ── CUSTOMIZABLE FIELDS ── --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-list-check text-success"></i>Card Fields — choose what to display</div>
                                <div class="fs-body">
                                    <div class="small text-muted mb-2">
                                        Drag to reorder. Checked fields appear on the card in order.
                                    </div>
                                    @php
                                        $selectedFields = old('display_fields', isset($getRecord) ? ($getRecord->display_fields ?? $defaultFields) : $defaultFields);
                                        $allAvailable   = $availableFields;
                                        // Put selected fields first, in order
                                        $ordered = array_merge(
                                            array_filter($selectedFields, fn($f) => isset($allAvailable[$f])),
                                            array_diff(array_keys($allAvailable), $selectedFields)
                                        );
                                    @endphp
                                    <div id="fieldSortable" class="d-flex flex-column gap-1">
                                        @foreach($ordered as $fieldKey)
                                        @php $label = $allAvailable[$fieldKey] ?? ucwords(str_replace('_',' ',$fieldKey)); @endphp
                                        <label class="d-flex align-items-center gap-2 border rounded-2 px-3 py-2 bg-white cursor-pointer field-row"
                                            style="user-select:none;">
                                            <i class="bi bi-grip-vertical text-muted"></i>
                                            <input type="checkbox" name="display_fields[]" value="{{ $fieldKey }}"
                                                class="form-check-input mb-0"
                                                {{ in_array($fieldKey, $selectedFields) ? 'checked' : '' }}>
                                            <span class="small fw-semibold">{{ $label }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                    <div class="form-text mt-1">These fields appear in the card info section. Drag to reorder.</div>
                                </div>
                            </div>

                            {{-- ── QR CODE & BARCODE ── --}}
                            <div class="form-section">
                                <div class="fs-head"><i class="bi bi-qr-code text-primary"></i>QR Code & Barcode</div>
                                <div class="fs-body row g-3">
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded-3">
                                            <div class="fw-semibold small mb-2"><i class="bi bi-qr-code me-1 text-primary"></i>QR Code</div>
                                            <label class="form-check mb-2">
                                                <input type="checkbox" name="qr_enabled" value="1" class="form-check-input"
                                                    {{ old('qr_enabled', ($getRecord->qr_enabled ?? true)) ? 'checked' : '' }}>
                                                <span class="form-check-label small">Enable QR Code on card</span>
                                            </label>
                                            <label class="form-label small fw-semibold text-secondary">Encode Field in QR</label>
                                            <select name="qr_data_field" class="form-select form-select-sm">
                                                @foreach($availableFields + ['username'=>'Staff Username'] as $fk => $fl)
                                                    <option value="{{ $fk }}" {{ ($getRecord->qr_data_field ?? 'admission_number') === $fk ? 'selected' : '' }}>{{ $fl }}</option>
                                                @endforeach
                                            </select>
                                            <div class="form-text">QR encodes JSON: id, name, type + selected field.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="p-3 border rounded-3">
                                            <div class="fw-semibold small mb-2"><i class="bi bi-upc-scan me-1 text-warning"></i>Barcode</div>
                                            <label class="form-check mb-2">
                                                <input type="checkbox" name="barcode_enabled" value="1" class="form-check-input"
                                                    {{ old('barcode_enabled', ($getRecord->barcode_enabled ?? false)) ? 'checked' : '' }}>
                                                <span class="form-check-label small">Enable Barcode (printed below card)</span>
                                            </label>
                                            <label class="form-label small fw-semibold text-secondary">Barcode Format</label>
                                            <select name="barcode_format" class="form-select form-select-sm">
                                                <option value="CODE128" {{ ($getRecord->barcode_format ?? 'CODE128') === 'CODE128' ? 'selected' : '' }}>CODE128 (alphanumeric)</option>
                                                <option value="EAN13"   {{ ($getRecord->barcode_format ?? '') === 'EAN13'   ? 'selected' : '' }}>EAN13 (13 digits only)</option>
                                                <option value="ITF14"   {{ ($getRecord->barcode_format ?? '') === 'ITF14'   ? 'selected' : '' }}>ITF14 (14 digits)</option>
                                            </select>
                                            <div class="form-text">Encodes the same field as QR. CODE128 works for any text.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 justify-content-end">
                                <a href="{{ url('admin/id_card/list') }}"
                                    class="btn btn-outline-secondary px-4">Cancel</a>
                                <button type="submit" class="btn btn-primary px-5 fw-semibold">
                                    <i class="bi bi-floppy-fill me-2"></i>
                                    {{ isset($getRecord) ? 'Update Template' : 'Save Template' }}
                                </button>
                            </div>
                        </div>

                        {{-- ── RIGHT: Live Preview ── --}}
                        <div class="col-lg-5" id="card-preview-wrap">
                            <div class="card border-0 shadow-sm rounded-3 mb-3">
                                <div class="card-header bg-transparent border-bottom py-2">
                                    <span class="fw-semibold small text-muted text-uppercase"
                                        style="letter-spacing:.06em;">
                                        <i class="bi bi-eye me-1"></i>Live Preview
                                    </span>
                                </div>
                                <div class="card-body text-center py-4" style="background:#f8faff;">

                                    {{-- EXACT REPLICA of the printed card — scaled to 65% --}}
                                    <div class="small fw-semibold text-muted mb-2 text-uppercase"
                                        style="letter-spacing:.06em;font-size:.65rem;">Front</div>

                                    {{-- Scale wrapper --}}
                                    <div style="display:inline-block;transform:scale(0.65);transform-origin:top center;margin-bottom:-60px;">
                                    <div id="preview-card" style="
                                        width:284px;background:#fff;border-radius:14px;overflow:hidden;
                                        box-shadow:0 6px 30px rgba(0,0,0,.18);font-family:Arial,sans-serif;
                                        position:relative;">

                                        {{-- HEADER --}}
                                        <div id="prev-header" style="
                                            background:#1a56a0;color:#fff;
                                            padding:12px 14px 28px 14px;position:relative;overflow:hidden;">
                                            <div style="position:absolute;top:-20px;right:-20px;width:80px;height:80px;
                                                border-radius:50%;background:rgba(255,255,255,.08);"></div>
                                            <div style="position:absolute;bottom:-10px;left:30%;width:120px;height:120px;
                                                border-radius:50%;background:rgba(255,255,255,.06);"></div>
                                            <div style="display:flex;align-items:center;gap:10px;position:relative;z-index:1;">
                                                <div style="width:36px;height:36px;border-radius:6px;background:rgba(255,255,255,.2);
                                                    display:flex;align-items:center;justify-content:center;font-size:18px;">🎓</div>
                                                <div>
                                                    <div id="prev-school" style="font-size:11px;font-weight:800;line-height:1.2;">{{ $schoolName }}</div>
                                                    <div style="font-size:8px;opacity:.75;margin-top:1px;">School Management System</div>
                                                </div>
                                            </div>
                                            <div style="position:absolute;top:10px;right:14px;font-size:8px;font-weight:700;
                                                letter-spacing:.12em;text-transform:uppercase;opacity:.7;z-index:1;">ID CARD</div>
                                        </div>

                                        {{-- PHOTO --}}
                                        <div style="display:flex;justify-content:center;margin-top:-30px;position:relative;z-index:2;">
                                            <div id="prev-photo" style="
                                                width:72px;height:72px;border-radius:50%;
                                                border:4px solid #fff;box-shadow:0 4px 16px rgba(0,0,0,.18);
                                                background:#e5e7eb;display:flex;align-items:center;justify-content:center;
                                                font-size:32px;color:#9ca3af;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                        </div>

                                        {{-- BODY --}}
                                        <div style="padding:6px 14px 0;text-align:center;">
                                            <div style="font-size:14px;font-weight:800;color:#111827;margin-top:6px;line-height:1.2;">Student Name</div>
                                            <div id="prev-role" style="
                                                font-size:8px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
                                                color:#1a56a0;padding:2px 10px;border-radius:20px;
                                                background:rgba(26,86,160,.1);display:inline-block;margin:4px 0 8px;">STUDENT</div>
                                            <div style="height:1px;background:#f3f4f6;margin:4px 0;"></div>

                                            {{-- Dynamic 2-column info grid — mirrors print layout --}}
                                            <div id="prev-field-rows" style="
                                                display:grid;grid-template-columns:1fr 1fr;
                                                gap:4px 8px;text-align:left;margin:6px 0;"></div>

                                            {{-- Barcode strip (shown when barcode enabled) --}}
                                            <div id="prev-barcode-area" style="display:none;margin:4px 0 2px;padding:3px 2px 1px;
                                                background:#f9fafb;border-radius:3px;border:1px solid #e5e7eb;">
                                                <div style="display:flex;gap:1px;height:20px;align-items:flex-end;justify-content:center;">
                                                    @foreach(str_split('10110110100110110010') as $b)
                                                    <div style="width:{{ $b==='1'?1.8:1.2 }}px;height:{{ $b==='1'?18:11 }}px;
                                                        background:#1e293b;border-radius:.5px;flex-shrink:0;"></div>
                                                    @endforeach
                                                </div>
                                                <div style="font-size:6px;text-align:center;color:#6b7280;margin-top:1px;">ADM-2083-001</div>
                                            </div>
                                        </div>

                                        {{-- BOTTOM STRIP — same dark accent band as print --}}
                                        <div id="prev-bottom" style="
                                            margin-top:8px;background:#1a56a0;
                                            padding:8px 14px;display:flex;
                                            align-items:center;justify-content:space-between;">
                                            <div style="color:rgba(255,255,255,.9);">
                                                <div style="font-size:7px;opacity:.75;">Issued</div>
                                                <div style="font-size:9px;font-weight:700;">17 Jestha 2083</div>
                                            </div>
                                            <div style="text-align:right;">
                                                <div style="font-size:7px;color:rgba(255,255,255,.75);">Expires</div>
                                                <div style="font-size:9px;font-weight:700;color:#fff;">17 Jestha 2084</div>
                                            </div>
                                            {{-- QR preview --}}
                                            <div id="prev-qr-area" style="margin-left:6px;">
                                                <svg viewBox="0 0 7 7" width="36" height="36"
                                                    style="background:#fff;border-radius:3px;padding:2px;">
                                                    <rect x="0" y="0" width="3" height="3" fill="#000"/>
                                                    <rect x="4" y="0" width="3" height="3" fill="#000"/>
                                                    <rect x="0" y="4" width="3" height="3" fill="#000"/>
                                                    <rect x="1" y="1" width="1" height="1" fill="#fff"/>
                                                    <rect x="5" y="1" width="1" height="1" fill="#fff"/>
                                                    <rect x="1" y="5" width="1" height="1" fill="#fff"/>
                                                    <rect x="4" y="4" width="1" height="1" fill="#fff"/>
                                                    <rect x="3" y="3" width="1" height="1" fill="#000"/>
                                                    <rect x="5" y="5" width="2" height="1" fill="#000"/>
                                                    <rect x="6" y="4" width="1" height="1" fill="#000"/>
                                                </svg>
                                            </div>
                                        </div>

                                        {{-- FOOTER --}}
                                        <div id="prev-footer" style="
                                            background:#f8faff;color:#6b7280;font-size:8px;
                                            text-align:center;padding:5px 10px;">
                                            {{ $schoolName }}{{ $schoolAddress ? ' • '.$schoolAddress : '' }}
                                        </div>

                                    </div>
                                    </div>{{-- end scale wrapper --}}

                                    <div class="mt-3 text-muted" style="font-size:.68rem;">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Changes reflect as you type. Actual card uses real student data.
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>
    </main>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
// ── SAMPLE DATA for live preview ──────────────────────────────────────────────
const SAMPLE = {
    admission_number: 'ADM-2083-001',
    roll_number:      '05',
    class_name:       'Grade X — A',
    section_name:     'A',
    blood_group:      'A+',
    mobile_number:    '98XXXXXXXX',
    email:            'student@school.np',
    gender:           'Male',
    date_of_birth:    '2010-05-15',
    religion:         'Hindu',
    current_address:  'Kathmandu',
    parent_name:      'Ram Sharma',
    parent_phone:     '97XXXXXXXX',
    // Staff
    username:         'EMP-001',
    designation_name: 'Teacher',
    department_name:  'Science',
    joining_date:     '2020-04-01',
    qualification:    'M.Ed.',
};

// ── Update field rows — 2-column grid matching exact print layout ─────────────
function updateFieldPreview() {
    const container = document.getElementById('prev-field-rows');
    if (!container) return;

    const checks = [...document.querySelectorAll('#fieldSortable input[type=checkbox]:checked')];

    if (checks.length === 0) {
        container.innerHTML = '<div style="font-size:8px;color:#9ca3af;text-align:center;padding:4px;grid-column:1/-1;">No fields selected</div>';
        return;
    }

    container.innerHTML = checks.map(cb => {
        const key     = cb.value;
        const label   = cb.closest('label')?.querySelector('span')?.textContent?.trim() || key;
        const val     = SAMPLE[key] || '—';
        const isBlood = key === 'blood_group';
        return `<div style="">
            <span style="font-size:7px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;display:block;">${label}</span>
            <span style="font-size:9px;font-weight:600;color:${isBlood?'#dc2626':'#374151'};font-weight:${isBlood?800:600};display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${val}</span>
        </div>`;
    }).join('');
}

// ── QR / Barcode toggles ─────────────────────────────────────────────────────
function updateQrBarcode() {
    const qrEnabled      = document.querySelector('input[name="qr_enabled"]')?.checked ?? true;
    const barcodeEnabled = document.querySelector('input[name="barcode_enabled"]')?.checked ?? false;

    // QR sits inside the bottom strip (same as print)
    const qrEl = document.getElementById('prev-qr-area');
    if (qrEl) qrEl.style.display = qrEnabled ? 'block' : 'none';

    // Barcode strip is inside the card body (above bottom strip)
    const bcEl = document.getElementById('prev-barcode-area');
    if (bcEl) bcEl.style.display = barcodeEnabled ? 'block' : 'none';
}

// ── Accent / text color — update header + bottom strip + role badge ───────────
document.getElementById('inp-accent')?.addEventListener('input', function() {
    const c = this.value;
    document.getElementById('accent-hex').value  = c;
    document.getElementById('prev-header').style.background = c;
    document.getElementById('prev-bottom').style.background = c;
    document.getElementById('prev-role').style.color         = c;
    document.getElementById('prev-role').style.background    = c + '18';
});

document.getElementById('inp-text-color')?.addEventListener('input', function() {
    document.getElementById('text-color-hex').value = this.value;
    document.getElementById('prev-header').style.color = this.value;
});

// ── Applicable user (student/staff) ──────────────────────────────────────────
document.getElementById('inp-user')?.addEventListener('change', function() {
    const labels = { student:'Student', staff:'Staff', teacher:'Teacher', admin:'Admin', accountant:'Accountant', librarian:'Librarian' };
    document.getElementById('prev-role').textContent = labels[this.value] || this.value;
});

// ── Photo style / size ────────────────────────────────────────────────────────
document.getElementById('inp-photo-style')?.addEventListener('change', function() {
    const el = document.getElementById('prev-photo');
    const r  = { circle:'50%', square:'0%', rounded:'8px' }[this.value] || '50%';
    el.style.borderRadius = r;
});

document.getElementById('inp-photo-size')?.addEventListener('input', function() {
    const sz = Math.max(30, Math.min(120, parseInt(this.value) || 56));
    const el = document.getElementById('prev-photo');
    el.style.width    = sz + 'px';
    el.style.height   = sz + 'px';
    el.style.fontSize = (sz * 0.4) + 'px';
});

// ── Field checkboxes → update preview ────────────────────────────────────────
document.addEventListener('change', function(e) {
    if (e.target.closest('#fieldSortable')) updateFieldPreview();
    if (e.target.name === 'qr_enabled' || e.target.name === 'barcode_enabled') updateQrBarcode();
});

// ── Drag-to-reorder (Sortable.js) ────────────────────────────────────────────
const sortableEl = document.getElementById('fieldSortable');
if (sortableEl && typeof Sortable !== 'undefined') {
    Sortable.create(sortableEl, {
        animation: 150,
        handle:    '.bi-grip-vertical',
        ghostClass:'sortable-ghost',
        onEnd:     updateFieldPreview,
    });
}

// ── Init ─────────────────────────────────────────────────────────────────────
updateFieldPreview();
updateQrBarcode();
</script>

<style>
/* ── Checkbox visibility fix ── */
#fieldSortable label {
    cursor: grab;
    transition: background .12s, box-shadow .12s;
}
#fieldSortable label:hover { background: #f0f9ff !important; }
#fieldSortable label:has(input:checked) {
    background: #eff6ff !important;
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 2px rgba(59,130,246,.2);
}

/* Custom checkbox style — clearly visible checked/unchecked */
#fieldSortable input[type="checkbox"] {
    -webkit-appearance: none;
    appearance: none;
    width: 18px; height: 18px;
    border: 2.5px solid #9ca3af;
    border-radius: 4px;
    background: #fff;
    cursor: pointer;
    flex-shrink: 0;
    transition: all .15s;
}
#fieldSortable input[type="checkbox"]:checked {
    background: #3b82f6;
    border-color: #3b82f6;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round' d='M4 10l4 4 8-8'/%3E%3C/svg%3E");
    background-size: 12px;
    background-repeat: no-repeat;
    background-position: center;
}

/* Sortable drag ghost */
.sortable-ghost { opacity: .4; background: #dbeafe !important; }

/* Drag handle cursor */
.bi-grip-vertical { cursor: grab; color: #9ca3af; }
.bi-grip-vertical:active { cursor: grabbing; }
</style>
@endsection
