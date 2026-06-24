@php
    $isEdit       = isset($trigger);
    $pageTitle    = $isEdit ? 'Edit Smart Trigger' : 'New Smart Trigger';
    $header_title = $isEdit ? 'Edit Smart Trigger' : 'New Smart Trigger';
    $active_menu  = 'smart_triggers';
@endphp

@extends('tenant.sms.layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-9">

            {{-- Breadcrumb --}}
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.smart-triggers.index') }}">Smart Triggers</a></li>
                    <li class="breadcrumb-item active">{{ $isEdit ? 'Edit' : 'New' }}</li>
                </ol>
            </nav>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-lightning-charge-fill text-warning me-2"></i>{{ $pageTitle }}
                    </h5>
                </div>
                <div class="card-body p-4">

                    @if($errors->any())
                    <div class="alert alert-danger py-2 mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form method="POST"
                          action="{{ $isEdit ? route('admin.smart-triggers.update', $trigger) : route('admin.smart-triggers.store') }}">
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        {{-- Trigger Name --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Trigger Name</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   placeholder="e.g. 3-day absence alert"
                                   value="{{ old('name', $trigger->name ?? '') }}" required>
                            <div class="form-text">A short label you'll recognise in the inbox.</div>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Trigger Type --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Trigger Type</label>
                            <div class="row g-2" id="type-selector">
                                @foreach($types as $typeKey => $typeInfo)
                                <div class="col-md-4">
                                    <input type="radio" class="btn-check" name="trigger_type"
                                           id="type_{{ $typeKey }}" value="{{ $typeKey }}"
                                           {{ old('trigger_type', $trigger->trigger_type ?? 'absence_streak') === $typeKey ? 'checked' : '' }}
                                           autocomplete="off">
                                    <label class="btn btn-outline-{{ $typeInfo['color'] }} w-100 text-start p-3" for="type_{{ $typeKey }}">
                                        <i class="bi {{ $typeInfo['icon'] }} d-block mb-1 fs-5"></i>
                                        <strong class="d-block">{{ $typeInfo['label'] }}</strong>
                                        <small class="text-muted">{{ $typeInfo['description'] }}</small>
                                    </label>
                                </div>
                                @endforeach
                            </div>
                            @error('trigger_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        {{-- Condition Value (dynamic based on type) --}}
                        <div class="mb-4" id="condition-section">
                            @foreach($types as $typeKey => $typeInfo)
                            <div class="condition-block" id="cond_{{ $typeKey }}"
                                 style="{{ old('trigger_type', $trigger->trigger_type ?? 'absence_streak') !== $typeKey ? 'display:none' : '' }}">
                                @if(($typeInfo['condition_field'] ?? null) !== null)
                                <label class="form-label fw-semibold">
                                    {{ $typeInfo['condition_label'] }}
                                </label>
                                <div class="d-flex align-items-center gap-3">
                                    <input type="range"
                                           class="form-range flex-grow-1 condition-slider"
                                           data-type="{{ $typeKey }}"
                                           min="{{ $typeInfo['condition_min'] }}"
                                           max="{{ $typeInfo['condition_max'] }}"
                                           value="{{ old('condition_value', $isEdit && $trigger->trigger_type === $typeKey ? $trigger->conditionValue() : $typeInfo['condition_default']) }}"
                                           id="slider_{{ $typeKey }}">
                                    <span class="badge bg-primary fs-6 px-3 py-2" id="sliderVal_{{ $typeKey }}" style="min-width:60px;text-align:center;">
                                        {{ old('condition_value', $isEdit && $trigger->trigger_type === $typeKey ? $trigger->conditionValue() : $typeInfo['condition_default']) }}{{ $typeInfo['condition_unit'] }}
                                    </span>
                                </div>
                                @else
                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0 py-2">
                                    <i class="bi bi-magic"></i>
                                    <span class="small text-muted">No threshold to set — this trigger fires automatically for every matching student.</span>
                                </div>
                                @endif
                            </div>
                            @endforeach

                            {{-- Hidden input that actually submits --}}
                            <input type="hidden" name="condition_value" id="condition_value_input"
                                   value="{{ old('condition_value', $isEdit ? $trigger->conditionValue() : 3) }}">
                        </div>

                        <div class="row g-3 mb-4">
                            {{-- Channel --}}
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Message Channel</label>
                                <select name="message_channel" class="form-select @error('message_channel') is-invalid @enderror">
                                    @foreach($channels as $val => $label)
                                    <option value="{{ $val }}" {{ old('message_channel', $trigger->message_channel ?? 'sms') === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('message_channel') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            {{-- Tone --}}
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Message Tone</label>
                                <div class="d-flex gap-2">
                                    @foreach($tones as $toneKey => $toneLabel)
                                    <div class="flex-fill">
                                        <input type="radio" class="btn-check" name="message_tone"
                                               id="tone_{{ $toneKey }}" value="{{ $toneKey }}"
                                               {{ old('message_tone', $trigger->message_tone ?? 'gentle') === $toneKey ? 'checked' : '' }}
                                               autocomplete="off">
                                        <label class="btn btn-outline-secondary w-100" for="tone_{{ $toneKey }}">
                                            {{ $toneLabel }}
                                        </label>
                                    </div>
                                    @endforeach
                                </div>
                                @error('message_tone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        {{-- Info box --}}
                        <div class="alert alert-info py-2 mb-4" role="alert">
                            <i class="bi bi-info-circle me-1"></i>
                            The AI will draft a personalised message for each student who matches this condition.
                            You review and send from the <strong>AI Inbox</strong> — nothing is sent automatically.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Save Changes' : 'Create Trigger' }}
                            </button>
                            <a href="{{ route('admin.smart-triggers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Build unit map from PHP (plain array — no .toArray() needed)
    const unitMap = {};
    @foreach($types as $k => $v)
    unitMap['{{ $k }}'] = '{{ $v['condition_unit'] }}';
    @endforeach

    function activeType() {
        const checked = document.querySelector('input[name="trigger_type"]:checked');
        return checked ? checked.value : 'absence_streak';
    }

    function showConditionBlock(type) {
        document.querySelectorAll('.condition-block').forEach(el => el.style.display = 'none');
        const block = document.getElementById('cond_' + type);
        if (block) block.style.display = '';

        // Sync the hidden input value from the active slider
        const slider = document.getElementById('slider_' + type);
        const input  = document.getElementById('condition_value_input');
        if (slider) {
            input.value = slider.value;
        } else {
            input.value = ''; // condition-less type (e.g. birthday) — nothing to submit
        }
    }

    // Type radio change
    document.querySelectorAll('input[name="trigger_type"]').forEach(radio => {
        radio.addEventListener('change', () => showConditionBlock(radio.value));
    });

    // Slider input
    document.querySelectorAll('.condition-slider').forEach(slider => {
        const type  = slider.dataset.type;
        const label = document.getElementById('sliderVal_' + type);
        const unit  = unitMap[type] || '';

        slider.addEventListener('input', () => {
            if (label) label.textContent = slider.value + unit;
            if (activeType() === type) {
                document.getElementById('condition_value_input').value = slider.value;
            }
        });
    });

    // Init
    showConditionBlock(activeType());
})();
</script>
@endpush
