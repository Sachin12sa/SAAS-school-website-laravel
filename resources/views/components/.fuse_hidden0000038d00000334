@props([
    'exportUrl' => null,
    'print' => true,
])

@php
    $query = request()->except('format');
    $separator = str_contains($exportUrl ?? '', '?') ? '&' : '?';
    $queryString = $query ? '&' . http_build_query($query) : '';
@endphp

@if($exportUrl)
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ $exportUrl }}{{ $separator }}format=csv{{ $queryString }}"
            class="btn btn-sm btn-outline-success px-3" title="Export CSV">
            <i class="bi bi-filetype-csv me-1"></i>CSV
        </a>
        <a href="{{ $exportUrl }}{{ $separator }}format=excel{{ $queryString }}"
            class="btn btn-sm btn-outline-primary px-3" title="Export Excel">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel
        </a>
        <a href="{{ $exportUrl }}{{ $separator }}format=pdf{{ $queryString }}"
            class="btn btn-sm btn-outline-danger px-3" title="Export PDF">
            <i class="bi bi-file-earmark-pdf me-1"></i>PDF
        </a>
        @if($print)
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary px-3" title="Print">
                <i class="bi bi-printer me-1"></i>Print
            </button>
        @endif
    </div>
@endif
