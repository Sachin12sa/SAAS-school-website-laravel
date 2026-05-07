@extends('tenant.sms.layouts.app')

@section('style')
    <style>
        .marksheet-tabs .nav-link {
            border: 0;
            color: #6b7280;
            font-weight: 700;
            padding: .85rem 1rem;
        }

        .marksheet-tabs .nav-link.active {
            background: transparent;
            border-bottom: 2px solid #dc3545;
            color: #dc3545;
        }

        .template-token {
            border: 1px solid rgba(148, 163, 184, .55);
            border-radius: 4px;
            background: rgba(255, 255, 255, .55);
            color: #374151;
            cursor: pointer;
            display: inline-flex;
            font-size: .73rem;
            font-weight: 700;
            line-height: 1;
            margin: 0 .25rem .35rem 0;
            padding: .38rem .5rem;
        }

        html.dark .template-token {
            background: rgba(255, 255, 255, .08);
            color: rgba(255, 255, 255, .78);
        }

        .template-editor {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            min-height: 190px;
        }

        .preview-paper {
            background: #fff;
            color: #111827;
            margin: 0 auto;
            max-width: 760px;
            min-height: 980px;
            padding: 24px;
        }

        .preview-paper table {
            border-collapse: collapse;
            width: 100%;
        }

        .preview-paper th,
        .preview-paper td {
            border: 1px solid #2f343b;
            font-size: 12px;
            padding: 6px 8px;
        }

        .preview-paper .school-line,
        .preview-paper .signature-row {
            align-items: center;
            display: flex;
            gap: 16px;
            justify-content: space-between;
        }

        .preview-paper .school-logo {
            border: 1px solid #d1d5db;
            height: 58px;
            object-fit: contain;
            width: 58px;
        }

        .preview-paper h1,
        .preview-paper h2,
        .preview-paper p {
            margin: 0;
            text-align: center;
        }

        .preview-paper h1 {
            font-size: 24px;
            text-transform: uppercase;
        }

        .preview-paper h2 {
            font-size: 17px;
            margin-top: 10px;
        }

        .preview-paper .exam-title,
        .preview-paper .print-date {
            font-size: 12px;
            margin: 4px 0 12px;
        }

        .preview-paper .student-profile,
        .preview-paper .marks-grid,
        .preview-paper .nep-summary,
        .preview-paper .grading-scale {
            margin-top: 14px;
        }

        .preview-paper .photo-cell {
            text-align: center;
            width: 108px;
        }

        .preview-paper .signature-row {
            margin-top: 28px;
        }

        .preview-paper .signature-row div {
            border-top: 1px solid #111827;
            font-size: 12px;
            padding-top: 6px;
            text-align: center;
            width: 30%;
        }
    </style>
@endsection

