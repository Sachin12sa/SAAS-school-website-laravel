@extends('tenant.sms.layouts.app')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <x-communication.styles />
@endsection

@section('content')
    <x-operations.page title="Add Notice" subtitle="Create a notice for selected school groups." icon="bi-megaphone-fill">
        <x-slot name="actions">
            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-info">
                <i class="bi bi-arrow-left me-1"></i>Notice Board
            </a>
        </x-slot>

        <div class="comm-page">
            <x-operations.panel title="Notice Details" icon="bi-pencil-square">
                <form method="POST" action="{{ url('admin/communicate/notice_board/add') }}">
                    @csrf

                    <div class="row g-4">
                        {{-- AI pre-fill banner (when redirected from Copilot "Send to Notice Board") --}}
                        @if(session('ai_prefill_message'))
                        <div class="col-12">
                            <div class="alert alert-success border-0 d-flex gap-2 align-items-center py-2">
                                <i class="bi bi-robot"></i>
                                <span class="small fw-semibold">AI content pre-filled from Copilot. Review and edit before publishing.</span>
                            </div>
                        </div>
                        @endif

                        <div class="col-12">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title"
                                value="{{ old('title', session('ai_prefill_title', '')) }}" required
                                placeholder="Enter notice title" class="form-control @error('title') is-invalid @enderror">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Notice Date <span class="text-danger">*</span></label>
                            <x-bs-date-input name="notice_date" id="notice_date" value="{{ old('notice_date') }}" required
                                class="form-control @error('notice_date') is-invalid @enderror" />
                            @error('notice_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Publish Date <span class="text-danger">*</span></label>
                            <x-bs-date-input name="publish_date" id="publish_date" value="{{ old('publish_date') }}" required
                                class="form-control @error('publish_date') is-invalid @enderror" />
                            @error('publish_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="{{ ($heEnabled ?? false) && ($hePrograms ?? collect())->isNotEmpty() ? 'col-md-3' : 'col-md-4' }}">
                            <label class="form-label d-block">Recipients <span class="text-danger">*</span></label>
                            @php $groups = [2 => 'Employee', 3 => 'Student', 4 => 'Parent']; @endphp
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($groups as $value => $label)
                                    <label class="comm-recipient">
                                        <input type="checkbox" name="message_to[]" value="{{ $value }}"
                                            id="recipient-{{ $value }}"
                                            @checked(in_array($value, (array) old('message_to', []), true))>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @if(($heEnabled ?? false) && ($hePrograms ?? collect())->isNotEmpty())
                        <div class="col-md-5">
                            <label class="form-label d-block">
                                <i class="bi bi-mortarboard-fill me-1" style="color:#8b5cf6"></i>HE Program Targeting
                                <span class="text-muted" style="font-size:.75rem;">(optional — limits to these programs)</span>
                            </label>
                            <div class="d-flex flex-wrap gap-2" id="he-program-checks">
                                @foreach($hePrograms as $prog)
                                    <label class="d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill border"
                                           style="cursor:pointer;font-size:.8rem;background:#f9f5ff;border-color:rgba(139,92,246,.25)!important;color:#6b21a8"
                                           id="he-prog-pill-{{ $prog->id }}">
                                        <input type="checkbox" name="target_programs[]" value="{{ $prog->id }}"
                                               class="he-prog-check d-none"
                                               @checked(in_array($prog->id, (array) old('target_programs', []), true))>
                                        <i class="bi bi-mortarboard-fill" style="font-size:.7rem;color:#8b5cf6"></i>
                                        {{ $prog->name }}
                                    </label>
                                @endforeach
                            </div>
                            <div class="text-muted mt-1" style="font-size:.72rem;">
                                <i class="bi bi-info-circle me-1"></i>Leave unchecked to send to all students. Check programs to target HE students only.
                            </div>
                        </div>
                        @endif

                        <div class="col-12">
                            <label class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea name="message" id="compose_textarea" class="form-control" required>{{ old('message', session('ai_prefill_message', '')) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mt-4">
                        <span class="form-text">Notice appears to selected users after the publish date.</span>
                        <div class="d-flex gap-2">
                            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-secondary px-4">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-success px-4 fw-semibold">
                                <i class="bi bi-megaphone-fill me-2"></i>Publish Notice
                            </button>
                        </div>
                    </div>
                </form>
            </x-operations.panel>
        </div>
    </x-operations.page>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
    <script>
        $(function() {
            function syncRecipient(input) {
                $(input).closest('.comm-recipient').toggleClass('is-checked', input.checked);
            }

            $('.comm-recipient input').each(function() {
                syncRecipient(this);
            }).on('change', function() {
                syncRecipient(this);
            });

            // HE Program pill toggle
            $('#he-program-checks label').each(function() {
                const cb = $(this).find('input');
                if (cb.prop('checked')) {
                    $(this).css({'background': '#ede9fe', 'border-color': '#8b5cf6', 'font-weight': '600'});
                }
            }).on('click', function () {
                const cb = $(this).find('input');
                cb.prop('checked', !cb.prop('checked'));
                if (cb.prop('checked')) {
                    $(this).css({'background': '#ede9fe', 'border-color': '#8b5cf6', 'font-weight': '600'});
                } else {
                    $(this).css({'background': '#f9f5ff', 'border-color': 'rgba(139,92,246,.25)', 'font-weight': 'normal'});
                }
                return false; // prevent double-toggle
            });

            $('#compose_textarea').summernote({
                height: 260,
                placeholder: 'Write your notice',
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'italic', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview']]
                ]
            });
        });
    </script>
@endsection
