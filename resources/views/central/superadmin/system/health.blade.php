@extends('central.superadmin.layouts.app')
@section('title', 'System Health')
@section('heading', 'System Health')
@section('subheading', 'Platform metrics, queue status, and failed job monitor')

@php
    $__isSuperAdmin = auth('admin')->user()?->isSuperAdmin() ?? false;
@endphp

@section('actions')
    @if($__isSuperAdmin && $health['failed_jobs_count'] > 0)
        <form method="POST" action="{{ route('superadmin.health.retry-all') }}"
            onsubmit="return confirm('Re-queue all {{ $health['failed_jobs_count'] }} failed jobs?')">
            @csrf
            <button class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
                style="border:1px solid rgba(245,166,35,.2);color:#f5a623"
                onmouseover="this.style.background='rgba(245,166,35,.08)'"
                onmouseout="this.style.background=''">
                Retry all ({{ $health['failed_jobs_count'] }})
            </button>
        </form>
        <form method="POST" action="{{ route('superadmin.health.flush-all') }}"
            onsubmit="return confirm('Delete ALL failed jobs permanently?')">
            @csrf
            <button class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
                style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d"
                onmouseover="this.style.background='rgba(255,77,77,.08)'"
                onmouseout="this.style.background=''">
                Flush all
            </button>
        </form>
    @endif
@endsection

