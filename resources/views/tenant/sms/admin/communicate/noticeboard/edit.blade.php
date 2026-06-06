@extends('tenant.sms.layouts.app')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <x-communication.styles />
@endsection

@section('content')
    <x-operations.page title="Edit Notice" subtitle="Update the notice content, dates, or recipients."
        icon="bi-megaphone-fill">
        <x-slot name="actions">
            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-info">
                <i class="bi bi-arrow-left me-1"></i>Notice Board
            </a>
        </x-slot>

        <div class="comm-page">
            <x-operations.panel title="Notice Details" icon="bi-pencil-fill">
                <form method="POST" action="{{ url('admin/communicate/notice_board/edit/' . $getRecord->id) }}">
                    @csrf

                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" value="{{ old('title', $getRecord->title) }}" required
                                placeholder="Enter notice title" class="form-control @error('title') is-invalid @enderror">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Notice Date <span class="text-danger">*</span></label>
                            <x-bs-date-input name="notice_date" id="notice_date"
                                value="{{ old('notice_date', $getRecord->notice_date) }}" required
                                class="form-control @error('notice_date') is-invalid @enderror" />
                            @error('notice_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Publish Date <span class="text-danger">*</span></label>
                            <x-bs-date-input name="publish_date" id="publish_date"
                                value="{{ old('publish_date', $getRecord->publish_date) }}" required
                                class="form-control @error('publish_date') is-invalid @enderror" />
                            @error('publish_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            @php
                                $selectedGroups = collect(old('message_to', $getRecord->getMessage->pluck('message_to')->all()))
                                    ->map(fn ($id) => (int) $id)
                                    ->all();
                                $groups = [2 => 'Employee', 3 => 'Student', 4 => 'Parent'];
                            @endphp
                            <label class="form-label d-block">Recipients <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($groups as $value => $label)
                                    <label class="comm-recipient">
                                        <input type="checkbox" name="message_to[]" value="{{ $value }}"
                                            @checked(in_array($value, $selectedGroups, true))>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea name="message" id="compose_textarea" class="form-control" required>{{ old('message', $getRecord->message) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mt-4">
                        <span class="form-text">Last updated notice will replace the current version.</span>
                        <div class="d-flex gap-2">
                            {{-- Audit C4: explicit checkbox so admin decides whether to re-notify --}}
                            <div class="form-check me-3">
                                <input class="form-check-input" type="checkbox" name="send_notification"
                                    value="1" id="chk_notify">
                                <label class="form-check-label small text-muted" for="chk_notify">
                                    <i class="bi bi-bell me-1"></i>Re-send notification to recipients
                                </label>
                            </div>
                            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-secondary px-4">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-success px-4 fw-semibold">
                                <i class="bi bi-floppy-fill me-2"></i>Update Notice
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
