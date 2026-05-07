@extends('tenant.website.templates.website.layouts.app')
@php
    $adm = $sections['admission'] ?? [];
    $opt = $sections['options'] ?? [];
    $defaultVisible = ['first_name','last_name','date_of_birth','gender','nationality','religion','address','parent_name','relationship','parent_email','parent_phone','occupation','annual_income','applying_for_class','previous_school','last_class','message'];
    $defaultRequired = ['first_name','date_of_birth','gender','parent_name','parent_email','parent_phone','applying_for_class'];
    $visibleRaw = json_decode($settings['admission_visible_fields'] ?? 'null', true);
    $requiredRaw = json_decode($settings['admission_required_fields'] ?? 'null', true);
    $visibleFields = is_array($visibleRaw) ? $visibleRaw : $defaultVisible;
    $requiredFields = is_array($requiredRaw) ? $requiredRaw : $defaultRequired;
    $classOptions = collect(explode('|', $settings['admission_class_options'] ?? 'Grade 1|Grade 2|Grade 3|Grade 4|Grade 5|Grade 6|Grade 7|Grade 8|Grade 9|Grade 10|Grade 11|Grade 12'))->map(fn ($item) => trim($item))->filter();
    $fieldGroups = [
        1 => [
            'title' => 'Student Information',
            'subtitle' => 'Personal details of the applicant',
            'icon' => '1',
            'fields' => [
                'first_name' => ['label' => 'First Name', 'type' => 'text', 'placeholder' => "Student's first name"],
                'last_name' => ['label' => 'Last Name', 'type' => 'text', 'placeholder' => "Student's last name"],
                'date_of_birth' => ['label' => 'Date of Birth', 'type' => 'date'],
                'gender' => ['label' => 'Gender', 'type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']],
                'nationality' => ['label' => 'Nationality', 'type' => 'text', 'placeholder' => 'Nepali', 'default' => 'Nepali'],
                'religion' => ['label' => 'Religion', 'type' => 'text', 'optional' => true],
                'address' => ['label' => 'Permanent Address', 'type' => 'text', 'wide' => true, 'placeholder' => 'Full residential address'],
            ],
        ],
        2 => [
            'title' => 'Guardian Information',
            'subtitle' => 'Parent or legal guardian details',
            'icon' => '2',
            'fields' => [
                'parent_name' => ['label' => 'Parent / Guardian Name', 'type' => 'text'],
                'relationship' => ['label' => 'Relationship', 'type' => 'select', 'options' => ['Father' => 'Father', 'Mother' => 'Mother', 'Guardian' => 'Guardian']],
                'parent_email' => ['label' => 'Email Address', 'type' => 'email'],
                'parent_phone' => ['label' => 'Phone Number', 'type' => 'text'],
                'occupation' => ['label' => 'Occupation', 'type' => 'text'],
                'annual_income' => ['label' => 'Annual Income (NRS)', 'type' => 'text'],
            ],
        ],
        3 => [
            'title' => 'Academic Details',
            'subtitle' => 'Previous education and class applying for',
            'icon' => '3',
            'fields' => [
                'applying_for_class' => ['label' => 'Class Applying For', 'type' => 'select', 'wide' => true, 'options' => $classOptions->mapWithKeys(fn ($option) => [$option => $option])->all()],
                'previous_school' => ['label' => 'Previous School', 'type' => 'text'],
                'last_class' => ['label' => 'Last Class / Grade', 'type' => 'text'],
                'message' => ['label' => 'Additional Message', 'type' => 'textarea', 'wide' => true, 'optional' => true, 'placeholder' => 'Any special requirements or questions...'],
            ],
        ],
    ];
@endphp
@section('title', ($hero?->meta_title ?? $opt['page_title'] ?? 'Admissions') . ' - ' . ($settings['school_name'] ?? ''))
@section('meta_description', $hero?->meta_description ?? $opt['meta_description'] ?? '')

