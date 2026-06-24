@php
    $pageTitle    = 'AI Knowledge Base';
    $header_title = 'AI Knowledge Base';
    $active_menu  = 'ai_knowledge_base';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-journal-bookmark text-primary me-2"></i>AI Knowledge Base
            </h4>
            <p class="text-muted small mb-0 mt-1">
                Store your school's policies, rules, and FAQs. The AI Q&A assistant answers based on these entries.
            </p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEntryModal">
            <i class="bi bi-plus-lg me-1"></i>Add Entry
        </button>
    </div>

    {{-- Flash messages --}}
    @foreach(['success', 'error', 'info'] as $type)
    @if(session($type))
    <div class="alert alert-{{ $type === 'error' ? 'danger' : $type }} alert-dismissible fade show py-2 mb-3" role="alert">
        {{ session($type) }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach

    {{-- Semantic search status + one-click backfill --}}
    @if($semanticEnabled && $entries->isNotEmpty())
        @php $total = $entries->count(); $missing = $total - $embeddedCount; @endphp
        <div class="alert {{ $missing ? 'alert-warning' : 'alert-success' }} d-flex align-items-center justify-content-between gap-3 py-2 mb-3 border-0 shadow-sm">
            <div class="small mb-0">
                <i class="bi bi-stars me-1"></i>
                @if($missing)
                    <strong>Semantic search:</strong> {{ $embeddedCount }} of {{ $total }} entries indexed.
                    Index the rest so the AI matches questions by meaning — not just matching words.
                @else
                    <strong>Semantic search is active.</strong>
                    All {{ $total }} entries are indexed — the AI matches questions by meaning.
                @endif
            </div>
            @if($missing)
            <form method="POST" action="{{ route('admin.ai.knowledge-base.reindex') }}" class="flex-shrink-0 mb-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning">
                    <i class="bi bi-lightning-charge me-1"></i>Index {{ $missing }} now
                </button>
            </form>
            @endif
        </div>
    @endif

    <div class="row g-4">

        {{-- Left: Q&A Panel --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold border-bottom py-3">
                    <i class="bi bi-chat-dots text-primary me-2"></i>Ask a Question
                </div>
                <div class="card-body d-flex flex-column gap-3">
                    <p class="text-muted small mb-0">
                        Ask anything about your school's policies — the AI answers based on your knowledge base entries.
                    </p>

                    <div>
                        <textarea id="kb-question"
                                  class="form-control"
                                  rows="3"
                                  placeholder="e.g. What is the late fee policy?"
                                  maxlength="800"></textarea>
                    </div>

                    <button id="kb-ask-btn" class="btn btn-primary w-100">
                        <i class="bi bi-send me-1"></i>Ask
                    </button>

                    {{-- Answer area --}}
                    <div id="kb-answer-area" class="d-none">
                        <div class="border rounded-3 p-3 bg-light">
                            <p class="text-muted small mb-1 fw-semibold">
                                <i class="bi bi-robot me-1"></i>AI Answer
                            </p>
                            <p id="kb-answer-text" class="mb-0 small" style="white-space: pre-wrap;"></p>
                        </div>
                    </div>

                    <div id="kb-error-area" class="d-none">
                        <div class="alert alert-danger py-2 small mb-0"></div>
                    </div>

                    @if($entries->isEmpty())
                    <div class="alert alert-warning py-2 small mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Add at least one knowledge entry before asking questions.
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Entries List --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold">
                        Knowledge Entries
                        <span class="badge bg-primary ms-1">{{ $entries->count() }}</span>
                    </span>
                    {{-- Filter by category --}}
                    <select id="cat-filter" class="form-select form-select-sm w-auto">
                        <option value="">All Categories</option>
                        @foreach($categories as $slug => $label)
                        <option value="{{ $slug }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if($entries->isEmpty())
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-journal-plus display-4 mb-3 d-block text-primary opacity-50"></i>
                    <p class="mb-1 fw-semibold">No entries yet.</p>
                    <p class="small">Add your first policy, rule, or FAQ to get started.</p>
                    <button class="btn btn-sm btn-outline-primary mt-2"
                            data-bs-toggle="modal" data-bs-target="#addEntryModal">
                        <i class="bi bi-plus me-1"></i>Add First Entry
                    </button>
                </div>
                @else
                <div class="list-group list-group-flush" id="entries-list">
                    @foreach($entries as $entry)
                    <div class="list-group-item px-4 py-3 entry-item" data-category="{{ $entry->category }}">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-semibold text-truncate">{{ $entry->title }}</span>
                                    @if($entry->category)
                                    <span class="badge rounded-pill bg-info bg-opacity-10 text-info border border-info border-opacity-25 fw-normal" style="font-size:11px;">
                                        {{ $categories[$entry->category] ?? $entry->category }}
                                    </span>
                                    @endif
                                    @if(!$entry->is_active)
                                    <span class="badge bg-secondary" style="font-size:10px;">Inactive</span>
                                    @endif
                                    @if($semanticEnabled && $entry->hasEmbedding())
                                    <span class="badge rounded-pill bg-success bg-opacity-10 text-success border border-success border-opacity-25 fw-normal"
                                          style="font-size:10px;" title="Indexed for semantic search">
                                        <i class="bi bi-stars"></i>
                                    </span>
                                    @endif
                                </div>
                                <p class="text-muted small mb-0 text-truncate" style="max-width: 480px;">
                                    {{ $entry->content }}
                                </p>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <a href="{{ route('admin.ai.knowledge-base.edit', $entry) }}"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.ai.knowledge-base.destroy', $entry) }}"
                                      onsubmit="return confirm('Delete this entry?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Add Entry Modal --}}
<div class="modal fade" id="addEntryModal" tabindex="-1" aria-labelledby="addEntryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.ai.knowledge-base.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addEntryModalLabel">
                        <i class="bi bi-plus-circle me-2 text-primary"></i>Add Knowledge Entry
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control"
                               placeholder="e.g. Late Fee Policy" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category" class="form-select">
                            <option value="">— No category —</option>
                            @foreach($categories as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Content <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control" rows="6"
                                  placeholder="Write the policy, rule, or FAQ content here…"
                                  maxlength="5000" required></textarea>
                        <div class="form-text">Max 5,000 characters. Write clearly — the AI reads this verbatim.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Save Entry
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // ── Category filter ──────────────────────────────────────────────────────
    document.getElementById('cat-filter')?.addEventListener('change', function () {
        const val   = this.value;
        const items = document.querySelectorAll('.entry-item');
        items.forEach(item => {
            if (!val || item.dataset.category === val) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // ── Q&A ask ──────────────────────────────────────────────────────────────
    const askBtn    = document.getElementById('kb-ask-btn');
    const questionEl = document.getElementById('kb-question');
    const answerArea = document.getElementById('kb-answer-area');
    const answerText = document.getElementById('kb-answer-text');
    const errorArea  = document.getElementById('kb-error-area');
    const askUrl     = "{{ route('admin.ai.knowledge-base.ask') }}";
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    askBtn?.addEventListener('click', async () => {
        const q = questionEl.value.trim();
        if (!q) { questionEl.focus(); return; }

        askBtn.disabled = true;
        askBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Thinking…';
        answerArea.classList.add('d-none');
        errorArea.classList.add('d-none');

        try {
            const res  = await fetch(askUrl, {
                method:  'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept':       'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ question: q }),
            });
            const json = await res.json();

            if (json.success) {
                answerText.textContent = json.answer;
                answerArea.classList.remove('d-none');
            } else {
                errorArea.querySelector('.alert').textContent = json.error || 'Something went wrong.';
                errorArea.classList.remove('d-none');
            }
        } catch (err) {
            errorArea.querySelector('.alert').textContent = 'Network error — please try again.';
            errorArea.classList.remove('d-none');
        }

        askBtn.disabled = false;
        askBtn.innerHTML = '<i class="bi bi-send me-1"></i>Ask';
    });
})();
</script>
@endpush
