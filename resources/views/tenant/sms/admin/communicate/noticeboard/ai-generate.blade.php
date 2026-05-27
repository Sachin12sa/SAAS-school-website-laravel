@extends('tenant.sms.layouts.app')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <x-communication.styles />
    <style>
        [x-cloak] { display: none !important; }
        /* ── AI badge chip ────────────────────────────────────────────────── */
        .ai-badge {
            display: inline-flex; align-items: center; gap: .35rem;
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            color: #fff; border-radius: 999px;
            padding: .22rem .75rem; font-size: .75rem; font-weight: 700;
            letter-spacing: .04em; white-space: nowrap;
        }

        /* ── Draft review card ────────────────────────────────────────────── */
        .draft-card {
            border: 2px solid #c7d2fe; border-radius: 14px;
            background: linear-gradient(135deg,#f5f3ff 0%,#eef2ff 100%);
            padding: 1.5rem 1.75rem;
            animation: draftIn .35s ease;
        }
        @keyframes draftIn {
            from { opacity:0; transform:translateY(10px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .draft-card .draft-header {
            display: flex; align-items: center; gap: .75rem; margin-bottom: 1.25rem;
            padding-bottom: 1rem; border-bottom: 1px solid #e0e7ff;
        }
        .draft-card .draft-header h6 { margin: 0; color: #4338ca; font-weight: 700; }
        .draft-card .draft-header small { color: #6366f1; }

        /* ── Cost pill ───────────────────────────────────────────────────── */
        .ai-cost-pill {
            display: inline-flex; align-items: center; gap: .3rem;
            background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;
            border-radius: 999px; padding: .18rem .65rem; font-size: .75rem; font-weight: 600;
        }

        /* ── Generate button glow ────────────────────────────────────────── */
        .btn-ai-generate {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff; border: none; font-weight: 700;
            transition: opacity .2s, transform .1s;
        }
        .btn-ai-generate:hover:not(:disabled) { opacity: .9; transform: translateY(-1px); color:#fff; }
        .btn-ai-generate:disabled { opacity: .65; cursor: not-allowed; }

        /* ── Action buttons row ──────────────────────────────────────────── */
        .draft-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
    </style>
@endsection

@section('content')
<x-operations.page
    title="AI Notice Generator"
    subtitle="Describe your notice, let AI draft it, then review and publish."
    icon="bi-stars">

    <x-slot name="actions">
        <a href="{{ route('admin.communicate.notice_board') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Notice Board
        </a>
        <a href="{{ route('admin.communicate.notice_board.add') }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-pencil me-1"></i>Write Manually
        </a>
    </x-slot>

    <div class="comm-page">

        {{-- ── Flash messages ─────────────────────────────────────────── --}}
        @if (session('ai_success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-check-circle-fill"></i> {{ session('ai_success') }}
            </div>
        @endif
        @if (session('info'))
            <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-info-circle-fill"></i> {{ session('info') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
            </div>
        @endif

        {{-- ════════════════════════════════════════════════════════════════
             PANEL 1 — Generate form
        ════════════════════════════════════════════════════════════════ --}}
        <x-operations.panel class="mb-4">
            <x-slot name="title">
                <span class="me-2">Step 1 — Describe the Notice</span>
                <span class="ai-badge"><i class="bi bi-stars"></i> AI</span>
            </x-slot>

            <form method="POST" action="{{ route('admin.communicate.notice_board.ai.generate') }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Description --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            What is the notice about? <span class="text-danger">*</span>
                        </label>
                        <textarea name="description" rows="3" required minlength="10" maxlength="600"
                            class="form-control @error('description') is-invalid @enderror"
                            placeholder="e.g. School will be closed on 15th March due to Holi. Students and parents should be informed. No homework will be assigned."
                            >{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Be specific — mention dates, reasons, and any instructions.</div>
                    </div>

                    {{-- Audience --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">Recipients</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ([2 => 'Employee', 3 => 'Student', 4 => 'Parent'] as $value => $label)
                                <label class="comm-recipient">
                                    <input type="checkbox" name="audience[]" value="{{ $value }}"
                                        @checked(in_array($value, (array) old('audience', [2, 3, 4]), true))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="form-text">AI uses this to tailor the tone and language of the notice.</div>
                    </div>

                </div>

                {{-- Submit --}}
                <div class="d-flex align-items-center gap-3 mt-4">
                    <button type="submit" class="btn btn-ai-generate px-5 py-2" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-stars"></i> Generate Draft
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Generating…
                        </span>
                    </button>
                    <span class="text-muted small">
                        Takes 5–15 seconds &nbsp;·&nbsp; Uses ~350 tokens
                    </span>
                </div>

            </form>
        </x-operations.panel>

        {{-- ════════════════════════════════════════════════════════════════
             PANEL 2 — Draft review (only shown when a pending draft exists)
        ════════════════════════════════════════════════════════════════ --}}
        @if ($draft)
        <div class="draft-card mb-4" id="draft-review">

            {{-- Header --}}
            <div class="draft-header">
                <div style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-stars text-white"></i>
                </div>
                <div class="flex-grow-1">
                    <h6>AI Draft — Ready for Review</h6>
                    <small>Generated {{ $draft->created_at->diffForHumans() }}
                        @if ($draft->usageLog)
                            &nbsp;·&nbsp;
                            <span class="ai-cost-pill">
                                <i class="bi bi-coin"></i>
                                {{ $draft->usageLog->formattedCost() }}
                                &nbsp;·&nbsp;
                                {{ number_format($draft->usageLog->total_tokens) }} tokens
                            </span>
                        @endif
                    </small>
                </div>
            </div>

            {{-- Approve form --}}
            <form method="POST"
                action="{{ route('admin.communicate.notice_board.ai.approve', $draft) }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Title --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Notice Title <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="title" required maxlength="200"
                            class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title', 'School Notice — ' . now()->format('d M Y')) }}"
                            placeholder="Enter a title for this notice">
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- AI Message (editable) --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Notice Body
                            <span class="badge ms-1" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                                <i class="bi bi-pencil-fill me-1"></i>Edit freely before publishing
                            </span>
                        </label>
                        <textarea name="message" id="ai_draft_textarea" rows="8"
                            class="form-control @error('message') is-invalid @enderror"
                            required minlength="10"
                            >{{ old('message', $draft->generated_content) }}</textarea>
                        @error('message')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Dates --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Notice Date <span class="text-danger">*</span>
                        </label>
                        <x-bs-date-input name="notice_date" id="ai_notice_date"
                            value="{{ old('notice_date', now()->toDateString()) }}" required
                            class="form-control @error('notice_date') is-invalid @enderror" />
                        @error('notice_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Publish Date <span class="text-danger">*</span>
                        </label>
                        <x-bs-date-input name="publish_date" id="ai_publish_date"
                            value="{{ old('publish_date', now()->toDateString()) }}" required
                            class="form-control @error('publish_date') is-invalid @enderror" />
                        @error('publish_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Recipients --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">Send To</label>
                        <div class="d-flex flex-wrap gap-2">
                            @php
                                $promptAudience = $draft->prompt_context['audience'] ?? [2, 3, 4];
                            @endphp
                            @foreach ([2 => 'Employee', 3 => 'Student', 4 => 'Parent'] as $value => $label)
                                <label class="comm-recipient">
                                    <input type="checkbox" name="message_to[]" value="{{ $value }}"
                                        @checked(in_array($value, (array) old('message_to', $promptAudience), true))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                </div>

                {{-- Action buttons --}}
                <div class="draft-actions mt-4">

                    {{-- Approve & Publish --}}
                    <button type="submit" class="btn btn-success px-4 fw-semibold" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i> Approve &amp; Publish
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Publishing…
                        </span>
                    </button>

                </div>
            </form>

            {{-- Regenerate + Reject (separate forms — destructive actions) --}}
            <div class="d-flex gap-2 mt-3 pt-3 border-top">

                {{-- Regenerate --}}
                <form method="POST" action="{{ route('admin.communicate.notice_board.ai.generate') }}"
                    x-data="{ loading: false }" @submit.prevent="loading = true; $el.submit()">
                    @csrf
                    {{-- Re-send the original prompt context --}}
                    <input type="hidden" name="description"
                        value="{{ $draft->prompt_context['description'] ?? '' }}">
                    @foreach ($draft->prompt_context['audience'] ?? [] as $a)
                        <input type="hidden" name="audience[]" value="{{ $a }}">
                    @endforeach

                    <button type="submit" class="btn btn-outline-primary btn-sm" :disabled="loading">
                        <span x-show="!loading"><i class="bi bi-arrow-clockwise me-1"></i>Regenerate</span>
                        <span x-show="loading"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                </form>

                {{-- Discard --}}
                <form method="POST"
                    action="{{ route('admin.communicate.notice_board.ai.reject', $draft) }}"
                    onsubmit="return confirm('Discard this draft?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash3 me-1"></i>Discard Draft
                    </button>
                </form>

            </div>

        </div>
        @else
            {{-- No pending draft — teaser panel ──────────────────────────── --}}
            <div class="text-center py-5 text-muted" style="border:2px dashed #e0e7ff;border-radius:12px;">
                <i class="bi bi-stars" style="font-size:2.5rem;color:#c7d2fe;"></i>
                <p class="mt-2 mb-0 fw-semibold" style="color:#6366f1;">Your AI draft will appear here</p>
                <p class="small">Fill in the description above and click <strong>Generate Draft</strong>.</p>
            </div>
        @endif

    </div>
</x-operations.page>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
    <script>
        $(function () {
            // Recipient pill toggle (reuses existing .comm-recipient CSS from the notice system)
            function syncRecipient(input) {
                $(input).closest('.comm-recipient').toggleClass('is-checked', input.checked);
            }
            $('.comm-recipient input').each(function () {
                syncRecipient(this);
            }).on('change', function () {
                syncRecipient(this);
            });

            @if ($draft)
            // Scroll to draft panel after generation
            @if (session('ai_success'))
                document.getElementById('draft-review')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            @endif
            @endif
        });
    </script>
@endsection