@section('content')
    @php
        $sections = $templateSections ?? [];
        $enabled = old('enabled_sections', $editRecord->enabled_sections ?? ['attendance_percentage', 'grading_scale', 'position', 'cumulative_average', 'remark', 'result']);
        $headerContent = old('header_content', $editRecord->header_content ?? $defaultHeaderContent);
        $footerContent = old('footer_content', $editRecord->footer_content ?? $defaultFooterContent);
        $isEditing = (bool) $editRecord;
    @endphp

    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <h4 class="mb-4 fw-semibold text-dark">
                    <i class="bi bi-file-earmark-richtext text-danger me-2"></i>Marksheet Template
                </h4>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <x-alert />

                <div class="card border-0 shadow-sm">
                    <div class="card-body pb-0">
                        <ul class="nav marksheet-tabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $isEditing ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#template-list" type="button" role="tab">
                                    <i class="bi bi-list-ul me-1"></i>Template List
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $isEditing ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#template-form" type="button" role="tab">
                                    <i class="bi bi-pencil-square me-1"></i>{{ $isEditing ? 'Edit Template' : 'Add Template' }}
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade {{ $isEditing ? '' : 'show active' }}" id="template-list" role="tabpanel">
                            <div class="card-body pt-3">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0" id="marksheet-template-table">
                                        <thead>
                                            <tr class="table-light">
                                                <th style="width:70px;">Sl</th>
                                                <th>Template Name</th>
                                                <th>Page Layout</th>
                                                <th>Background Image</th>
                                                <th>Created At</th>
                                                <th style="width:150px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($getRecord as $row)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td class="fw-semibold">{{ $row->name }}</td>
                                                    <td>{{ strtoupper(str_replace('_', ' ', $row->page_layout)) }}</td>
                                                    <td>
                                                        @if ($row->background_image)
                                                            <img src="{{ asset('storage/' . $row->background_image) }}" alt="Background" style="width:34px;height:44px;object-fit:cover;border:1px solid #d1d5db;">
                                                        @else
                                                            <span class="text-muted small">Not set</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ optional($row->created_at)->format('d.M.Y') }}</td>
                                                    <td>
                                                        <script type="application/json" id="template-preview-{{ $row->id }}">
                                                            {!! json_encode([
                                                                'header' => $row->header_content ?: $defaultHeaderContent,
                                                                'footer' => $row->footer_content ?: $defaultFooterContent,
                                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
                                                        </script>
                                                        <button class="btn btn-sm btn-outline-secondary preview-template-btn" type="button" data-template-id="{{ $row->id }}">
                                                            <i class="bi bi-list"></i>
                                                        </button>
                                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.examination.marksheet-template', ['edit' => $row->id]) }}">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </a>
                                                        <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this template?')" href="{{ route('admin.examination.marksheet-template.delete', $row->id) }}">
                                                            <i class="bi bi-trash3-fill"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">No marksheet templates created yet.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $isEditing ? 'show active' : '' }}" id="template-form" role="tabpanel">
                            <form method="POST" action="{{ route('admin.examination.marksheet-template.store') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="id" value="{{ $editRecord->id ?? '' }}">

                                <div class="card-body">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Template Name <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <input class="form-control" name="name" value="{{ old('name', $editRecord->name ?? 'NEP Student Assessment Template') }}" required>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Page Layout <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <select class="form-select" name="page_layout" required>
                                                <option value="a4_portrait" @selected(old('page_layout', $editRecord->page_layout ?? 'a4_portrait') === 'a4_portrait')>A4 Portrait</option>
                                                <option value="a4_landscape" @selected(old('page_layout', $editRecord->page_layout ?? '') === 'a4_landscape')>A4 Landscape</option>
                                            </select>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">User Photo Style <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-5">
                                            <select class="form-select" name="photo_style" required>
                                                <option value="square" @selected(old('photo_style', $editRecord->photo_style ?? 'square') === 'square')>Square</option>
                                                <option value="rounded" @selected(old('photo_style', $editRecord->photo_style ?? '') === 'rounded')>Rounded</option>
                                                <option value="circle" @selected(old('photo_style', $editRecord->photo_style ?? '') === 'circle')>Circle</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input class="form-control" type="number" name="photo_size" value="{{ old('photo_size', $editRecord->photo_size ?? 120) }}" min="40" max="240" required>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <label class="form-label small fw-semibold text-secondary mb-0">Layout Spacing <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row g-2">
                                                <div class="col-md-6"><input class="form-control" type="number" name="top_space" placeholder="Top Space (px)" value="{{ old('top_space', $editRecord->top_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="bottom_space" placeholder="Bottom Space (px)" value="{{ old('bottom_space', $editRecord->bottom_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="right_space" placeholder="Right Space (px)" value="{{ old('right_space', $editRecord->right_space ?? 20) }}" min="0" max="200" required></div>
                                                <div class="col-md-6"><input class="form-control" type="number" name="left_space" placeholder="Left Space (px)" value="{{ old('left_space', $editRecord->left_space ?? 20) }}" min="0" max="200" required></div>
                                            </div>
                                        </div>

                                        @foreach (['left_signature' => 'Left Signature', 'middle_signature' => 'Middle Signature', 'right_signature' => 'Right Signature', 'logo_image' => 'Logo Image', 'background_image' => 'Background Image'] as $field => $label)
                                            <div class="col-md-3 text-md-end">
                                                <label class="form-label small fw-semibold text-secondary mb-0">{{ $label }}</label>
                                            </div>
                                            <div class="col-md-9">
                                                <input class="form-control" type="file" name="{{ $field }}" accept="image/*">
                                                @if (!empty($editRecord?->{$field}))
                                                    <div class="small mt-1">
                                                        <a href="{{ asset('storage/' . $editRecord->{$field}) }}" target="_blank">Current file</a>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach

                                        <div class="col-md-3 text-md-end align-self-start">
                                            <label class="form-label small fw-semibold text-secondary">Header Content <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <textarea class="form-control template-editor" rows="10" id="header_content" name="header_content">{{ $headerContent }}</textarea>
                                            <div class="mt-2 token-bank" data-target="#header_content">
                                                @foreach ($templateVariables as $variable)
                                                    <span class="template-token" data-token="{ {{ $variable }} }">{{ '{' . $variable . '}' }}</span>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="col-md-3 text-md-end align-self-start">
                                            <label class="form-label small fw-semibold text-secondary">Footer Content <span class="text-danger">*</span></label>
                                        </div>
                                        <div class="col-md-9">
                                            <textarea class="form-control template-editor" rows="10" id="footer_content" name="footer_content">{{ $footerContent }}</textarea>
                                            <div class="mt-2 token-bank" data-target="#footer_content">
                                                @foreach ($templateVariables as $variable)
                                                    <span class="template-token" data-token="{ {{ $variable }} }">{{ '{' . $variable . '}' }}</span>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="col-md-3"></div>
                                        <div class="col-md-9">
                                            <div class="row g-2">
                                                @foreach ($sections as $key => $label)
                                                    <div class="col-md-3">
                                                        <label class="form-check small fw-semibold">
                                                            <input class="form-check-input" type="checkbox" name="enabled_sections[]" value="{{ $key }}" @checked(in_array($key, $enabled, true))>
                                                            {{ $label }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-footer d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-outline-secondary px-4" id="preview-current-template">
                                        <i class="bi bi-eye-fill me-1"></i>Preview
                                    </button>
                                    <button class="btn btn-danger px-5">
                                        <i class="bi bi-plus-circle-fill me-1"></i>Save
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="templatePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-list me-1"></i>Template View</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-secondary bg-opacity-25">
                    <div class="preview-paper" id="template-preview-paper"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function() {
            $('#marksheet-template-table').DataTable({
                pageLength: 25,
                order: [[0, 'asc']]
            });

            $('.template-token').on('click', function() {
                const target = $(this).closest('.token-bank').data('target');
                const token = $(this).text();
                const input = document.querySelector(target);
                const start = input.selectionStart || input.value.length;
                const end = input.selectionEnd || input.value.length;
                input.value = input.value.substring(0, start) + token + input.value.substring(end);
                input.focus();
                input.selectionStart = input.selectionEnd = start + token.length;
            });

            function sampleContent(html) {
                const replacements = {
                    '{logo}': '<span style="display:inline-block;width:58px;height:58px;border:1px solid #d1d5db;line-height:58px;text-align:center;">Logo</span>',
                    '{student_photo}': '<span style="display:inline-block;width:84px;height:96px;border:1px solid #9ca3af;line-height:96px;text-align:center;">Photo</span>',
                    '{institute_name}': 'Your Institution Name',
                    '{institute_address}': 'School Address',
                    '{institute_mobile_no}': '9800000000',
                    '{institute_email}': 'info@school.edu.np',
                    '{exam_name}': 'First Terminal Assessment',
                    '{academic_session}': '2082',
                    '{name}': 'Sample Student',
                    '{register_no}': 'REG-001',
                    '{father_name}': 'Father Name',
                    '{mother_name}': 'Mother Name',
                    '{roll}': '12',
                    '{birthday}': '2088-01-01',
                    '{class}': 'Six',
                    '{section}': 'A',
                    '{gender}': 'Male',
                    '{cumulative_average}': '3.20',
                    '{result}': 'Graded',
                    '{attendance_percentage}': '92%',
                    '{position}': '2nd',
                    '{principal_comments}': 'Good progress with steady participation.',
                    '{teacher_comments}': 'Keep improving theory and internal work.',
                    '{left_signature}': '',
                    '{middle_signature}': '',
                    '{right_signature}': '',
                    '{print_date}': '{{ now()->format('Y-m-d') }}'
                };

                Object.keys(replacements).forEach(key => {
                    html = html.split(key).join(replacements[key]);
                });

                return html;
            }

            function showPreview(header, footer) {
                const marksTable = `
                    <table class="marks-grid">
                        <tr><th>Subject</th><th>Theory</th><th>Internal</th><th>Total</th><th>Grade</th><th>GP</th><th>Remark</th></tr>
                        <tr><td>English</td><td>54/75</td><td>20/25</td><td>74/100</td><td>B+</td><td>3.2</td><td>Very Good</td></tr>
                        <tr><td>Mathematics</td><td>61/75</td><td>22/25</td><td>83/100</td><td>A</td><td>3.6</td><td>Excellent</td></tr>
                        <tr><td>Science</td><td>47/75</td><td>19/25</td><td>66/100</td><td>B</td><td>2.8</td><td>Good</td></tr>
                    </table>`;

                $('#template-preview-paper').html(sampleContent(header) + marksTable + sampleContent(footer));
                new bootstrap.Modal(document.getElementById('templatePreviewModal')).show();
            }

            $('#preview-current-template').on('click', function() {
                showPreview($('#header_content').val(), $('#footer_content').val());
            });

            $('.preview-template-btn').on('click', function() {
                const data = JSON.parse(document.getElementById('template-preview-' + $(this).data('template-id')).textContent);
                showPreview(data.header, data.footer);
            });
        });
    </script>
@endsection
