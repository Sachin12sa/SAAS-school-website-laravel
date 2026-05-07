@extends('tenant.website.templates.website2.layout')
@section('title', 'Admissions - ' . ($settings['school_name'] ?? tenant('name')))

@php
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
            'icon' => '♙',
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
            'icon' => '♧',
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
            'icon' => '♢',
            'fields' => [
                'applying_for_class' => ['label' => 'Class Applying For', 'type' => 'select', 'wide' => true, 'options' => $classOptions->mapWithKeys(fn ($option) => [$option => $option])->all()],
                'previous_school' => ['label' => 'Previous School', 'type' => 'text'],
                'last_class' => ['label' => 'Last Class / Grade', 'type' => 'text'],
                'message' => ['label' => 'Additional Message', 'type' => 'textarea', 'wide' => true, 'optional' => true, 'placeholder' => 'Any special requirements or questions...'],
            ],
        ],
    ];
@endphp

@push('styles')
<style>
    .admission-plus-wrap{position:relative;overflow:hidden;min-height:100vh;background:radial-gradient(circle at 15% 0%,hsl(var(--plus-cyan)/.16),transparent 28%),radial-gradient(circle at 80% 8%,hsl(var(--plus-violet)/.22),transparent 30%),hsl(var(--plus-abyss));color:hsl(var(--plus-mist));padding:190px 0 170px}
    .admission-plus-wrap:before{content:"";position:absolute;inset:0;pointer-events:none;background-image:radial-gradient(2px 2px at 18% 30%,hsl(var(--plus-cyan)/.65),transparent),radial-gradient(1px 1px at 72% 18%,hsl(var(--plus-mist)/.45),transparent),radial-gradient(1.5px 1.5px at 63% 73%,hsl(var(--plus-emerald)/.55),transparent);background-size:620px 620px;animation:plus-drift 42s linear infinite}
    .admission-plus-head{position:relative;text-align:center;width:min(1120px,calc(100% - 44px));margin:0 auto 72px}
    .admission-plus-head .plus-kicker{color:hsl(var(--plus-gold));}.admission-plus-head .plus-kicker:before{background:hsl(var(--plus-gold))}
    .admission-plus-head h1{font:300 clamp(58px,8vw,110px)/.9 var(--font-display);letter-spacing:-.03em;margin:18px 0 24px;color:hsl(var(--plus-mist))}
    .admission-plus-head p{font-size:21px;line-height:1.7;color:hsl(var(--plus-mist)/.62);margin:0}
    .admission-card{position:relative;width:min(1040px,calc(100% - 44px));margin:0 auto;background:#fff;color:#0d1b2e;border:1px solid hsl(var(--plus-cyan)/.16);border-radius:28px;box-shadow:0 28px 110px -54px hsl(var(--plus-cyan)/.75);overflow:hidden}
    .admission-steps{display:grid;grid-template-columns:repeat(3,1fr);border-bottom:3px solid #eef0f4}
    .admission-step-tab{position:relative;display:grid;place-items:center;gap:12px;padding:28px 16px;color:#98a2b3;font-weight:800;background:#fff;border:0;cursor:pointer}
    .admission-step-tab:after{content:"";position:absolute;left:0;right:0;bottom:-3px;height:3px;background:transparent}.admission-step-tab.is-active{color:#0d1b2e}.admission-step-tab.is-active:after{background:#0d1b2e}
    .step-dot{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:#f0f2f5;color:#98a2b3;font-weight:900}.admission-step-tab.is-active .step-dot{background:#0d1b2e;color:#fff}.admission-step-tab.is-complete .step-dot{background:#d4a91f;color:#0d1b2e}
    .admission-body{padding:62px 58px}.admission-pane{display:none}.admission-pane.is-active{display:block}
    .admission-section-title{display:flex;align-items:center;gap:18px;background:#f7f7f8;border:1px solid #e7e9ee;border-radius:18px;padding:18px 22px;margin-bottom:34px}
    .admission-section-title span{width:52px;height:52px;border-radius:14px;background:#0d1b2e;color:#fff;display:grid;place-items:center;font-size:22px}
    .admission-section-title h2{font:500 23px/1.1 var(--font-display);margin:0;color:#0d1b2e}.admission-section-title p{margin:6px 0 0;color:#9aa3b2;font-size:18px}
    .admission-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px 30px}.admission-full{grid-column:1/-1}
    .admission-field label{display:block;margin-bottom:11px;color:#718097;font-size:13px;font-weight:900;letter-spacing:.16em;text-transform:uppercase}.admission-field label .req{color:#ef6461}.admission-field label .optional{opacity:.35}
    .admission-field input,.admission-field select,.admission-field textarea{width:100%;height:68px;border:2px solid #e3e5e9;border-radius:16px;background:#fff;color:#0d1b2e;padding:0 22px;font:500 20px var(--font-body);outline:none}
    .admission-field textarea{height:150px;padding-top:18px;resize:vertical}.admission-field input:focus,.admission-field select:focus,.admission-field textarea:focus{border-color:#0d1b2e;box-shadow:0 0 0 4px rgba(13,27,46,.06)}
    .admission-actions{display:flex;justify-content:space-between;gap:18px;margin-top:48px}.admission-actions .ghost,.admission-actions .next,.admission-actions .submit{border-radius:14px;border:2px solid #dfe2e7;background:#fff;color:#718097;font-weight:900;font-size:18px;padding:20px 34px;cursor:pointer}
    .admission-actions .next{margin-left:auto;background:#0d1b2e;border-color:#0d1b2e;color:#fff;min-width:290px}.admission-actions .submit{margin-left:auto;background:#079c68;border-color:#079c68;color:#fff;min-width:300px;box-shadow:0 20px 38px rgba(7,156,104,.18)}
    @media(max-width:760px){.admission-plus-wrap{padding:120px 0 90px}.admission-body{padding:32px 20px}.admission-grid,.admission-steps{grid-template-columns:1fr}.admission-step-tab{padding:18px}.admission-actions{display:grid}.admission-actions .next,.admission-actions .submit{min-width:0;width:100%}}
</style>
@endpush

@section('content')
    <section class="admission-plus-wrap">
        <div class="admission-plus-head reveal">
            <div class="plus-kicker">Apply Now</div>
            <h1>Online Application Form</h1>
            <p>{{ $settings['admission_intro'] ?? 'Complete this form to apply for admission. Our admissions team will contact you within 2-3 working days.' }}</p>
        </div>

        <form class="admission-card reveal" method="POST" action="{{ route('admissions.store') }}" data-admission-form novalidate>
            @csrf
            <div class="admission-steps">
                <button class="admission-step-tab is-active" type="button" data-step-target="1"><span class="step-dot">1</span>Student Info</button>
                <button class="admission-step-tab" type="button" data-step-target="2"><span class="step-dot">2</span>Guardian Info</button>
                <button class="admission-step-tab" type="button" data-step-target="3"><span class="step-dot">3</span>Academic Details</button>
            </div>

            <div class="admission-body">
                @foreach($fieldGroups as $step => $group)
                    <div class="admission-pane {{ $step === 1 ? 'is-active' : '' }}" data-step-pane="{{ $step }}">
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
            tab.querySelector('.step-dot').textContent = value < current ? '✓' : value;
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
