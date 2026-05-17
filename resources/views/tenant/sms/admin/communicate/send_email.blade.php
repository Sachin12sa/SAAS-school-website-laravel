@extends('tenant.sms.layouts.app')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <x-communication.styles />
@endsection

@section('content')
    <x-operations.page title="Send Email" subtitle="Compose a message for selected users or whole school groups."
        icon="bi-envelope-paper-fill">
        <x-slot name="actions">
            <a href="{{ url('admin/communicate/notice_board') }}" class="btn btn-outline-info">
                <i class="bi bi-megaphone me-1"></i>Notice Board
            </a>
        </x-slot>

        <div class="comm-page">
            <x-operations.panel title="Compose Email" icon="bi-envelope-fill">
                <form method="POST" action="{{ route('admin.communicate.send_email.send') }}">
                    @csrf

                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" value="{{ old('subject') }}" required
                                placeholder="Enter email subject" class="form-control @error('subject') is-invalid @enderror">
                            @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-lg-8">
                            <label class="form-label">
                                <i class="bi bi-search me-1"></i>Specific Users
                            </label>
                            <select name="user_id[]" class="form-control js-user-search" multiple style="width:100%;"></select>
                            <div class="form-text">Search student, parent, employee, or admin by name.</div>
                        </div>

                        <div class="col-lg-4">
                            <label class="form-label d-block">Groups</label>
                            @php
                                $groups = [2 => 'Employee / Staff', 3 => 'Student', 4 => 'Parent'];
                                $selectedGroups = (array) old('message_to', request()->filled('group') ? [(int) request('group')] : []);
                            @endphp
                            <div class="d-flex flex-column gap-2">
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
                            <textarea name="message" id="compose_textarea" class="form-control" required>{{ old('message') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mt-4">
                        <span class="form-text">Choose specific users, groups, or both.</span>
                        <button type="submit" class="btn btn-success px-5 fw-semibold">
                            <i class="bi bi-send-fill me-2"></i>Send Email
                        </button>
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

            $('.js-user-search').select2({
                ajax: {
                    url: "{{ route('admin.communicate.search_user') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { search: params.term };
                    },
                    processResults: function(response) {
                        return { results: response };
                    },
                    cache: true
                },
                placeholder: 'Search users',
                minimumInputLength: 1,
                width: '100%'
            });

            $('#compose_textarea').summernote({
                height: 260,
                placeholder: 'Write your email message',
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
