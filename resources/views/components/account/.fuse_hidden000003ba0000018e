@props([
    'name',
    'title',
    'description' => '',
    'checked' => false,
])

<label class="setting-toggle">
    <span>
        <strong>{{ $title }}</strong>
        @if ($description)
            <span class="d-block small text-muted">{{ $description }}</span>
        @endif
    </span>
    <input type="checkbox" class="form-check-input" name="{{ $name }}" value="true" @checked($checked)>
</label>
