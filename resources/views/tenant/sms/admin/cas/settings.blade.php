@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .cass-class-pill { display: inline-flex; align-items: center; gap: .4rem; border: 1.5px solid #e2e8f0; border-radius: 999px; padding: .35rem .8rem; cursor: pointer; font-weight: 600; font-size: .8rem; user-select: none; }
    .cass-class-pill input { display: none; }
    .cass-class-pill.checked { border-color: #16a34a; background: rgba(22,163,74,.08); color: #16a34a; }
    html.dark .cass-class-pill { border-color: rgba(255,255,255,.14); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-sliders text-danger me-2"></i>CAS Settings</h4>
        <p class="text-muted small mb-3 mt-1">Your school's own continuous-assessment format. The CDC 2083 guideline (classes 4–5, levels 1–4) is the default — everything below is yours to change. Formulas adapt automatically: <code>% = Σratings ÷ (max level × N) × 100</code>.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        <form method="POST" action="{{ route('admin.cas.settings.store') }}">
            @csrf
            <div class="row g-4">
                {{-- Classes --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-mortarboard me-1"></i>Classes using CAS</strong></div>
                        <div class="card-body">
                            <p class="text-muted small">Tick the classes evaluated by continuous assessment. <strong>None ticked = CAS available for every class.</strong> (Nepal CDC mandates classes 1–5.)</p>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($allClasses as $c)
                                    <label class="cass-class-pill {{ in_array((int) $c->id, $classIds, true) ? 'checked' : '' }}">
                                        <input type="checkbox" name="class_ids[]" value="{{ $c->id }}" @checked(in_array((int) $c->id, $classIds, true))
                                               onchange="this.closest('label').classList.toggle('checked', this.checked)">
                                        <i class="bi {{ in_array((int) $c->id, $classIds, true) ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>{{ $c->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grading + threshold --}}
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header border-bottom py-3"><strong><i class="bi bi-award me-1"></i>Grading & Remediation</strong></div>
                        <div class="card-body">
                            <label class="form-label small fw-semibold text-secondary">Grading system for CAS results (% → grade)</label>
                            <select name="grade_scale_id" class="form-select mb-3">
                                <option value="">School default grading system</option>
                                @foreach($gradeScales as $gs)
                                    <option value="{{ $gs->id }}" @selected($gradeScaleId === $gs->id)>{{ $gs->name }}{{ $gs->is_default ? ' (default)' : '' }}</option>
                                @endforeach
                            </select>
                            <div class="form-text mb-3">Build or edit systems in <a href="{{ route('admin.assessment.grading') }}">Grading System</a>.</div>

                            <label class="form-label small fw-semibold text-secondary">Remedial threshold — students at or below this level need सुधारात्मक सिकाइ + re-assessment</label>
                            <input type="number" class="form-control" name="support_threshold" value="{{ $threshold }}" min="1" max="9" required>
                        </div>
                    </div>
                </div>

                
                {{-- Which rule set each class runs.
                     A school commonly follows CDC for the grades it is required
                     to, and runs its own weighted scheme where it is free to.
                     Both in the same year, without a code change. --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                        <i class="bi bi-diagram-2-fill text-primary"></i>
                        <h6 class="mb-0 fw-semibold">Rule set per class</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            @forelse ($allClasses as $class)
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">{{ $class->name }}</label>
                                    <select name="modes[{{ $class->id }}]" class="form-select form-select-sm">
                                        @foreach ($modeOptions as $value => $label)
                                            <option value="{{ $value }}"
                                                @selected(($modes[(string) $class->id] ?? 'cdc') === $value)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @empty
                                <div class="col-12 text-muted small">No classes yet.</div>
                            @endforelse
                        </div>
                        <div class="form-text mt-2">
                            <strong>CDC 2083</strong> weights every indicator equally, exactly as the
                            guideline requires. <strong>The school's own scheme</strong> combines units by
                            the weight set on each unit in the curriculum builder — Homework 20%,
                            Project 50%, and so on. Classes default to CDC.
                        </div>
                    </div>
                </div>

{{-- Rating levels --}}
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                            <strong><i class="bi bi-123 me-1"></i>Rating Levels (उपलब्धिस्तर)</strong>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="cassUseCdc()"><i class="bi bi-stars me-1"></i>Use CDC 2083 (1–4)</button>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="cassAddLevel()"><i class="bi bi-plus-lg me-1"></i>Add Level</button>
                            </div>
                        </div>
                        <div class="table-responsive"><table class="table align-middle mb-0">
                            <thead><tr class="table-light text-uppercase text-secondary small">
                                <th class="ps-4" style="width:10%">Value</th><th style="width:35%">Label (English)</th><th style="width:35%">Label (नेपाली)</th><th style="width:8%"></th>
                            </tr></thead>
                            <tbody id="cassLevels">
                                @foreach($levels as $i => $level)
                                    <tr>
                                        <td class="ps-4"><input type="number" min="1" max="10" class="form-control form-control-sm fw-bold" name="levels[{{ $i }}][value]" value="{{ $level['value'] }}" required></td>
                                        <td><input class="form-control form-control-sm" name="levels[{{ $i }}][en]" value="{{ $level['en'] }}" required></td>
                                        <td><input class="form-control form-control-sm" name="levels[{{ $i }}][np]" value="{{ $level['np'] }}"></td>
                                        <td class="text-center"><a class="text-danger" href="#" onclick="this.closest('tr').remove(); cassReindex(); return false"><i class="bi bi-trash3"></i></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    </div>
                </div>
            </div>

            <div class="text-end mt-4">
                <button class="btn btn-danger px-5"><i class="bi bi-floppy-fill me-1"></i>Save CAS Settings</button>
            </div>
        </form>
    </div></div>
</main>
@endsection

@section('script')
<script>
    const CDC_LEVELS = @json($defaultLevels);

    function cassRow(i, v = {}) {
        return `<tr>
            <td class="ps-4"><input type="number" min="1" max="10" class="form-control form-control-sm fw-bold" name="levels[${i}][value]" value="${v.value ?? ''}" required></td>
            <td><input class="form-control form-control-sm" name="levels[${i}][en]" value="${v.en ?? ''}" required></td>
            <td><input class="form-control form-control-sm" name="levels[${i}][np]" value="${v.np ?? ''}"></td>
            <td class="text-center"><a class="text-danger" href="#" onclick="this.closest('tr').remove(); cassReindex(); return false"><i class="bi bi-trash3"></i></a></td>
        </tr>`;
    }
    function cassReindex() {
        document.querySelectorAll('#cassLevels tr').forEach((tr, i) => {
            tr.querySelectorAll('input[name]').forEach(inp => inp.name = inp.name.replace(/levels\[\d+\]/, `levels[${i}]`));
        });
    }
    function cassAddLevel() {
        const tbody = document.getElementById('cassLevels');
        const next = tbody.children.length + 1;
        tbody.insertAdjacentHTML('beforeend', cassRow(tbody.children.length, { value: next }));
    }
    function cassUseCdc() {
        const tbody = document.getElementById('cassLevels');
        tbody.innerHTML = '';
        CDC_LEVELS.forEach((l, i) => tbody.insertAdjacentHTML('beforeend', cassRow(i, l)));
    }
</script>
@endsection
