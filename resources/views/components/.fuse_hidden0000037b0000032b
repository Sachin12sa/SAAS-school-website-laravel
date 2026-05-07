@props([
    'title' => '', 
    'action' => '', 
    'method' => 'POST', 
    'cancelUrl' => null, 
    'enctype' => null,
    'color' => 'primary' {{-- Added a dynamic color prop --}}
])

<div class="card border-0 shadow-sm rounded-3">
    @if ($title)
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="card-title mb-0 fw-bold text-dark" style="font-size: 1.1rem;">
                <i class="bi bi-pencil-square me-2 text-{{ $color }}"></i>
                {{ $title }}
            </h5>
        </div>
    @endif

    <div class="card-body p-4">
        <form action="{{ $action }}" method="POST" {{ $enctype ? 'enctype=' . $enctype : '' }}>
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif

            {{-- The inputs will go here --}}
            <div class="row g-3">
                {{ $slot }}
            </div>

            {{-- Form Actions --}}
            <div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-{{ $color }} px-4 shadow-sm">
                    <i class="bi bi-check-lg me-1"></i> Save Changes
                </button>
                
                @if ($cancelUrl)
                    <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary px-4">
                        Cancel
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>