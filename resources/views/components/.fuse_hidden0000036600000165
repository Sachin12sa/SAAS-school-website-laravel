@props(['value', 'map' => []])

@php
    $defaults = [
        1 => ['label' => 'Active', 'bg' => '#E1F5EE', 'color' => '#085041'],
        0 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
        'paid' => ['label' => 'Paid', 'bg' => '#E1F5EE', 'color' => '#085041'],
        'unpaid' => ['label' => 'Unpaid', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
        'partial' => ['label' => 'Partial', 'bg' => '#FAEEDA', 'color' => '#633806'],
        'present' => ['label' => 'Present', 'bg' => '#E1F5EE', 'color' => '#085041'],
        'absent' => ['label' => 'Absent', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
        'late' => ['label' => 'Late', 'bg' => '#FAEEDA', 'color' => '#633806'],
        'issued' => ['label' => 'Issued', 'bg' => '#E6F1FB', 'color' => '#185FA5'],
        'returned' => ['label' => 'Returned', 'bg' => '#EAF3DE', 'color' => '#3B6D11'],
    ];
    $s = array_replace($defaults, $map)[$value] ?? ['label' => $value, 'bg' => '#F1EFE8', 'color' => '#5F5E5A'];
@endphp
<span
    style="background:{{ $s['bg'] }};color:{{ $s['color'] }};font-size:11px;padding:2px 8px;border-radius:10px;font-weight:500;white-space:nowrap">
    {{ $s['label'] }}
</span>
