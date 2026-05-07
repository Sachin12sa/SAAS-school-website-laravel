@props(['type'])

@php
    $meta = \App\Models\StudentAttendanceModel::typeMeta((int) $type);
@endphp

<span class="badge rounded-pill bg-{{ $meta['color'] }} bg-opacity-10 text-{{ $meta['color'] }} px-3 py-1"
    style="font-size:.75rem;">
    <i class="bi {{ $meta['icon'] }} me-1" style="font-size:.75rem;vertical-align:middle;"></i>
    {{ $meta['label'] }}
</span>
