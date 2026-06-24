@php
    $pageTitle    = 'AI Website Content';
    $header_title = 'AI Website Content';
    $active_menu  = 'ai_website_content';
    $isPending    = $draft && $draft->isPending();
    $isGenerating = $draft && $draft->isGenerating();
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">
                <i class="bi bi-stars text-primary me-2"></i>AI Website Content
            </h4>
            <p class="text-muted small mb-0 mt-1">
                Generate news articles, event write-ups, and announcements for your school website.
                The AI drafts it — you review, edit, and publish.
            </p>
        </div>
    </div>

    {{-- Flash messages --}}
    @foreach(['success', 'ai_success', 'error', 'info'] as $type)
    @if(session($type))
    <div class="alert alert-{{ $type === 'error' ? 'danger' : ($type === 'ai_success' ? 'success' : $type) }} alert-dismissible fade show py-2 mb-3" role="alert">
        {{ session($type) }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @endforeach

    <div class="row g-4">

        {{-- Left: Generate form --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold border-bottom py-3">
                    <i class="bi bi-magic text-primary me-2"></i>Generate Content
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.ai.website-content.generate') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Content Type <span class="text-danger">*</span></label>
                            <select name="content_type" class="form-select @error('content_type') is-invalid @enderror" required>
                                @foreach($typeLabels as $slug => $label)
                                <option value="{{ $slug }}" {{ old('content_type') === $slug ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('content_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Topic <span class="text-danger">*</span></label>
                            <textarea name="topic" class="form-control @error('topic') is-invalid @enderror"
                                      rows="2" minlength="10" maxlength="500" required
                                      placeholder="e.g. Annual Sports Day held on 12 Mangsir">{{ old('topic') }}</textarea>
                            <div class="form-text">What should the content be about? (10–500 characters)</div>
                            @error('topic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Key Points <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea name="key_points" class="form-control @error('key_points') is-invalid @enderror"
                                      rows="3" maxlength="800"
                                      placeholder="Any details to include — names, dates, achievements…">{{ old('key_points') }}</textarea>
                            @error('key_points') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-stars me-1"></i>Generate Draft
                        </button>
                    </form>

                    <p class="text-muted small mb-0 mt-3">
                        <i class="bi bi-shield-check me-1"></i>
                        Nothing is published automatically — every draft waits for your review.
                    </p>
                </div>
            </div>
        </div>

        {{-- Right: Draft preview / publish --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold"><i class="bi bi-file-earmark-text text-primary me-2"></i>Draft</span>
                    @if($draft)
                        @php [$badgeLabel, $badgeColor, $badgeBg] = $draft->statusBadge(); @endphp
                        <span class="badge rounded-pill" style="color:{{ $badgeColor }};background:{{ $badgeBg }};">{{ $badgeLabel }}</span>
                    @endif
                </div>

                @if($isGenerating)
                <div class="card-body text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-3" role="status"></div>
                    <p class="mb-0">Generating your draft… refresh in a moment.</p>
                </div>
                @elseif($isPending)
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.frontend.ai.website-content.publish', $draft) }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                   value="{{ old('title', $draftTitle) }}" maxlength="255" required>
                            @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Body <span class="text-danger">*</span></label>
                            <textarea name="body" class="form-control @error('body') is-invalid @enderror"
                                      rows="10" required>{{ old('body', $draftBody) }}</textarea>
                            <div class="form-text">Edit freely before publishing — this is your content now.</div>
                            @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row g-3 align-items-end mb-3">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">Publish Date <span class="text-danger">*</span></label>
                                <input type="date" name="news_date" class="form-control @error('news_date') is-invalid @enderror"
                                       value="{{ old('news_date', now()->format('Y-m-d')) }}" required>
                                @error('news_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input type="hidden" name="show_on_website" value="0">
                                    <input type="checkbox" name="show_on_website" value="1" class="form-check-input"
                                           id="show_on_website" {{ old('show_on_website', '1') == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="show_on_website">Show on public website</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-lg me-1"></i>Publish to Website
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.frontend.ai.website-content.reject', $draft) }}"
                          class="mt-2" onsubmit="return confirm('Discard this draft?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash3 me-1"></i>Discard draft
                        </button>
                    </form>
                </div>
                @else
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-robot display-4 mb-3 d-block text-primary opacity-50"></i>
                    <p class="mb-1 fw-semibold">No draft yet.</p>
                    <p class="small mb-0">Fill in the form and generate your first piece of content.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
