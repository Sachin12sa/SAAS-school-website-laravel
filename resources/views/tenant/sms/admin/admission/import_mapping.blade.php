@extends('tenant.sms.layouts.app')

@section('content')

@php
    // Build name→id lookup maps (case-insensitive)
    $classNameMap = collect($classes)->mapWithKeys(
        fn($c) => [strtolower(trim($c->name)) => $c->id]
    );

    // Count auto-matched vs needs-mapping
    $autoCount    = 0;
    $manualCount  = 0;
    foreach ($batch->csv_class_pairs as $pair) {
        $cId = $classNameMap->get(strtolower(trim($pair['class_raw'])));
        $sId = null;
        if ($cId && isset($sections[$cId])) {
            $sId = $sections[$cId]->firstWhere(
                fn($s) => strtolower(trim($s->name)) === strtolower(trim($pair['section_raw']))
            )?->id;
        }
        $cId ? $autoCount++ : $manualCount++;
    }
@endphp

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="{{ route('admin.admission.import') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <div>
        <h4 class="mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-diagram-3-fill text-primary"></i> Map Classes &amp; Sections
        </h4>
        <div class="text-muted small">
            File: <strong>{{ $batch->filename }}</strong> — {{ $batch->total_rows }} student(s)
        </div>
    </div>
    <div class="ms-auto d-flex gap-2">
        @if($autoCount > 0)
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">
                <i class="bi bi-check2-circle me-1"></i>{{ $autoCount }} auto-matched
            </span>
        @endif
        @if($manualCount > 0)
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $manualCount }} need mapping
            </span>
        @endif
    </div>
</div>

<x-alert />

<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center gap-2 border-start border-4 border-primary">
        <i class="bi bi-diagram-3 text-primary"></i>
        <span class="fw-semibold">Match CSV names to your school's classes</span>
    </div>

    <div class="card-body">

        @if($manualCount > 0)
        <div class="alert alert-warning border-0 small mb-3">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <strong>{{ $manualCount }} row(s) need your attention</strong> — the CSV names didn't match any existing class.
            Auto-matched rows are pre-filled and can be left as-is.
        </div>
        @else
        <div class="alert alert-success border-0 small mb-3">
            <i class="bi bi-check2-all me-1"></i>
            All rows were auto-matched! Review and click <strong>Confirm &amp; Import</strong>.
        </div>
        @endif

        <form method="POST" action="{{ route('admin.admission.import.apply-mapping', $batch->id) }}">
            @csrf

            <div class="table-responsive">
                <table class="table align-middle" style="font-size:.9rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px;">#</th>
                            <th>Found in CSV</th>
                            <th style="width:14px;"></th>
                            <th style="min-width:220px;">Map to — Class</th>
                            <th style="min-width:220px;">Map to — Section</th>
                            <th style="width:110px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($batch->csv_class_pairs as $i => $pair)
                        @php
                            $key        = $pair['class_raw'] . '|' . $pair['section_raw'];
                            $encodedKey = urlencode($key);

                            // Auto-match by name
                            $matchedClassId   = $classNameMap->get(strtolower(trim($pair['class_raw'])));
                            $matchedSectionId = null;
                            if ($matchedClassId && isset($sections[$matchedClassId])) {
                                $matchedSectionId = $sections[$matchedClassId]->first(
                                    fn($s) => strtolower(trim($s->name)) === strtolower(trim($pair['section_raw']))
                                )?->id;
                            }
                            $isMatched = $matchedClassId !== null;
                        @endphp
                        <tr class="{{ $isMatched ? '' : 'table-warning' }}">
                            <td class="text-muted small">{{ $i + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <code class="px-2 py-1 rounded bg-secondary bg-opacity-10 border fw-semibold">
                                        {{ $pair['class_raw'] ?: '(blank)' }}
                                    </code>
                                    @if($pair['section_raw'])
                                        <span class="text-muted">/</span>
                                        <code class="px-2 py-1 rounded bg-secondary bg-opacity-10 border fw-semibold">
                                            {{ $pair['section_raw'] }}
                                        </code>
                                    @endif
                                </div>
                            </td>
                            <td><i class="bi bi-arrow-right text-muted"></i></td>
                            <td>
                                <select name="mapping[{{ $encodedKey }}][class_id]"
                                        class="form-select form-select-sm"
                                        data-row="{{ $i }}"
                                        onchange="loadSections(this, {{ $i }}, {{ $matchedSectionId ?? 'null' }})">
                                    <option value="">— Select Class —</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}"
                                            {{ $matchedClassId == $class->id ? 'selected' : '' }}>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="mapping[{{ $encodedKey }}][section_id]"
                                        class="form-select form-select-sm"
                                        id="section-sel-{{ $i }}">
                                    @if($matchedClassId && isset($sections[$matchedClassId]))
                                        <option value="">— No specific section —</option>
                                        @foreach($sections[$matchedClassId] as $sec)
                                            <option value="{{ $sec->id }}"
                                                {{ $matchedSectionId == $sec->id ? 'selected' : '' }}>
                                                {{ $sec->name }}
                                            </option>
                                        @endforeach
                                    @else
                                        <option value="">— Select Section —</option>
                                    @endif
                                </select>
                            </td>
                            <td class="text-center">
                                @if($isMatched)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 small">
                                        <i class="bi bi-check2-circle me-1"></i>Matched
                                    </span>
                                @else
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 small">
                                        <i class="bi bi-exclamation-circle me-1"></i>Map needed
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                <a href="{{ route('admin.admission.import') }}" class="btn btn-outline-secondary px-4">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary fw-semibold px-5"
                        onclick="spinSubmit(this)">
                    <i class="bi bi-check2-circle me-2"></i>Confirm &amp; Import
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
const sectionsUrl = '{{ route('admin.admission.import.sections') }}';

function spinSubmit(btn) {
    setTimeout(() => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Importing…';
    }, 0);
}

function loadSections(classSelect, rowIndex, preselectId) {
    const classId = classSelect.value;
    const secSel  = document.getElementById('section-sel-' + rowIndex);
    secSel.innerHTML = '<option value="">Loading…</option>';

    if (!classId) {
        secSel.innerHTML = '<option value="">— Select Section —</option>';
        return;
    }

    fetch(sectionsUrl + '?class_id=' + classId)
        .then(r => r.json())
        .then(data => {
            secSel.innerHTML = '<option value="">— No specific section —</option>';
            data.forEach(s => {
                const selected = preselectId && s.id == preselectId ? ' selected' : '';
                secSel.innerHTML += `<option value="${s.id}"${selected}>${s.name}</option>`;
            });
        });
}
</script>
@endpush
