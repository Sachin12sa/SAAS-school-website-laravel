@extends('tenant.sms.layouts.student')

@section('style')
<style>
  .vs-day-strip {
    display: flex; gap: 6px; overflow-x: auto;
    padding: 0 16px 16px; scrollbar-width: none;
  }
  .vs-day-strip::-webkit-scrollbar { display: none; }

  .vs-day-btn {
    flex-shrink: 0; display: flex; flex-direction: column;
    align-items: center; gap: 2px; cursor: pointer;
    padding: 8px 10px; border-radius: 14px;
    background: var(--vs-card); border: 1px solid var(--vs-border);
    min-width: 46px; text-decoration: none;
    transition: all 0.15s;
  }
  .vs-day-btn.active {
    background: var(--vs-teal); border-color: var(--vs-teal);
  }
  .vs-day-btn .day-name {
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.3px; color: var(--vs-muted);
  }
  .vs-day-btn.active .day-name { color: #07111C; }
  .vs-day-btn .day-num {
    font-size: 17px; font-weight: 800; color: var(--vs-text);
  }
  .vs-day-btn.active .day-num { color: #07111C; }
  .vs-day-btn .day-dot {
    width: 4px; height: 4px; border-radius: 50%;
    background: var(--vs-teal);
  }
  .vs-day-btn.active .day-dot { background: #07111C; }

  /* Slot row */
  .vs-slot-row {
    display: flex; gap: 12px; align-items: stretch; margin-bottom: 8px;
  }
  .vs-slot-time {
    width: 44px; flex-shrink: 0; text-align: right;
    padding-top: 4px;
  }
  .vs-slot-card {
    flex: 1; background: var(--vs-card);
    border: 1px solid var(--vs-border); border-radius: 14px;
    padding: 12px 14px;
    display: flex; align-items: center; gap: 10px;
  }
  .vs-slot-card.active-slot {
    border-color: rgba(0,200,168,0.4);
    background: rgba(0,200,168,0.07);
  }
  .vs-slot-bar { width: 4px; align-self: stretch; border-radius: 4px; flex-shrink: 0; min-height: 36px; }

  /* Break divider */
  .vs-break-div {
    display: flex; align-items: center; gap: 10px; margin: 6px 0;
  }
  .vs-break-line { flex: 1; height: 1px; background: var(--vs-border); }
  .vs-break-pill {
    padding: 3px 14px; border-radius: 99px;
    background: var(--vs-surface); border: 1px solid var(--vs-border);
    font-size: 11px; color: var(--vs-muted); font-weight: 600;
  }
</style>
@endsection

@section('content')
@php
  $slotColors = ['#00C8A8','#60A5FA','#FB923C','#F87171','#34D399','#FCD34D','#A78BFA'];
  $todayIndex = null;
  foreach ($getRecord as $i => $day) {
    if ($day['is_today'] ?? false) { $todayIndex = $i; break; }
  }
  $activeIndex = (int) request('day', $todayIndex ?? 0);
  // Generate week strip dates
  $weekStart = now()->startOfWeek(\Carbon\Carbon::SUNDAY);
@endphp

<div style="padding-top:16px; display:flex; flex-direction:column; gap:0;">

  {{-- Page title --}}
  <div style="padding: 0 16px 14px;">
    <div class="vs-page-title">Class Schedule</div>
  </div>

  {{-- ── Day strip ── --}}
  <div class="vs-day-strip">
    @foreach($getRecord as $i => $day)
    @php
      $dayDate = $weekStart->copy()->addDays($i);
    @endphp
    <a href="?day={{ $i }}" class="vs-day-btn {{ $i === $activeIndex ? 'active' : '' }}">
      <div class="day-name">{{ strtoupper(substr($day['week_name'] ?? 'Day', 0, 3)) }}</div>
      <div class="day-num">{{ $dayDate->format('d') }}</div>
      @if(count($day['slots'] ?? []) > 0)
        <div class="day-dot"></div>
      @endif
    </a>
    @endforeach
  </div>

  {{-- ── Schedule for active day ── --}}
  <div style="padding: 0 16px 16px;">
    @php
      $activeDay = $getRecord[$activeIndex] ?? null;
      $slots = $activeDay['slots'] ?? [];
      $colorIdx = 0;
    @endphp

    @if(count($slots))
      @php $prevEndTime = null; @endphp
      @foreach($slots as $si => $slot)
        @php
          $color = $slotColors[$colorIdx % count($slotColors)];
          $colorIdx++;
          $isActive = ($slot['is_active'] ?? false) || ($slot['is_now'] ?? false);

          // Insert break if gap > 0 between slots
          $showBreak = false;
          if ($si > 0 && $prevEndTime !== null && isset($slot['start_time'])) {
            if (strtotime($slot['start_time']) > strtotime($prevEndTime) + 60) {
              $showBreak = true;
            }
          }
          $prevEndTime = $slot['end_time'] ?? null;
        @endphp

        @if($showBreak)
        <div class="vs-break-div" style="padding: 0 0 8px;">
          <div class="vs-break-line"></div>
          <div class="vs-break-pill">Break</div>
          <div class="vs-break-line"></div>
        </div>
        @endif

        <div class="vs-slot-row">
          <div class="vs-slot-time">
            <div style="font-size:12px; font-weight:700; color:{{ $isActive ? 'var(--vs-teal)' : 'var(--vs-muted)' }};">
              {{ isset($slot['start_time']) ? date('g:i', strtotime($slot['start_time'])) : '' }}
            </div>
            <div style="font-size:9px; color:var(--vs-muted);">
              {{ isset($slot['end_time']) ? date('g:i', strtotime($slot['end_time'])) : '' }}
            </div>
          </div>
          <div class="vs-slot-card {{ $isActive ? 'active-slot' : '' }}">
            <div class="vs-slot-bar" style="background:{{ $color }};"></div>
            <div style="flex:1; min-width:0;">
              <div style="font-size:14px; font-weight:700; color:var(--vs-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                {{ $slot['subject_name'] ?? $slot['subject'] ?? 'Class' }}
              </div>
              <div style="font-size:11px; color:var(--vs-sub); margin-top:2px;">
                {{ $slot['teacher_name'] ?? '' }}{{ isset($slot['room']) ? ' · ' . $slot['room'] : '' }}
              </div>
            </div>
            @if($isActive)
              <span class="vs-pill" style="color:#00C8A8; background:rgba(0,200,168,0.15); flex-shrink:0; font-size:10px;">Now</span>
            @endif
          </div>
        </div>
      @endforeach
    @else
      <div style="text-align:center; padding:48px 0;">
        <div style="font-size:40px; margin-bottom:12px; opacity:0.4;">📅</div>
        <div style="font-size:15px; font-weight:700; color:var(--vs-text); margin-bottom:6px;">No classes today</div>
        <div style="font-size:12px; color:var(--vs-muted);">Enjoy your free day!</div>
      </div>
    @endif
  </div>

</div>
@endsection
