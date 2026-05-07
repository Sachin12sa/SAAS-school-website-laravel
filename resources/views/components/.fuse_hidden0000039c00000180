@props(['label', 'value', 'color' => 'blue'])
@php
    $colors = [
        'blue' => '#185FA5',
        'teal' => '#0F6E56',
        'amber' => '#854F0B',
        'red' => '#A32D2D',
        'green' => '#3B6D11',
        'purple' => '#534AB7',
    ];
    $c = $colors[$color] ?? $colors['blue'];
@endphp
<div style="background:var(--color-background-secondary);border-radius:8px;padding:1rem">
    <div style="font-size:12px;color:var(--color-text-secondary);margin-bottom:4px">{{ $label }}</div>
    <div style="font-size:26px;font-weight:500;color:{{ $c }}">{{ $value }}</div>
</div>
