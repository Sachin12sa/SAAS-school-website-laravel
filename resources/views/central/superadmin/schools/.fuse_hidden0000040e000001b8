@extends('central.superadmin.layouts.app')
@section('title', 'Impersonation Audit Log')
@section('heading', 'Impersonation Audit Log')
@section('subheading', 'Every super admin school access session — who entered, why, and for how long')

@section('content')

{{-- ── Filter bar ── --}}
<form method="GET" class="flex items-center gap-3 mb-6 flex-wrap">
    <input type="text" name="tenant" value="{{ request('tenant') }}" placeholder="Filter by school…"
        class="px-3 py-2 rounded-lg text-xs outline-none"
        style="background:#111118;border:1px solid rgba(255,255,255,.1);color:#e8e8f0;width:200px;">
    <input type="text" name="admin" value="{{ request('admin') }}" placeholder="Filter by admin…"
        class="px-3 py-2 rounded-lg text-xs outline-none"
        style="background:#111118;border:1px solid rgba(255,255,255,.1);color:#e8e8f0;width:180px;">
    <select name="status" class="px-3 py-2 rounded-lg text-xs outline-none"
        style="background:#111118;border:1px solid rgba(255,255,255,.1);color:#e8e8f0;">
        <option value="">All sessions</option>
        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active now</option>
        <option value="closed"   {{ request('status') === 'closed'   ? 'selected' : '' }}>Closed</option>
    </select>
    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold transition-all"
        style="background:#00d4a0;color:#0a0a0f">Filter</button>
    @if(request()->hasAny(['tenant','admin','status']))
    <a href="{{ route('superadmin.impersonation-logs') }}" class="text-xs font-mono" style="color:#6b6b80">Clear</a>
    @endif
    <span class="ml-auto font-mono text-xs" style="color:#6b6b80">{{ $logs->total() }} records</span>
</form>

{{-- ── Table ── --}}
<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">

    {{-- Summary stat strip --}}
    @php
        $activeCount = \App\Models\ImpersonationLog::whereNull('ended_at')->count();
        $todayCount  = \App\Models\ImpersonationLog::whereDate('started_at', today())->count();
        $avgSec      = \App\Models\ImpersonationLog::whereNotNull('duration_seconds')->avg('duration_seconds');
        $avgMin      = $avgSec ? round($avgSec / 60, 1) : 0;
    @endphp
    <div class="grid grid-cols-3 divide-x" style="border-bottom:1px solid rgba(255,255,255,.07);divide-color:rgba(255,255,255,.07)">
        @foreach([
            ['Active sessions', $activeCount, $activeCount > 0 ? '#f5a623' : '#6b6b80'],
            ['Sessions today',  $todayCount,  '#00d4a0'],
            ['Avg duration',    $avgMin . ' min', '#6b6b80'],
        ] as [$lbl, $val, $clr])
        <div class="px-6 py-4">
            <p class="font-mono text-xs mb-1" style="color:#6b6b80">{{ $lbl }}</p>
            <p class="font-head text-2xl font-bold" style="color:{{ $clr }}">{{ $val }}</p>
        </div>
        @endforeach
    </div>

    <table class="w-full text-sm">
        <thead>
            <tr style="background:rgba(255,255,255,.02)">
                @foreach(['When','Super Admin','School','Reason','Duration','Status','Action'] as $h)
                <th class="px-5 py-3 text-left font-mono" style="font-size:9px;text-transform:uppercase;letter-spacing:.08em;color:#6b6b80">{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr style="border-top:1px solid rgba(255,255,255,.04)"
                onmouseover="this.style.background='rgba(255,255,255,.02)'"
                onmouseout="this.style.background=''">

                {{-- When --}}
                <td class="px-5 py-3.5">
                    <p class="text-xs font-medium" style="color:#e8e8f0">{{ $log->started_at->format('M j, Y') }}</p>
                    <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">{{ $log->started_at->format('H:i:s') }}</p>
                </td>

                {{-- Super Admin --}}
                <td class="px-5 py-3.5">
                    <p class="text-xs font-medium" style="color:#e8e8f0">{{ $log->super_admin_name }}</p>
                    <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">{{ $log->ip_address }}</p>
                </td>

                {{-- School --}}
                <td class="px-5 py-3.5">
                    <p class="text-xs font-medium" style="color:#e8e8f0">{{ $log->tenant_name }}</p>
                    @if($log->impersonated_user_name)
                    <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">as {{ $log->impersonated_user_name }}</p>
                    @endif
                </td>

                {{-- Reason --}}
                <td class="px-5 py-3.5" style="max-width:260px;">
                    <p class="text-xs" style="color:#c4c4d0;line-height:1.5;">{{ $log->reason }}</p>
                </td>

                {{-- Duration --}}
                <td class="px-5 py-3.5 font-mono text-xs" style="color:#6b6b80">
                    {{ $log->formattedDuration() }}
                </td>

                {{-- Status --}}
                <td class="px-5 py-3.5">
                    @if(is_null($log->ended_at))
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full font-mono font-bold"
                        style="font-size:9px;background:rgba(245,166,35,.12);color:#f5a623">
                        <span style="width:5px;height:5px;border-radius:50%;background:#f5a623;display:inline-block;animation:pulse 1.5s infinite"></span>
                        ACTIVE
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-mono font-bold"
                        style="font-size:9px;background:rgba(255,255,255,.05);color:#6b6b80">
                        CLOSED
                    </span>
                    @endif
                </td>

                {{-- Action --}}
                <td class="px-5 py-3.5">
                    @if(is_null($log->ended_at))
                    <form method="POST" action="{{ route('superadmin.impersonation-logs.close', $log) }}"
                        onsubmit="return confirm('Mark this impersonation session as closed?');">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-full font-mono font-bold transition-all"
                            style="font-size:9px;background:rgba(255,255,255,.06);color:#c4c4d0;border:1px solid rgba(255,255,255,.09)">
                            Close
                        </button>
                    </form>
                    @else
                    <span class="font-mono" style="font-size:10px;color:#3f3f52">—</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">
                    No impersonation sessions recorded yet.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Pagination --}}
@if($logs->hasPages())
<div class="mt-4 flex justify-end">
    {{ $logs->links() }}
</div>
@endif

@push('styles')
<style>
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50%       { opacity: .4; }
}
</style>
@endpush

@endsection
