@php
    $teacherName = $teacher ? trim($teacher->name.' '.($teacher->last_name ?? '')) : 'Teacher';

    $palette = [
        ['#e0f2fe', '#0369a1'], ['#dcfce7', '#15803d'], ['#fef3c7', '#b45309'],
        ['#fae8ff', '#a21caf'], ['#ffe4e6', '#be123c'], ['#e0e7ff', '#4338ca'],
        ['#d1fae5', '#047857'], ['#fee2e2', '#b91c1c'], ['#ede9fe', '#6d28d9'],
        ['#cffafe', '#0e7490'],
    ];
    $colorFor = function ($name) use ($palette) {
        if (! $name) return ['#f1f5f9', '#475569'];
        return $palette[abs(crc32($name)) % count($palette)];
    };
    $fmt = fn ($hm) => \Carbon\Carbon::createFromFormat('H:i', $hm)->format('h:i A');

    $mins = $summary['minutes'] ?? 0;
    $hoursLabel = intdiv($mins, 60).'h'.($mins % 60 ? ' '.($mins % 60).'m' : '');
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { margin: 0; color: #111827; }
    .head { border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 10px; }
    .school { font-size: 16px; font-weight: bold; color: #1d4ed8; }
    .title { font-size: 13px; margin-top: 2px; }
    .meta { font-size: 9px; color: #6b7280; margin-top: 2px; }
    .stats { font-size: 9px; color: #374151; margin: 6px 0 10px; }
    .stats b { color: #111827; }
    table.grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.grid th, table.grid td { border: 1px solid #cbd5e1; padding: 4px; font-size: 8.5px; vertical-align: top; }
    table.grid thead th { background: #f1f5f9; text-align: center; font-size: 9px; }
    .time { background: #f8fafc; text-align: center; font-weight: bold; white-space: nowrap; width: 70px; }
    .chip { border-radius: 5px; padding: 3px 4px; }
    .chip .s { font-weight: bold; }
    .chip .m { font-size: 7.5px; }
    .free { color: #cbd5e1; text-align: center; }
</style>
</head>
<body>
    <div class="head">
        <div class="school">{{ $school }}</div>
        <div class="title">Teacher Timetable — {{ $teacherName }}</div>
        <div class="meta">Generated {{ $date }}</div>
    </div>

    <div class="stats">
        <b>{{ $summary['periods'] }}</b> periods/week &nbsp;·&nbsp;
        <b>{{ $hoursLabel }}</b> teaching time &nbsp;·&nbsp;
        <b>{{ $summary['subjects'] }}</b> subjects &nbsp;·&nbsp;
        <b>{{ $summary['classes'] }}</b> classes &nbsp;·&nbsp;
        busiest day: <b>{{ $summary['busiest_day'] ?? '—' }}</b>
    </div>

    @if(($summary['periods'] ?? 0) === 0)
        <p style="font-size:11px;color:#6b7280;">No periods scheduled for this teacher.</p>
    @else
        <table class="grid">
            <thead>
                <tr>
                    <th class="time">Time</th>
                    @foreach($weeks as $week)
                        <th>{{ $week->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($timeRows as $row)
                    <tr>
                        <td class="time">{{ $fmt($row['start']) }}<br>{{ $fmt($row['end']) }}</td>
                        @foreach($weeks as $week)
                            @php $cellSlots = $grid[$row['key']][$week->id] ?? []; @endphp
                            <td>
                                @forelse($cellSlots as $slot)
                                    @php [$bg, $fg] = $colorFor($slot->subject_name); @endphp
                                    <div class="chip" style="background:{{ $bg }};color:{{ $fg }};">
                                        <div class="s">{{ $slot->subject_name }}</div>
                                        <div class="m">{{ $slot->class_name }}{{ $slot->section_name ? ' · Sec '.$slot->section_name : '' }}{{ $slot->room_number ? ' · '.$slot->room_number : '' }}</div>
                                    </div>
                                @empty
                                    <div class="free">—</div>
                                @endforelse
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
