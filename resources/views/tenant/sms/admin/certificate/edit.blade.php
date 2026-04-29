@extends('tenant.sms.layouts.app')

@section('style')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-bs5.min.css">
    <style>
        .field-row {
            display: grid;
            grid-template-columns: 220px 1fr;
            align-items: start;
            gap: 0;
            border-bottom: 1px solid #f0f0f0;
            padding: 14px 0;
        }

        .field-row:last-child {
            border-bottom: none;
        }

        .field-label {
            font-size: .85rem;
            color: #6b7280;
            font-weight: 500;
            padding-top: 6px;
        }

        .field-label .req {
            color: #dc2626;
        }

        .upload-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            border: 1.5px dashed #d1d5db;
            border-radius: 8px;
            cursor: pointer;
            color: #6b7280;
            font-size: .85rem;
            background: #fafafa;
            transition: all .15s;
        }

        .upload-btn:hover {
            border-color: #0d6efd;
            color: #0d6efd;
            background: #eff6ff;
        }

        .upload-btn input {
            display: none;
        }

        .file-preview {
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .8rem;
            color: #374151;
        }

        .file-preview img {
            height: 40px;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
        }

        .spacing-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .cert-preview-wrap {
            position: sticky;
            top: 86px;
        }

        .cert-preview-frame {
            background: #f8fafc;
            border-radius: 14px;
            padding: 18px;
            min-height: 420px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cert-preview-sheet {
            width: 100%;
            max-width: 720px;
            aspect-ratio: 1.414 / 1;
            background: #fff;
            color: #172033;
            border: 1px solid rgba(15, 118, 110, .18);
            border-radius: 8px;
            box-shadow: 0 16px 38px rgba(15, 23, 42, .16);
            position: relative;
            overflow: hidden;
            padding: 38px;
            transition: aspect-ratio .2s ease;
        }

        .cert-preview-sheet.style-modern {
            background: linear-gradient(135deg, #ffffff 0%, #f3fbfb 100%);
        }

        .cert-preview-sheet.style-formal {
            background: #fbf7ef;
        }

        .cert-preview-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: .18;
            display: none;
            pointer-events: none;
        }

        .cert-preview-content {
            position: relative;
            z-index: 1;
            height: 100%;
            border: 2px solid rgba(15, 118, 110, .16);
            border-radius: 6px;
            padding: 24px;
            display: flex;
            flex-direction: column;
        }

        .cert-preview-content.border-simple {
            border-width: 2px;
            border-style: solid;
        }

        .cert-preview-content.border-double {
            border-width: 5px;
            border-style: double;
        }

        .cert-preview-content.border-ornate {
            border-width: 3px;
            border-style: double;
            box-shadow: inset 0 0 0 8px rgba(15, 118, 110, .08);
        }

        .cert-preview-content.border-none {
            border-color: transparent !important;
            box-shadow: none;
        }

        .cert-preview-logo {
            width: 58px;
            height: 58px;
            object-fit: contain;
            margin: 0 auto 10px;
            display: none;
        }

        .cert-preview-title {
            text-align: center;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: .03em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .cert-preview-body {
            flex: 1;
            font-size: .88rem;
            line-height: 1.65;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .cert-preview-photo {
            position: absolute;
            right: 32px;
            top: 32px;
            width: 72px;
            height: 72px;
            border: 2px solid rgba(15, 118, 110, .22);
            background: #eef6f5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 1.5rem;
            z-index: 2;
        }

        .cert-preview-signature {
            align-self: flex-end;
            text-align: center;
            min-width: 140px;
            margin-top: 18px;
        }

        .cert-preview-signature img {
            height: 40px;
            max-width: 130px;
            object-fit: contain;
            display: none;
            margin: 0 auto 4px;
        }

        .cert-preview-line {
            border-top: 1px solid #172033;
            font-size: .72rem;
            padding-top: 4px;
            font-weight: 700;
        }

        html.dark .cert-preview-frame {
            background: rgba(15, 23, 42, .58);
        }

        .design-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        @media (max-width: 991px) {
            .cert-preview-wrap {
                position: static;
            }

            .design-grid {
                grid-template-columns: 1fr 1fr;
            }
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
                            <i class="bi bi-patch-check me-2 text-primary"></i>Edit Certificate Template
                        </h4>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <a href="{{ url('admin/certificate/list') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Back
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

                <form action="{{ url('admin/certificate/edit/' . $getRecord->id) }}" method="POST"
                    enctype="multipart/form-data" id="certForm">
                    @csrf

                    <div class="row g-4">
                        <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body px-4 py-3">

                            {{-- Certificate Name --}}
                            <div class="field-row">
                                <div class="field-label">Certificate Name <span class="req">*</span></div>
                                <div>
                                    <input type="text" name="name" class="form-control"
                                        value="{{ old('name', $getRecord->name) }}" required>
                                </div>
                            </div>

                            {{-- Applicable User --}}
                            <div class="field-row">
                                <div class="field-label">Applicable User <span class="req">*</span></div>
                                <div>
                                    <select name="applicable_user" class="form-select" required>
                                        <option value="student"
                                            {{ old('applicable_user', $getRecord->applicable_user) === 'student' ? 'selected' : '' }}>
                                            Student</option>
                                        <option value="employee"
                                            {{ old('applicable_user', $getRecord->applicable_user) === 'employee' ? 'selected' : '' }}>
                                            Employee</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Page Layout --}}
                            <div class="field-row">
                                <div class="field-label">Page Layout <span class="req">*</span></div>
                                <div>
                                    <select name="page_layout" class="form-select" required>
                                        @foreach (['A4_landscape' => 'A4 (Landscape)', 'A4_portrait' => 'A4 (Portrait)', 'A5_landscape' => 'A5 (Landscape)', 'A5_portrait' => 'A5 (Portrait)'] as $val => $label)
                                            <option value="{{ $val }}"
                                                {{ old('page_layout', $getRecord->page_layout) === $val ? 'selected' : '' }}>
                                                {{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- User Photo Style --}}
                            <div class="field-row">
                                <div class="field-label">User Photo Style <span class="req">*</span></div>
                                <div class="d-flex gap-3 align-items-center flex-wrap">
                                    <select name="photo_style" class="form-select" style="max-width:220px;" required>
                                        <option value="square"
                                            {{ old('photo_style', $getRecord->photo_style) === 'square' ? 'selected' : '' }}>
                                            Square</option>
                                        <option value="circle"
                                            {{ old('photo_style', $getRecord->photo_style) === 'circle' ? 'selected' : '' }}>
                                            Circle</option>
                                        <option value="none"
                                            {{ old('photo_style', $getRecord->photo_style) === 'none' ? 'selected' : '' }}>
                                            None (No Photo)</option>
                                    </select>
                                    <input type="number" name="photo_size" class="form-control" style="max-width:160px;"
                                        placeholder="Photo Size (px)"
                                        value="{{ old('photo_size', $getRecord->photo_size) }}" min="0">
                                </div>
                            </div>

                            {{-- Layout Spacing --}}
                            <div class="field-row">
                                <div class="field-label">Layout Spacing <span class="req">*</span></div>
                                <div class="spacing-grid">
                                    <input type="number" name="top_space" class="form-control" placeholder="Top Space (px)"
                                        value="{{ old('top_space', $getRecord->top_space) }}" min="0">
                                    <input type="number" name="bottom_space" class="form-control"
                                        placeholder="Bottom Space (px)"
                                        value="{{ old('bottom_space', $getRecord->bottom_space) }}" min="0">
                                    <input type="number" name="right_space" class="form-control"
                                        placeholder="Right Space (px)"
                                        value="{{ old('right_space', $getRecord->right_space) }}" min="0">
                                    <input type="number" name="left_space" class="form-control"
                                        placeholder="Left Space (px)"
                                        value="{{ old('left_space', $getRecord->left_space) }}" min="0">
                                </div>
                            </div>

                            {{-- Design Controls --}}
                            <div class="field-row">
                                <div class="field-label">Design Options</div>
                                <div class="design-grid">
                                    <div>
                                        <label class="form-label small fw-semibold">Template Style</label>
                                        <select name="template_style" class="form-select">
                                            @foreach (['classic' => 'Classic', 'modern' => 'Modern', 'formal' => 'Formal'] as $value => $label)
                                                <option value="{{ $value }}" {{ old('template_style', $getRecord->template_style ?? 'classic') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Border Style</label>
                                        <select name="border_style" class="form-select">
                                            @foreach (['double' => 'Double', 'simple' => 'Simple', 'ornate' => 'Ornate', 'none' => 'None'] as $value => $label)
                                                <option value="{{ $value }}" {{ old('border_style', $getRecord->border_style ?? 'double') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Font</label>
                                        <select name="font_family" class="form-select">
                                            @foreach (['serif' => 'Serif', 'sans' => 'Sans', 'display' => 'Display'] as $value => $label)
                                                <option value="{{ $value }}" {{ old('font_family', $getRecord->font_family ?? 'serif') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Accent Color</label>
                                        <input type="color" name="accent_color" class="form-control form-control-color w-100"
                                            value="{{ old('accent_color', $getRecord->accent_color ?? '#0f9f8f') }}">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Text Color</label>
                                        <input type="color" name="text_color" class="form-control form-control-color w-100"
                                            value="{{ old('text_color', $getRecord->text_color ?? '#172033') }}">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Background Opacity</label>
                                        <input type="range" name="background_opacity" class="form-range"
                                            value="{{ old('background_opacity', $getRecord->background_opacity ?? 18) }}" min="0" max="70">
                                        <div class="small text-muted"><span id="opacityValue">{{ old('background_opacity', $getRecord->background_opacity ?? 18) }}</span>%</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Signature Image --}}
                            <div class="field-row">
                                <div class="field-label">Signature Image</div>
                                <div>
                                    <label class="upload-btn">
                                        <i class="bi bi-image"></i> Select file
                                        <input type="file" name="signature_image" accept="image/*"
                                            onchange="previewFile(this, 'sig-preview')">
                                    </label>
                                    <div class="file-preview" id="sig-preview">
                                        @if ($getRecord->signature_image)
                                            <img src="{{ asset('storage/' . $getRecord->signature_image) }}"
                                                alt="Signature">
                                            <span class="text-muted small">Current signature</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Logo Image --}}
                            <div class="field-row">
                                <div class="field-label">Logo Image</div>
                                <div>
                                    <label class="upload-btn">
                                        <i class="bi bi-image"></i> Select file
                                        <input type="file" name="logo_image" accept="image/*"
                                            onchange="previewFile(this, 'logo-preview')">
                                    </label>
                                    <div class="file-preview" id="logo-preview">
                                        @if ($getRecord->logo_image)
                                            <img src="{{ asset('storage/' . $getRecord->logo_image) }}" alt="Logo">
                                            <span class="text-muted small">Current logo</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Background Image --}}
                            <div class="field-row">
                                <div class="field-label">Background Image</div>
                                <div>
                                    <label class="upload-btn">
                                        <i class="bi bi-image"></i> Select file
                                        <input type="file" name="background_image" accept="image/*"
                                            onchange="previewFile(this, 'bg-preview')">
                                    </label>
                                    <div class="file-preview" id="bg-preview">
                                        @if ($getRecord->background_image)
                                            <img src="{{ asset('storage/' . $getRecord->background_image) }}"
                                                alt="Background">
                                            <span class="text-muted small">Current background</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Certificate Content --}}
                            <div class="field-row" style="align-items:start;">
                                <div class="field-label" style="padding-top:10px;">
                                    Certificate Content <span class="req">*</span>
                                    <div class="mt-2 small text-muted" style="font-size:.7rem;line-height:1.5;">
                                        Available variables:<br>
                                        <code>{name}</code> <code>{class}</code> <code>{section}</code><br>
                                        <code>{roll}</code> <code>{admission_no}</code><br>
                                        <code>{date}</code> <code>{father_name}</code>
                                    </div>
                                </div>
                                <div>
                                    <textarea name="content" id="certContent" class="form-control" rows="10">{!! old('content', $getRecord->content) !!}</textarea>
                                </div>
                            </div>

                        </div>

                        <div class="card-footer bg-transparent text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> Update
                            </button>
                        </div>
                    </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="card border-0 shadow-sm rounded-3 cert-preview-wrap">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <span class="fw-bold"><i class="bi bi-eye text-success me-2"></i>Live Preview</span>
                                </div>
                                <div class="card-body">
                                    <div class="cert-preview-frame">
                                        <div class="cert-preview-sheet style-{{ old('template_style', $getRecord->template_style ?? 'classic') }}" id="certPreviewSheet">
                                            <img id="certPreviewBg" class="cert-preview-bg" alt=""
                                                @if ($getRecord->background_image) src="{{ asset('storage/' . $getRecord->background_image) }}" style="display:block;" @endif>
                                            <div class="cert-preview-photo" id="certPreviewPhoto">
                                                <i class="bi bi-person"></i>
                                            </div>
                                            <div class="cert-preview-content border-{{ old('border_style', $getRecord->border_style ?? 'double') }}" id="certPreviewContent">
                                                <img id="certPreviewLogo" class="cert-preview-logo" alt=""
                                                    @if ($getRecord->logo_image) src="{{ asset('storage/' . $getRecord->logo_image) }}" style="display:block;" @endif>
                                                <div class="cert-preview-title" id="certPreviewTitle">{{ $getRecord->name ?: 'Certificate' }}</div>
                                                <div class="cert-preview-body">
                                                    <div id="certPreviewBody">
                                                        {!! $getRecord->content ?: 'This is to certify that <strong>Sample Student</strong> has successfully completed the required record for Class Ten.' !!}
                                                    </div>
                                                </div>
                                                <div class="cert-preview-signature">
                                                    <img id="certPreviewSignature" alt=""
                                                        @if ($getRecord->signature_image) src="{{ asset('storage/' . $getRecord->signature_image) }}" style="display:block;" @endif>
                                                    <div class="cert-preview-line">Authorized Signature</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-muted small mt-3">
                                        Preview uses sample data for placeholders like <code>{name}</code>, <code>{class}</code>, and <code>{date}</code>.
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-bs5.min.js"></script>
    <script>
        $('#certContent').summernote({
            height: 300,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link']],
                ['view', ['fullscreen', 'codeview', 'undo']],
            ],
            fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '20', '24', '28', '32', '36', '48', '64',
                '82'],
            callbacks: {
                onChange: updateCertificatePreview,
                onKeyup: updateCertificatePreview,
                onPaste: function() {
                    setTimeout(updateCertificatePreview, 50);
                }
            }
        });

        function previewFile(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    preview.innerHTML =
                        `<img src="${e.target.result}" alt="Preview"><span>${input.files[0].name}</span>`;
                    syncPreviewImage(input.name, e.target.result);
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        const sampleValues = {
            '{name}': 'Sample Student',
            '{class}': 'Class Ten',
            '{section}': 'Section A',
            '{roll}': '12',
            '{admission_no}': 'ADM-2082-001',
            '{date}': new Date().toLocaleDateString('en-GB'),
            '{father_name}': 'Sample Guardian'
        };

        function replaceSampleVariables(html) {
            let output = html || 'This is to certify that <strong>{name}</strong> has successfully completed the required record for {class}.';
            Object.keys(sampleValues).forEach(key => {
                output = output.split(key).join(sampleValues[key]);
            });
            return output;
        }

        function syncPreviewImage(field, src) {
            const map = {
                logo_image: 'certPreviewLogo',
                signature_image: 'certPreviewSignature',
                background_image: 'certPreviewBg'
            };
            const el = document.getElementById(map[field]);
            if (!el) return;
            el.src = src;
            el.style.display = 'block';
        }

        function updateCertificatePreview() {
            const name = document.querySelector('[name="name"]').value.trim() || 'Certificate';
            const layout = document.querySelector('[name="page_layout"]').value || 'A4_landscape';
            const photoStyle = document.querySelector('[name="photo_style"]').value || 'square';
            const photoSize = parseInt(document.querySelector('[name="photo_size"]').value || 72, 10);
            const templateStyle = document.querySelector('[name="template_style"]').value || 'classic';
            const borderStyle = document.querySelector('[name="border_style"]').value || 'double';
            const accentColor = document.querySelector('[name="accent_color"]').value || '#0f9f8f';
            const textColor = document.querySelector('[name="text_color"]').value || '#172033';
            const fontFamily = document.querySelector('[name="font_family"]').value || 'serif';
            const bgOpacity = parseInt(document.querySelector('[name="background_opacity"]').value || 18, 10);
            const topSpace = parseInt(document.querySelector('[name="top_space"]').value || 0, 10);
            const rightSpace = parseInt(document.querySelector('[name="right_space"]').value || 0, 10);
            const bottomSpace = parseInt(document.querySelector('[name="bottom_space"]').value || 0, 10);
            const leftSpace = parseInt(document.querySelector('[name="left_space"]').value || 0, 10);
            const content = $('#certContent').summernote('code');

            const sheet = document.getElementById('certPreviewSheet');
            const contentWrap = document.getElementById('certPreviewContent');
            const photo = document.getElementById('certPreviewPhoto');
            const bg = document.getElementById('certPreviewBg');

            sheet.style.aspectRatio = layout.includes('portrait') ? '1 / 1.414' : '1.414 / 1';
            sheet.style.maxWidth = layout.startsWith('A5') ? '560px' : '720px';
            sheet.classList.remove('style-classic', 'style-modern', 'style-formal');
            sheet.classList.add('style-' + templateStyle);
            sheet.style.color = textColor;
            sheet.style.fontFamily = {
                serif: 'Georgia, "Times New Roman", serif',
                sans: 'Inter, Arial, sans-serif',
                display: '"Trebuchet MS", Georgia, serif'
            }[fontFamily];

            contentWrap.classList.remove('border-simple', 'border-double', 'border-ornate', 'border-none');
            contentWrap.classList.add('border-' + borderStyle);
            contentWrap.style.borderColor = accentColor;
            contentWrap.style.boxShadow = borderStyle === 'ornate' ? `inset 0 0 0 8px ${accentColor}22` : '';
            contentWrap.style.padding = `${24 + topSpace / 4}px ${24 + rightSpace / 4}px ${24 + bottomSpace / 4}px ${24 + leftSpace / 4}px`;

            document.getElementById('certPreviewTitle').textContent = name;
            document.getElementById('certPreviewTitle').style.color = accentColor;
            document.getElementById('certPreviewBody').innerHTML = replaceSampleVariables(content);
            document.querySelector('.cert-preview-line').style.borderColor = accentColor;
            document.getElementById('opacityValue').textContent = bgOpacity;
            if (bg && bg.src) {
                bg.style.opacity = bgOpacity / 100;
            }

            if (photoStyle === 'none') {
                photo.style.display = 'none';
            } else {
                photo.style.display = 'flex';
                const size = Math.max(36, Math.min(photoSize, 120));
                photo.style.width = `${size}px`;
                photo.style.height = `${size}px`;
                photo.style.borderRadius = photoStyle === 'circle' ? '50%' : '6px';
            }
        }

        document.querySelectorAll('#certForm input, #certForm select').forEach(el => {
            el.addEventListener('input', updateCertificatePreview);
            el.addEventListener('change', updateCertificatePreview);
        });
        $('#certContent').on('summernote.change summernote.keyup', updateCertificatePreview);
        updateCertificatePreview();
    </script>
@endsection
