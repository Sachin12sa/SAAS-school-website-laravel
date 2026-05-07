@props(['name', 'label' => '', 'type' => 'text', 'value' => null, 'required' => false, 'placeholder' => ''])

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

    {{-- Input Field --}}
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}" {{ $required ? 'required' : '' }} {{-- $attributes->merge safely combines default classes with any custom classes you pass in --}}
        {{ $attributes->merge([
            'class' => 'form-control ' . ($errors->has($name) ? 'is-invalid border-danger' : 'shadow-sm'),
        ]) }}>

    {{-- Error Message --}}
    @error($name)
        <div class="invalid-feedback d-block fw-medium small mt-1">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
        </div>
    @enderror
</div>
