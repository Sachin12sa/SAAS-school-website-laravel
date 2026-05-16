@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Live Class" subtitle="Back to Live Class List" :back-url="route('admin.live-classes.index')"
        :action="route('admin.live-classes.store')" method="POST" icon="bi-camera-video-fill" icon-color="primary"
        submit-text="Create Live Class" submit-icon="bi-check-circle-fill" submit-color="btn-primary">

        @if (empty($providers))
            <div class="alert alert-warning border-0 shadow-sm">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Enable Zoom or Google Meet in Provider Settings before creating a live class.
                <a href="{{ route('admin.live-classes.settings.edit') }}" class="fw-semibold">Open settings</a>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-broadcast-pin text-primary"></i>
                <h6 class="mb-0 fw-semibold">Class Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <x-form-input name="title" label="Title" placeholder="e.g. Grade 6 Mathematics revision" :required="true" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary mb-1">Live Class Method <span class="text-danger">*</span></label>
                        <select name="provider" class="form-select" required>
                            <option value="">Select</option>
                            @foreach ($providers as $key => $label)
                                <option value="{{ $key }}" @selected(old('provider') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- K-12 / Higher Ed toggle + class/program selects --}}
                    <div class="col-12">
                        @include('tenant.sms.admin._partials.he_filter', [
                            'heClasses'  => $classes,
                            'hePrograms' => $programs,
                            'heBatches'  => collect(),
                        ])
                        <script>
                        function heOnClassChange(classId) {
                            const sectionSel = document.getElementById('section-id');
                            if (!sectionSel) return;
                            sectionSel.innerHTML = '<option value="">All sections</option>';
                            if (!classId) return;
                            fetch(`{{ route('admin.live-classes.sections') }}?class_id=${classId}`)
                                .then(r => r.json())
                                .then(data => {
                                    (data || []).forEach(s => {
                                        const o = document.createElement('option');
                                        o.value = s.id; o.textContent = s.name;
                                        sectionSel.appendChild(o);
                                    });
                                });
                        }
                        </script>
                    </div>

                    {{-- Section (K-12 only) --}}
                    <div class="col-md-4 he-k12-field">
                        <label class="form-label fw-semibold small text-secondary mb-1">Section</label>
                        <select name="section_id" class="form-select" id="section-id">
                            <option value="">All sections</option>
                        </select>
                    </div>
                    <input type="hidden" name="he_mode" id="lc-he-mode" value="k12">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary mb-1">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">Current user / provider host</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ trim($teacher->name . ' ' . $teacher->last_name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="date" type="date" label="Date" :value="old('date', now()->toDateString())" :required="true" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="start_time" type="time" label="Start Time" :value="old('start_time', now()->addHour()->format('H:i'))" :required="true" />
                    </div>
                    <div class="col-md-4">
                        <x-form-input name="duration_minutes" type="number" label="Duration" :value="old('duration_minutes', 40)" :required="true" min="5" max="480" />
                    </div>
                    <div class="col-12">
                        <x-form-textarea name="remarks" label="Remarks" placeholder="Optional agenda or note for this class" />
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="send_notification_sms" value="1" class="form-check-input" id="send-sms" @checked(old('send_notification_sms'))>
                            <label for="send-sms" class="form-check-label">Send notification SMS</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-form-page>
@endsection

@push('scripts')
    <script>
        // Sync he_mode hidden input with the radio toggle from he_filter partial
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.he-mode-radio').forEach(r => {
                r.addEventListener('change', function () {
                    const hm = document.getElementById('lc-he-mode');
                    if (hm) hm.value = this.value;
                });
            });
        });

        const classSelect = document.getElementById('he_class_id');
        const sectionSelect = document.getElementById('section-id');
        const selectedSection = @json(old('section_id'));

        async function loadSections() {
            if (!sectionSelect) return;
            sectionSelect.innerHTML = '<option value="">All sections</option>';
            if (!classSelect || !classSelect.value) return;

            const response = await fetch(`{{ route('admin.live-classes.sections') }}?class_id=${classSelect.value}`);
            const sections = await response.json();
            sections.forEach(section => {
                const option = document.createElement('option');
                option.value = section.id;
                option.textContent = section.name;
                option.selected = String(section.id) === String(selectedSection);
                sectionSelect.appendChild(option);
            });
        }

        classSelect?.addEventListener('change', loadSections);
        loadSections();
    </script>
@endpush
