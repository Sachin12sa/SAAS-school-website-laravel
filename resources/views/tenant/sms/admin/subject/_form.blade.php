@php
    $v = fn ($field, $default = null) => old($field, $record?->{$field} ?? $default);
    $fmt = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
@endphp

@section('style')
    <style>
        .neb-subject-note {
            color: var(--bs-secondary-color);
        }

        .neb-subject-total {
            background: color-mix(in srgb, var(--bs-primary) 10%, transparent);
            color: var(--bs-primary);
            border: 1px solid color-mix(in srgb, var(--bs-primary) 22%, transparent);
        }

        [data-bs-theme="dark"] .neb-subject-total,
        html.dark .neb-subject-total,
        body.dark .neb-subject-total {
            background: rgba(102, 179, 255, .12);
            color: #9ecbff;
            border-color: rgba(102, 179, 255, .28);
        }
    </style>
@endsection

<div class="card border-0 shadow-sm">
    <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
        <i class="bi bi-journal-text text-primary" style="font-size:14px"></i>
        <h6 class="mb-0 fw-semibold">Subject Details</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-5">
                <x-form-input name="name" label="Subject Name" :value="$v('name')"
                    placeholder="e.g. Mathematics, Physics" :required="true" />
            </div>
            <div class="col-md-3">
                <x-form-input name="code" label="Subject Short Code" :value="$v('code')" placeholder="e.g. MATH101"
                    :required="true" />
            </div>
            <div class="col-md-4">
                <x-form-input name="author" label="Subject Author" :value="$v('author')"
                    placeholder="e.g. Curriculum Board" />
            </div>

            <div class="col-md-3">
                <x-form-select name="type" label="Teaching Mode" :required="true" :selected="$v('type')" :options="[['id' => '0', 'name' => 'Theory'], ['id' => '1', 'name' => 'Practical']]"
                    placeholder="-- Select Mode --" />
            </div>
            <div class="col-md-3">
                <x-form-input name="theory_credit_hour" label="Theory Credit Hour" type="number" :value="$v('theory_credit_hour', 0)"
                    placeholder="e.g. 3" min="0" step="0.01" />
            </div>
            <div class="col-md-3">
                <x-form-input name="practical_credit_hour" label="Practical Credit Hour" type="number"
                    :value="$v('practical_credit_hour', 0)" placeholder="e.g. 1.5" min="0" step="0.01" />
            </div>
            <div class="col-md-3">
                <x-form-select name="status" label="Status" :required="true" :selected="$v('status', 0)" :options="[['id' => '0', 'name' => 'Active'], ['id' => '1', 'name' => 'Inactive']]" />
            </div>

            <div class="col-12">
                <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <div class="fw-semibold text-dark small">
                                <i class="bi bi-award text-primary me-1"></i>Nepal NEB/SEE Marks Setup
                            </div>
                            <div class="neb-subject-note" style="font-size:.76rem;">
                                Pass marks auto-calculate from the full marks: Theory 35%, Practical/Internal 40%.
                            </div>
                        </div>
                        <span class="badge rounded-pill neb-subject-total px-3 py-2">
                            Total Credit:
                            <span id="neb_total_credit">{{ $fmt((float) $v('theory_credit_hour', 0) + (float) $v('practical_credit_hour', 0)) }}</span>
                        </span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <x-form-input name="theory_full_marks" label="Theory Full Marks" type="number"
                                :value="$v('theory_full_marks', 75)" placeholder="75" min="0" step="1" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="theory_pass_marks" label="Theory Pass Marks" type="number"
                                :value="$v('theory_pass_marks', $fmt((float) $v('theory_full_marks', 75) * 0.35))"
                                placeholder="26.25" min="0" step="0.01" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="practical_full_marks" label="Practical Full Marks" type="number"
                                :value="$v('practical_full_marks', 25)" placeholder="25" min="0" step="1" />
                        </div>
                        <div class="col-md-3">
                            <x-form-input name="practical_pass_marks" label="Practical Pass Marks" type="number"
                                :value="$v('practical_pass_marks', $fmt((float) $v('practical_full_marks', 25) * 0.40))"
                                placeholder="10" min="0" step="0.01" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                @php $calculateMarks = (string) $v('calculate_marks', 1); @endphp
                <label class="form-label fw-semibold small text-secondary mb-2">
                    Calculate marks in result <span class="text-danger ms-1">*</span>
                </label>
                <div class="d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input @error('calculate_marks') is-invalid @enderror" type="radio"
                            name="calculate_marks" id="calculate_marks_yes" value="1" @checked($calculateMarks === '1')>
                        <label class="form-check-label" for="calculate_marks_yes">Yes</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input @error('calculate_marks') is-invalid @enderror" type="radio"
                            name="calculate_marks" id="calculate_marks_no" value="0" @checked($calculateMarks === '0')>
                        <label class="form-check-label" for="calculate_marks_no">No</label>
                    </div>
                </div>
                @error('calculate_marks')
                    <div class="text-danger small mt-1">
                        <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                    </div>
                @enderror
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fields = {
                theoryCredit: document.querySelector('[name="theory_credit_hour"]'),
                practicalCredit: document.querySelector('[name="practical_credit_hour"]'),
                theoryFull: document.querySelector('[name="theory_full_marks"]'),
                theoryPass: document.querySelector('[name="theory_pass_marks"]'),
                practicalFull: document.querySelector('[name="practical_full_marks"]'),
                practicalPass: document.querySelector('[name="practical_pass_marks"]'),
                totalCredit: document.getElementById('neb_total_credit'),
            };

            const tidy = (number) => {
                const fixed = Number(number || 0).toFixed(2);
                return fixed.replace(/\.?0+$/, '');
            };

            const calculate = () => {
                const theoryFull = Number(fields.theoryFull?.value || 0);
                const practicalFull = Number(fields.practicalFull?.value || 0);
                const theoryCredit = Number(fields.theoryCredit?.value || 0);
                const practicalCredit = Number(fields.practicalCredit?.value || 0);

                if (fields.theoryPass && !fields.theoryPass.matches(':focus')) {
                    fields.theoryPass.value = tidy(theoryFull * 0.35);
                }

                if (fields.practicalPass && !fields.practicalPass.matches(':focus')) {
                    fields.practicalPass.value = tidy(practicalFull * 0.40);
                }

                if (fields.totalCredit) {
                    fields.totalCredit.textContent = tidy(theoryCredit + practicalCredit);
                }
            };

            [
                fields.theoryCredit,
                fields.practicalCredit,
                fields.theoryFull,
                fields.practicalFull,
            ].forEach((field) => field?.addEventListener('input', calculate));

            calculate();
        });
    </script>
@endpush
