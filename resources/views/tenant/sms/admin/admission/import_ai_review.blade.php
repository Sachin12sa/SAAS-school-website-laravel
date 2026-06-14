@extends('tenant.sms.layouts.app')
@php $header_title = 'AI Import Review'; @endphp

@section('style')
<style>
    .ai-review-shell { max-width:1200px; margin:0 auto; }
    .col-card { border-radius:12px; border:1.5px solid #e2e8f0; background:#fff; }
    html.dark .col-card { background:#1e293b; border-color:#334155; }
    .col-card.mapped    { border-color:#22c55e; background:#f0fdf4; }
    .col-card.skipped   { border-color:#e2e8f0; opacity:.6; }
    .col-card.unmapped  { border-color:#f59e0b; background:#fffbeb; }
    html.dark .col-card.mapped   { background:rgba(34,197,94,.08); }
    html.dark .col-card.unmapped { background:rgba(245,158,11,.08); }
    .col-header { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#64748b; }
    .col-value  { font-size:.82rem; color:#374151; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:140px; }
    html.dark .col-value { color:#cbd5e1; }
    .ai-badge { font-size:.62rem; padding:2px 8px; border-radius:999px; font-weight:700; }
    .ai-badge.ai { background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; }
    .ai-badge.rule { background:#e2e8f0; color:#475569; }
    .issue-item { font-size:.83rem; padding:8px 12px; border-radius:8px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
    html.dark .issue-item { background:rgba(245,158,11,.12); border-color:rgba(245,158,11,.3); color:#fcd34d; }
    .preview-table th { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; }
    .preview-val.ok   { color:#16a34a; }
    .preview-val.warn { color:#d97706; }
    .preview-val.skip { color:#94a3b8; font-style:italic; }

    /* ── Class & Section mapping cells (theme-aware) ───────────────────── */
    .map-cell { border-radius:12px; border:1.5px solid #e2e8f0; background:#fff; padding:14px 16px; transition:border-color .15s; }
    html.dark .map-cell { background:#1e293b; border-color:#334155; }
    .map-cell:focus-within { border-color:#6366f1; }
    .map-cell-head { display:flex; align-items:center; gap:7px; font-size:.82rem; font-weight:600; color:#334155; margin-bottom:12px; }
    html.dark .map-cell-head { color:#e2e8f0; }
    .map-csv-pill { font-family:'JetBrains Mono',ui-monospace,monospace; font-size:.76rem; font-weight:700;
        background:rgba(245,158,11,.14); color:#b45309; padding:3px 10px; border-radius:7px; }
    html.dark .map-csv-pill { background:rgba(245,158,11,.18); color:#fcd34d; }
    .map-arrow { color:#94a3b8; font-size:.8rem; }
    .map-label { display:block; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; font-weight:700;
        color:#64748b; margin-bottom:5px; }
    html.dark .map-label { color:#94a3b8; }
    .map-cell .form-select { background-color:#fff; border:1.5px solid #e2e8f0; color:#1e293b; font-size:.82rem; }
    html.dark .map-cell .form-select { background-color:#0f172a; border-color:#334155; color:#e2e8f0; }
    html.dark .map-cell .form-select option { background-color:#0f172a; color:#e2e8f0; }
    .map-cell.is-matched { border-color:#bbf7d0; }
    html.dark .map-cell.is-matched { border-color:rgba(34,197,94,.35); }
    .map-ok   { font-size:.64rem; font-weight:700; color:#16a34a; background:rgba(34,197,94,.12);
        padding:2px 9px; border-radius:999px; display:inline-flex; align-items:center; gap:4px; }
    .map-warn { font-size:.64rem; font-weight:700; color:#d97706; background:rgba(245,158,11,.14);
        padding:2px 9px; border-radius:999px; display:inline-flex; align-items:center; gap:4px; }
</style>
@endsection

@section('content')
<div class="container-fluid py-3 ai-review-shell">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold d-flex align-items-center gap-2">
                <span style="background:linear-gradient(135deg,#6366f1,#8b5cf6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">
                    <i class="bi bi-stars" style="-webkit-text-fill-color:unset;color:#8b5cf6"></i>
                </span>
                AI Import Review
                <span class="ai-badge {{ $batch->ai_analysis['ai_used'] ?? false ? 'ai' : 'rule' }} ms-1">
                    {{ ($batch->ai_analysis['ai_used'] ?? false) ? '✦ AI Mapped' : 'Rule-Based' }}
                </span>
            </h4>
            <div class="text-muted small">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>{{ $batch->filename }}
                &nbsp;·&nbsp; {{ $batch->total_rows }} rows detected
            </div>
        </div>
        <a href="{{ route('admin.admission.import') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Import
        </a>
    </div>

    <x-alert />

    {{-- Issues / Suggestions --}}
    @php
        $issues      = $batch->ai_analysis['issues']      ?? [];
        $suggestions = $batch->ai_analysis['suggestions'] ?? [];
    @endphp
    @if($issues || $suggestions)
    <div class="row g-3 mb-4">
        @if($issues)
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header d-flex align-items-center gap-2 py-3 border-bottom">
                    <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                    <span class="fw-semibold">Data Notices</span>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    @foreach($issues as $issue)
                        <div class="issue-item">{{ $issue }}</div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
        @if($suggestions)
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header d-flex align-items-center gap-2 py-3 border-bottom">
                    <i class="bi bi-lightbulb-fill text-info"></i>
                    <span class="fw-semibold">Suggestions</span>
                </div>
                <div class="card-body d-flex flex-column gap-2">
                    @foreach($suggestions as $tip)
                        <div class="text-muted small d-flex gap-2"><span>{{ $tip }}</span></div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <form method="POST" action="{{ route('admin.admission.import.ai-confirm', $batch->id) }}">
        @csrf

        {{-- ══ Column Mapping ══════════════════════════════════════════════════ --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header py-3 border-bottom d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-columns-gap text-primary"></i>
                    <span class="fw-semibold">Column Mapping</span>
                    <span class="badge bg-primary-subtle text-primary ms-1">{{ count($batch->ai_analysis['headers'] ?? []) }} columns</span>
                </div>
                <span class="text-muted small">Change any incorrect mapping using the dropdowns</span>
            </div>
            <div class="card-body">
                @php
                    $headers       = $batch->ai_analysis['headers']  ?? [];
                    $columnMapping = $batch->column_mapping           ?? [];
                    $preview       = $batch->ai_analysis['preview']   ?? [];
                    $sampleValues  = [];
                    foreach ($preview as $row) {
                        foreach ($row as $colIdx => $cell) {
                            if (! isset($sampleValues[$colIdx]) && ! empty($cell['value'])) {
                                $sampleValues[$colIdx] = $cell['value'];
                            }
                        }
                    }
                @endphp

                <div class="row g-3">
                    @foreach($headers as $idx => $header)
                        @php
                            $mappedTo = $columnMapping[(string) $idx] ?? 'skip';
                            $cardClass = $mappedTo === 'skip' ? 'skipped' : ($mappedTo ? 'mapped' : 'unmapped');
                            $sample   = $sampleValues[$idx] ?? '';
                        @endphp
                        <div class="col-sm-6 col-md-4 col-lg-3">
                            <div class="col-card p-3 {{ $cardClass }}">
                                <div class="col-header mb-1">{{ $header }}</div>
                                @if($sample)
                                    <div class="col-value text-muted mb-2" title="{{ $sample }}">e.g. {{ $sample }}</div>
                                @endif
                                <select name="column_mapping[{{ $idx }}]"
                                    class="form-select form-select-sm"
                                    onchange="this.closest('.col-card').className='col-card p-3 '+(this.value==='skip'?'skipped':'mapped')">
                                    @foreach($systemFields as $field => $desc)
                                        <option value="{{ $field }}" {{ $mappedTo === $field ? 'selected' : '' }}>
                                            {{ $desc }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ══ Data Preview ═════════════════════════════════════════════════════ --}}
        @if(! empty($preview))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header py-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-table text-success"></i>
                <span class="fw-semibold">Data Preview</span>
                <span class="text-muted small ms-1">(first {{ count($preview) }} rows — as will be imported)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 preview-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                @foreach($headers as $idx => $header)
                                    <th>{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($preview as $rowIdx => $row)
                            <tr>
                                <td class="ps-3 text-muted">{{ $rowIdx + 1 }}</td>
                                @foreach($row as $cell)
                                    @php
                                        $cls = $cell['field'] === 'skip' ? 'skip' : (empty($cell['value']) ? 'warn' : 'ok');
                                    @endphp
                                    <td><span class="preview-val {{ $cls }}">{{ $cell['value'] ?: '—' }}</span></td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        {{-- ══ Class/Section Mapping (bulk mode only) ══════════════════════════ --}}
        @if($batch->mode === 'bulk' && ! empty($batch->csv_class_pairs))
        <div class="card border-0 shadow-sm mb-4">
            @php $matchedCount = collect($autoMap ?? [])->where('matched', true)->count(); $pairCount = count($batch->csv_class_pairs ?? []); @endphp
            <div class="card-header py-3 border-bottom d-flex align-items-center gap-2 flex-wrap">
                <i class="bi bi-building text-warning"></i>
                <span class="fw-semibold">Class &amp; Section Mapping</span>
                <span class="text-muted small ms-1">— auto-matched by name; adjust only if a row is wrong</span>
                @if($pairCount)
                    <span class="map-ok ms-auto"><i class="bi bi-check-circle-fill"></i>{{ $matchedCount }} of {{ $pairCount }} matched automatically</span>
                @endif
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($batch->csv_class_pairs as $pair)
                        @php $rawKey = $pair['class_raw'] . '|' . $pair['section_raw']; @endphp
                        @php $key = urlencode($rawKey); @endphp
                        @php $am = $autoMap[$rawKey] ?? ['class_id' => null, 'section_id' => null, 'matched' => false]; @endphp
                        <div class="col-md-6">
                            <div class="map-cell h-100 {{ $am['matched'] ? 'is-matched' : '' }}">
                                <div class="map-cell-head">
                                    <i class="bi bi-tag-fill text-warning"></i>
                                    <span>CSV</span>
                                    <span class="map-csv-pill">{{ $pair['class_raw'] }}{{ $pair['section_raw'] ? ' / '.$pair['section_raw'] : '' }}</span>
                                    @if($am['matched'])
                                        <span class="map-ok ms-auto"><i class="bi bi-check-lg"></i>matched</span>
                                    @else
                                        <span class="map-warn ms-auto"><i class="bi bi-exclamation-triangle"></i>no match</span>
                                    @endif
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <span class="map-label">Map to class</span>
                                        <select name="mapping[{{ $key }}][class_id]" class="form-select form-select-sm class-map-sel"
                                            data-key="{{ $key }}">
                                            <option value="">— Skip —</option>
                                            @foreach($classes as $class)
                                                <option value="{{ $class->id }}" {{ (int) $am['class_id'] === (int) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <span class="map-label">Section</span>
                                        <select name="mapping[{{ $key }}][section_id]" class="form-select form-select-sm section-map-sel"
                                            data-key="{{ $key }}">
                                            <option value="">— Any —</option>
                                            @if($am['class_id'] && isset($sections[$am['class_id']]))
                                                @foreach($sections[$am['class_id']] as $sec)
                                                    <option value="{{ $sec->id }}" {{ (int) $am['section_id'] === (int) $sec->id ? 'selected' : '' }}>{{ $sec->name }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- ══ Submit ═══════════════════════════════════════════════════════════ --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="text-muted small">
                    <i class="bi bi-info-circle me-1"></i>
                    Confirm the column mapping above, then click <strong>Start Import</strong>.
                    Data will be auto-normalized (dates, gender, blood group, phone).
                </div>
                <button type="submit" class="btn btn-success px-5 fw-semibold">
                    <i class="bi bi-cloud-upload-fill me-2"></i>Start Import
                </button>
            </div>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
// Live-load sections when class is chosen in bulk mapping
const sectionsData = @json($sections);

document.querySelectorAll('.class-map-sel').forEach(sel => {
    sel.addEventListener('change', function () {
        const key        = this.dataset.key;
        const classId    = this.value;
        const secSelect  = document.querySelector(`.section-map-sel[data-key="${key}"]`);
        if (! secSelect) return;

        secSelect.innerHTML = '<option value="">— Any —</option>';
        const sections = sectionsData[classId] ?? [];
        sections.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.name;
            secSelect.appendChild(opt);
        });
    });
});
</script>
@endpush
