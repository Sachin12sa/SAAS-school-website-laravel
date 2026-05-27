@extends('tenant.sms.layouts.app')

@section('style')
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
    title="AI Homework Generator"
    subtitle="Enter the subject, grade, and topic — AI will create a complete homework assignment for you."
    icon="bi-journal-bookmark">

    <x-slot name="actions">
        <a href="{{ route('admin.homework.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Homework List
        </a>
        <a href="{{ route('admin.homework.create') }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-pencil me-1"></i>Create Manually
        </a>
    </x-slot>

    <div>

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
                <span class="me-2">Step 1 — Describe the Assignment</span>
                <span class="ai-badge"><i class="bi bi-stars"></i> AI</span>
            </x-slot>

            <form method="POST" action="{{ route('admin.homework.ai.generate') }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Subject --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Subject <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="subject" required maxlength="100"
                            class="form-control @error('subject') is-invalid @enderror"
                            value="{{ old('subject') }}"
                            placeholder="e.g. Mathematics, Science, English">
                        @error('subject')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Grade / Class --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Grade / Class <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="grade" required maxlength="50"
                            class="form-control @error('grade') is-invalid @enderror"
                            value="{{ old('grade') }}"
                            placeholder="e.g. Grade 7, Class 10">
                        @error('grade')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Due in days --}}
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">
                            Due in (days) <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="days" required min="1" max="30"
                            class="form-control @error('days') is-invalid @enderror"
                            value="{{ old('days', 3) }}">
                        @error('days')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Topic --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Assignment Topic <span class="text-danger">*</span>
                        </label>
                        <textarea name="topic" rows="3" required minlength="10" maxlength="300"
                            class="form-control @error('topic') is-invalid @enderror"
                            placeholder="e.g. Fractions and decimals — students should practice adding and subtracting fractions with unlike denominators."
                            >{{ old('topic') }}</textarea>
                        @error('topic')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Be specific about the learning objective for better AI output.</div>
                    </div>

                </div>

                {{-- Submit --}}
                <div class="d-flex align-items-center gap-3 mt-4">
                    <button type="submit" class="btn btn-ai-generate px-5 py-2" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-stars"></i> Generate Assignment
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Generating…
                        </span>
                    </button>
                    <span class="text-muted small">
                        Takes 5–15 seconds &nbsp;·&nbsp; Uses ~300 tokens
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
                    <i class="bi bi-journal-bookmark text-white"></i>
                </div>
                <div class="flex-grow-1">
                    <h6>AI Homework Draft — Ready for Review</h6>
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
                action="{{ route('admin.homework.ai.approve', $draft) }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Generated assignment (editable) --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Assignment Details
                            <span class="badge ms-1" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                                <i class="bi bi-pencil-fill me-1"></i>Edit freely before approving
                            </span>
                        </label>
                        <textarea name="content" rows="10"
                            class="form-control @error('content') is-invalid @enderror"
                            required minlength="10"
                            >{{ old('content', $draft->generated_content) }}</textarea>
                        @error('content')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            This assignment will be saved as a published draft. You can then add it to your homework form.
                        </div>
                    </div>

                </div>

                {{-- Action buttons --}}
                <div class="draft-actions mt-4">

                    {{-- Approve --}}
                    <button type="submit" class="btn btn-success px-4 fw-semibold" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i> Approve Assignment
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Approving…
                        </span>
                    </button>

                </div>
            </form>

            {{-- Regenerate + Reject (separate forms — destructive actions) --}}
            <div class="d-flex gap-2 mt-3 pt-3 border-top">

                {{-- Regenerate --}}
                <form method="POST" action="{{ route('admin.homework.ai.generate') }}"
                    x-data="{ loading: false }" @submit.prevent="loading = true; $el.submit()">
                    @csrf
                    <input type="hidden" name="subject" value="{{ $draft->prompt_context['subject'] ?? '' }}">
                    <input type="hidden" name="grade"   value="{{ $draft->prompt_context['grade'] ?? '' }}">
                    <input type="hidden" name="topic"   value="{{ $draft->prompt_context['topic'] ?? '' }}">
                    <input type="hidden" name="days"    value="{{ $draft->prompt_context['days'] ?? 3 }}">

                    <button type="submit" class="btn btn-outline-primary btn-sm" :disabled="loading">
                        <span x-show="!loading"><i class="bi bi-arrow-clockwise me-1"></i>Regenerate</span>
                        <span x-show="loading" x-cloak><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                </form>

                {{-- Discard --}}
                <form method="POST"
                    action="{{ route('admin.homework.ai.reject', $draft) }}"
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
                <i class="bi bi-journal-bookmark" style="font-size:2.5rem;color:#c7d2fe;"></i>
                <p class="mt-2 mb-0 fw-semibold" style="color:#6366f1;">Your AI homework draft will appear here</p>
                <p class="small">Fill in the subject, grade, and topic above, then click <strong>Generate Assignment</strong>.</p>
            </div>
        @endif

    </div>
</x-operations.page>
@endsection

@section('script')
    <script>
        $(function () {
            @if ($draft)
            @if (session('ai_success'))
                document.getElementById('draft-review')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            @endif
            @endif
        });
    </script>
@endsection
