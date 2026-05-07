@props(['name', 'label' => '', 'value' => null, 'required' => false, 'placeholder' => '', 'rows' => 3])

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

    {{-- Textarea Field --}}
    <textarea name="{{ $name }}" id="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
        {{ $required ? 'required' : '' }} {{-- $attributes->merge safely combines default classes with any custom classes you pass in --}}
        {{ $attributes->merge([
            'class' => 'form-control ' . ($errors->has($name) ? 'is-invalid border-danger' : 'shadow-sm'),
        ]) }}>{{ old($name, $value) }}</textarea>

    {{-- Error Message --}}
    @error($name)
        <div class="invalid-feedback d-block fw-medium small mt-1">
            <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
        </div>
    @enderror
</div>
