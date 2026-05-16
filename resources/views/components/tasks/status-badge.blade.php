@props(['date' => null, 'status' => null])

@php
    $deadline = $date ? \Carbon\Carbon::parse($date)->endOfDay() : null;
    $now = \Carbon\Carbon::now();
    $isOverdue = $deadline && $now->gt($deadline);
    $daysLeft = $deadline ? $now->diffInDays($deadline, false) : null;
    $label = $status ? ucfirst(str_replace('_', ' ', $status)) : ($isOverdue ? 'Overdue' : (($daysLeft !== null && $daysLeft <= 3) ? 'Due Soon' : 'Active'));
    $class = match (true) {
        in_array($status, ['reviewed', 'accepted', 'completed'], true) => 'bg-success',
        in_array($status, ['needs_revision', 'pending'], true) => 'bg-warning text-dark',
        $status === 'incomplete' => 'bg-danger',
        $isOverdue => 'bg-danger',
        $daysLeft !== null && $daysLeft <= 3 => 'bg-warning text-dark',
        default => 'bg-success',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge rounded-pill px-3 py-2 ' . $class]) }}>
    {{ $label }}
</span>
