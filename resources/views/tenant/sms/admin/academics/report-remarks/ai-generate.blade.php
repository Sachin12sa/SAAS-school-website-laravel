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

        /* ── Performance badge colours ───────────────────────────────────── */
        .perf-badge-excellent { background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .perf-badge-good      { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .perf-badge-average   { background: #fef9c3; color: #a16207; border: 1px solid #fde68a; }
        .perf-badge-poor      { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .perf-badge {
            display: inline-block; border-radius: 999px;
            padding: .15rem .6rem; font-size: .75rem; font-weight: 600;
        }
    </style>
@endsection

@section('content')
<x-operations.page
    title="AI Report Remarks Generator"
    subtitle="Enter student performance details — AI will write a professional, encouraging report card remark."
    icon="bi-file-text">

    <x-slot name="actions">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Dashboard
        </a>
    </x-slot>

    <div>

        {{-- ── Flash messages ─────────────────────────────────────────── --}}
        @if (session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            </div>
        @endif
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
                <span class="me-2">Step 1 — Enter Student Performance Details</span>
                <span class="ai-badge"><i class="bi bi-stars"></i> AI</span>
            </x-slot>

            <form method="POST" action="{{ route('admin.report_remarks.ai.generate') }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Grade --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Grade / Class <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="grade" required maxlength="50"
                            class="form-control @error('grade') is-invalid @enderror"
                            value="{{ old('grade') }}"
                            placeholder="e.g. Grade 8, Class 10">
                        @error('grade')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Subject --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Subject <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="subject" required maxlength="100"
                            class="form-control @error('subject') is-invalid @enderror"
                            value="{{ old('subject') }}"
                            placeholder="e.g. Mathematics, Science">
                        @error('subject')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Attendance % --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Attendance % <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="number" name="attendance" required min="0" max="100"
                                class="form-control @error('attendance') is-invalid @enderror"
                                value="{{ old('attendance', 85) }}">
                            <span class="input-group-text">%</span>
                        </div>
                        @error('attendance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Performance level --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Performance Level <span class="text-danger">*</span>
                        </label>
                        <select name="performance" required
                            class="form-select @error('performance') is-invalid @enderror">
                            <option value="">— Select performance level —</option>
                            @foreach (['excellent' => 'Excellent', 'good' => 'Good', 'average' => 'Average', 'poor' => 'Poor'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('performance') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('performance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">AI uses this to set the remark's overall tone.</div>
                    </div>

                    {{-- Additional notes --}}
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Additional Notes <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea name="notes" rows="3" maxlength="300"
                            class="form-control @error('notes') is-invalid @enderror"
                            placeholder="e.g. Very creative, struggles with exams but excels in projects, improved significantly this term."
                            >{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Extra context helps AI write a more specific remark.</div>
                    </div>

                </div>

                {{-- Submit --}}
                <div class="d-flex align-items-center gap-3 mt-4">
                    <button type="submit" class="btn btn-ai-generate px-5 py-2" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-stars"></i> Generate Remark
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Generating…
                        </span>
                    </button>
                    <span class="text-muted small">
                        Takes 3–10 seconds &nbsp;·&nbsp; Uses ~150 tokens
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
                    <i class="bi bi-file-text text-white"></i>
                </div>
                <div class="flex-grow-1">
                    <h6>AI Remark — Ready for Review</h6>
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
                        @if (!empty($draft->prompt_context['performance']))
                            &nbsp;·&nbsp;
                            <span class="perf-badge perf-badge-{{ $draft->prompt_context['performance'] }}">
                                {{ ucfirst($draft->prompt_context['performance']) }}
                            </span>
                        @endif
                    </small>
                </div>
            </div>

            {{-- Approve form --}}
            <form method="POST"
                action="{{ route('admin.report_remarks.ai.approve', $draft) }}"
                x-data="{ loading: false }"
                @submit.prevent="loading = true; $el.submit()">
                @csrf

                <div class="row g-4">

                    {{-- Generated remark (editable) --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Report Card Remark
                            <span class="badge ms-1" style="background:#e0e7ff;color:#4338ca;font-size:.7rem;">
                                <i class="bi bi-pencil-fill me-1"></i>Edit freely before approving
                            </span>
                        </label>
                        <textarea name="remark" rows="5"
                            class="form-control @error('remark') is-invalid @enderror"
                            required minlength="10"
                            >{{ old('remark', $draft->generated_content) }}</textarea>
                        @error('remark')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Copy to clipboard helper --}}
                    <div class="col-12">
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                            onclick="navigator.clipboard.writeText(document.querySelector('[name=remark]').value).then(() => { this.innerHTML = '<i class=\'bi bi-check2 me-1\'></i>Copied!'; setTimeout(() => this.innerHTML = '<i class=\'bi bi-clipboard me-1\'></i>Copy to Clipboard', 2000); })">
                            <i class="bi bi-clipboard me-1"></i>Copy to Clipboard
                        </button>
                        <span class="text-muted small ms-2">Copy this remark to paste it into your report card template.</span>
                    </div>

                </div>

                {{-- Action buttons --}}
                <div class="draft-actions mt-4">

                    {{-- Approve & Save --}}
                    <button type="submit" class="btn btn-success px-4 fw-semibold" :disabled="loading">
                        <span x-show="!loading" class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i> Approve &amp; Save Remark
                        </span>
                        <span x-show="loading" x-cloak class="d-flex align-items-center gap-2">
                            <span class="spinner-border spinner-border-sm"></span> Saving…
                        </span>
                    </button>

                </div>
            </form>

            {{-- Regenerate + Reject (separate forms — destructive actions) --}}
            <div class="d-flex gap-2 mt-3 pt-3 border-top">

                {{-- Regenerate --}}
                <form method="POST" action="{{ route('admin.report_remarks.ai.generate') }}"
                    x-data="{ loading: false }" @submit.prevent="loading = true; $el.submit()">
                    @csrf
                    <input type="hidden" name="grade"       value="{{ $draft->prompt_context['grade'] ?? '' }}">
                    <input type="hidden" name="subject"     value="{{ $draft->prompt_context['subject'] ?? '' }}">
                    <input type="hidden" name="performance" value="{{ $draft->prompt_context['performance'] ?? '' }}">
                    <input type="hidden" name="attendance"  value="{{ $draft->prompt_context['attendance'] ?? 0 }}">
                    <input type="hidden" name="notes"       value="{{ $draft->prompt_context['notes'] ?? '' }}">

                    <button type="submit" class="btn btn-outline-primary btn-sm" :disabled="loading">
                        <span x-show="!loading"><i class="bi bi-arrow-clockwise me-1"></i>Regenerate</span>
                        <span x-show="loading" x-cloak><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                </form>

                {{-- Discard --}}
                <form method="POST"
                    action="{{ route('admin.report_remarks.ai.reject', $draft) }}"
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
                <i class="bi bi-file-text" style="font-size:2.5rem;color:#c7d2fe;"></i>
                <p class="mt-2 mb-0 fw-semibold" style="color:#6366f1;">Your AI remark will appear here</p>
                <p class="small">Fill in the student details above and click <strong>Generate Remark</strong>.</p>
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
