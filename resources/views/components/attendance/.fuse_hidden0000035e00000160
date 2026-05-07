@props(['summary' => [], 'types' => []])

@php
    $summary = array_replace([
        'total_people' => 0,
        'marked' => 0,
        'unmarked' => 0,
        'types' => [],
    ], $summary ?? []);
    $types = $types ?: \App\Models\StudentAttendanceModel::TYPES;
    $cards = [
        ['label' => 'Marked', 'count' => $summary['marked'] ?? 0, 'color' => 'primary', 'icon' => 'bi-clipboard-check-fill'],
        ['label' => 'Unmarked', 'count' => $summary['unmarked'] ?? 0, 'color' => 'secondary', 'icon' => 'bi-hourglass-split'],
    ];
    foreach ($types as $type => $meta) {
        $cards[] = [
            'label' => $meta['label'],
            'count' => $summary['types'][$type] ?? 0,
            'color' => $meta['color'],
            'icon' => $meta['icon'],
        ];
    }
@endphp

<div class="row g-3 mb-4" id="attendanceSummaryCards">
    @foreach ($cards as $card)
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 py-3">
                    <div class="rounded-3 bg-{{ $card['color'] }} bg-opacity-10 text-{{ $card['color'] }} d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:42px;height:42px;font-size:1.1rem;">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-5 text-dark lh-1" data-summary-label="{{ $card['label'] }}">
                            {{ $card['count'] }}
                        </div>
                        <div class="text-muted small mt-1">{{ $card['label'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
