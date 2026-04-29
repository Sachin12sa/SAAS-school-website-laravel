@props(['file' => null, 'label' => 'View'])

@if ($file)
    <div class="d-flex gap-1 flex-wrap">
        <a href="{{ asset('upload/homework/' . $file) }}" target="_blank" class="btn btn-sm btn-outline-success">
            <i class="bi bi-eye me-1"></i>{{ $label }}
        </a>
        <a href="{{ asset('upload/homework/' . $file) }}" download class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-download"></i>
        </a>
    </div>
@else
    <span class="badge bg-secondary-subtle text-secondary">No file</span>
@endif
