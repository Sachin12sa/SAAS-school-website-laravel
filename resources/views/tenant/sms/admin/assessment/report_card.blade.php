@php
    $t = $template;
    $isLandscape = $t->page_layout === 'a4_landscape';
    $photoRadius = match ($t->photo_style) { 'circle' => '50%', 'rounded' => '8px', default => '0' };
    $bg = $t->background_image ? url(\Illuminate\Support\Facades\Storage::url($t->background_image)) : null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $assessment->name }} — Report Cards</title>
    <style>
        @page { size: A4 {{ $isLandscape ? 'landscape' : 'portrait' }}; margin: 0; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: "DejaVu Sans", Arial, sans-serif; color:var(--as-text); background:var(--as-border-soft); }

        .card {
            position: relative;
            width: {{ $isLandscape ? '297mm' : '210mm' }};
            min-height: {{ $isLandscape ? '210mm' : '297mm' }};
            margin: 10mm auto;
            background: var(--as-card);
            padding: {{ $t->top_space }}px {{ $t->right_space }}px {{ $t->bottom_space }}px {{ $t->left_space }}px;
            page-break-after: always;
            overflow: hidden;
        }
        .card:last-child { page-break-after: auto; }

        @if ($bg)
        /* Behind the content, never over it — a watermark must not make the
           marks harder to read. */
        .card::before {
            content:''; position:absolute; inset:0;
            background:url('{{ $bg }}') center/cover no-repeat;
            opacity:.10; z-index:0;
        }
        @endif
        .card > * { position: relative; z-index: 1; }

        .rc-photo img { width:{{ $t->photo_size }}px; height:{{ $t->photo_size }}px;
                        object-fit:cover; border-radius:{{ $photoRadius }}; border:1px solid var(--as-border); }

        table.marks { width:100%; border-collapse:collapse; margin:14px 0; font-size:12px; }
        table.marks th, table.marks td { border:1px solid var(--as-muted); padding:5px 7px; }
        table.marks th { background:var(--as-border-soft); text-transform:uppercase; font-size:10px; letter-spacing:.04em; }
        table.marks td.num { text-align:center; }
        .muted { color:var(--as-muted); }

        .summary { width:100%; border-collapse:collapse; font-size:12px; margin-top:6px; }
        .summary td { border:1px solid var(--as-muted); padding:5px 8px; }
        .summary td.k { background:var(--as-sunken); font-weight:600; width:22%; }

        .provisional {
            border:1px dashed var(--as-warn); background:var(--as-warn-bg); color:var(--as-warn);
            padding:6px 10px; font-size:11px; margin-bottom:10px; text-align:center;
        }
        .foot { margin-top:18px; font-size:11px; }

        @media print {
            body { background:var(--as-card); }
            .card { margin:0; box-shadow:none; }
            .no-print { display:none !important; }
        }
        .no-print { text-align:center; margin:12px; }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()" style="padding:8px 18px;font-size:14px;cursor:pointer;">Print</button>
</div>

@forelse ($cards as $card)
    @php $row = $card['row']; @endphp
    <div class="card">

        {{-- A card printed before publication is clearly marked. Without this a
             draft could be handed out and treated as the school's word. --}}
        @unless ($final)
            <div class="provisional">
                PROVISIONAL — these results are not published yet and may still change.
            </div>
        @endunless

        {!! $card['headerHtml'] !!}

        <table class="marks">
            <thead>
                <tr>
                    <th style="width:38%">Subject</th>
                    <th class="num">Full</th>
                    <th class="num">Obtained</th>
                    <th class="num">%</th>
                    <th class="num">Grade</th>
                    <th class="num">Result</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($row['subjects'] as $subject)
                    <tr>
                        <td>{{ $subject['name'] }}</td>
                        <td class="num">{{ $subject['full_marks'] }}</td>
                        <td class="num">
                            {{-- Absent and exempt have no mark. A dash is the
                                 truth; a zero is a score they did not get. --}}
                            @if ($subject['obtained'] === null)
                                <span class="muted">—</span>
                            @else
                                {{ $subject['obtained'] }}
                            @endif
                        </td>
                        <td class="num">
                            {{ $subject['percentage'] !== null ? number_format((float) $subject['percentage'], 1) : '—' }}
                        </td>
                        <td class="num">{{ $subject['grade'] ?? '—' }}</td>
                        <td class="num">
                            @if (($subject['status'] ?? null) === 'absent')  Absent
                            @elseif (($subject['status'] ?? null) === 'exempt') Exempt
                            @elseif (($subject['is_pass'] ?? null) === true)  Pass
                            @elseif (($subject['is_pass'] ?? null) === false) Fail
                            @else <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="summary">
            <tr>
                <td class="k">Total</td>
                <td>{{ $row['total_obtained'] }} / {{ $row['total_full_marks'] }}</td>
                <td class="k">Percentage</td>
                <td>{{ $row['percentage'] !== null ? number_format((float) $row['percentage'], 2).'%' : '—' }}</td>
            </tr>
            <tr>
                <td class="k">Grade</td>
                <td>{{ $row['grade'] ?? '—' }}</td>
                {{-- GPA and rank appear only where the school produced them.
                     Printing "0.00" or "—th" would be inventing a figure. --}}
                <td class="k">{{ $row['gpa'] !== null ? 'GPA' : 'Rank' }}</td>
                <td>
                    @if ($row['gpa'] !== null)
                        {{ number_format((float) $row['gpa'], 2) }}
                    @elseif ($row['rank'] !== null)
                        {{ $row['rank'] }}
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="k">Result</td>
                <td colspan="3">
                    @if (($row['is_pass'] ?? null) === true)   <strong>PASS</strong>
                    @elseif (($row['is_pass'] ?? null) === false) <strong>FAIL</strong>
                    @else <span class="muted">Marks recorded — this assessment has no pass/fail</span>
                    @endif
                </td>
            </tr>
        </table>

        <div class="foot">{!! $card['footerHtml'] !!}</div>
    </div>
@empty
    <div class="card"><p style="text-align:center;padding:40px;">No results to print.</p></div>
@endforelse

</body>
</html>
