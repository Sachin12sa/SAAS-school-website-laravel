@php
    $pageTitle    = 'Edit Draft Message';
    $header_title = 'Edit Draft';
    $active_menu  = 'smart_triggers_inbox';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-9">

            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.smart-triggers.index') }}">Smart Triggers</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.smart-triggers.inbox.index') }}">AI Inbox</a></li>
                    <li class="breadcrumb-item active">Edit Draft</li>
                </ol>
            </nav>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Edit Draft Message
                    </h5>
                    <p class="text-muted small mb-0 mt-1">
                        Edit the AI draft before sending. The message will be sent exactly as written here.
                    </p>
                </div>
                <div class="card-body p-4">

                    {{-- Recipient --}}
                    <div class="alert alert-light border mb-4 py-2">
                        <div class="fw-semibold">{{ $draft->recipient_name }}</div>
                        <div class="text-muted small">
                            <i class="bi bi-telephone me-1"></i>{{ $draft->recipient_phone ?: 'No phone number on file' }}
                            @if($draft->student)
                            · Student: {{ trim($draft->student->name . ' ' . ($draft->student->last_name ?? '')) }}
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.smart-triggers.inbox.update', $draft) }}">
                        @csrf @method('PATCH')

                        {{-- Message --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Message</label>
                            <textarea name="drafted_message" rows="6"
                                      class="form-control @error('drafted_message') is-invalid @enderror"
                                      placeholder="Your message here..."
                                      maxlength="1000">{{ old('drafted_message', $draft->drafted_message) }}</textarea>
                            <div class="form-text">
                                <span id="charCount">{{ strlen($draft->drafted_message) }}</span>/1000 characters.
                                SMS is typically 160 characters.
                            </div>
                            @error('drafted_message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Phone override --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Recipient Phone (optional override)</label>
                            <input type="text" name="recipient_phone" class="form-control"
                                   placeholder="+977XXXXXXXXXX"
                                   value="{{ old('recipient_phone', $draft->recipient_phone ?? '') }}">
                            <div class="form-text">Leave blank to keep the existing phone number.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                            <a href="{{ route('admin.smart-triggers.inbox.index') }}" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const ta = document.querySelector('textarea[name="drafted_message"]');
const cc = document.getElementById('charCount');
if (ta && cc) {
    ta.addEventListener('input', () => { cc.textContent = ta.value.length; });
}
</script>
@endpush
