@props(['label', 'required' => false])

<div {{ $attributes }}>
    <label class="form-label fw-semibold small">
        {{ $label }}
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    {{ $slot }}
</div>
