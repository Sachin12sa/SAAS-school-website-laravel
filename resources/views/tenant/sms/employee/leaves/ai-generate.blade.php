@extends('tenant.sms.layouts.app')

@section('style')
<style>
    [x-cloak] { display: none !important; }

    .ai-leave-wrap { max-width: 680px; margin: 0 auto; }

    /* ── tone cards ─────────────────────────────────────────────── */
    .tone-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; }
    .tone-card {
        border: 1.5px solid #e2e8f0; border-radius: 10px;
        padding: .65rem .8rem; cursor: pointer; transition: all .15s;
        text-align: center; background: #fff;
    }
    .tone-card:hover { border-color: #a5b4fc; background: #f5f3ff; }
    .tone-card.selected {
        border-color: #6366f1; background: #f5f3ff;
        box-shadow: 0 0 0 3px rgba(99,102,241,.12);
    }
    .tone-card .tone-icon { font-size: 1.3rem; line-height: 1; }
    .tone-card .tone-name { font-size: .8rem; font-weight: 700; color: #1e293b; margin-top: .2rem; }
    .tone-card .tone-desc { font-size: .68rem; color: #94a3b8; margin-top: .1rem; }

    /* ── draft box ──────────────────────────────────────────────── */
    .draft-box {
        border: 1.5px solid #c7d2fe; border-radius: 12px;
        background: linear-gradient(135deg, #f5f3ff, #eef2ff);
        padding: 1.25rem;
    }
    .draft-box textarea {
        background: #fff; border: 1.5px solid #e0e7ff;
        border-radius: 8px; resize: vertical;
        font-size: .9rem; line-height: 1.6; color: #1e293b;
        width: 100%; padding: .75rem; min-height: 140px;
    }
    .draft-box textarea:focus { outline: none; border-color: #6366f1; }

    /* ── action buttons ─────────────────────────────────────────── */
    .btn-ai-approve {
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: #fff; border: none; border-radius: 8px;
        padding: .5rem 1.4rem; font-weight: 600; font-size: .88rem;
        cursor: pointer; transition: opacity .15s;
    }
    .btn-ai-approve:hover { opacity: .9; color: #fff; }
    .btn-ai-reject {
        background: #f1f5f9; color: #64748b; border: 1.5px solid #e2e8f0;
        border-radius: 8px; padding: .5rem 1rem; font-size: .88rem;
        cursor: pointer; transition: all .15s;
    }
    .btn-ai-reject:hover { background: #fee2e2; color: #dc2626; border-color: #fca5a5; }
</style>
@endsection

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('sms.employee.leaves') }}" class="btn btn-sm btn-outline-secondary px-2 py-1">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="mb-0 fw-semibold text-dark">
                    <span style="background:linear-gradient(135deg,#6366f1,#8b5cf6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">
                        <i class="bi bi-stars" style="-webkit-text-fill-color:#8b5cf6;"></i>
                        Draft Leave Reason with AI
                    </span>
                </h4>
                <span class="text-muted small">AI writes a professional leave reason — you review and approve it</span>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        @if(session('ai_success'))
        <div class="alert border-0 mb-4 py-2 px-3 small"
             style="background:linear-gradient(135deg,#f5f3ff,#eef2ff);border:1.5px solid #c7d2fe !important;color:#4338ca;">
            <i class="bi bi-stars me-1"></i> {{ session('ai_success') }}
        </div>
        @endif

        <div class="ai-leave-wrap">

            {{-- ── PENDING DRAFT ──────────────────────────────────────────── --}}
            @if($draft)
            <div class="draft-box mb-4" id="ai-draft-box">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-stars text-white" style="font-size:.7rem;"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="color:#4338ca;font-size:.88rem;">AI Draft Ready</div>
                        <div class="small" style="color:#6366f1;">Review and edit if needed, then approve</div>
                    </div>
                    <span class="ms-auto badge" style="background:rgba(99,102,241,.12);color:#6366f1;font-size:.68rem;">
                        {{ $draft->created_at->diffForHumans() }}
                    </span>
                </div>

                {{--
                    Two separate forms — approve and reject.
                    NEVER nest <form> inside <form>: browsers close the outer form
                    at the inner <form> tag, meaning the approve button would fall
                    outside its form and the CSRF + reject button would be merged
                    into the approve payload.  Use sibling forms + the HTML5 `form`
                    attribute to tie each button to the correct form.
                --}}

                {{-- approve form --}}
                <form method="POST"
                      id="ai-approve-form-{{ $draft->id }}"
                      action="{{ route('sms.employee.leaves.ai.approve', $draft) }}">
                    @csrf
                    <textarea name="content" class="mb-3" rows="6">{{ old('content', $draft->generated_content) }}</textarea>
                </form>

                {{-- reject form (hidden — no visible fields needed) --}}
                <form method="POST"
                      id="ai-reject-form-{{ $draft->id }}"
                      action="{{ route('sms.employee.leaves.ai.reject', $draft) }}">
                    @csrf
                </form>

                {{-- action row — each button references its own form via the `form` attribute --}}
                <div class="d-flex gap-2">
                    <button type="submit"
                            form="ai-approve-form-{{ $draft->id }}"
                            class="btn-ai-approve">
                        <i class="bi bi-check2-circle me-1"></i>Use This Reason
                    </button>
                    <div style="flex:1;"></div>
                    <button type="submit"
                            form="ai-reject-form-{{ $draft->id }}"
                            class="btn-ai-reject"
                            onclick="return confirm('Discard this draft?')">
                        <i class="bi bi-trash3 me-1"></i>Discard
                    </button>
                </div>
            </div>
            @endif

            {{-- ── GENERATION FORM ────────────────────────────────────────── --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3"
                     style="background:linear-gradient(135deg,#f5f3ff,#eef2ff);">
                    <i class="bi bi-magic text-primary"></i>
                    <h6 class="mb-0 fw-semibold" style="color:#4338ca;">
                        {{ $draft ? 'Generate Another Draft' : 'Tell the AI what you need' }}
                    </h6>
                </div>

                <div class="card-body" x-data="{
                    leaveType: '{{ old('leave_type', '') }}',
                    days: {{ old('days', 1) }},
                    reasonHint: '{{ old('reason_hint', '') }}',
                    tone: '{{ old('tone', 'formal') }}',
                    loading: false,
                }">
                    <form method="POST" action="{{ route('sms.employee.leaves.ai.generate') }}"
                          @submit="loading = true" class="row g-3">
                        @csrf

                        {{-- Leave type --}}
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-tag me-1"></i>Leave Type *
                            </label>
                            @if($categories->isNotEmpty())
                            <select name="leave_type" class="form-select" x-model="leaveType" required>
                                <option value="">Select leave type…</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->name }}">
                                    {{ $cat->name }} (up to {{ $cat->days }} days)
                                </option>
                                @endforeach
                                <option value="Emergency Leave">Emergency Leave</option>
                                <option value="Unpaid Leave">Unpaid Leave</option>
                            </select>
                            @else
                            <input type="text" name="leave_type" class="form-control"
                                placeholder="e.g. Sick Leave, Casual Leave…"
                                x-model="leaveType" required maxlength="100">
                            @endif
                            @error('leave_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        {{-- Days --}}
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-calendar3 me-1"></i>Number of Days *
                            </label>
                            <input type="number" name="days" class="form-control"
                                min="1" max="90" x-model="days" required>
                            @error('days')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        {{-- Reason hint --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-chat-left-text me-1"></i>Brief context *
                                <span class="text-muted fw-normal">(AI will expand this into a full reason)</span>
                            </label>
                            <textarea name="reason_hint" class="form-control" rows="2"
                                placeholder="e.g. high fever and body aches, father's surgery, attending sister's wedding…"
                                x-model="reasonHint" required minlength="5" maxlength="300"></textarea>
                            <div class="d-flex justify-content-end mt-1">
                                <span class="small text-muted" x-text="reasonHint.length + '/300'"></span>
                            </div>
                            @error('reason_hint')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        {{-- Tone --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold small text-secondary mb-2">
                                <i class="bi bi-sliders me-1"></i>Writing Tone *
                            </label>
                            {{--
                                Static value="formal" is the safe default when Alpine.js has
                                not yet initialised (e.g. slow JS load).  x-bind:value then
                                overrides it reactively once Alpine is ready.
                            --}}
                            <input type="hidden" name="tone" value="{{ old('tone', 'formal') }}" x-bind:value="tone">
                            <div class="tone-grid">
                                <div class="tone-card" :class="{ selected: tone === 'formal' }"
                                     @click="tone = 'formal'">
                                    <div class="tone-icon">🎩</div>
                                    <div class="tone-name">Formal</div>
                                    <div class="tone-desc">Professional &amp; structured</div>
                                </div>
                                <div class="tone-card" :class="{ selected: tone === 'sincere' }"
                                     @click="tone = 'sincere'">
                                    <div class="tone-icon">🙏</div>
                                    <div class="tone-name">Sincere</div>
                                    <div class="tone-desc">Genuine &amp; heartfelt</div>
                                </div>
                                <div class="tone-card" :class="{ selected: tone === 'compassionate' }"
                                     @click="tone = 'compassionate'">
                                    <div class="tone-icon">💙</div>
                                    <div class="tone-name">Compassionate</div>
                                    <div class="tone-desc">Warm &amp; empathetic</div>
                                </div>
                            </div>
                            @error('tone')
                                <div class="text-danger small mt-2 fw-medium">
                                    <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>

                        {{-- Submit --}}
                        <div class="col-12 pt-1">
                            <button type="submit"
                                class="btn fw-semibold px-5 py-2"
                                style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border:none;border-radius:8px;"
                                :disabled="loading">
                                <span x-show="!loading">
                                    <i class="bi bi-stars me-1"></i>Generate Reason
                                </span>
                                <span x-show="loading" x-cloak>
                                    <span class="spinner-border spinner-border-sm me-1"></span>
                                    Drafting…
                                </span>
                            </button>
                            <span class="small text-muted ms-3">Usually takes 3–5 seconds</span>
                        </div>

                    </form>
                </div>
            </div>

            {{-- Tip --}}
            <div class="mt-3 small text-muted text-center">
                <i class="bi bi-info-circle me-1"></i>
                The AI never includes your personal data. It only uses the leave type and context you provide above.
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    // Auto-scroll to the draft box when a fresh draft was just generated.
    // The server sets ai_success in the session only after a successful generation.
    @if(session('ai_success') && $draft)
    document.addEventListener('DOMContentLoaded', function () {
        const box = document.getElementById('ai-draft-box');
        if (box) {
            setTimeout(function () {
                box.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 200);
        }
    });
    @endif

    // Reset the loading spinner if the form comes back with validation errors
    // (the submit handler sets loading=true but the page reload resets Alpine state,
    // so this is really just a safety net for any edge-case where the page does NOT
    // reload — e.g., future AJAX upgrades).
    document.addEventListener('alpine:init', function () {
        // nothing needed for current sync form — placeholder for future use
    });
</script>
@endpush
@endsection
