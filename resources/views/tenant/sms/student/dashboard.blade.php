@extends('tenant.sms.layouts.student')

@section('style')
<style>
  .vs-class-row {
    display: flex; gap: 12px; align-items: center; margin-bottom: 10px;
  }
  .vs-class-time {
    width: 38px; text-align: center; flex-shrink: 0;
  }
  .vs-class-card {
    flex: 1; background: var(--vs-card);
    border: 1px solid var(--vs-border);
    border-radius: 12px; padding: 10px 12px;
    display: flex; align-items: center; gap: 10px;
  }
  .vs-class-card.now {
    border-color: rgba(52,211,153,0.4);
    background: rgba(52,211,153,0.08);
  }
  .vs-class-bar { width: 4px; height: 36px; border-radius: 4px; flex-shrink: 0; }

  .vs-notice-card {
    display: flex; gap: 10px; align-items: flex-start;
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 14px; padding: 12px; margin-bottom: 8px;
  }
  .vs-notice-icon {
    width: 36px; height: 36px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; flex-shrink: 0;
  }

  /* Homework card on dashboard */
  .vs-hw-dash-card {
    display: block; text-decoration: none;
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 14px; padding: 13px 14px; margin-bottom: 8px;
    transition: border-color 0.15s;
  }
  .vs-hw-dash-card:hover { border-color: rgba(0,200,168,0.3); }
  .vs-hw-dash-card:active { opacity: 0.85; }

  /* Subject pill row */
  .vs-subject-scroll {
    display: flex; gap: 8px; overflow-x: auto;
    padding-bottom: 4px; -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }
  .vs-subject-scroll::-webkit-scrollbar { display: none; }
  .vs-subject-chip {
    display: flex; flex-direction: column; gap: 3px;
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 12px; padding: 10px 14px;
    min-width: 100px; flex-shrink: 0; text-align: center;
  }
</style>
@endsection

@section('content')
@php
  $user = Auth::user();
  $initials = strtoupper(substr($user->name ?? 'U', 0, 1)) . strtoupper(substr($user->last_name ?? '', 0, 1));
  $hour = (int) date('G');
  $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
  $greetEmoji = $hour < 12 ? '☀️' : ($hour < 17 ? '👋' : '🌙');

  $subjectColors = ['#00C8A8','#60A5FA','#FB923C','#34D399','#F87171','#FCD34D','#A78BFA','#38BDF8'];
@endphp

