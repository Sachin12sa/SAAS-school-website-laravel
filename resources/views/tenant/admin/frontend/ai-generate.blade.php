@extends('tenant.sms.layouts.app')

@section('style')
    @include('tenant.admin.frontend.layouts._styles')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }

        /* ── AI badge chip ──────────────────────────────────────────────────── */
        .ai-badge {
            display: inline-flex; align-items: center; gap: .35rem;
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            color: #fff; border-radius: 999px;
            padding: .22rem .75rem; font-size: .75rem; font-weight: 700;
            letter-spacing: .04em; white-space: nowrap;
        }

        /* ── Content type pills ─────────────────────────────────────────────── */
        .type-pill { display: none; }
        .type-pill + label {
            display: inline-flex; align-items: center; gap: .45rem;
            padding: .45rem 1.1rem; border-radius: 999px; cursor: pointer;
            border: 2px solid #e0e7ff; background: #f5f3ff; color: #4338ca;
            font-size: .85rem; font-weight: 600; transition: all .15s;
        }
        .type-pill:checked + label {
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            border-color: transparent; color: #fff;
        }
        .type-pill + label:hover { border-color: #a5b4fc; }

        /* ── Draft review card ──────────────────────────────────────────────── */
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
        .draft-header {
            display: flex; align-items: center; gap: .75rem; margin-bottom: 1.25rem;
            padding-bottom: 1rem; border-bottom: 1px solid #e0e7ff;
        }
        .draft-header h6 { margin: 0; color: #4338ca; font-weight: 700; }
        .draft-header small { color: #6366f1; }

        /* ── Cost pill ──────────────────────────────────────────────────────── */
        .ai-cost-pill {
            display: inline-flex; align-items: center; gap: .3rem;
            background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;
            border-radius: 999px; padding: .18rem .65rem;
            font-size: .75rem; font-weight: 600;
        }

        /* ── Generate button ────────────────────────────────────────────────── */
        .btn-ai-generate {
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
            color: #fff; border: none; font-weight: 700;
            transition: opacity .2s, transform .1s;
        }
        .btn-ai-generate:hover:not(:disabled) { opacity:.9; transform:translateY(-1px); color:#fff; }
        .btn-ai-generate:disabled { opacity:.65; cursor:not-allowed; }

        /* ── Copy to clipboard button ───────────────────────────────────────── */
        .btn-copy {
            border: 2px solid #6366f1; color: #6366f1; background: transparent;
            font-weight: 600; transition: all .15s;
        }
        .btn-copy:hover { background: #6366f1; color: #fff; }
        .btn-copy.copied { background: #22c55e; border-color: #22c55e; color: #fff; }

        /* Dark mode ────────────────────────────────────────────────────────── */
        html.dark .draft-card {
            background: linear-gradient(135deg,#1e1b4b 0%,#1e1a3a 100%);
            border-color: #4338ca;
        }
        html.dark .draft-header { border-color: #312e81; }
        html.dark .draft-header h6 { color: #a5b4fc; }
        html.dark .draft-header small { color: #818cf8; }
        html.dark .type-pill + label {
            background: #1e1b4b; color: #a5b4fc; border-color: #312e81;
        }
        html.dark .type-pill:checked + label { background: linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; }
    </style>
@endsection

@section('title', 'AI Website Content')

@section('content')
<div class="page-wrap">
    <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h4 class="page-title mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-stars text-primary"></i>
                AI Website Content Generator
            </h4>
            <p class="text-muted small mb-0 mt-1">
                Describe your content, let AI draft it, then review and publish to your website.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.frontend.news.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-newspaper me-1"></i>News Posts
            </a>
            <a href="{{ route('admin.frontend.dashboard') }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Website Dashboard
            </a>
        </div>
    </div>

    {{-- ── Flash messages ────────────────────────────────────────────────── --}}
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

    {{-- ════════════════════════════════════════════════════════════════════
         PANEL 1 — Generate form
    ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="card fe-card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <span class="fw-bold">Step 1 — Describe Your Content</span>
            <span class="ai-badge"><i class="bi bi-stars"></i> AI</span>
        </div>
        <div class="card-body">

            <form method="POST"
                action="{{ route('admin.frontend.ai.website-content.generate') }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                {{-- Content Type ─────────────────────────────────────────── --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">
                        Content Type <span class="text-danger">*</span>
                    </label>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                            $typeIcons = [
                                'news_post'         => 'bi-newspaper',
                                'event_description' => 'bi-calendar-event',
                                'about_section'     => 'bi-building',
                                'announcement'      => 'bi-megaphone',
                            ];
                            $selectedType = old('content_type', $draft?->prompt_context['content_type'] ?? 'news_post');
                        @endphp
                        @foreach ($typeLabels as $slug => $label)
                            <input type="radio" name="content_type" id="type_{{ $slug }}"
                                value="{{ $slug }}" class="type-pill"
                                @checked($selectedType === $slug)>
                            <label for="type_{{ $slug }}">
                                <i class="bi {{ $typeIcons[$slug] ?? 'bi-file-text' }}"></i>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('content_type')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Topic ───────────────────────────────────────────────── --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="ai_topic">
                        What is it about? <span class="text-danger">*</span>
                    </label>
                    <textarea id="ai_topic" name="topic" rows="3" required minlength="10" maxlength="500"
                        class="form-control fe-input @error('topic') is-invalid @enderror"
                        placeholder="e.g. Our school won first prize at the inter-school science exhibition held on 15 May 2026."
                        >{{ old('topic', $draft?->prompt_context['topic'] ?? '') }}</textarea>
                    @error('topic')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Be specific — include key names, dates, and achievements.</div>
                </div>

                {{-- Key Points (optional) ───────────────────────────────── --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold" for="ai_key_points">
                        Key Points <span class="text-muted fw-normal">(optional)</span>
                    </label>
                    <textarea id="ai_key_points" name="key_points" rows="3" maxlength="800"
                        class="form-control fe-input @error('key_points') is-invalid @enderror"
                        placeholder="- Grade 10 students participated&#10;- Teacher Mr. Sharma guided the team&#10;- Project: Solar-powered water purifier"
                        >{{ old('key_points', $draft?->prompt_context['key_points'] ?? '') }}</textarea>
                    @error('key_points')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Add bullet points of extra details you want the AI to include.</div>
                </div>

                {{-- Submit ──────────────────────────────────────────────── --}}
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <button type="submit" class="btn btn-ai-generate px-5 py-2" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-stars"></i> Generate Draft
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Generating…
                        </span>
                    </button>
                    <span class="text-muted small">Takes 5–15 seconds &nbsp;·&nbsp; ~450 tokens</span>
                </div>

            </form>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════════════════════════
         PANEL 2 — Draft review
    ═══════════════════════════════════════════════════════════════════════ --}}
    @if ($draft)
    <div class="draft-card mb-4" id="ai-draft-box">

        {{-- Header ──────────────────────────────────────────────────────── --}}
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
                    @php
                        $typeLabel = $typeLabels[$draft->prompt_context['content_type'] ?? ''] ?? '';
                    @endphp
                    @if($typeLabel)
                        &nbsp;·&nbsp;
                        <span class="badge" style="background:#e0e7ff;color:#4338ca;">{{ $typeLabel }}</span>
                    @endif
                </small>
            </div>
        </div>

        {{-- ── Publish as News Post form ──────────────────────────────── --}}
        <form method="POST"
            id="ai-publish-form"
            action="{{ route('admin.frontend.ai.website-content.publish', $draft) }}"
            x-data="{ loading: false }"
            @submit.prevent="loading = true; $el.submit()">
            @csrf

            {{-- Title ─────────────────────────────────────────────────── --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Title <span class="text-danger">*</span>
                    <span class="badge ms-1" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                        <i class="bi bi-pencil-fill me-1"></i>Edit freely
                    </span>
                </label>
                <input type="text" name="title" required maxlength="255"
                    class="form-control fe-input @error('title') is-invalid @enderror"
                    value="{{ old('title', $draftTitle) }}"
                    placeholder="Content title">
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            {{-- Body ──────────────────────────────────────────────────── --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Content Body <span class="text-danger">*</span>
                </label>
                <textarea name="body" id="ai_website_body" rows="10" required minlength="10"
                    class="form-control fe-input @error('body') is-invalid @enderror"
                    >{{ old('body', $draftBody) }}</textarea>
                @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            {{-- News date + show on website ──────────────────────────── --}}
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">
                        Publish Date <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="news_date" required
                        class="form-control fe-input @error('news_date') is-invalid @enderror"
                        value="{{ old('news_date', now()->toDateString()) }}">
                    @error('news_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-8 d-flex align-items-end pb-1">
                    <div class="form-check form-switch">
                        <input type="hidden" name="show_on_website" value="0">
                        <input class="form-check-input" type="checkbox" name="show_on_website"
                            id="show_on_website" value="1" checked>
                        <label class="form-check-label fw-semibold" for="show_on_website">
                            Publish on school website immediately
                        </label>
                    </div>
                </div>
            </div>

            {{-- Action buttons ────────────────────────────────────────── --}}
            <div class="d-flex gap-2 flex-wrap align-items-center">

                {{-- Publish --}}
                <button type="submit" class="btn btn-success px-4 fw-semibold" :disabled="loading">
                    <span x-show="!loading" class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill"></i> Publish as News Post
                    </span>
                    <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                        <span class="spinner-border spinner-border-sm"></span> Publishing…
                    </span>
                </button>

                {{-- Copy body to clipboard --}}
                <button type="button" class="btn btn-copy px-3" id="btn-copy-body"
                    onclick="copyDraftBody(this)">
                    <i class="bi bi-clipboard me-1"></i>Copy Body Text
                </button>

            </div>
        </form>

        {{-- ── Regenerate + Discard ────────────────────────────────────── --}}
        <div class="d-flex gap-2 mt-3 pt-3 border-top">

            {{-- Regenerate --}}
            <form method="POST"
                action="{{ route('admin.frontend.ai.website-content.generate') }}"
                x-data="{ loading: false }" @submit.prevent="loading = true; $el.submit()">
                @csrf
                <input type="hidden" name="content_type"
                    value="{{ $draft->prompt_context['content_type'] ?? 'news_post' }}">
                <input type="hidden" name="topic"
                    value="{{ $draft->prompt_context['topic'] ?? '' }}">
                <input type="hidden" name="key_points"
                    value="{{ $draft->prompt_context['key_points'] ?? '' }}">

                <button type="submit" class="btn btn-outline-primary btn-sm" :disabled="loading">
                    <span x-show="!loading"><i class="bi bi-arrow-clockwise me-1"></i>Regenerate</span>
                    <span x-show="loading"><span class="spinner-border spinner-border-sm"></span></span>
                </button>
            </form>

            {{-- Discard --}}
            <form method="POST"
                id="ai-reject-form"
                action="{{ route('admin.frontend.ai.website-content.reject', $draft) }}"
                onsubmit="return confirm('Discard this draft?')">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash3 me-1"></i>Discard Draft
                </button>
            </form>

        </div>
    </div>
    @else
        {{-- Empty state ─────────────────────────────────────────────────── --}}
        <div class="text-center py-5 text-muted"
            style="border:2px dashed #e0e7ff;border-radius:12px;background:#fafbff;">
            <i class="bi bi-stars" style="font-size:2.5rem;color:#c7d2fe;"></i>
            <p class="mt-2 mb-0 fw-semibold" style="color:#6366f1;">Your AI draft will appear here</p>
            <p class="small mb-0">Choose a content type, describe your topic, and click <strong>Generate Draft</strong>.</p>
        </div>
    @endif

</div>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
    <script>
        // Copy body text to clipboard
        function copyDraftBody(btn) {
            const body = document.getElementById('ai_website_body');
            if (!body) return;
            navigator.clipboard.writeText(body.value).then(() => {
                btn.classList.add('copied');
                btn.innerHTML = '<i class="bi bi-clipboard-check me-1"></i>Copied!';
                setTimeout(() => {
                    btn.classList.remove('copied');
                    btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy Body Text';
                }, 2500);
            });
        }

        @if(session('ai_success') && $draft)
        // Auto-scroll to draft panel after generation
        document.addEventListener('DOMContentLoaded', function () {
            const box = document.getElementById('ai-draft-box');
            if (box) {
                setTimeout(() => box.scrollIntoView({ behavior: 'smooth', block: 'start' }), 200);
            }
        });
        @endif
    </script>
@endsection
