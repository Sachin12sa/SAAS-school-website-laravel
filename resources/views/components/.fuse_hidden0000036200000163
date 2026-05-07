<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">

    {{-- Left --}}
    <div>
        <h1 class="h5 mb-1 fw-semibold">{{ $title }}</h1>

        @if(count($breadcrumbs))
            <nav>
                <ol class="breadcrumb mb-0 small">
                    @foreach ($breadcrumbs as $crumb)
                        @if (!$loop->last)
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}" class="text-muted text-decoration-none">
                                    {{ $crumb['label'] }}
                                </a>
                            </li>
                        @else
                            <li class="breadcrumb-item active">
                                {{ $crumb['label'] }}
                            </li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>

    {{-- Right --}}
    @if ($action)
        <a href="{{ $action }}" class="btn btn-primary btn-sm shadow-sm">
            <i class="bi {{ $actionIcon }} me-1"></i> {{ $actionText }}
        </a>
    @endif

</div>