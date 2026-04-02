@extends('central.superadmin.layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Platform Dashboard')
@section('subheading', now()->format('l, F j, Y') . ' · ' . $stats['total_schools'] . ' schools registered')

@section('actions')
    <a href="{{ route('superadmin.schools.create') }}" class="px-4 py-2 rounded-lg text-xs font-semibold transition-all"
        style="background:#00d4a0;color:#0a0a0f" onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
        + New school
    </a>
@endsection

@section('content')

    {{-- Stat cards --}}
    <div class="grid grid-cols-4 gap-4 mb-6">
        @foreach ([['Total schools', $stats['total_schools'], 'c-teal', '+' . App\Models\Tenant::whereMonth('created_at', now()->month)->count() . ' this month'], ['Active', $stats['active_schools'], 'c-green', $stats['active_schools'] . ' / ' . $stats['total_schools'] . ' schools'], ['On trial', $stats['trial'], 'c-amber', 'free tier'], ['Suspended', $stats['suspended'], 'c-red', 'payment overdue']] as [$label, $num, $color, $sub])
            <div class="rounded-xl p-5 relative overflow-hidden"
                style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="absolute top-0 left-0 right-0 h-0.5"
                    style="background:{{ match ($color) {'c-teal' => '#00d4a0','c-green' => '#00d4a0','c-amber' => '#f5a623','c-red' => '#ff4d4d',default => '#00d4a0'} }}">
                </div>
                <p class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">{{ $label }}
                </p>
                <p class="font-head text-4xl font-bold leading-none mb-2" style="color:#e8e8f0">{{ $num }}</p>
                <p class="font-mono text-[10px]" style="color:#6b6b80">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-3 gap-4">

        {{-- Schools table --}}
        <div class="col-span-2 rounded-xl overflow-hidden"
            style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between px-5 py-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Recent schools</h2>
                <a href="{{ route('superadmin.schools.index') }}" class="font-mono text-[10px]" style="color:#00d4a0">View
                    all →</a>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr style="background:rgba(255,255,255,.02)">
                        @foreach (['School', 'Plan', 'Status', 'Joined', ''] as $h)
                            <th class="px-5 py-3 text-left font-mono text-[9px] uppercase tracking-widest"
                                style="color:#6b6b80">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTenants as $t)
                        <tr style="border-top:1px solid rgba(255,255,255,.04)"
                            onmouseover="this.style.background='rgba(255,255,255,.02)'"
                            onmouseout="this.style.background=''">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-xs" style="color:#e8e8f0">{{ $t->name }}</p>
                                <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">
                                    {{ $t->subdomain }}.yoursaas.com</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[10px]"
                                    style="color:{{ match ($t->plan) {'trial' => '#6b6b80','basic' => '#f5a623','pro' => '#00d4a0',default => '#6b6b80'} }}">
                                    {{ strtoupper($t->plan) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded font-mono text-[9px] font-bold uppercase"
                                    style="background:{{ $t->status === 'active' ? 'rgba(0,212,160,.12)' : 'rgba(255,77,77,.12)' }};
                           color:{{ $t->status === 'active' ? '#00d4a0' : '#ff4d4d' }}">
                                    <span
                                        style="width:4px;height:4px;border-radius:50%;background:currentColor;display:inline-block"></span>
                                    {{ $t->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[10px]" style="color:#6b6b80">
                                {{ $t->created_at->format('M Y') }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('superadmin.schools.show', $t) }}"
                                    class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                    style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
                                    onmouseover="this.style.borderColor='rgba(255,255,255,.2)';this.style.color='#e8e8f0'"
                                    onmouseout="this.style.borderColor='rgba(255,255,255,.07)';this.style.color='#6b6b80'">
                                    Manage →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center font-mono text-xs" style="color:#6b6b80">No
                                schools yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Right column --}}
        <div class="space-y-4">

            {{-- Signups chart --}}
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-4" style="color:#e8e8f0">Monthly signups</h2>
                <div class="flex items-end gap-1.5 h-20">
                    @php $max = $monthlySignups->max('count') ?: 1; @endphp
                    @foreach ($monthlySignups as $i => $month)
                        <div class="flex-1 flex flex-col items-center gap-1">
                            <div class="w-full rounded-t transition-all"
                                style="height:{{ max(4, ($month['count'] / $max) * 64) }}px;
                        background:{{ $i === 5 ? 'rgba(0,212,160,.4)' : 'rgba(255,255,255,.07)' }}">
                            </div>
                            <span class="font-mono" style="font-size:9px;color:#6b6b80">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Plans breakdown --}}
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Plans</h2>
                    <a href="{{ route('superadmin.plans.index') }}" class="font-mono text-[10px]"
                        style="color:#00d4a0">Edit →</a>
                </div>
                <div class="space-y-3">
                    @forelse($plans as $plan)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-medium" style="color:#e8e8f0">{{ $plan->name }}</p>
                                <p class="font-mono" style="font-size:9px;color:#6b6b80">
                                    {{ $plan->currency }} {{ number_format($plan->price) }}/{{ $plan->interval }}
                                </p>
                            </div>
                            <span class="font-mono text-xs font-bold" style="color:#00d4a0">
                                {{ $plan->tenants_count }}
                            </span>
                        </div>
                    @empty
                        <p class="font-mono text-[10px]" style="color:#6b6b80">No plans configured yet.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
@endsection
