@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .cas-unit-card { border-left: 4px solid #0d6efd; }
    .cas-unit-card.src-cdc { border-left-color: #16a34a; }
    .cas-outcome-row { border-bottom: 1px dashed #e2e8f0; padding: .35rem 0; display: flex; gap: .5rem; align-items: flex-start; }
    .cas-outcome-row:last-child { border-bottom: 0; }
    .cas-area-chip { font-size: .62rem; font-weight: 700; background: rgba(13,110,253,.1); color: #0d6efd; border-radius: 999px; padding: .1rem .5rem; white-space: nowrap; }
    .cas-src-badge { font-size: .6rem; font-weight: 800; letter-spacing: .04em; }
    html.dark .cas-outcome-row { border-color: rgba(255,255,255,.08); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-diagram-3 text-danger me-2"></i>CAS Curriculum <small class="text-muted fs-6">(निरन्तर मूल्याङ्कन — Units & Learning Outcomes)</small></h4>
        <p class="text-muted small mb-3 mt-1">Per the CDC guideline (मूल्याङ्कन मार्गदर्शन २०८३): each subject is organised into units (विषयक्षेत्र/एकाइ) with learning-outcome indicators teachers rate 1-4 through the year.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        {{-- Class + subject picker --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-7">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-secondary">Class</label>
                            <select name="class_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Select class…</option>
                                @foreach($getClass as $c)
                                    <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-secondary">Subject</label>
                            <select name="subject_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Select subject…</option>
                                @foreach($subjects as $s)
                                    <option value="{{ $s->id }}" @selected($subjectId == $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
                <div class="col-md-5 text-md-end">
                    @if($classId)
                        <form method="POST" action="{{ route('admin.cas.curriculum.cdc') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $classId }}">
                            <button class="btn btn-success" onclick="return confirm('Load the CDC 2083 curriculum pack (Nepali + English units) for this class? Existing units are never overwritten.')">
                                <i class="bi bi-cloud-download me-1"></i>Load CDC 2083 Pack
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div></div>

        @if($classId && $subjectId)
            <div class="row g-4">
                {{-- Add unit --}}
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-plus-circle me-1"></i>Add Unit (विषयक्षेत्र/एकाइ)</strong></div>
                        <form method="POST" action="{{ route('admin.cas.curriculum.unit.store') }}">
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $classId }}">
                            <input type="hidden" name="subject_id" value="{{ $subjectId }}">
                            <div class="card-body">
                                <label class="form-label small fw-semibold text-secondary">Unit title <span class="text-danger">*</span></label>
                                <input class="form-control mb-3" name="title" placeholder="e.g. कविता (नीतिपरक) / Unit 1: Greetings" required>
                                <label class="form-label small fw-semibold text-secondary">Domain label</label>
                                <input class="form-control mb-3" name="content_domain" placeholder="e.g. विधा तथा विषयवस्तुको क्षेत्र १">
                                <label class="form-label small fw-semibold text-secondary">Order</label>
                                <input class="form-control mb-3" type="number" name="sort_order" min="0" placeholder="auto">

                                {{-- Only offered where it does something. CDC weights every
                                     indicator equally by rule, so showing a weight box there
                                     would invite a school to set a number that is then
                                     silently ignored. --}}
                                @if (($casMode ?? 'cdc') === \App\Services\Cas\CasSettings::MODE_CUSTOM)
                                    <label class="form-label small fw-semibold text-secondary">
                                        Weight <span class="text-muted">(this class runs the school's own scheme)</span>
                                    </label>
                                    <input class="form-control" type="number" step="0.01" min="0" max="100"
                                           name="weight" placeholder="e.g. 20">
                                    <div class="form-text">
                                        How much this unit contributes to the subject result. Units left
                                        blank count as 1. A unit with nothing rated yet is excluded
                                        rather than counted as zero.
                                    </div>
                                @endif
                            </div>
                            <div class="card-footer text-end"><button class="btn btn-danger px-4"><i class="bi bi-floppy-fill me-1"></i>Save Unit</button></div>
                        </form>
                    </div>
                </div>

                {{-- Units + outcomes --}}
                <div class="col-lg-8">
                    @forelse($units as $unit)
                        <div class="card border-0 shadow-sm mb-3 cas-unit-card src-{{ $unit->source }}">
                            <div class="card-header border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <strong>{{ $unit->title }}</strong>
                                    @if($unit->content_domain)<span class="text-muted small ms-2">{{ $unit->content_domain }}</span>@endif
                                    <span class="badge cas-src-badge {{ $unit->source === 'cdc' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} ms-2">{{ strtoupper($unit->source) }}</span>
                                    @unless($unit->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endunless
                                </div>
                                <div class="d-flex gap-1">
                                    <span class="badge bg-light text-secondary border">{{ $unit->outcomes->count() }} indicators</span>
                                    <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete unit \'{{ addslashes($unit->title) }}\'?')" href="{{ route('admin.cas.curriculum.unit.delete', $unit->id) }}"><i class="bi bi-trash3"></i></a>
                                </div>
                            </div>
                            <div class="card-body py-2">
                                @foreach($unit->outcomes as $lo)
                                    <div class="cas-outcome-row">
                                        <span class="text-muted small" style="min-width:1.4rem">{{ $loop->iteration }}.</span>
                                        @if($lo->content_area)<span class="cas-area-chip">{{ $lo->content_area }}</span>@endif
                                        <span class="flex-grow-1 small {{ $lo->is_active ? '' : 'text-decoration-line-through text-muted' }}">{{ $lo->description }}</span>
                                        <a class="text-danger small" title="Remove indicator" onclick="return confirm('Remove this indicator?')" href="{{ route('admin.cas.curriculum.outcome.delete', $lo->id) }}"><i class="bi bi-x-circle"></i></a>
                                    </div>
                                @endforeach

                                {{-- Bulk add indicators --}}
                                <form method="POST" action="{{ route('admin.cas.curriculum.outcome.store') }}" class="mt-2 border-top pt-2">
                                    @csrf
                                    <input type="hidden" name="curriculum_unit_id" value="{{ $unit->id }}">
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <input class="form-control form-control-sm" name="content_area" placeholder="Area (सुनाइ / Listening…)">
                                        </div>
                                        <div class="col-md-7">
                                            <textarea class="form-control form-control-sm" name="description" rows="1" placeholder="Indicator text — one per line for bulk add" required></textarea>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Add</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
                            <i class="bi bi-diagram-3 fs-1 d-block mb-2 opacity-50"></i>
                            No units yet for this class + subject.<br>
                            <span class="small">Add units manually, or use <strong>Load CDC 2083 Pack</strong> for classes 4-5 (Nepali &amp; English).</span>
                        </div></div>
                    @endforelse
                </div>
            </div>
        @elseif($classId)
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Now pick a subject to manage its units.</div>
        @endif
    </div></div>
</main>
@endsection
