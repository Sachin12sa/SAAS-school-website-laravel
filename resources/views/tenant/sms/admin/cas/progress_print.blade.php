<!DOCTYPE html>
{{-- अनुसूची ४ : विद्यार्थीको समग्र प्रगति प्रतिवेदन — exact CDC 2083 format --}}
<html lang="ne">
<head>
    <meta charset="utf-8">
    <title>प्रगति प्रतिवेदन — {{ trim($student->name . ' ' . ($student->last_name ?? '')) }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Kalimati', 'Noto Sans Devanagari', 'Mukta', sans-serif; color: #111; margin: 0; padding: 28px 34px; font-size: 14px; }
        .sheet { max-width: 880px; margin: 0 auto; }
        .head { text-align: center; margin-bottom: 14px; }
        .head .school { font-size: 20px; font-weight: 700; }
        .head .addr { font-size: 12px; color: #333; }
        .head .title { font-size: 16px; font-weight: 700; margin-top: 8px; text-decoration: underline; }
        .meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px 18px; margin: 12px 0 4px; }
        .meta span { min-width: 30%; }
        .att { margin: 6px 0 12px; display: flex; flex-wrap: wrap; gap: 6px 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1.2px solid #111; padding: 6px 8px; text-align: left; vertical-align: middle; }
        th { text-align: center; font-weight: 700; }
        td.c, th.c { text-align: center; }
        .overall td { font-weight: 700; }
        .signs { display: flex; justify-content: space-between; margin-top: 64px; text-align: center; }
        .signs div { width: 30%; border-top: 1px dotted #111; padding-top: 4px; font-weight: 600; }
        .legend { margin-top: 14px; font-size: 11px; color: #333; }
        .noprint { text-align: center; margin: 18px 0; }
        .noprint button { padding: 8px 22px; font-size: 14px; cursor: pointer; }
        @media print { .noprint { display: none; } body { padding: 10px 14px; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="head">
        @if(!empty($school['logo']))<img src="{{ url($school['logo']) }}" alt="" style="height:56px; margin-bottom:4px;">@endif
        <div class="school">{{ $school['name'] }}</div>
        @if(!empty($school['address']))<div class="addr">{{ $school['address'] }}</div>@endif
        <div class="title">प्रगति प्रतिवेदन</div>
    </div>

    <div class="meta">
        <span><strong>विद्यार्थीको नाम :</strong> {{ trim($student->name . ' ' . ($student->last_name ?? '')) }}</span>
        <span><strong>कक्षा :</strong> {{ $class->name ?? '' }}</span>
        <span><strong>रोल न. :</strong> {{ $student->roll_number ?? '—' }}</span>
        <span><strong>सङ्केत न. :</strong> {{ $student->admission_number ?? '—' }}</span>
        <span><strong>शैक्षिक सत्र :</strong> {{ $session->name ?? '' }}</span>
    </div>

    @php $att = $report['attendance']; @endphp
    <div class="att">
        <span><strong>उपस्थिति —</strong> विद्यालय सञ्चालन भएको दिन : <strong>{{ $att['open_days'] ?: '……' }}</strong></span>
        <span>उपस्थित भएको दिन : <strong>{{ $att['present'] ?: '……' }}</strong></span>
        <span>प्रतिशत : <strong>{{ $att['percent'] !== null ? $att['percent'] . '%' : '……' }}</strong></span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="c" style="width:3rem">क्र.स.</th>
                <th>विषय</th>
                <th class="c" style="width:5.4rem">पाठ्यघण्टा</th>
                <th class="c" style="width:7.6rem">सिकाइ उपलब्धि सङ्ख्या</th>
                <th class="c" style="width:8.6rem">समग्र उपलब्धिस्तर</th>
                <th style="width:9rem">कैफियत</th>
            </tr>
        </thead>
        <tbody>
        @foreach($report['subjects'] as $row)
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $row['subject']->name }}</td>
                <td class="c">{{ $row['weekly_periods'] ?: '—' }}</td>
                <td class="c">{{ $row['outcome_count'] }}</td>
                <td class="c">
                    @if($row['percent'] !== null)
                        {{ $row['grade']['letter'] }} ({{ number_format($row['grade']['gpa'], 1) }}) — {{ round($row['percent'], 1) }}%
                    @endif
                </td>
                <td>{{ $row['percent'] !== null ? $row['grade']['remark'] : '' }}</td>
            </tr>
        @endforeach
        @if($overall['percent'] !== null)
            <tr class="overall">
                <td colspan="4" style="text-align:right">समग्र उपलब्धि</td>
                <td class="c">{{ $overall['grade']['letter'] }} ({{ number_format($overall['grade']['gpa'], 1) }}) — {{ round($overall['percent'], 1) }}%</td>
                <td>{{ $overall['grade']['remark'] }}</td>
            </tr>
        @endif
        </tbody>
    </table>

    <div class="legend">
        उपलब्धिस्तर : ९०+ A+ (सर्वोत्तम) · ८०+ A (अत्युत्तम) · ७०+ B+ (उत्कृष्ट) · ६०+ B (उत्तम) · ५०+ C+ (सन्तोषजनक) · ४०+ C (ग्राह्य) · ३५+ D (आधारभूत) · ३५ भन्दा कम NG (अवर्गीकृत)
    </div>

    <div class="signs">
        <div>कक्षा शिक्षक</div>
        <div>मिति</div>
        <div>प्रधानाध्यापक</div>
    </div>

    <div class="noprint"><button onclick="window.print()">🖨 Print / छाप्नुहोस्</button></div>
</div>
</body>
</html>