@section('content')

    {{-- ── Status cards ────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-4 gap-4 mb-6">
        @foreach([
            ['Active schools',    $health['active_tenants'],    '#34c88e', 'rgba(52,200,142,.12)'],
            ['Suspended schools', $health['suspended_tenants'], '#f5a623', 'rgba(245,166,35,.12)'],
            ['Failed jobs',       $health['failed_jobs_count'], $health['failed_jobs_count'] > 0 ? '#ff4d4d' : '#34c88e', $health['failed_jobs_count'] > 0 ? 'rgba(255,77,77,.12)' : 'rgba(52,200,142,.12)'],
            ['Pending jobs',      $health['pending_jobs'],      '#6b6b80', 'rgba(255,255,255,.06)'],
        ] as [$label, $val, $color, $bg])
            <div class="rounded-xl p-5 relative overflow-hidden"
                style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="absolute top-0 left-0 right-0 h-0.5" style="background:{{ $color }}"></div>
                <p class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">{{ $label }}</p>
                <p class="font-head text-3xl font-bold" style="color:{{ $color }}">{{ $val }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-5 mb-6">

        {{-- ── Platform info ──────────────────────────────────────────────── --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-4 pb-3"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Platform Info</h2>
            @foreach([
                ['PHP',     $health['php_version']],
                ['Laravel', $health['laravel_version']],
                ['Database',$health['db_driver']],
                ['Cache',   $health['cache_driver']],
                ['Queue',   $health['queue_driver']],
            ] as [$k, $v])
                <div class="flex items-center justify-between py-2"
                    style="border-bottom:1px solid rgba(255,255,255,.04)">
                    <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $k }}</span>
                    <span class="font-mono text-[10px] font-bold" style="color:#e8e8f0">{{ $v }}</span>
                </div>
            @endforeach
        </div>

        {{-- ── Queue status ──────────────────────────────────────────────── --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-4 pb-3"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Queue Status</h2>
            <div class="flex flex-col gap-3">
                <div class="flex items-center gap-3 p-3 rounded-xl"
                    style="background:{{ $health['failed_jobs_count'] > 0 ? 'rgba(255,77,77,.08)' : 'rgba(52,200,142,.08)' }};border:1px solid {{ $health['failed_jobs_count'] > 0 ? 'rgba(255,77,77,.2)' : 'rgba(52,200,142,.2)' }}">
                    <div class="w-2.5 h-2.5 rounded-full flex-shrink-0"
                        style="background:{{ $health['failed_jobs_count'] > 0 ? '#ff4d4d' : '#34c88e' }}"></div>
                    <div>
                        <p class="font-mono text-[10px] font-bold"
                            style="color:{{ $health['failed_jobs_count'] > 0 ? '#ff4d4d' : '#34c88e' }}">
                            {{ $health['failed_jobs_count'] > 0 ? 'ATTENTION NEEDED' : 'ALL CLEAR' }}
                        </p>
                        <p class="font-mono text-[9px] mt-0.5" style="color:#6b6b80">
                            {{ $health['failed_jobs_count'] }} failed · {{ $health['pending_jobs'] }} pending
                        </p>
                    </div>
                </div>

                @if(count($recentFailures) > 0)
                    <p class="font-mono text-[9px] uppercase tracking-widest mt-1" style="color:#6b6b80">Recent failures</p>
                    @foreach($recentFailures as $job)
                        <div class="p-3 rounded-xl" style="background:rgba(255,77,77,.05);border:1px solid rgba(255,77,77,.1)">
                            <p class="font-mono text-[10px] font-bold truncate" style="color:#ff4d4d">
                                {{ class_basename(json_decode($job->payload)->displayName ?? '–') }}
                            </p>
                            <p class="font-mono text-[9px] mt-0.5 truncate" style="color:#6b6b80">
                                {{ \Carbon\Carbon::parse($job->failed_at)->diffForHumans() }}
                            </p>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- ── Quick actions ──────────────────────────────────────────────── --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-4 pb-3"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">Artisan Quick Actions</h2>
            @if($__isSuperAdmin)
            <div class="space-y-2">
                @foreach([
                    [route('superadmin.health.clear-cache'), 'Clear application cache', '#38bdf8', 'rgba(56,189,248,.2)', 'Clears cache, config, route, and view caches'],
                    [route('superadmin.health.retry-all'), 'Retry all failed jobs', '#f5a623', 'rgba(245,166,35,.2)', 'Caution: re-processes all failures'],
                    [route('superadmin.health.flush-all'), 'Flush all failed jobs',  '#ff4d4d', 'rgba(255,77,77,.2)',  'Warning: permanently deletes failures'],
                ] as [$action, $label, $color, $border, $hint])
                    <form method="POST" action="{{ $action }}"
                        onsubmit="return confirm('{{ $hint }}. Continue?')">
                        @csrf
                        <button class="w-full py-2.5 rounded-xl text-xs font-medium transition-all text-left px-4"
                            style="border:1px solid {{ $border }};color:{{ $color }};background:transparent"
                            onmouseover="this.style.background='rgba(255,255,255,.04)'"
                            onmouseout="this.style.background='transparent'">
                            {{ $label }}
                        </button>
                    </form>
                @endforeach
            </div>
            @else
            <p class="font-mono text-[10px] leading-relaxed" style="color:#6b6b80">
                Read-only — cache clearing and queue remediation require full Super Admin access.
            </p>
            @endif

            <div class="mt-4 pt-4" style="border-top:1px solid rgba(255,255,255,.07)">
                <p class="font-mono text-[9px] uppercase tracking-widest mb-2" style="color:#6b6b80">Note</p>
                <p class="font-mono text-[10px] leading-relaxed" style="color:#6b6b80">
                    Queue workers must be running for jobs to process. Run
                    <code class="px-1 py-0.5 rounded text-[9px]"
                        style="background:rgba(255,255,255,.08);color:#e8e8f0">
                        php artisan queue:work
                    </code>
                    on the server.
                </p>
            </div>
        </div>
    </div>

    {{-- ── Failed Jobs Table ───────────────────────────────────────────────── --}}
    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="px-5 py-4 flex items-center justify-between"
            style="border-bottom:1px solid rgba(255,255,255,.07)">
            <div>
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Failed Jobs</h2>
                <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">{{ $failedJobs->total() }} total failed jobs</p>
            </div>
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach(['Job class', 'Connection', 'Queue', 'Failed at', 'Actions'] as $h)
                        <th class="px-5 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($failedJobs as $job)
                    @php
                        $payload    = json_decode($job->payload, true);
                        $jobClass   = $payload['displayName'] ?? 'Unknown';
                        $exception  = Str::limit($job->exception, 120);
                    @endphp
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'"
                        onmouseout="this.style.background=''">
                        <td class="px-5 py-4">
                            <p class="font-mono text-[11px] font-bold" style="color:#e8e8f0">
                                {{ class_basename($jobClass) }}
                            </p>
                            <p class="font-mono text-[9px] mt-1 max-w-xs truncate" style="color:#ff4d4d"
                                title="{{ $job->exception }}">
                                {{ $exception }}
                            </p>
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $job->connection }}</td>
                        <td class="px-5 py-4">
                            <span class="font-mono text-[9px] px-2 py-1 rounded"
                                style="background:rgba(255,255,255,.06);color:#e8e8f0">{{ $job->queue }}</span>
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ \Carbon\Carbon::parse($job->failed_at)->format('M d, Y H:i') }}
                            <span class="block text-[9px] mt-0.5" style="color:#6b6b80">
                                {{ \Carbon\Carbon::parse($job->failed_at)->diffForHumans() }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            @if($__isSuperAdmin)
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('superadmin.health.retry', $job->uuid) }}">
                                    @csrf
                                    <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                        style="border:1px solid rgba(245,166,35,.2);color:#f5a623"
                                        onmouseover="this.style.background='rgba(245,166,35,.08)'"
                                        onmouseout="this.style.background=''">
                                        Retry
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('superadmin.health.delete-job', $job->uuid) }}"
                                    onsubmit="return confirm('Delete this failed job?')">
                                    @csrf
                                    <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                        style="border:1px solid rgba(255,77,77,.15);color:#ff4d4d"
                                        onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                        onmouseout="this.style.background=''">
                                        Delete
                                    </button>
                                </form>
                            </div>
                            @else
                            <span class="font-mono text-[10px]" style="color:#475569">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-14 text-center">
                            <div class="flex flex-col items-center gap-2">
                                <svg class="w-8 h-8" fill="none" stroke="#34c88e" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p class="font-mono text-xs" style="color:#34c88e">No failed jobs — queue is healthy!</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if($failedJobs->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">
                {{ $failedJobs->links() }}
            </div>
        @endif
    </div>
@endsection
