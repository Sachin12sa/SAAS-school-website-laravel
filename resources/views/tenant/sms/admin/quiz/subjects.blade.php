@extends('tenant.sms.layouts.app')
@php $header_title = 'Quiz Subjects'; @endphp

@section('style')
<style>
    .qs-shell { max-width: 1000px; margin: 0 auto; }
    .qs-grade { border:1.5px solid var(--vs-glass-border,#e2e8f0); border-radius:14px;
        background:var(--vs-glass-bg,#fff); padding:18px 20px; margin-bottom:16px; }
    html.dark .qs-grade { background:#1e293b; border-color:#334155; }
    .qs-grade-head { font-weight:700; font-size:1rem; color:var(--vs-text-primary,#1e293b); display:flex; align-items:center; gap:10px; margin-bottom:12px; }
    html.dark .qs-grade-head { color:#e2e8f0; }
    .qs-label { font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; font-weight:700; color:#64748b; margin:10px 0 6px; }
    html.dark .qs-label { color:#94a3b8; }
    .qs-core { display:inline-flex; align-items:center; gap:5px; font-size:.78rem; font-weight:600;
        background:rgba(34,197,94,.12); color:#16a34a; padding:4px 10px; border-radius:999px; margin:0 6px 6px 0; }
    .qs-opt { display:inline-flex; align-items:center; gap:7px; cursor:pointer; font-size:.82rem;
        border:1.5px solid var(--vs-glass-border,#e2e8f0); border-radius:9px; padding:7px 12px; margin:0 8px 8px 0; transition:border-color .15s; }
    html.dark .qs-opt { border-color:#334155; color:#e2e8f0; }
    .qs-opt:has(input:checked) { border-color:#6366f1; background:color-mix(in srgb,#6366f1 8%,transparent); }
    .qs-opt input { width:16px; height:16px; }
    .qs-cat-optional { color:#7c3aed; }
    .qs-cat-local { color:#d97706; }
</style>
@endsection

@section('content')
<div class="container-fluid py-3 qs-shell">
    <div class="mb-4">
        <h4 class="fw-bold mb-1"><i class="bi bi-list-check text-primary me-2"></i>Quiz Subjects for Your School</h4>
        <p class="text-muted small mb-0">
            <span class="qs-core" style="margin:0"><i class="bi bi-lock-fill"></i>Core</span> subjects are always available.
            Tick the <strong class="qs-cat-optional">Optional</strong> and <strong class="qs-cat-local">Local</strong> subjects your school
            teaches for each grade — students will only see the subjects you enable here.
        </p>
    </div>

    <x-alert />

    @if(empty($grades))
        <div class="alert alert-info">No quiz subjects are available yet. Import questions into the Quiz Question Bank first.</div>
    @else
    <form method="POST" action="{{ route('admin.quiz.subjects.update') }}">
        @csrf
        @foreach($grades as $grade => $info)
            <div class="qs-grade">
                <div class="qs-grade-head"><i class="bi bi-mortarboard-fill text-primary"></i>Grade {{ $grade }}</div>

                @if($info['core'])
                    <div class="qs-label">Core (always on)</div>
                    <div>
                        @foreach($info['core'] as $s)
                            <span class="qs-core"><i class="bi bi-check-circle-fill"></i>{{ $s->name }}</span>
                        @endforeach
                    </div>
                @endif

                @if($info['optional'] || $info['local'])
                    <div class="qs-label">Optional / Local (choose what you teach)</div>
                    <div class="d-flex flex-wrap">
                        @foreach(array_merge($info['optional'], $info['local']) as $s)
                            @php $cat = in_array($s, $info['optional'], true) ? 'optional' : 'local'; @endphp
                            <label class="qs-opt">
                                <input type="checkbox" name="enabled[{{ $grade }}][]" value="{{ $s->id }}"
                                       {{ in_array($s->id, $info['enabled']) ? 'checked' : '' }}>
                                <span>{{ $s->name }}</span>
                                <span class="qs-cat-{{ $cat }}" style="font-size:.6rem;font-weight:700;text-transform:uppercase;">{{ $cat }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted small mt-1">Only core subjects available for this grade.</div>
                @endif
            </div>
        @endforeach

        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save subjects</button>
        </div>
    </form>
    @endif
</div>
@endsection
