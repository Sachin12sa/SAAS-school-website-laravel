@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .asm-step { font-size:.7rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; color:#0d6efd; }
    .asm-advanced summary { cursor:pointer; font-weight:600; font-size:.85rem; color:#475569; }
    .asm-hint { font-size:.72rem; color:#94a3b8; }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="mb-0 fw-bold">Create Assessment</h5>
            <small class="text-muted">Four questions to get started. Everything else has a sensible default.</small>
        </div>
        <a href="{{ route('admin.assessment.index') }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.assessment.store') }}">
        @csrf

        <div class="card mb-3">
            <div class="card-body">
                <div class="asm-step mb-3">1 &middot; Basics</div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                               class="form-control" placeholder="e.g. First Terminal 2082">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', 'examination') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="asm-hint mt-1">Decides how marks are entered.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Term</label>
                        <select name="exam_term_id" class="form-select">
                            <option value="">— none —</option>
                            @foreach ($terms as $term)
                                <option value="{{ $term->id }}" @selected(old('exam_term_id') == $term->id)>{{ $term->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="asm-step mb-3">2 &middot; Who sits it</div>

                <div class="row g-2">
                    @forelse ($classes as $class)
                        <div class="col-md-3 col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="class_ids[]"
                                       value="{{ $class->id }}" id="cls{{ $class->id }}"
                                       @checked(in_array($class->id, old('class_ids', [])))>
                                <label class="form-check-label small" for="cls{{ $class->id }}">
                                    {{ $class->name ?? $class->class_name ?? ('Class '.$class->id) }}
                                </label>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-muted small">No classes found. Add classes first.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="asm-step mb-3">3 &middot; Dates</div>
                {{-- Bikram Sambat, like every other date in the system. A
                     Nepali school writes its exam dates in B.S.; a browser's
                     dd/mm/yyyy picker asks them to convert in their head.
                     The component submits A.D. in a hidden field of the same
                     name, so storage is unchanged. --}}
                <div class="row g-3">
                    <div class="col-md-4">
                        <x-bs-date-input name="start_date" label="Starts" :value="old('start_date')" />
                    </div>
                    <div class="col-md-4">
                        <x-bs-date-input name="end_date" label="Ends" :value="old('end_date')" />
                    </div>
                    <div class="col-md-4">
                        <x-bs-date-input name="result_date" label="Result date" :value="old('result_date')" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Everything below is optional. Collapsed so a normal admin never
             has to think about calculation profiles or ranking rules. --}}
        <div class="card mb-3">
            <div class="card-body">
                <details class="asm-advanced">
                    <summary>4 &middot; Result rules <span class="text-muted fw-normal">— optional, defaults apply</span>
                        @can('manage-assessment-configuration')
                            <a href="{{ route('admin.assessment.setup') }}" class="ms-2 small">manage rules</a>
                        @endcan
                    </summary>

                    <div class="row g-3 mt-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Grading system</label>
                            <select name="grading_system_id" class="form-select form-select-sm">
                                <option value="">School default</option>
                                @foreach ($gradingSystems as $gs)
                                    <option value="{{ $gs->id }}" @selected(old('grading_system_id') == $gs->id)>
                                        {{ $gs->name }} (v{{ $gs->version }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pass rule</label>
                            <select name="pass_rule_id" class="form-select form-select-sm">
                                <option value="">No pass/fail</option>
                                @foreach ($passRules as $rule)
                                    <option value="{{ $rule->id }}" @selected(old('pass_rule_id') == $rule->id)>{{ $rule->name }}</option>
                                @endforeach
                            </select>
                            <div class="asm-hint mt-1">Leave empty to record marks only.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">GPA rule</label>
                            <select name="gpa_rule_id" class="form-select form-select-sm">
                                <option value="">No GPA</option>
                                @foreach ($gpaRules as $rule)
                                    <option value="{{ $rule->id }}" @selected(old('gpa_rule_id') == $rule->id)>{{ $rule->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ranking rule</label>
                            <select name="ranking_rule_id" class="form-select form-select-sm">
                                <option value="">No ranking</option>
                                @foreach ($rankingRules as $rule)
                                    <option value="{{ $rule->id }}" @selected(old('ranking_rule_id') == $rule->id)>{{ $rule->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calculation profile</label>
                            <select name="calculation_profile_id" class="form-select form-select-sm">
                                <option value="">Simple</option>
                                @foreach ($profiles as $p)
                                    <option value="{{ $p->id }}" @selected(old('calculation_profile_id') == $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <select name="remark_rule_id" class="form-select form-select-sm">
                                <option value="">No remark</option>
                                @foreach ($remarkRules as $rule)
                                    <option value="{{ $rule->id }}" @selected(old('remark_rule_id') == $rule->id)>{{ $rule->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </details>
            </div>
        </div>

        <div class="d-flex gap-2">
            <div class="mb-3">
                <label class="form-label small mb-1">Description <span class="text-muted">(optional)</span></label>
                <textarea name="description" rows="2" class="form-control form-control-sm"
                          placeholder="What this assessment is for — shown on the assessment page.">{{ old('description') }}</textarea>
            </div>

            {{-- Optional assessment-wide mark scheme.
                 V1 asked for this once on the exam and every subject used it —
                 a unit test out of 25 was one entry. Leave it blank and each
                 subject keeps its own marks from the subject master instead. --}}
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small">
                    Default mark scheme
                    <span class="text-muted fw-normal">— optional; applies to every subject unless the subject overrides it</span>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Theory full</label>
                            <input type="number" step="0.01" min="0" name="default_theory_full"
                                   value="{{ old('default_theory_full') }}"
                                   class="form-control form-control-sm" placeholder="e.g. 75">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Theory pass</label>
                            <input type="number" step="0.01" min="0" name="default_theory_pass"
                                   value="{{ old('default_theory_pass') }}"
                                   class="form-control form-control-sm" placeholder="35% if blank">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Practical full</label>
                            <input type="number" step="0.01" min="0" name="default_practical_full"
                                   value="{{ old('default_practical_full') }}"
                                   class="form-control form-control-sm" placeholder="e.g. 25">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small mb-1">Practical pass</label>
                            <input type="number" step="0.01" min="0" name="default_practical_pass"
                                   value="{{ old('default_practical_pass') }}"
                                   class="form-control form-control-sm" placeholder="40% if blank">
                        </div>
                    </div>
                    <div class="text-muted mt-2" style="font-size:.72rem">
                        Pass marks are derived at the usual 35% theory / 40% practical when left blank.
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Create assessment</button>
            <a href="{{ route('admin.assessment.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
