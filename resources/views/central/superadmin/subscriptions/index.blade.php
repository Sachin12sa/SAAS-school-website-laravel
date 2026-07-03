@extends('central.superadmin.layouts.app')
@section('heading', 'School Subscriptions')
@section('subheading', $counts['all'] . ' schools total · ' . $counts['active'] . ' active')

@section('actions')
    @if(auth('admin')->user()?->isSuperAdmin())
        <a href="{{ route('superadmin.schools.create') }}" class="px-4 py-2 rounded-lg text-xs font-semibold"
            style="background:#34c88e;color:#0a0a0f">
            + Add School
        </a>
    @endif
@endsection

@section('content')

    {{-- Status tabs --}}
    <div class="flex items-center gap-1 mb-5">
        @foreach ([['all', 'All', $counts['all']], ['active', 'Active', $counts['active']], ['inactive', 'Inactive', $counts['inactive']], ['expired', 'Expired', $counts['expired']]] as [$value, $label, $count])
            <a href="{{ request()->fullUrlWithQuery(['tab' => $value]) }}"
                class="flex items-center gap-1.5 px-4 py-2 rounded-lg font-mono text-[11px] font-semibold transition-all"
                style="{{ $tab === $value
                    ? 'background:' .
                        match ($value) {
                            'active' => 'rgba(52,200,142,.15)',
                            'inactive' => 'rgba(107,107,128,.15)',
                            'expired' => 'rgba(255,77,77,.15)',
                            default => 'rgba(52,200,142,.12)',
                        } .
                        ';color:' .
                        match ($value) {
                            'active' => '#34c88e',
                            'inactive' => '#6b6b80',
                            'expired' => '#ff4d4d',
                            default => '#34c88e',
                        } .
                        ';border:1px solid ' .
                        match ($value) {
                            'active' => 'rgba(52,200,142,.3)',
                            'inactive' => 'rgba(107,107,128,.3)',
                            'expired' => 'rgba(255,77,77,.3)',
                            default => 'rgba(52,200,142,.25)',
                        }
                    : 'color:#6b6b80;border:1px solid rgba(255,255,255,.07)' }}">
                {{ $label }}
                <span class="px-1.5 py-0.5 rounded text-[9px]"
                    style="background:rgba(255,255,255,.08)">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- Search --}}
    <form method="GET" class="flex gap-3 mb-5">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input name="search" type="text" value="{{ request('search') }}"
            placeholder="Search school name, email, subdomain..." class="flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
            onfocus="this.style.borderColor='rgba(52,200,142,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.07)'">
        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold"
            style="background:rgba(52,200,142,.12);color:#34c88e;border:1px solid rgba(52,200,142,.2)">
            Search
        </button>
    </form>

    {{-- Table --}}
    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach (['#', 'School Name', 'Plan', 'Price', 'Email', 'Mobile', 'Start Date', 'Expiry', 'Last Upgrade', 'Status', 'Actions'] as $h)
                        <th class="px-4 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($tenants as $i => $t)
                    @php
                        $badge = $t->subscriptionStatusBadge();
                        $plan = $t->planModel();
                    @endphp
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'" onmouseout="this.style.background=''">
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">{{ $tenants->firstItem() + $i }}
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="text-xs font-medium" style="color:#e8e8f0">{{ $t->name }}</p>
                            <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">{{ $t->primaryDomain() }}
                            </p>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="font-mono text-[10px] font-bold" style="color:#f5a623">
                                {{ $plan?->name ?? strtoupper($t->plan) }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[11px] font-bold" style="color:#e8e8f0">
                            {{ $plan ? $plan->currency . ' ' . number_format($plan->price) : '—' }}
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">{{ $t->email }}</td>
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">{{ $t->mobile_no ?: '—' }}</td>
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $t->subscription_start ? \Carbon\Carbon::parse($t->subscription_start)->format('d M, Y') : '—' }}
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">
                            @if ($t->subscription_expiry)
                                {{ \Carbon\Carbon::parse($t->subscription_expiry)->format('d M, Y') }}
                            @elseif($plan?->period_type === 'lifetime')
                                <span style="color:#34c88e">Lifetime</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $t->subscriptionTransactions()->where('status', 'approved')->latest()->first()?->created_at?->format('d M, Y') ?? '—' }}
                        </td>
                        <td class="px-4 py-3.5">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-1 rounded font-mono text-[9px] font-bold uppercase"
                                style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ $badge['label'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('superadmin.schools.show', $t) }}"
                                    class="p-1.5 rounded-lg transition-all"
                                    style="border:1px solid rgba(52,200,142,.2);color:#34c88e" title="View"
                                    onmouseover="this.style.background='rgba(52,200,142,.08)'"
                                    onmouseout="this.style.background=''">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                                @if(auth('admin')->user()?->isSuperAdmin())
                                <a href="{{ route('superadmin.schools.edit', $t) }}"
                                    class="p-1.5 rounded-lg transition-all"
                                    style="border:1px solid rgba(255,255,255,.07);color:#6b6b80" title="Edit"
                                    onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>
                                <form method="POST" action="{{ route('superadmin.schools.destroy', $t) }}"
                                    onsubmit="return confirm('Delete {{ $t->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="p-1.5 rounded-lg transition-all"
                                        style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d" title="Delete"
                                        onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                        onmouseout="this.style.background=''">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">No
                            schools found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($tenants->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">{{ $tenants->links() }}</div>
        @endif
    </div>
@endsection
