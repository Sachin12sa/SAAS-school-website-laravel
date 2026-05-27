@extends('tenant.sms.layouts.student')

@section('style')
<style>
  .vs-stat-4 { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:20px; }
  .vs-att-stat {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 16px; padding: 16px; text-align: center;
  }
  /* Calendar */
  .vs-cal-wrap {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 18px; overflow: hidden; margin-bottom: 16px;
  }
  .vs-cal-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 16px 10px;
  }
  .vs-cal-month { font-size: 16px; font-weight: 800; color: var(--vs-text); }
  .vs-cal-nav {
    width: 32px; height: 32px; border-radius: 9px;
    background: var(--vs-surface); border: 1px solid var(--vs-border);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; color: var(--vs-sub);
  }
  .vs-cal-grid {
    padding: 0 12px 14px;
    display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px;
  }
  .vs-cal-day-label {
    text-align: center; font-size: 10px; font-weight: 700;
    color: var(--vs-muted); padding: 4px 0; text-transform: uppercase;
  }
  .vs-cal-day {
    aspect-ratio: 1; border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 600;
    color: var(--vs-sub); cursor: default;
    transition: all 0.12s;
  }
  .vs-cal-day.empty { background: transparent; }
  .vs-cal-day.present { background: rgba(0,200,168,0.15); color: var(--vs-teal); border: 1px solid rgba(0,200,168,0.3); }
  .vs-cal-day.absent  { background: rgba(248,113,113,0.15); color: var(--vs-red); border: 1px solid rgba(248,113,113,0.3); }
  .vs-cal-day.late    { background: rgba(251,146,60,0.15); color: var(--vs-orange); border: 1px solid rgba(251,146,60,0.3); }
  .vs-cal-day.holiday { background: rgba(61,102,128,0.18); color: var(--vs-muted); }
  .vs-cal-day.today { outline: 2px solid var(--vs-teal); outline-offset: -2px; }
  /* legend */
  .vs-legend { display: flex; gap: 14px; justify-content: center; padding: 10px 0 14px; flex-wrap: wrap; }
  .vs-legend-item { display: flex; align-items: center; gap: 5px; font-size: 10px; color: var(--vs-sub); font-weight: 600; }
  .vs-legend-dot { width: 8px; height: 8px; border-radius: 50%; }
  /* rate bar */
  .vs-rate-bar {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 16px; padding: 16px;
  }
  /* Table */
  .vs-att-row {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 0; border-bottom: 1px solid var(--vs-border);
  }
  .vs-att-row:last-child { border-bottom: none; }
</style>
@endsection

@section('content')
@php
  $present  = $overallPresent  ?? 0;
  $absent   = $overallAbsent   ?? 0;
  $late     = $overallLate     ?? 0;
  $holiday  = $overallHoliday  ?? 0;
  $total    = $overallTotal    ?? ($present + $absent + $late);
  $percent  = $attendancePercent ?? ($total > 0 ? round(($present / $total) * 100) : 0);
  $barColor = $percent >= 75 ? '#00C8A8' : ($percent >= 50 ? '#FB923C' : '#F87171');

  // Build calendar data
  $calMonth = request('month', date('n'));
  $calYear  = request('year', date('Y'));
  $firstDay = mktime(0,0,0,$calMonth,1,$calYear);
  $daysInMonth = (int) date('t', $firstDay);
  $startWeekday = (int) date('w', $firstDay); // 0=Sun

  // Index attendance records by day
  $attByDay = [];
  if (!empty($getRecord)) {
    foreach ($getRecord as $rec) {
      if (isset($rec->date)) {
        $d = (int) date('j', strtotime($rec->date));
        $attByDay[$d] = $rec->attendance_type ?? 0;
      } elseif (isset($rec->attendance_date)) {
        $d = (int) date('j', strtotime($rec->attendance_date));
        $attByDay[$d] = $rec->attendance_type ?? 0;
      }
    }
  }
  // attendance_type: 1=present, 2=absent, 3=late, 4=halfday, 5=holiday
  $monthNames = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  $prevMonth = $calMonth == 1 ? ['m'=>12,'y'=>$calYear-1] : ['m'=>$calMonth-1,'y'=>$calYear];
  $nextMonth = $calMonth == 12 ? ['m'=>1,'y'=>$calYear+1] : ['m'=>$calMonth+1,'y'=>$calYear];
@endphp

