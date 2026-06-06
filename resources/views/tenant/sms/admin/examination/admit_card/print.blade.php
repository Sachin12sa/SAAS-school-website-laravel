@php
    use App\Models\SiteSetting;
    $schoolName = SiteSetting::get('school_name', tenant('name') ?? 'School');
    $schoolAddr = SiteSetting::get('address', SiteSetting::get('school_address', ''));
    $landscape  = $template->page_layout === 'a4_landscape';
    $radius     = ['square'=>'4px','rounded'=>'10px','circle'=>'50%'][$template->photo_style] ?? '4px';
    $style      = $template->style ?? 'classic';
    $accent     = $template->accent_color ?: '#0f172a';

    $header = strtr($template->header_content ?? '', [
        '{{school_name}}'    => e($schoolName),
        '{{school_address}}' => e($schoolAddr),
    ]);
    $instructions = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $template->instructions ?? '')));
    $perPage = (int) $template->cards_per_page ?: 2;
    $cols    = $perPage >= 2 ? 2 : 1;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admit Cards — {{ $exam->name }} — {{ $class->name }}</title>
<style>
    :root { --accent: {{ $accent }}; }
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #eef2f7; color: #0f172a; }
    @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: {{ $template->top_space }}px {{ $template->right_space }}px {{ $template->bottom_space }}px {{ $template->left_space }}px; }

    .toolbar { text-align: center; padding: 12px; background: #0f172a; color: #fff; }
    .toolbar button { background: var(--accent); border: 0; color: #fff; font-weight: 700; padding: 8px 18px; border-radius: 8px; cursor: pointer; }

    .sheet { max-width: 840px; margin: 14px auto; }
    .grid { display: grid; gap: 12px; grid-template-columns: repeat({{ $cols }}, 1fr); }

    .card { background:#fff; position:relative; overflow:hidden; page-break-inside:avoid; padding:14px 16px; }
    .card .wm { position:absolute; inset:0; background-size:55%; background-repeat:no-repeat; background-position:center; opacity:.06; pointer-events:none; }
    .seal { position:absolute; right:14px; bottom:40px; width:64px; height:64px; border:2px solid var(--accent); border-radius:50%;
            display:flex; align-items:center; justify-content:center; color:var(--accent); font-size:8px; font-weight:800; text-align:center;
            opacity:.5; transform:rotate(-12deg); }

    .hdr { display:flex; align-items:center; gap:10px; }
    .hdr img.logo { width:50px; height:50px; object-fit:contain; }
    .hdr .school { flex:1; text-align:center; }
    .title { text-align:center; font-weight:800; letter-spacing:2px; margin:8px 0 4px; }
    .exam-name { text-align:center; font-size:12px; color:#475569; margin-bottom:8px; }

    .body { display:flex; gap:12px; }
    .info { flex:1; font-size:12px; }
    .info table { width:100%; border-collapse:collapse; }
    .info td { padding:2px 4px; vertical-align:top; }
    .info td.k { color:#64748b; width:80px; }
    .info td.v { font-weight:600; }
    .photo { width:{{ $template->photo_size }}px; height:{{ $template->photo_size }}px; border:1px solid #94a3b8;
             border-radius:{{ $radius }}; object-fit:cover; flex-shrink:0; }
    .photo-ph { display:flex; align-items:center; justify-content:center; color:#cbd5e1; font-size:10px; }

    table.sched { width:100%; border-collapse:collapse; margin-top:8px; font-size:11px; }
    table.sched th, table.sched td { border:1px solid #cbd5e1; padding:3px 5px; text-align:left; }
    table.sched th { background: color-mix(in srgb, var(--accent) 12%, #fff); }

    .instr { font-size:10px; color:#475569; margin-top:8px; padding-left:16px; }
    .instr li { margin-bottom:1px; }
    .sign { display:flex; justify-content:flex-end; margin-top:14px; }
    .sign .box { text-align:center; font-size:11px; }
    .sign img { height:32px; }
    .sign .line { border-top:1px solid var(--accent); padding-top:2px; margin-top:18px; min-width:130px; font-weight:600; }

    /* ── THEME: classic — formal double border, underlined header ── */
    .t-classic { border:2px solid var(--accent); box-shadow:inset 0 0 0 3px #fff, inset 0 0 0 4px var(--accent); }
    .t-classic .hdr { border-bottom:2px solid var(--accent); padding-bottom:8px; }
    .t-classic .title { font-size:13px; color:var(--accent); border-top:1px solid var(--accent); border-bottom:1px solid var(--accent); padding:3px 0; }

    /* ── THEME: modern — left accent bar, accent title chip ── */
    .t-modern { border:1px solid #e2e8f0; border-left:6px solid var(--accent); border-radius:8px; }
    .t-modern .hdr { padding-bottom:6px; }
    .t-modern .title { font-size:12px; color:#fff; background:var(--accent); display:inline-block; padding:3px 16px; border-radius:20px; }

    /* ── THEME: elegant — gradient header band, circular feel ── */
    .t-elegant { border:1px solid #ece9f6; border-radius:12px; padding-top:0; }
    .t-elegant .hdr { background:linear-gradient(135deg, var(--accent), color-mix(in srgb, var(--accent) 55%, #fff)); color:#fff; margin:0 -16px 8px; padding:12px 16px; }
    .t-elegant .hdr .school, .t-elegant .hdr .school * { color:#fff !important; }
    .t-elegant .title { font-size:12px; color:var(--accent); letter-spacing:4px; }

    /* ── THEME: official — heavy board styling, seal + watermark ── */
    .t-official { border:3px double var(--accent); }
    .t-official .hdr { border-bottom:3px double var(--accent); padding-bottom:8px; }
    .t-official .title { font-size:14px; color:#fff; background:var(--accent); padding:4px; letter-spacing:3px; }
    .t-official .exam-name { font-weight:700; color:var(--accent); }

    /* ── THEME: compact — dense for 4-up ── */
    .t-compact { border:1.5px solid var(--accent); border-radius:6px; padding:10px 12px; font-size:11px; }
    .t-compact .title { font-size:11px; color:#fff; background:var(--accent); padding:2px; letter-spacing:1px; }
    .t-compact .hdr img.logo { width:36px; height:36px; }
    .t-compact table.sched { font-size:10px; }
    .t-compact .info { font-size:11px; }

    @media print { .toolbar { display:none; } body { background:#fff; } .sheet { margin:0; max-width:none; } }
</style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">🖨 Print {{ $students->count() }} Admit Card(s)</button>
        &nbsp; {{ $exam->name }} · {{ $class->name }} · <em style="opacity:.8">{{ ucfirst($style) }} style</em>
    </div>

    <div class="sheet">
        <div class="grid">
            @forelse($students as $stu)
            <div class="card t-{{ $style }}">
                @if($template->backgroundUrl())<div class="wm" style="background-image:url('{{ $template->backgroundUrl() }}')"></div>@endif
                @if($style === 'official')<div class="seal">OFFICIAL<br>SEAL</div>@endif

                <div class="hdr">
                    @if($template->logoUrl())<img class="logo" src="{{ $template->logoUrl() }}">@endif
                    <div class="school">{!! $header !!}</div>
                    @if($template->logoUrl() && $style !== 'modern')<span style="width:50px"></span>@endif
                </div>

                <div class="title">ADMIT CARD</div>
                <div class="exam-name">{{ $exam->name }}</div>

                <div class="body">
                    <div class="info">
                        <table>
                            <tr><td class="k">Name</td><td class="v">{{ $stu->name }} {{ $stu->last_name }}</td></tr>
                            <tr><td class="k">Class</td><td class="v">{{ $class->name }}</td></tr>
                            @if($template->show_roll_no)<tr><td class="k">Roll No</td><td class="v">{{ $stu->roll_number ?? '—' }}</td></tr>@endif
                            @if($template->show_symbol_no)<tr><td class="k">Symbol/Adm</td><td class="v">{{ $stu->admission_number ?? '—' }}</td></tr>@endif
                        </table>
                    </div>
                    @if($template->show_photo)
                        @if($stu->profileUrl())<img class="photo" src="{{ $stu->profileUrl() }}">
                        @else<div class="photo photo-ph">Photo</div>@endif
                    @endif
                </div>

                @if($template->show_schedule && $schedule->isNotEmpty())
                <table class="sched">
                    <thead><tr><th>Subject</th><th>Date</th><th>Time</th>@if($template->show_room)<th>Room</th>@endif</tr></thead>
                    <tbody>
                        @foreach($schedule as $s)
                        <tr>
                            <td>{{ $s->subject?->name ?? 'Subject' }}</td>
                            <td>{{ $s->exam_date ? \Carbon\Carbon::parse($s->exam_date)->format('d M Y') : '—' }}</td>
                            <td>{{ $s->start_time ? \Carbon\Carbon::parse($s->start_time)->format('h:i A') : '—' }}</td>
                            @if($template->show_room)<td>{{ $s->room_number ?? '—' }}</td>@endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif

                @if(!empty($instructions))
                <ol class="instr">
                    @foreach($instructions as $line)<li>{{ preg_replace('/^\d+[\.\)]\s*/', '', $line) }}</li>@endforeach
                </ol>
                @endif

                <div class="sign">
                    <div class="box">
                        @if($template->signatureUrl())<img src="{{ $template->signatureUrl() }}"><br>@endif
                        <div class="line">{{ $template->signature_label }}</div>
                    </div>
                </div>
            </div>
            @empty
            <div style="grid-column:1/-1;text-align:center;padding:40px;color:#64748b">No students found for this class/section.</div>
            @endforelse
        </div>
    </div>
</body>
</html>
