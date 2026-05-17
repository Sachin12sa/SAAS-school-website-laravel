@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Enroll Student in Program" subtitle="Back to Enrollments"
        :back-url="route('admin.higher-ed.enrollments.index')"
        :action="route('admin.higher-ed.enrollments.store')"
        method="POST"
        icon="bi-person-plus-fill"
        icon-color="primary"
        submit-text="Enroll Student"
        submit-icon="bi-check-circle-fill"
        submit-color="btn-primary">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-plus-fill text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Enrollment Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">Student <span class="text-danger">*</span></label>
                        <select name="student_id" class="form-select shadow-sm @error('student_id') is-invalid @enderror" required>
                            <option value="">— Select Student —</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                    {{ $student->name }} ({{ $student->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('student_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <x-form-select name="program_id" label="Program" :required="true" :selected="old('program_id')"
                            :options="$programs->map(fn($p) => ['id' => $p->id, 'name' => $p->name . ' (' . $p->affiliation . ')'])->prepend(['id' => '', 'name' => '— Select Program —'])->toArray()"
                            id="program-select" />
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small text-secondary mb-1">Batch <span class="text-danger">*</span></label>
                        <select name="batch_id" id="batch-select" class="form-select shadow-sm @error('batch_id') is-invalid @enderror" required>
                            <option value="">— Select Program first —</option>
                        </select>
                        @error('batch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <x-form-input name="enrollment_number" label="Enrollment / Roll Number"
                            placeholder="e.g. 12001 (leave blank to auto-assign later)" :value="old('enrollment_number')" />
                    </div>

                    <div class="col-md-6">
                        <x-form-input name="enrollment_date" type="date" label="Enrollment Date"
                            :value="old('enrollment_date', now()->toDateString())" />
                    </div>

                    <div class="col-md-6">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 'active')"
                            :options="[
                                ['id' => 'active',       'name' => 'Active'],
                                ['id' => 'transferred',  'name' => 'Transferred'],
                                ['id' => 'dropped',      'name' => 'Dropped'],
                            ]" />
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info d-flex align-items-center gap-2 border-0 shadow-sm">
            <i class="bi bi-info-circle-fill"></i>
            <span>The student will automatically be enrolled in the <strong>first level</strong> of the selected program upon saving.</span>
        </div>
    </x-form-page>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const programSelect = document.getElementById('program-select');
    const batchSelect   = document.getElementById('batch-select');

    programSelect?.addEventListener('change', function () {
        const programId = this.value;
        batchSelect.innerHTML = '<option value="">Loading…</option>';

        if (!programId) {
            batchSelect.innerHTML = '<option value="">— Select Program first —</option>';
            return;
        }

        fetch(`{{ url('admin/higher-ed/api/batches-for-program') }}/${programId}`)
            .then(r => r.json())
            .then(batches => {
                batchSelect.innerHTML = '<option value="">— Select Batch —</option>';
                batches.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    batchSelect.appendChild(opt);
                });
            })
            .catch(() => {
                batchSelect.innerHTML = '<option value="">Error loading batches</option>';
            });
    });
});
</script>
@endpush