<div style="padding:16px; display:flex; flex-direction:column; gap:0;">

  {{-- Page title --}}
  <div style="margin-bottom:18px;">
    <div class="vs-page-title">My Attendance</div>
    <div class="vs-page-sub">{{ $total }} records total</div>
  </div>

  {{-- ── Stat boxes ── --}}
  <div class="vs-stat-4">
    <div class="vs-att-stat">
      <div style="font-size:26px; font-weight:800; color:var(--vs-teal); line-height:1;">{{ $present }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Present</div>
    </div>
    <div class="vs-att-stat">
      <div style="font-size:26px; font-weight:800; color:var(--vs-red); line-height:1;">{{ $absent }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Absent</div>
    </div>
    <div class="vs-att-stat">
      <div style="font-size:26px; font-weight:800; color:var(--vs-muted); line-height:1;">{{ $holiday }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Holiday</div>
    </div>
    <div class="vs-att-stat">
      <div style="font-size:26px; font-weight:800; color:var(--vs-orange); line-height:1;">{{ $late }}</div>
      <div style="font-size:11px; color:var(--vs-sub); margin-top:4px;">Late</div>
    </div>
  </div>

  {{-- ── Calendar ── --}}
  <div class="vs-cal-wrap" style="margin-bottom:16px;">
    <div class="vs-cal-header">
      <a href="?month={{ $prevMonth['m'] }}&year={{ $prevMonth['y'] }}" class="vs-cal-nav" style="text-decoration:none;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
      </a>
      <div class="vs-cal-month">{{ $monthNames[$calMonth] }} {{ $calYear }}</div>
      <a href="?month={{ $nextMonth['m'] }}&year={{ $nextMonth['y'] }}" class="vs-cal-nav" style="text-decoration:none;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
      </a>
    </div>

    <div class="vs-cal-grid">
      {{-- Day labels --}}
      @foreach(['S','M','T','W','T','F','S'] as $dl)
        <div class="vs-cal-day-label">{{ $dl }}</div>
      @endforeach

      {{-- Empty cells before first day --}}
      @for($e = 0; $e < $startWeekday; $e++)
        <div class="vs-cal-day empty"></div>
      @endfor

      {{-- Days --}}
      @for($d = 1; $d <= $daysInMonth; $d++)
        @php
          $type = $attByDay[$d] ?? null;
          $cls = '';
          if ($type == 1) $cls = 'present';
          elseif ($type == 2) $cls = 'absent';
          elseif ($type == 3 || $type == 4) $cls = 'late';
          elseif ($type == 5) $cls = 'holiday';
          $isToday = ($d == (int)date('j') && $calMonth == (int)date('n') && $calYear == (int)date('Y'));
        @endphp
        <div class="vs-cal-day {{ $cls }} {{ $isToday ? 'today' : '' }}">{{ $d }}</div>
      @endfor
    </div>

    {{-- Legend --}}
    <div class="vs-legend">
      <div class="vs-legend-item"><div class="vs-legend-dot" style="background:#00C8A8;"></div> Present</div>
      <div class="vs-legend-item"><div class="vs-legend-dot" style="background:#F87171;"></div> Absent</div>
      <div class="vs-legend-item"><div class="vs-legend-dot" style="background:#FB923C;"></div> Late</div>
      <div class="vs-legend-item"><div class="vs-legend-dot" style="background:#3D6680;"></div> Holiday</div>
    </div>
  </div>

  {{-- ── Attendance Rate ── --}}
  <div class="vs-rate-bar" style="margin-bottom:16px;">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <div style="font-size:14px; font-weight:700; color:var(--vs-text);">Attendance Rate</div>
      <div style="font-size:20px; font-weight:800; color:{{ $barColor }};">{{ $percent }}%</div>
    </div>
    <div style="height:8px; border-radius:99px; background:rgba(255,255,255,0.06); overflow:hidden;">
      <div style="height:100%; width:{{ $percent }}%; background:{{ $barColor }}; border-radius:99px; transition:width 0.4s;"></div>
    </div>
    <div style="font-size:11px; color:{{ $barColor }}; margin-top:8px;">
      {{ $percent >= 75 ? "Min. 75% required · You're above threshold ✓" : "Min. 75% required · Below threshold — attend more classes" }}
    </div>
  </div>

  {{-- ── Recent records list ── --}}
  @if(!empty($getRecord) && count($getRecord))
  <div class="vs-card" style="padding:16px; margin-bottom:16px;">
    <div class="vs-section-label" style="margin-bottom:12px;">Recent Records</div>
    @foreach($getRecord->take(15) as $rec)
    @php
      $rType = $rec->attendance_type ?? 0;
      $rColor = match((int)$rType) { 1=>'var(--vs-teal)', 2=>'var(--vs-red)', 3=>'var(--vs-orange)', 4=>'var(--vs-orange)', 5=>'var(--vs-muted)', default=>'var(--vs-muted)' };
      $rLabel = match((int)$rType) { 1=>'Present', 2=>'Absent', 3=>'Late', 4=>'Half Day', 5=>'Holiday', default=>'—' };
      $rDate  = $rec->date ?? $rec->attendance_date ?? null;
    @endphp
    <div class="vs-att-row">
      <div style="width:42px; height:42px; border-radius:12px; background:{{ $rColor }}18; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
        @if((int)$rType===1)<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="{{ $rColor }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        @elseif((int)$rType===2)<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="{{ $rColor }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        @else<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="{{ $rColor }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4m0 4h.01"/></svg>
        @endif
      </div>
      <div style="flex:1;">
        <div style="font-size:13px; font-weight:600; color:var(--vs-text);">
          {{ $rDate ? date('d M Y', strtotime($rDate)) : '—' }}
        </div>
        <div style="font-size:11px; color:var(--vs-sub);">
          {{ $rec->week_name ?? date('l', strtotime($rDate ?? 'now')) }}
        </div>
      </div>
      <span class="vs-pill" style="color:{{ $rColor }}; background:{{ $rColor }}18; flex-shrink:0;">{{ $rLabel }}</span>
    </div>
    @endforeach
  </div>
  @endif

</div>
@endsection
