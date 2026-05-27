@extends('tenant.sms.layouts.student')

@section('style')
<style>
  .vs-notice-item {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 16px; padding: 14px; margin-bottom: 10px;
    display: flex; gap: 12px; align-items: flex-start;
    cursor: pointer; transition: border-color 0.15s;
  }
  .vs-notice-item:hover { border-color: rgba(0,200,168,0.3); }
  .vs-notice-emoji {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 20px;
  }
  .vs-notice-body { flex: 1; min-width: 0; }
  .vs-notice-title { font-size: 14px; font-weight: 700; color: var(--vs-text); line-height: 1.3; margin-bottom: 4px; }
  .vs-notice-meta { font-size: 11px; color: var(--vs-muted); }
  .vs-notice-msg { font-size: 12px; color: var(--vs-sub); margin-top: 6px; line-height: 1.5; }
  .vs-search-wrap {
    background: var(--vs-card); border: 1px solid var(--vs-border);
    border-radius: 14px; display: flex; align-items: center; gap: 10px;
    padding: 10px 14px; margin-bottom: 16px;
  }
  .vs-search-wrap input {
    flex: 1; background: transparent; border: none; outline: none;
    font-family: 'Outfit', sans-serif; font-size: 14px;
    color: var(--vs-text);
  }
  .vs-search-wrap input::placeholder { color: var(--vs-muted); }
</style>
@endsection

@section('content')
<div style="padding:16px; display:flex; flex-direction:column; gap:0;">

  {{-- Title --}}
  <div style="margin-bottom:16px;">
    <div class="vs-page-title">Notice Board</div>
    <div class="vs-page-sub">{{ $getRecord->total() }} {{ Str::plural('notice', $getRecord->total()) }}</div>
  </div>

  {{-- Search --}}
  <form method="GET" action="">
    <div class="vs-search-wrap">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--vs-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
      </svg>
      <input type="text" name="title" value="{{ request('title') }}" placeholder="Search notices…" />
      @if(request('title'))
        <a href="{{ route('sms.student.notices') }}" style="color:var(--vs-muted); text-decoration:none; font-size:18px; line-height:1;">&times;</a>
      @else
        <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--vs-teal)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 18l6-6-6-6"/>
          </svg>
        </button>
      @endif
    </div>
  </form>

  {{-- Notices --}}
  @forelse($getRecord as $notice)
  @php
    $isHoliday = str_contains(strtolower($notice->title ?? ''), 'holiday');
    $isEvent   = str_contains(strtolower($notice->title ?? ''), 'event') || str_contains(strtolower($notice->title ?? ''), 'celebrat');
    $isExam    = str_contains(strtolower($notice->title ?? ''), 'exam') || str_contains(strtolower($notice->title ?? ''), 'test');
    $emoji  = $isHoliday ? '🏖' : ($isExam ? '📝' : ($isEvent ? '🎉' : '📢'));
    $bgColor = $isHoliday ? 'rgba(251,146,60,0.12)' : ($isExam ? 'rgba(248,113,113,0.12)' : ($isEvent ? 'rgba(252,211,77,0.12)' : 'var(--vs-teal-bg)'));
    $labelColor = $isHoliday ? 'var(--vs-orange)' : ($isExam ? 'var(--vs-red)' : ($isEvent ? 'var(--vs-yellow)' : 'var(--vs-teal)'));
    $label = $isHoliday ? 'Holiday' : ($isExam ? 'Exam' : ($isEvent ? 'Event' : 'Notice'));
  @endphp
  <div class="vs-notice-item">
    <div class="vs-notice-emoji" style="background:{{ $bgColor }};">{{ $emoji }}</div>
    <div class="vs-notice-body">
      <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:8px;">
        <div class="vs-notice-title">{{ $notice->title }}</div>
        <span class="vs-pill" style="color:{{ $labelColor }}; background:{{ $bgColor }}; flex-shrink:0; margin-top:2px;">{{ $label }}</span>
      </div>
      <div class="vs-notice-meta">
        {{ $notice->publish_date ? date('d M Y', strtotime($notice->publish_date)) : '' }}
        @if($notice->user_type_name ?? null) · For {{ $notice->user_type_name }} @endif
      </div>
      @if($notice->message)
        <div class="vs-notice-msg" style="display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
          {{ strip_tags($notice->message) }}
        </div>
      @endif
    </div>
  </div>
  @empty
  <div style="text-align:center; padding:60px 0;">
    <div style="font-size:44px; margin-bottom:12px; opacity:0.3;">📢</div>
    <div style="font-size:15px; font-weight:700; color:var(--vs-text); margin-bottom:6px;">No notices yet</div>
    <div style="font-size:12px; color:var(--vs-muted);">Check back later for announcements.</div>
  </div>
  @endforelse

  {{-- Pagination --}}
  @if($getRecord->hasPages())
  <div style="display:flex; gap:8px; justify-content:center; margin-top:8px; padding-bottom:8px;">
    @if($getRecord->onFirstPage())
      <span style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-muted);">← Prev</span>
    @else
      <a href="{{ $getRecord->previousPageUrl() }}" style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); text-decoration:none;">← Prev</a>
    @endif

    <span style="padding:8px 16px; border-radius:10px; background:var(--vs-teal-bg); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); font-weight:700;">{{ $getRecord->currentPage() }}</span>

    @if($getRecord->hasMorePages())
      <a href="{{ $getRecord->nextPageUrl() }}" style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-teal); text-decoration:none;">Next →</a>
    @else
      <span style="padding:8px 16px; border-radius:10px; background:var(--vs-card); border:1px solid var(--vs-border); font-size:13px; color:var(--vs-muted);">Next →</span>
    @endif
  </div>
  @endif

</div>
@endsection