@push('styles')
<style>
    .admission-classic{background:#faf8f1;padding:70px 0 120px;color:#0d1b2e}
    .admission-classic-head{text-align:center;width:min(1120px,calc(100% - 44px));margin:0 auto 54px}
    .admission-classic-head .kicker{display:inline-flex;align-items:center;gap:12px;color:#c9a227;text-transform:uppercase;letter-spacing:.22em;font-weight:800;font-size:13px}.admission-classic-head .kicker:before,.admission-classic-head .kicker:after{content:"";width:38px;height:2px;background:#c9a227}
    .admission-classic-head h1{font-family:var(--font-display,serif);font-size:clamp(46px,6vw,78px);font-weight:500;line-height:.98;margin:18px 0;color:#0d1b2e}
    .admission-classic-head p{font-size:19px;line-height:1.7;color:#8b97a8;margin:0}
    .admission-classic-card{width:min(1040px,calc(100% - 44px));margin:0 auto;background:#fff;border:1px solid #eceef2;border-radius:26px;box-shadow:0 18px 48px rgba(13,27,46,.08);overflow:hidden}
    .admission-classic-steps{display:grid;grid-template-columns:repeat(3,1fr);border-bottom:3px solid #eef0f4}
    .admission-classic-step{position:relative;display:grid;place-items:center;gap:12px;padding:26px 16px;color:#98a2b3;font-weight:800;background:#fff;border:0;cursor:pointer}
    .admission-classic-step:after{content:"";position:absolute;left:0;right:0;bottom:-3px;height:3px;background:transparent}.admission-classic-step.is-active{color:#0d1b2e}.admission-classic-step.is-active:after{background:#0d1b2e}
    .classic-step-dot{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:#f0f2f5;color:#98a2b3;font-weight:900}.admission-classic-step.is-active .classic-step-dot{background:#0d1b2e;color:#fff}.admission-classic-step.is-complete .classic-step-dot{background:#c9a227;color:#0d1b2e}
    .admission-classic-body{padding:58px}.admission-classic-pane{display:none}.admission-classic-pane.is-active{display:block}
    .admission-section-title{display:flex;align-items:center;gap:18px;background:#f7f7f8;border:1px solid #e7e9ee;border-radius:18px;padding:18px 22px;margin-bottom:34px}
    .admission-section-title span{width:52px;height:52px;border-radius:14px;background:#0d1b2e;color:#fff;display:grid;place-items:center;font-weight:900}
    .admission-section-title h2{font-family:var(--font-display,serif);font-size:25px;line-height:1.1;margin:0;color:#0d1b2e}.admission-section-title p{margin:6px 0 0;color:#9aa3b2;font-size:17px}
    .admission-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px 28px}.admission-full{grid-column:1/-1}
    .admission-field label{display:block;margin-bottom:10px;color:#718097;font-size:13px;font-weight:900;letter-spacing:.14em;text-transform:uppercase}.admission-field label .req{color:#ef6461}.admission-field label .optional{opacity:.35}
    .admission-field input,.admission-field select,.admission-field textarea{width:100%;height:64px;border:2px solid #e3e5e9;border-radius:15px;background:#fff;color:#0d1b2e;padding:0 20px;font:600 18px var(--font-body,sans-serif);outline:none}
    .admission-field textarea{height:145px;padding-top:18px;resize:vertical}.admission-field input:focus,.admission-field select:focus,.admission-field textarea:focus{border-color:#0d1b2e;box-shadow:0 0 0 4px rgba(13,27,46,.06)}
    .admission-actions{display:flex;justify-content:space-between;gap:18px;margin-top:46px}.admission-actions .ghost,.admission-actions .next,.admission-actions .submit{border-radius:14px;border:2px solid #dfe2e7;background:#fff;color:#718097;font-weight:900;font-size:17px;padding:18px 32px;cursor:pointer}
    .admission-actions .next{margin-left:auto;background:#0d1b2e;border-color:#0d1b2e;color:#fff;min-width:280px}.admission-actions .submit{margin-left:auto;background:#079c68;border-color:#079c68;color:#fff;min-width:290px;box-shadow:0 20px 38px rgba(7,156,104,.16)}
    @media(max-width:760px){.admission-classic{padding:45px 0 80px}.admission-classic-body{padding:30px 20px}.admission-grid,.admission-classic-steps{grid-template-columns:1fr}.admission-classic-step{padding:18px}.admission-actions{display:grid}.admission-actions .next,.admission-actions .submit{min-width:0;width:100%}}
</style>
@endpush

@section('content')
    @include('tenant.website.templates.website.partials.page-hero', [
        'hero' => $hero ?? null,
        'fallback' => [
            'heading' => $adm['title'] ?? 'Make An Online Admission',
            'subheading' => $adm['description'] ?? '',
            'badge' => 'Online Admission',
        ],
    ])

    <section class="admission-classic">
        <div class="admission-classic-head">
            <div class="kicker">Apply Now</div>
            <h1>Online Application Form</h1>
            <p>{{ $settings['admission_intro'] ?? 'Complete this form to apply for admission. Our admissions team will contact you within 2-3 working days.' }}</p>
        </div>

        @if(session('success'))
            <div style="width:min(1040px,calc(100% - 44px));margin:0 auto 24px;padding:16px 20px;border-radius:16px;background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0;font-weight:800;">{{ session('success') }}</div>
        @endif

        <form class="admission-classic-card" method="POST" action="{{ route('admissions.store') }}" data-admission-form novalidate>
            @csrf
            <div class="admission-classic-steps">
                <button class="admission-classic-step is-active" type="button" data-step-target="1"><span class="classic-step-dot">1</span>Student Info</button>
                <button class="admission-classic-step" type="button" data-step-target="2"><span class="classic-step-dot">2</span>Guardian Info</button>
                <button class="admission-classic-step" type="button" data-step-target="3"><span class="classic-step-dot">3</span>Academic Details</button>
            </div>

            <div class="admission-classic-body">
                @foreach($fieldGroups as $step => $group)
                    <div class="admission-classic-pane {{ $step === 1 ? 'is-active' : '' }}" data-step-pane="{{ $step }}">
                        <div class="admission-section-title"><span>{{ $group['icon'] }}</span><div><h2>{{ $group['title'] }}</h2><p>{{ $group['subtitle'] }}</p></div></div>
                        <div class="admission-grid">
                            @foreach($group['fields'] as $name => $field)
                                @continue(!in_array($name, $visibleFields, true))
                                @php $isRequired = in_array($name, $requiredFields, true); @endphp
                                <div class="admission-field {{ !empty($field['wide']) ? 'admission-full' : '' }}">
                                    <label>{{ $field['label'] }} @if($isRequired)<span class="req">*</span>@elseif(!empty($field['optional']))<span class="optional">(Optional)</span>@endif</label>
                                    @if($field['type'] === 'select')
                                        <select name="{{ $name }}" {{ $isRequired ? 'required' : '' }}>
                                            <option value="">Select...</option>
                                            @foreach($field['options'] as $value => $label)
                                                <option value="{{ $value }}" {{ old($name) == $value ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($field['type'] === 'textarea')
                                        <textarea name="{{ $name }}" {{ $isRequired ? 'required' : '' }} placeholder="{{ $field['placeholder'] ?? '' }}">{{ old($name) }}</textarea>
                                    @else
                                        <input type="{{ $field['type'] }}" name="{{ $name }}" value="{{ old($name, $field['default'] ?? '') }}" {{ $isRequired ? 'required' : '' }} placeholder="{{ $field['placeholder'] ?? '' }}">
                                    @endif
                                    @error($name)<p style="color:#ef4444;font-weight:700;margin:8px 0 0;">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                        <div class="admission-actions">
                            @if($step > 1)<button class="ghost" type="button" data-prev-step>Back</button>@endif
                            @if($step < 3)
                                <button class="next" type="button" data-next-step>Next: {{ $fieldGroups[$step + 1]['title'] }} -></button>
                            @else
                                <button class="submit" type="submit">Submit Application</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-admission-form]');
    if (!form) return;
    let current = 1;
    const pane = step => form.querySelector(`[data-step-pane="${step}"]`);
    const invalidInStep = step => [...pane(step).querySelectorAll('input, select, textarea')].find(field => !field.checkValidity());
    const showStep = step => {
        current = Math.max(1, Math.min(3, step));
        form.querySelectorAll('[data-step-pane]').forEach(item => item.classList.toggle('is-active', Number(item.dataset.stepPane) === current));
        form.querySelectorAll('[data-step-target]').forEach(tab => {
            const value = Number(tab.dataset.stepTarget);
            tab.classList.toggle('is-active', value === current);
            tab.classList.toggle('is-complete', value < current);
            tab.querySelector('.classic-step-dot').textContent = value < current ? '✓' : value;
        });
    };
    const validateStep = step => {
        const invalid = invalidInStep(step);
        if (invalid) {
            showStep(step);
            setTimeout(() => invalid.reportValidity(), 40);
            return false;
        }
        return true;
    };
    form.querySelectorAll('[data-next-step]').forEach(button => button.addEventListener('click', () => validateStep(current) && showStep(current + 1)));
    form.querySelectorAll('[data-prev-step]').forEach(button => button.addEventListener('click', () => showStep(current - 1)));
    form.querySelectorAll('[data-step-target]').forEach(button => button.addEventListener('click', () => {
        const target = Number(button.dataset.stepTarget);
        if (target <= current || validateStep(current)) showStep(target);
    }));
    form.addEventListener('submit', event => {
        for (let step = 1; step <= 3; step++) {
            if (!validateStep(step)) {
                event.preventDefault();
                return;
            }
        }
    });
});
</script>
@endpush
