@extends('central.superadmin.layouts.app')
@section('heading', 'All Schools')
@section('subheading', $tenants->total() . ' schools registered on the platform')

@section('actions')
    @if(auth('admin')->user()?->isSuperAdmin())
        <a href="{{ route('superadmin.schools.create') }}" class="px-4 py-2 rounded-lg text-xs font-semibold"
            style="background:#34c88e;color:#0a0a0f">
            + New school
        </a>
    @endif
@endsection

@section('content')

    {{-- Filters --}}
    <form method="GET" class="flex gap-3 mb-5">
        <input name="search" type="text" value="{{ request('search') }}" placeholder="Search by name, subdomain or email..."
            class="flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
            onfocus="this.style.borderColor='rgba(52,200,142,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.07)'">
        <select name="status" class="px-4 py-2.5 rounded-xl text-xs font-mono outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            <option value="">All status</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
        </select>
        <select name="plan" class="px-4 py-2.5 rounded-xl text-xs font-mono outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            <option value="">All plans</option>
            @foreach ($plans as $plan)
                <option value="{{ $plan->slug }}" {{ request('plan') === $plan->slug ? 'selected' : '' }}>
                    {{ $plan->name }}</option>
            @endforeach
            <option value="trial" {{ request('plan') === 'trial' ? 'selected' : '' }}>Trial</option>
        </select>
        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold transition-all"
            style="background:rgba(52,200,142,.12);color:#34c88e;border:1px solid rgba(52,200,142,.2)">
            Search
        </button>
    </form>

    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach (['School', 'Subdomain', 'Email', 'Plan', 'Status', 'Joined', 'Actions'] as $h)
                        <th class="px-5 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($tenants as $t)
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'" onmouseout="this.style.background=''">
                        <td class="px-5 py-4 font-medium text-xs" style="color:#e8e8f0">{{ $t->name }}</td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $t->primaryDomain() }}
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $t->email }}</td>
                        <td class="px-5 py-4">
                            <span class="font-mono text-[10px] font-bold"
                                style="color:{{ match ($t->plan) {'trial' => '#6b6b80','basic' => '#f5a623','pro' => '#34c88e',default => '#6b6b80'} }}">
                                {{ strtoupper($t->plan) }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded font-mono text-[9px] font-bold uppercase"
                                style="background:{{ $t->status === 'active' ? 'rgba(52,200,142,.12)' : 'rgba(255,77,77,.12)' }};
                         color:{{ $t->status === 'active' ? '#34c88e' : '#ff4d4d' }}">
                                {{ $t->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $t->created_at->format('M d, Y') }}</td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('superadmin.schools.show', $t) }}"
                                    class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                    style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
                                    onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                                    View
                                </a>
                                @if(auth('admin')->user()?->isSuperAdmin())
                                    @if ($t->status === 'active')
                                        <form method="POST" action="{{ route('superadmin.schools.suspend', $t) }}">
                                            @csrf
                                            <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                                style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d"
                                                onmouseover="this.style.background='rgba(255,77,77,.1)'"
                                                onmouseout="this.style.background=''">
                                                Suspend
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('superadmin.schools.activate', $t) }}">
                                            @csrf
                                            <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                                style="border:1px solid rgba(52,200,142,.2);color:#34c88e"
                                                onmouseover="this.style.background='rgba(52,200,142,.08)'"
                                                onmouseout="this.style.background=''">
                                                Activate
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">No schools
                            found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($tenants->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
@endsection
