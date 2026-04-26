@php $v = fn ($field, $default = null) => old($field, $record?->{$field} ?? $default); @endphp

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
                <x-form-select name="type" label="Subject Type" :required="true" :selected="$v('type')" :options="[['id' => '0', 'name' => 'Theory'], ['id' => '1', 'name' => 'Practical']]"
                    placeholder="-- Select Type --" />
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
