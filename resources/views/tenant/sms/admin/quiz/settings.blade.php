@extends('tenant.sms.layouts.app')
@php $header_title = 'Quiz Settings'; @endphp

@section('style')
<style>
    .qs-shell { max-width: 1000px; margin: 0 auto; }
    .qs-card { border:1.5px solid var(--vs-glass-border,#e2e8f0); border-radius:14px;
        background:var(--vs-glass-bg,#fff); padding:18px 20px; margin-bottom:18px; }
    html.dark .qs-card { background:#1e293b; border-color:#334155; }
    .qs-head { font-weight:700; font-size:1rem; color:var(--vs-text-primary,#1e293b); display:flex; align-items:center; gap:9px; margin-bottom:6px; }
    html.dark .qs-head { color:#e2e8f0; }
    .qs-sub { font-size:.82rem; color:#64748b; margin-bottom:14px; }
    html.dark .qs-sub { color:#94a3b8; }
    .qs-grades { display:flex; flex-wrap:wrap; gap:10px; }
    .qs-opt { display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:.85rem; font-weight:600;
        border:1.5px solid var(--vs-glass-border,#e2e8f0); border-radius:10px; padding:9px 14px; transition:.15s; }
    html.dark .qs-opt { border-color:#334155; color:#e2e8f0; }
    .qs-opt:has(input:checked) { border-color:#16a34a; background:rgba(34,197,94,.10); color:#16a34a; }
    .qs-opt input { width:16px; height:16px; }
    .qs-table { width:100%; border-collapse:collapse; font-size:.85rem; }
    .qs-table th { text-align:left; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; padding:8px 10px; border-bottom:1.5px solid var(--vs-glass-border,#e2e8f0); }
    html.dark .qs-table th { color:#94a3b8; border-color:#334155; }
    .qs-table td { padding:9px 10px; border-bottom:1px solid var(--vs-glass-border,#eef2f7); color:var(--vs-text-primary,#334155); }
    html.dark .qs-table td { border-color:#2b3a52; color:#e2e8f0; }
    .qs-table select { padding:5px 8px; border-radius:8px; border:1.5px solid var(--vs-glass-border,#e2e8f0); background:transparent; color:inherit; font-size:.82rem; }
    html.dark .qs-table select { border-color:#334155; background:#0f172a; }
    .qs-pill { display:inline-block; font-size:.72rem; font-weight:700; padding:3px 9px; border-radius:999px; }
    .qs-on { background:rgba(34,197,94,.14); color:#16a34a; }
    .qs-off { background:rgba(148,163,184,.18); color:#64748b; }
</style>
@endsection

@section('content')
<div class="qs-shell">
    @if(session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.quiz.settings.access') }}">
        @csrf

        <div class="qs-card">
            <div class="qs-head"><i class="bi bi-mortarboard-fill"></i>Grade access</div>
            <p class="qs-sub">The quiz is a Grade 1–10 product. Turn it on/off per grade. Pre-primary, higher-ed, and Class 11–12 are never eligible.</p>
            <div class="qs-grades">
                @for($g = 1; $g <= 10; $g++)
                    <label class="qs-opt"><input type="checkbox" name="grades[]" value="{{ $g }}" @checked($gradeMap[$g] ?? true)> Grade {{ $g }}</label>
                @endfor
            </div>
        </div>

        <div class="qs-card">
            <div class="qs-head"><i class="bi bi-diagram-3-fill"></i>Class overrides</div>
            <p class="qs-sub">Optionally override a specific class. “Follow grade” uses the grade setting above.</p>
            @php $quizClasses = $classes->filter(fn ($c) => $c->quiz_grade); @endphp
            @if($quizClasses->isEmpty())
                <p class="qs-sub">No classes currently map to a quiz grade (1–10).</p>
            @else
                <table class="qs-table">
                    <thead><tr><th>Class</th><th>Quiz grade</th><th style="width:170px">Quiz access</th></tr></thead>
                    <tbody>
                    @foreach($quizClasses as $class)
                        <tr>
                            <td>{{ $class->name }}</td>
                            <td>Grade {{ $class->quiz_grade }}</td>
                            <td>
                                <select name="class_overrides[{{ $class->id }}]">
                                    <option value="default" @selected(is_null($class->override))>Follow grade</option>
                                    <option value="on" @selected($class->override === true)>Enabled</option>
                                    <option value="off" @selected($class->override === false)>Disabled</option>
                                </select>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save access settings</button>
    </form>

    <div class="qs-card" style="margin-top:18px">
        <div class="qs-head"><i class="bi bi-sliders"></i>Quiz templates</div>
        <p class="qs-sub">Edit attempts, timing and on/off per template. Changes apply to <strong>your school only</strong> — the system default is used until you customise. Turning one off blocks that quiz size for your students.</p>
        <table class="qs-table">
            <thead><tr><th>Template</th><th>Questions</th><th>Attempts</th><th>Window</th><th>Time / Q</th><th>Active</th><th></th></tr></thead>
            <tbody>
            @forelse($templates as $tpl)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('admin.quiz.settings.template.save') }}" id="tplform-{{ $loop->index }}">@csrf
                            <input type="hidden" name="mode" value="{{ $tpl->mode }}">
                            <input type="hidden" name="question_count" value="{{ $tpl->question_count }}">
                        </form>
                        {{ $tpl->name }}
                        @if($tpl->is_override ?? false)<span class="qs-pill qs-on" style="margin-left:6px">Customised</span>@endif
                        <div class="qs-sub" style="margin:2px 0 0">{{ ucwords(str_replace('_', ' ', $tpl->mode)) }}</div>
                    </td>
                    <td>{{ $tpl->question_count }}</td>
                    <td><input form="tplform-{{ $loop->index }}" name="attempt_limit" type="number" min="1" max="20" value="{{ $tpl->attempt_limit }}" style="width:58px"></td>
                    <td>
                        <select form="tplform-{{ $loop->index }}" name="attempt_window">
                            @foreach(['event', 'day', 'week', 'month'] as $w)<option value="{{ $w }}" @selected($tpl->attempt_window === $w)>{{ ucfirst($w) }}</option>@endforeach
                        </select>
                    </td>
                    <td><input form="tplform-{{ $loop->index }}" name="time_per_question" type="number" min="10" max="600" value="{{ $tpl->time_per_question }}" style="width:62px"> s</td>
                    <td><input form="tplform-{{ $loop->index }}" type="checkbox" name="is_active" value="1" @checked($tpl->is_active) style="width:18px;height:18px"></td>
                    <td style="white-space:nowrap">
                        <button form="tplform-{{ $loop->index }}" type="submit" class="btn btn-sm btn-primary">Save</button>
                        @if($tpl->is_override ?? false)
                            <form method="POST" action="{{ route('admin.quiz.settings.template.reset') }}" style="display:inline">@csrf
                                <input type="hidden" name="mode" value="{{ $tpl->mode }}">
                                <input type="hidden" name="question_count" value="{{ $tpl->question_count }}">
                                <button type="submit" class="btn btn-sm btn-link text-muted px-1" title="Reset to system default">Reset</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="qs-sub" style="padding:14px">No quiz templates configured.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
