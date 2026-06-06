@props(['paginator'])

@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $start = max(1, $current - 2);
    $end = min($last, $current + 2);

    if ($current <= 3) {
        $end = min($last, 5);
    }

    if ($current >= $last - 2) {
        $start = max(1, $last - 4);
    }

    $buttonStyle = 'min-width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none;background:#111118;font-size:12px;font-weight:600';
    $disabledStyle = 'min-width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid rgba(255,255,255,.05);color:#56566a;background:rgba(255,255,255,.03);font-size:12px;font-weight:600';
    $activeStyle = 'min-width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid rgba(0,212,160,.35);color:#071311;background:#00d4a0;font-size:12px;font-weight:800';
@endphp

@if($paginator->hasPages())
    <nav class="mt-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3" aria-label="Pagination">
        <div class="text-xs font-mono" style="color:#8b8ba0">
            Showing {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($paginator->onFirstPage())
                <span style="{{ $disabledStyle }}">Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" style="{{ $buttonStyle }}">Prev</a>
            @endif

            @if($start > 1)
                <a href="{{ $paginator->url(1) }}" style="{{ $buttonStyle }}">1</a>
                @if($start > 2)
                    <span style="{{ $disabledStyle }}">...</span>
                @endif
            @endif

            @for($page = $start; $page <= $end; $page++)
                @if($page === $current)
                    <span aria-current="page" style="{{ $activeStyle }}">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" style="{{ $buttonStyle }}">{{ $page }}</a>
                @endif
            @endfor

            @if($end < $last)
                @if($end < $last - 1)
                    <span style="{{ $disabledStyle }}">...</span>
                @endif
                <a href="{{ $paginator->url($last) }}" style="{{ $buttonStyle }}">{{ $last }}</a>
            @endif

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" style="{{ $buttonStyle }}">Next</a>
            @else
                <span style="{{ $disabledStyle }}">Next</span>
            @endif
        </div>
    </nav>
@endif