<div style="padding: 16px; display: flex; flex-direction: column; gap: 20px;">

  {{-- ── Welcome card ── --}}
  <div class="vs-glow-card">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
      <div style="flex:1; min-width:0;">
        <div style="font-size:13px; color:var(--vs-sub);">{{ $greeting }} {{ $greetEmoji }}</div>
        <div style="font-size:20px; font-weight:800; color:var(--vs-text); margin-top:2px; line-height:1.2;">
          {{ $user->name }} {{ $user->last_name }}
        </div>

        {{-- Info pills --}}
        <div style="display:flex; gap:6px; margin-top:9px; flex-wrap:wrap;">
          @if($user->class_name ?? null)
            <span class="vs-pill" style="color:var(--vs-teal); background:var(--vs-teal-bg);">
              🎓 {{ $user->class_name }}
            </span>
          @endif
          @if($sectionName ?? null)
            <span class="vs-pill" style="color:var(--vs-blue); background:rgba(96,165,250,0.12);">
              Sec. {{ $sectionName }}
            </span>
          @endif
          @if($user->roll_number ?? null)
            <span class="vs-pill" style="color:var(--vs-yellow); background:rgba(252,211,77,0.12);">
              Roll #{{ $user->roll_number }}
            </span>
          @endif
          @if($categoryName ?? null)
            <span class="vs-pill" style="color:var(--vs-orange); background:rgba(251,146,60,0.12);">
              {{ $categoryName }}
            </span>
          @endif
          @if($user->admission_number ?? null)
            <span class="vs-pill" style="color:var(--vs-muted); background:rgba(61,102,128,0.18);">
              Adm. {{ $user->admission_number }}
            </span>
          @endif
        </div>
      </div>
      <a href="{{ route('sms.student.account') }}" style="text-decoration:none;">
        <div style="width:52px; height:52px; border-radius:16px; background:linear-gradient(135deg,#1A3A5C,#2A6A9C); display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:800; color:var(--vs-teal); flex-shrink:0;">
          {{ $initials }}
        </div>
      </a>
    </div>
  </div>

  {{-- ── Today's Overview stats ── --}}
  <div>
    <div class="vs-section-label">Today's Overview</div>
    <div style="display:flex; gap:10px;">
      <div class="vs-stat-box" style="text-align:center;">
        <div style="font-size:10px; color:var(--vs-sub); margin-bottom:4px;">Attendance</div>
        <div style="font-size:24px; font-weight:800; color:var(--vs-green); line-height:1;">{{ $AttendancePercent ?? 0 }}%</div>
        <div style="font-size:9px; color:var(--vs-muted); margin-top:3px;">
          {{ $PresentCount ?? 0 }}P · {{ $AbsentCount ?? 0 }}A · {{ $LateCount ?? 0 }}L
        </div>
      </div>
      <div class="vs-stat-box" style="text-align:center;">
        <div style="font-size:10px; color:var(--vs-sub); margin-bottom:4px;">Pending HW</div>
        <div style="font-size:24px; font-weight:800; color:var(--vs-orange); line-height:1;">{{ $TotalHomework ?? 0 }}</div>
        <div style="font-size:9px; color:var(--vs-muted); margin-top:3px;">Homework</div>
      </div>
      <div class="vs-stat-box" style="text-align:center;">
        <div style="font-size:10px; color:var(--vs-sub); margin-bottom:4px;">Subjects</div>
        <div style="font-size:24px; font-weight:800; color:var(--vs-teal); line-height:1;">{{ $TotalSubject ?? 0 }}</div>
        <div style="font-size:9px; color:var(--vs-muted); margin-top:3px;">Enrolled</div>
      </div>
    </div>
  </div>

  {{-- ── Quick Actions ── --}}
  <div>
    <div class="vs-section-label">Quick Actions</div>
    <div class="vs-card" style="padding:16px;">
      <div style="display:flex; gap:8px;">

        {{-- View Attendance --}}
        <a href="{{ route('sms.student.attendance') }}" class="vs-quick-action">
          <div class="vs-quick-action-icon" style="background:rgba(0,200,168,0.18); border:1px solid rgba(0,200,168,0.33);">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#00C8A8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
          </div>
          <span class="vs-quick-action-label">Attendance</span>
        </a>

        {{-- Pay Fees --}}
        <a href="{{ route('sms.student.fees') }}" class="vs-quick-action">
          <div class="vs-quick-action-icon" style="background:rgba(52,211,153,0.18); border:1px solid rgba(52,211,153,0.33);">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#34D399" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/>
            </svg>
          </div>
          <span class="vs-quick-action-label">Pay Fees</span>
        </a>

        {{-- Exam Results --}}
        <a href="{{ route('sms.student.exam-result') }}" class="vs-quick-action">
          <div class="vs-quick-action-icon" style="background:rgba(248,113,113,0.18); border:1px solid rgba(248,113,113,0.33);">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#F87171" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
          </div>
          <span class="vs-quick-action-label">Exam<br>Results</span>
        </a>

        {{-- My Subjects --}}
        <a href="{{ route('sms.student.subjects') }}" class="vs-quick-action">
          <div class="vs-quick-action-icon" style="background:rgba(252,211,77,0.18); border:1px solid rgba(252,211,77,0.33);">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FCD34D" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
          </div>
          <span class="vs-quick-action-label">My<br>Subjects</span>
        </a>

      </div>
    </div>
  </div>

  {{-- ── My Subjects strip ── --}}
  @if(!empty($getSubjects) && $getSubjects->count())
  <div>
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div class="vs-section-label" style="margin-bottom:0;">My Subjects</div>
      <a href="{{ route('sms.student.subjects') }}" style="font-size:11px; color:var(--vs-teal); font-weight:600; text-decoration:none;">View all</a>
    </div>
    <div class="vs-subject-scroll">
      @foreach($getSubjects as $si => $subj)
      @php $sc = $subjectColors[$si % count($subjectColors)]; @endphp
      <div class="vs-subject-chip" style="border-color:{{ $sc }}22;">
        <div style="width:32px; height:32px; border-radius:10px; background:{{ $sc }}22; display:flex; align-items:center; justify-content:center; margin:0 auto 5px; font-size:14px;">
          📖
        </div>
        <div style="font-size:11px; font-weight:700; color:var(--vs-text); line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:88px;">
          {{ $subj->subject_name ?? $subj->name ?? 'Subject' }}
        </div>
        @if($subj->subject_code ?? null)
          <div style="font-size:9px; color:var(--vs-muted);">{{ $subj->subject_code }}</div>
        @endif
      </div>
      @endforeach
    </div>
  </div>
  @endif

  {{-- ── Today's Classes (from timetable data) ── --}}
  @if(!empty($getTodayClasses) && count($getTodayClasses))
  <div>
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div class="vs-section-label" style="margin-bottom:0;">Today's Classes</div>
      <a href="{{ route('sms.student.timetable') }}" style="font-size:11px; color:var(--vs-teal); font-weight:600; text-decoration:none;">Full timetable</a>
    </div>
    @php $slotColors = ['#00C8A8','#34D399','#60A5FA','#FB923C','#F87171','#FCD34D']; @endphp
    @foreach($getTodayClasses as $ci => $slot)
    @php
      $slotColor = $slotColors[$ci % count($slotColors)];
      $isNow = isset($slot['is_now']) && $slot['is_now'];
      $isDone = isset($slot['is_done']) && $slot['is_done'];
    @endphp
    <div class="vs-class-row">
      <div class="vs-class-time">
        <div style="font-size:11px; font-weight:700; color:{{ $isNow ? 'var(--vs-teal)' : 'var(--vs-muted)' }};">
          {{ $slot['start'] ?? '' }}
        </div>
        <div style="font-size:9px; color:var(--vs-muted);">{{ $slot['period'] ?? '' }}</div>
      </div>
      <div class="vs-class-card {{ $isNow ? 'now' : '' }}">
        <div class="vs-class-bar" style="background:{{ $slotColor }};"></div>
        <div style="flex:1; min-width:0;">
          <div style="font-size:13px; font-weight:700; color:{{ $isDone ? 'var(--vs-muted)' : 'var(--vs-text)' }}; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
            {{ $slot['subject'] ?? 'Class' }}
          </div>
          <div style="font-size:11px; color:var(--vs-sub);">
            {{ $slot['teacher'] ?? '' }}{{ isset($slot['room']) ? ' · Room ' . $slot['room'] : '' }}
          </div>
        </div>
        @if($isNow)
          <span class="vs-pill" style="color:var(--vs-green); background:rgba(52,211,153,0.15); flex-shrink:0;">Now</span>
        @elseif($isDone)
          <span class="vs-pill" style="color:var(--vs-muted); background:rgba(61,102,128,0.22); flex-shrink:0;">Done</span>
        @endif
      </div>
    </div>
    @endforeach
  </div>

  {{-- Upcoming exams fallback if no today's classes --}}
  @elseif(!empty($getUpcomingExams) && $getUpcomingExams->count())
  <div>
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div class="vs-section-label" style="margin-bottom:0;">Upcoming Exams</div>
      <a href="{{ route('sms.student.exam-timetable') }}" style="font-size:11px; color:var(--vs-teal); font-weight:600; text-decoration:none;">See all</a>
    </div>
    @foreach($getUpcomingExams->take(3) as $exam)
    <div class="vs-card" style="margin-bottom:8px; padding:12px 14px;">
      <div style="display:flex; align-items:center; gap:10px;">
        <div style="width:38px; height:38px; border-radius:10px; background:rgba(248,113,113,0.12); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">📝</div>
        <div style="flex:1; min-width:0;">
          <div style="font-size:13px; font-weight:600; color:var(--vs-text);">{{ $exam->subject_name ?? 'Exam' }}</div>
          <div style="font-size:11px; color:var(--vs-sub);">{{ $exam->exam_date ? date('d M Y', strtotime($exam->exam_date)) : '' }}</div>
        </div>
        <span class="vs-pill" style="color:var(--vs-red); background:rgba(248,113,113,0.12); flex-shrink:0;">Exam</span>
      </div>
    </div>
    @endforeach
  </div>
  @endif

  {{-- ── Pending Homework ── --}}
  @if(!empty($getRecentHomework) && $getRecentHomework->count())
  <div>
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div class="vs-section-label" style="margin-bottom:0;">Pending Homework</div>
      <a href="{{ route('student.homework.index') }}" style="font-size:11px; color:var(--vs-teal); font-weight:600; text-decoration:none;">See all</a>
    </div>
    @foreach($getRecentHomework->take(4) as $hw)
    @php
      $hwColor = $subjectColors[$loop->index % count($subjectColors)];
      $dueDate = $hw->submission_date ? (is_string($hw->submission_date) ? $hw->submission_date : $hw->submission_date->format('Y-m-d')) : null;
      $dueDays = $dueDate ? now()->diffInDays($dueDate, false) : null;
      $isOverdue = $dueDays !== null && $dueDays < 0;
      $dueSoon   = $dueDays !== null && $dueDays >= 0 && $dueDays <= 2;
      $dueBadgeColor = $isOverdue ? 'var(--vs-red)' : ($dueSoon ? 'var(--vs-orange)' : 'var(--vs-muted)');
      $dueLabel = $dueDate ? ($isOverdue ? 'Overdue' : ($dueDays == 0 ? 'Due Today' : ($dueDays == 1 ? 'Due Tomorrow' : 'Due '.date('d M', strtotime($dueDate))))) : 'Soon';
      $hwSubmitRoute = route('student.homework.submit', $hw->id);
    @endphp
    <a href="{{ $hwSubmitRoute }}" class="vs-hw-dash-card">
      <div style="display:flex; align-items:flex-start; gap:10px;">
        <div style="width:38px; height:38px; border-radius:10px; background:{{ $hwColor }}18; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; margin-top:1px;">📚</div>
        <div style="flex:1; min-width:0;">
          <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:6px; margin-bottom:3px;">
            <div style="font-size:13px; font-weight:700; color:var(--vs-text); line-height:1.3;">
              {{ $hw->title ?? 'Homework' }}
            </div>
            <span class="vs-pill" style="color:var(--vs-orange); background:rgba(251,146,60,0.15); flex-shrink:0;">Pending</span>
          </div>
          <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin-bottom:4px;">
            <span style="font-size:11px; font-weight:700; color:{{ $hwColor }}; background:{{ $hwColor }}18; padding:1px 7px; border-radius:999px;">
              {{ $hw->subject_name ?? 'Subject' }}
            </span>
            @if($hw->class_name ?? null)
              <span style="font-size:10px; color:var(--vs-muted);">· {{ $hw->class_name }}</span>
            @endif
          </div>
          <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            @if($hw->created_by_name ?? null)
              <div style="font-size:11px; color:var(--vs-sub);">
                <span style="color:var(--vs-muted);">By</span> {{ $hw->created_by_name }}
              </div>
            @endif
            @if($hw->homework_date ?? null)
              <div style="font-size:11px; color:var(--vs-sub);">
                <span style="color:var(--vs-muted);">Set</span> {{ date('d M', strtotime(is_string($hw->homework_date) ? $hw->homework_date : $hw->homework_date->format('Y-m-d'))) }}
              </div>
            @endif
          </div>
          <div style="margin-top:5px; display:flex; align-items:center; gap:5px;">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="{{ $dueBadgeColor }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
            </svg>
            <span style="font-size:11px; font-weight:700; color:{{ $dueBadgeColor }};">{{ $dueLabel }}</span>
            @if($isOverdue)
              <span style="font-size:10px; color:var(--vs-red); margin-left:2px;">⚠ {{ abs((int)$dueDays) }} days overdue</span>
            @endif
          </div>
        </div>
      </div>
    </a>
    @endforeach
  </div>
  @endif

  {{-- ── Recent Notices ── --}}
  @if(!empty($getRecentNotice) && $getRecentNotice->count())
  <div>
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div class="vs-section-label" style="margin-bottom:0;">Recent Notices</div>
      <a href="{{ route('sms.student.notices') }}" style="font-size:11px; color:var(--vs-teal); font-weight:600; text-decoration:none;">See all</a>
    </div>
    @foreach($getRecentNotice as $notice)
    @php
      $isHoliday = str_contains(strtolower($notice->title ?? ''), 'holiday');
      $isExam    = str_contains(strtolower($notice->title ?? ''), 'exam') || str_contains(strtolower($notice->title ?? ''), 'test');
      $isEvent   = str_contains(strtolower($notice->title ?? ''), 'event') || str_contains(strtolower($notice->title ?? ''), 'celebrat');
      $nEmoji    = $isHoliday ? '🏖' : ($isExam ? '📝' : ($isEvent ? '🎉' : '📢'));
      $nBg       = $isHoliday ? 'rgba(251,146,60,0.12)' : ($isExam ? 'rgba(248,113,113,0.12)' : ($isEvent ? 'rgba(252,211,77,0.12)' : 'var(--vs-teal-bg)'));
      $nColor    = $isHoliday ? 'var(--vs-orange)' : ($isExam ? 'var(--vs-red)' : ($isEvent ? 'var(--vs-yellow)' : 'var(--vs-teal)'));
    @endphp
    <a href="{{ route('sms.student.notices') }}" class="vs-notice-card" style="text-decoration:none;">
      <div class="vs-notice-icon" style="background:{{ $nBg }}; font-size:18px;">{{ $nEmoji }}</div>
      <div style="flex:1; min-width:0;">
        <div style="font-size:13px; font-weight:600; color:var(--vs-text); margin-bottom:2px;">{{ $notice->title ?? 'Notice' }}</div>
        @if($notice->message ?? null)
          <div style="font-size:11px; color:var(--vs-sub); line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
            {{ strip_tags($notice->message) }}
          </div>
        @endif
        <div style="font-size:10px; color:var(--vs-muted); margin-top:4px;">
          {{ $notice->publish_date ? date('d M Y', strtotime($notice->publish_date)) : '' }}
        </div>
      </div>
      <span class="vs-pill" style="color:{{ $nColor }}; background:{{ $nBg }}; flex-shrink:0; align-self:flex-start; margin-top:2px;">
        {{ $isHoliday ? 'Holiday' : ($isExam ? 'Exam' : ($isEvent ? 'Event' : 'Notice')) }}
      </span>
    </a>
    @endforeach
  </div>
  @endif

  {{-- ── Feature tiles (transport/hostel/health) ── --}}
  @php
    $hasTransport = tenant()->hasFeature('transport');
    $hasHostel    = tenant()->hasFeature('hostel');
    $hasHealth    = tenant()->hasFeature('health');
  @endphp
  @if($hasTransport || $hasHostel || $hasHealth)
  <div>
    <div class="vs-section-label">My Services</div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      @if($hasTransport)
      <a href="{{ route('sms.student.transport') }}" style="flex:1; min-width:90px; text-decoration:none;">
        <div class="vs-card" style="text-align:center; padding:14px 10px; border-color:rgba(96,165,250,0.25);">
          <div style="font-size:22px; margin-bottom:6px;">🚌</div>
          <div style="font-size:11px; font-weight:700; color:var(--vs-blue);">Transport</div>
        </div>
      </a>
      @endif
      @if($hasHostel)
      <a href="{{ route('sms.student.hostel') }}" style="flex:1; min-width:90px; text-decoration:none;">
        <div class="vs-card" style="text-align:center; padding:14px 10px; border-color:rgba(52,211,153,0.25);">
          <div style="font-size:22px; margin-bottom:6px;">🏠</div>
          <div style="font-size:11px; font-weight:700; color:var(--vs-green);">Hostel</div>
        </div>
      </a>
      @endif
      @if($hasHealth)
      <a href="{{ route('sms.student.health') }}" style="flex:1; min-width:90px; text-decoration:none;">
        <div class="vs-card" style="text-align:center; padding:14px 10px; border-color:rgba(248,113,113,0.25);">
          <div style="font-size:22px; margin-bottom:6px;">❤️</div>
          <div style="font-size:11px; font-weight:700; color:var(--vs-red);">Health</div>
        </div>
      </a>
      @endif
    </div>
  </div>
  @endif

  {{-- bottom spacer --}}
  <div style="height:4px;"></div>
</div>
@endsection
