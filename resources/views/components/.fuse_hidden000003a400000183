@props([
    'name',
    'label' => '',
    'options' => [],
    'selected' => null,
    'placeholder' => '-- Select --',
    'required' => false,
    'optionValue' => 'id',
    'optionLabel' => 'name',
])

@php $current = old($name, $selected); @endphp

<div class="mb-3">
    {{-- Label --}}
    @if ($label)
        <label for="{{ $name }}" class="form-label fw-semibold small text-secondary mb-1">
            {{ $label }}
            @if ($required)
                <span class="text-danger ms-1">*</span>
            @endif
        </label>
    @endif

    {{-- Select Field --}}
    <select name="{{ $name }}" id="{{ $name }}" {{ $required ? 'required' : '' }}
        {{ $attributes->merge([
            'class' => 'form-select ' . ($errors->has($name) ? 'is-invalid border-danger' : 'shadow-sm'),
        ]) }}>
        <option value="" {{ blank($current) ? 'selected' : '' }} disabled>{{ $placeholder }}</option>

        @foreach ($options as $key => $option)
            @php
                // Logical check to determine value and label
                if (is_array($option)) {
                    $value = $option[$optionValue] ?? ($option[$optionLabel] ?? $key);
                    $labelText = $option[$optionLabel] ?? ($option[$optionValue] ?? $option);
                } elseif (is_object($option)) {
                    $value = $option->{$optionValue} ?? $key;
                    $labelText = $option->{$optionLabel} ?? ($option->{$optionValue} ?? 'Unknown');
                } else {
                    $value = $key;
                    $labelText = $option;
                }
            @endphp

            <option value="{{ $value }}" {{ (string) $current === (string) $value ? 'selected' : '' }}>
                {{ $labelText }}
            </option>
        @endforeach
    </select>

    {{-- Error Message --}}
    @error($name)
        <div class="invalid-feedback d-block fw-medium small mt-1">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
        </div>
    @enderror
</div>
