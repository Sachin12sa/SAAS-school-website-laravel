@extends('tenant.sms.layouts.student')

@section('style')
<style>
  .vs-task-tabs {
    display: flex; gap: 8px; margin-bottom: 16px;
  }
  .vs-task-tab {
    flex: 1; padding: 10px; border-radius: 12px; text-align: center;
    font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none;
    border: 1px solid var(--vs-border); background: var(--vs-card);
    color: var(--vs-sub); transition: all 0.15s;
  }
  .vs-task-tab.active {
    background: var(--vs-teal-bg); border-color: rgba(0,200,168,0.4);
    color: var(--vs-teal);
  }

  .vs-hw-card {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 18px; padding: 16px; margin-bottom: 12px;
    overflow: hidden; transition: border-color 0.15s;
  }
  .vs-hw-card:hover { border-color: rgba(0,200,168,0.25); }

  .vs-hw-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; margin-bottom: 10px; }

  .vs-upload-zone {
    border: 1.5px dashed rgba(0,200,168,0.35); border-radius: 12px;
    padding: 20px; text-align: center; margin: 12px 0; cursor: pointer;
    background: rgba(0,200,168,0.04);
  }
  .vs-upload-zone:hover { background: rgba(0,200,168,0.08); }
  .vs-note-input {
    width: 100%; background: var(--vs-surface);
    border: 1px solid var(--vs-border); border-radius: 10px;
    padding: 10px 12px; font-family: 'Outfit', sans-serif;
    font-size: 13px; color: var(--vs-text); resize: none;
    outline: none; margin-bottom: 10px;
  }
  .vs-note-input::placeholder { color: var(--vs-muted); }
  .vs-note-input:focus { border-color: rgba(0,200,168,0.4); }

  .vs-submit-btn {
    width: 100%; background: var(--vs-teal);
    border: none; border-radius: 12px; padding: 13px;
    font-family: 'Outfit', sans-serif; font-size: 14px;
    font-weight: 700; color: #07111C; cursor: pointer;
    transition: transform 0.12s, background 0.15s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
  }
  .vs-submit-btn:hover { background: #00b096; }
  .vs-submit-btn:active { transform: scale(0.97); }

  .vs-submitted-badge {
    width: 100%; background: rgba(52,211,153,0.12);
    border: 1px solid rgba(52,211,153,0.3); border-radius: 12px;
    padding: 12px; text-align: center;
    font-size: 13px; font-weight: 700; color: var(--vs-green);
    display: flex; align-items: center; justify-content: center; gap: 8px;
  }

  .vs-count-row { display: flex; gap: 10px; margin-bottom: 16px; }
  .vs-count-box {
    flex: 1; background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 14px; padding: 14px; text-align: center;
  }

  /* meta row inside card */
  .vs-hw-meta-row {
    display: flex; gap: 14px; align-items: center;
    flex-wrap: wrap; margin-bottom: 6px;
  }
  .vs-hw-meta-item {
    display: flex; align-items: center; gap: 4px;
    font-size: 11px; color: var(--vs-sub);
  }
  .vs-hw-meta-item strong { color: var(--vs-text); font-weight: 600; }

  /* due badge */
  .vs-due-badge {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: 11px; font-weight: 700;
    padding: 3px 9px; border-radius: 999px;
  }
</style>
@endsection

@section('content')
@php
  $type        = $type ?? 'homework';
  $isHW        = $type === 'homework';
  $items       = $tasks ?? collect();          // controller passes $tasks
  $pendingCt   = 0;
  $submittedCt = 0;
  foreach ($items as $item) {
    $isS = !empty($item->submitted) || !empty($item->student_submission);
    if ($isS) $submittedCt++; else $pendingCt++;
  }
  $subjectColors = ['#00C8A8','#60A5FA','#FB923C','#34D399','#F87171','#FCD34D','#A78BFA'];
@endphp

<div style="padding:16px; display:flex; flex-direction:column; gap:0;">

  {{-- Title --}}
  <div style="margin-bottom:16px;">
    <div class="vs-page-title">{{ $isHW ? 'Homework' : 'Assignments' }}</div>
    <div class="vs-page-sub">Track and submit your {{ $isHW ? 'homework' : 'assignments' }}</div>
  </div>

  {{-- ── Type tabs ── --}}
  <div class="vs-task-tabs">
    <a href="{{ route('student.homework.index') }}" class="vs-task-tab {{ $isHW ? 'active' : '' }}">
      📚 Homework
    </a>
    <a href="{{ route('student.assignments.index') }}" class="vs-task-tab {{ !$isHW ? 'active' : '' }}">
      📋 Assignments
    </a>
  </div>

  {{-- ── Counts ── --}}
  <div class="vs-count-row">
    <div class="vs-count-box">
      <div style="font-size:26px; font-weight:800; color:var(--vs-orange); line-height:1;">
        {{ $items instanceof \Illuminate\Pagination\AbstractPaginator ? $items->total() : $items->count() }}
      </div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Total</div>
    </div>
    <div class="vs-count-box">
      <div style="font-size:26px; font-weight:800; color:var(--vs-red); line-height:1;">{{ $pendingCt }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Pending</div>
    </div>
    <div class="vs-count-box">
      <div style="font-size:26px; font-weight:800; color:var(--vs-green); line-height:1;">{{ $submittedCt }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Submitted</div>
    </div>
  </div>

  {{-- Search / Filter --}}
  <form method="GET" style="display:flex; gap:8px; margin-bottom:16px;">
    <div style="flex:1; background:var(--vs-card); border:1px solid var(--vs-border); border-radius:12px; display:flex; align-items:center; gap:8px; padding:0 12px;">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="subject_name" value="{{ request('subject_name') }}" placeholder="Search subject…"
        style="flex:1; background:transparent; border:none; outline:none; font-family:'Outfit',sans-serif; font-size:13px; color:var(--vs-text); padding:10px 0;" />
    </div>
    <button type="submit" style="background:var(--vs-teal); border:none; border-radius:12px; padding:0 16px; color:#07111C; font-family:'Outfit',sans-serif; font-weight:700; font-size:13px; cursor:pointer;">Search</button>
  </form>

  {{-- ── Task cards ── --}}
  @forelse($items as $item)
  @php
    $isSubmitted  = !empty($item->submitted) || !empty($item->student_submission);
    $subjectColor = $subjectColors[$loop->index % count($subjectColors)];
    $submitRoute  = $isHW
      ? route('student.homework.submit', $item->id)
      : route('student.assignments.submit', $item->id);

    // Dates
    $hwDate  = $item->homework_date
      ? (is_string($item->homework_date) ? $item->homework_date : $item->homework_date->format('Y-m-d'))
      : null;
    $dueDate = $item->submission_date
      ? (is_string($item->submission_date) ? $item->submission_date : $item->submission_date->format('Y-m-d'))
      : null;

    // Due urgency
    $dueDays     = $dueDate ? now()->diffInDays($dueDate, false) : null;
    $isOverdue   = $dueDays !== null && $dueDays < 0;
    $isDueToday  = $dueDays !== null && $dueDays === 0;
    $isDueSoon   = $dueDays !== null && $dueDays > 0 && $dueDays <= 2;
    $dueBgColor  = $isOverdue ? 'rgba(248,113,113,0.18)' : ($isDueToday || $isDueSoon ? 'rgba(251,146,60,0.18)' : 'rgba(61,102,128,0.18)');
    $dueColor    = $isOverdue ? 'var(--vs-red)' : ($isDueToday || $isDueSoon ? 'var(--vs-orange)' : 'var(--vs-muted)');
    $dueLabel    = $dueDate
      ? ($isOverdue ? 'Overdue · '.abs((int)$dueDays).'d ago'
                    : ($isDueToday ? 'Due Today!'
                    : ($dueDays == 1 ? 'Due Tomorrow'
                    : 'Due '.date('d M', strtotime($dueDate)))))
      : '—';
  @endphp
  <div class="vs-hw-card">

    {{-- Subject pill + status badge --}}
    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
      <span style="font-size:11px; font-weight:700; color:{{ $subjectColor }}; background:{{ $subjectColor }}18; padding:2px 10px; border-radius:999px; display:inline-flex; align-items:center; gap:4px;">
        📖 {{ $item->subject_name ?? 'Subject' }}
      </span>
      <span class="vs-pill" style="{{ $isSubmitted ? 'color:var(--vs-green); background:rgba(52,211,153,0.15);' : 'color:var(--vs-orange); background:rgba(251,146,60,0.15);' }}">
        {{ $isSubmitted ? '✓ Submitted' : 'Pending' }}
      </span>
    </div>

    {{-- Title --}}
    <div style="font-size:16px; font-weight:800; color:var(--vs-text); margin-bottom:8px; line-height:1.3;">
      {{ $item->title ?? 'Task' }}
    </div>

    {{-- Meta row: class · section · teacher --}}
    <div class="vs-hw-meta-row">
      @if($item->class_name ?? null)
        <div class="vs-hw-meta-item">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
          <strong>{{ $item->class_name }}</strong>
          @if($item->class_section_name ?? null)<span style="color:var(--vs-muted);">· {{ $item->class_section_name }}</span>@endif
        </div>
      @endif
      @if($item->created_by_name ?? null)
        <div class="vs-hw-meta-item">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          By <strong>{{ $item->created_by_name }}</strong>
        </div>
      @endif
      @if($hwDate)
        <div class="vs-hw-meta-item">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          Set: <strong>{{ date('d M Y', strtotime($hwDate)) }}</strong>
        </div>
      @endif
      @if($item->max_marks ?? null)
        <div class="vs-hw-meta-item">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Marks: <strong>{{ $item->max_marks }}</strong>
        </div>
      @endif
    </div>

    {{-- Due date badge --}}
    @if($dueDate && !$isSubmitted)
    <div style="margin-bottom:10px;">
      <span class="vs-due-badge" style="background:{{ $dueBgColor }}; color:{{ $dueColor }};">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        {{ $dueLabel }}
      </span>
    </div>
    @endif

    {{-- Description --}}
    @if($item->description ?? null)
    <div style="font-size:12px; color:var(--vs-sub); margin-bottom:12px; line-height:1.6; padding:10px 12px; background:var(--vs-surface); border-radius:10px;">
      {{ Str::limit(strip_tags($item->description), 200) }}
    </div>
    @endif

    {{-- Attachment indicator --}}
    @if($item->document_file ?? null)
    <div style="display:flex; align-items:center; gap:6px; margin-bottom:12px; padding:8px 12px; background:rgba(96,165,250,0.08); border-radius:10px; border:1px solid rgba(96,165,250,0.2);">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--vs-blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48"/></svg>
      <span style="font-size:11px; color:var(--vs-blue); font-weight:600;">Attachment included by teacher</span>
    </div>
    @endif

    {{-- Submission zone or submitted badge --}}
    @if($isSubmitted)
      <div class="vs-submitted-badge">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        Work Submitted · <a href="{{ $isHW ? route('student.homework.submitted') : route('student.assignments.submitted') }}" style="color:var(--vs-green); text-decoration:underline; font-size:12px;">View</a>
      </div>
    @else
      <form action="{{ $submitRoute }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="vs-upload-zone" onclick="this.closest('form').querySelector('input[type=file]').click()">
          <input type="file" name="document_file" style="display:none;" onchange="showFileName(this)" />
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--vs-teal)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:6px;">
            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
          </svg>
          <div style="font-size:13px; font-weight:700; color:var(--vs-teal);">Upload Your Work</div>
          <div id="fname_{{ $item->id }}" style="font-size:11px; color:var(--vs-muted); margin-top:3px;">Tap to choose a file or photo</div>
          <div style="font-size:10px; color:var(--vs-muted); margin-top:2px;">JPG, PNG, PDF, DOC, ZIP · max 10 MB</div>
        </div>
        <textarea name="message" class="vs-note-input" rows="2" placeholder="✏ Add a note for your teacher…"></textarea>
        <button type="submit" class="vs-submit-btn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
          Submit Work
        </button>
      </form>
    @endif
  </div>
  @empty
  <div style="text-align:center; padding:60px 0;">
    <div style="font-size:44px; margin-bottom:12px; opacity:0.35;">{{ $isHW ? '📚' : '📋' }}</div>
    <div style="font-size:15px; font-weight:700; color:var(--vs-text); margin-bottom:6px;">
      No {{ $isHW ? 'homework' : 'assignments' }} right now
    </div>
    <div style="font-size:12px; color:var(--vs-muted);">You're all caught up! 🎉</div>
  </div>
  @endforelse

  {{-- Pagination --}}
  @if($items instanceof \Illuminate\Pagination\AbstractPaginator && $items->hasPages())
  <div style="display:flex; gap:8px; justify-content:center; margin-top:8px; padding-bottom:4px;">
    @if($items->onFirstPage())
      <span style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-muted);">← Prev</span>
    @else
      <a href="{{ $items->previousPageUrl() }}" style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); text-decoration:none;">← Prev</a>
    @endif
    <span style="padding:8px 16px; border-radius:10px; background:var(--vs-teal-bg); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); font-weight:700;">{{ $items->currentPage() }}</span>
    @if($items->hasMorePages())
      <a href="{{ $items->nextPageUrl() }}" style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); text-decoration:none;">Next →</a>
    @else
      <span style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-muted);">Next →</span>
    @endif
  </div>
  @endif

  {{-- Submitted work link --}}
  <a href="{{ $isHW ? route('student.homework.submitted') : route('student.assignments.submitted') }}"
     style="display:flex; align-items:center; justify-content:center; gap:8px; text-align:center; padding:14px; border-radius:14px; background:var(--vs-card); border:1px solid var(--vs-border); color:var(--vs-sub); font-size:13px; font-weight:600; text-decoration:none; margin-top:8px;">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg>
    View Submitted {{ $isHW ? 'Homework' : 'Assignments' }}
  </a>

</div>

@push('scripts')
<script>
function showFileName(input) {
  const zone = input.closest('form').querySelector('[id^="fname_"]');
  if (zone && input.files[0]) {
    zone.textContent = '📎 ' + input.files[0].name;
  }
}
</script>
@endpush
@endsection
