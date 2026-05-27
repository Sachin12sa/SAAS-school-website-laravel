@extends('central.superadmin.layouts.app')
@section('heading', 'Subscription Plans')
@section('subheading', 'Define what modules each school tier can access')

@section('actions')
    <a href="{{ route('superadmin.plans.create') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition-all"
        style="background:#00d4a0;color:#0a0a0f"
        onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        New Plan
    </a>
@endsection

@section('content')

@if(session('success'))
    <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-mono"
        style="background:rgba(0,212,160,.08);border:1px solid rgba(0,212,160,.2);color:#00d4a0">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-mono"
        style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff4d4d">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        {{ session('error') }}
    </div>
@endif

@forelse($plans as $plan)
@php
    $planFeatures = $plan->features ?? [];
    $featureCount = count($planFeatures);
    $totalFeatures = 0;
    foreach($groups as $items) $totalFeatures += count($items);
@endphp
<div class="rounded-xl mb-4 overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">

    {{-- Plan header --}}
    <div class="px-6 py-4 flex items-center justify-between gap-4" style="border-bottom:1px solid rgba(255,255,255,.05)">
        <div class="flex items-center gap-4 flex-1 min-w-0">

            {{-- Status dot --}}
            <div class="w-2 h-2 rounded-full flex-shrink-0 {{ $plan->is_active ? '' : 'opacity-30' }}"
                style="background:{{ $plan->is_active ? '#00d4a0' : '#ff4d4d' }}"></div>

            <div class="min-w-0">
                <div class="flex items-center gap-3 flex-wrap">
                    <h3 class="font-head font-semibold text-sm" style="color:#e8e8f0">{{ $plan->name }}</h3>

                    @if($plan->is_recommended)
                        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider"
                            style="background:rgba(245,166,35,.12);color:#f5a623;border:1px solid rgba(245,166,35,.2)">★ Recommended</span>
                    @endif
                    @if($plan->is_free_trial)
                        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider"
                            style="background:rgba(139,92,246,.12);color:#8b5cf6;border:1px solid rgba(139,92,246,.2)">Free Trial</span>
                    @endif
                    @if(!$plan->is_active)
                        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider"
                            style="background:rgba(255,77,77,.1);color:#ff4d4d;border:1px solid rgba(255,77,77,.15)">Inactive</span>
                    @endif
                </div>
                <div class="flex items-center gap-3 mt-1 flex-wrap">
                    <span class="font-mono text-[10px]" style="color:#00d4a0">
                        {{ $plan->currency }} {{ number_format($plan->price) }}
                        @if($plan->discount > 0)<s class="opacity-40">{{ number_format($plan->price + $plan->discount) }}</s>@endif
                        / {{ $plan->interval }}
                    </span>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">·</span>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $plan->periodLabel() }}</span>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">·</span>
                    <span class="font-mono text-[10px] font-semibold" style="color:#e8e8f0">
                        {{ $plan->tenants_count }} school{{ $plan->tenants_count !== 1 ? 's' : '' }}
                    </span>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">·</span>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">
                        {{ $featureCount }}/{{ $totalFeatures }} features
                    </span>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            {{-- Toggle active --}}
            <button onclick="togglePlan({{ $plan->id }}, this)"
                data-active="{{ $plan->is_active ? '1' : '0' }}"
                class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                style="border:1px solid {{ $plan->is_active ? 'rgba(255,77,77,.2)' : 'rgba(0,212,160,.2)' }};color:{{ $plan->is_active ? '#ff4d4d' : '#00d4a0' }}">
                {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
            </button>

            <a href="{{ route('superadmin.plans.edit', $plan) }}"
                class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                style="border:1px solid rgba(0,212,160,.2);color:#00d4a0"
                onmouseover="this.style.background='rgba(0,212,160,.08)'" onmouseout="this.style.background=''">
                Edit
            </a>

            <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}"
                onsubmit="return confirmDeletePlan(this, '{{ addslashes($plan->name) }}', {{ $plan->tenants_count }})">
                @csrf @method('DELETE')
                <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                    style="border:1px solid rgba(255,77,77,.15);color:#ff4d4d"
                    onmouseover="this.style.background='rgba(255,77,77,.08)'" onmouseout="this.style.background=''"
                    title="{{ $plan->tenants_count > 0 ? $plan->tenants_count . ' school(s) will lose this plan' : 'Delete this plan' }}">
                    Delete
                </button>
            </form>
        </div>
    </div>

    {{-- Shikshara AI per-role daily limits --}}
    <div class="px-6 py-2.5 flex items-center gap-1 flex-wrap" style="border-bottom:1px solid rgba(255,255,255,.04);background:rgba(255,255,255,.01)">
        <span class="font-mono text-[9px] mr-2" style="color:#f59e0b">🤖 AI msg/day:</span>
        @foreach([['Admin', $plan->admin_limit], ['Teacher', $plan->teacher_limit], ['Staff', $plan->staff_limit], ['Parent', $plan->parents_limit], ['Student', $plan->student_limit]] as [$lbl, $val])
            <span class="font-mono text-[9px] px-2 py-0.5 rounded-md mr-1"
                style="background:{{ $val > 0 ? 'rgba(245,158,11,.1)' : 'rgba(255,255,255,.04)' }};
                       color:{{ $val > 0 ? '#f59e0b' : '#4b4b60' }};
                       border:1px solid {{ $val > 0 ? 'rgba(245,158,11,.2)' : 'rgba(255,255,255,.06)' }}">
                {{ $lbl }}: {{ $val > 0 ? $val : '✕' }}
            </span>
        @endforeach
    </div>

    {{-- Features grid --}}
    <div class="px-6 py-4">
        @if($featureCount === 0)
            <p class="font-mono text-[10px]" style="color:#6b6b80">No features assigned — all modules locked for schools on this plan.</p>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach($groups as $groupName => $items)
                    @foreach($items as $key => [$label, $desc, $icon])
                        @if(in_array($key, $planFeatures))
                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] px-2.5 py-1 rounded-lg"
                                style="background:rgba(0,212,160,.07);color:#00d4a0;border:1px solid rgba(0,212,160,.15)"
                                title="{{ $desc }}">
                                <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                                </svg>
                                {{ $label }}
                            </span>
                        @endif
                    @endforeach
                @endforeach
            </div>
        @endif
    </div>

</div>
@empty
    <div class="rounded-xl p-16 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <p class="font-mono text-xs" style="color:#6b6b80">No plans yet.</p>
        <a href="{{ route('superadmin.plans.create') }}" class="inline-block mt-4 font-mono text-[10px]" style="color:#00d4a0">
            Create your first plan →
        </a>
    </div>
@endforelse

{{-- ════════════════════════════════════════════════════════════════════════════
     EXTRA ADD-ONS CATALOG
     ══════════════════════════════════════════════════════════════════════════ --}}
<div class="mt-10">

    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="font-head font-semibold text-sm" style="color:#e8e8f0">Extra Add-ons</h2>
            <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">
                Sold separately from plans — any school on any plan can purchase these.
            </p>
        </div>
        <a href="{{ route('superadmin.addons.index') }}"
            class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
            style="border:1px solid rgba(0,212,160,.2);color:#00d4a0"
            onmouseover="this.style.background='rgba(0,212,160,.08)'" onmouseout="this.style.background=''">
            Manage Add-ons →
        </a>
    </div>

    <div class="grid grid-cols-1 gap-3">
    @forelse($addons as $addon)
    @php
        $badgeColors = [
            'New'        => ['rgba(16,185,129,.12)', '#10b981'],
            'Popular'    => ['rgba(245,158,11,.12)',  '#f59e0b'],
            'Best Value' => ['rgba(139,92,246,.12)',  '#8b5cf6'],
        ];
        [$badgeBg, $badgeColor] = $badgeColors[$addon->badge] ?? ['rgba(99,102,241,.12)', '#818cf8'];
    @endphp
    <div class="rounded-xl px-5 py-4 flex items-center gap-5"
        style="background:#111118;border:1px solid {{ $addon->is_active ? 'rgba(255,255,255,.07)' : 'rgba(255,77,77,.1)' }};
               {{ !$addon->is_active ? 'opacity:.55' : '' }}">

        {{-- Status dot --}}
        <div class="w-2 h-2 rounded-full flex-shrink-0"
            style="background:{{ $addon->is_active ? '#00d4a0' : '#ff4d4d' }}"></div>

        {{-- Name + desc --}}
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm font-semibold" style="color:#e8e8f0">{{ $addon->name }}</span>
                @if($addon->badge)
                    <span class="font-mono text-[9px] px-1.5 py-0.5 rounded-full font-bold uppercase tracking-wider"
                        style="background:{{ $badgeBg }};color:{{ $badgeColor }}">{{ $addon->badge }}</span>
                @endif
                @if(!$addon->is_active)
                    <span class="font-mono text-[9px] px-1.5 py-0.5 rounded-full"
                        style="background:rgba(255,77,77,.1);color:#ff4d4d">Inactive</span>
                @endif
            </div>
            <p class="text-[11px] mt-0.5 truncate" style="color:#6b6b80">{{ $addon->description }}</p>
        </div>

        {{-- Feature slugs --}}
        <div class="hidden lg:flex flex-wrap gap-1 max-w-xs">
            @foreach(array_slice($addon->features, 0, 4) as $slug)
                <span class="font-mono text-[9px] px-1.5 py-0.5 rounded"
                    style="background:rgba(99,102,241,.08);color:#818cf8;border:1px solid rgba(99,102,241,.12)">
                    {{ $slug }}
                </span>
            @endforeach
            @if(count($addon->features) > 4)
                <span class="font-mono text-[9px] px-1.5 py-0.5 rounded" style="color:#475569">
                    +{{ count($addon->features) - 4 }} more
                </span>
            @endif
        </div>

        {{-- Price --}}
        <div class="text-right flex-shrink-0">
            <div class="font-mono font-bold text-sm" style="color:#00d4a0">
                NPR {{ number_format($addon->price) }}
            </div>
            <div class="font-mono text-[10px]" style="color:#475569">/ {{ $addon->billing_interval }}</div>
        </div>

        {{-- Edit link --}}
        <a href="{{ route('superadmin.addons.index') }}#edit-{{ $addon->id }}"
            class="flex-shrink-0 px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
            style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
            onmouseover="this.style.borderColor='rgba(0,212,160,.3)';this.style.color='#00d4a0'"
            onmouseout="this.style.borderColor='rgba(255,255,255,.07)';this.style.color='#6b6b80'">
            Edit
        </a>
    </div>
    @empty
        <div class="rounded-xl p-8 text-center" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <p class="font-mono text-xs" style="color:#6b6b80">No add-ons in catalog yet.</p>
        </div>
    @endforelse
    </div>
</div>

@push('scripts')
<script>
function confirmDeletePlan(form, name, tenantCount) {
    if (tenantCount > 0) {
        const msg = `⚠️ DELETE "${name}"?\n\nThis plan currently has ${tenantCount} school(s) subscribed.\nDeleting it will remove the plan from all those schools — they will have no plan until reassigned.\n\nType DELETE to confirm:`;
        const input = prompt(msg);
        if (input !== 'DELETE') {
            alert('Deletion cancelled (you must type DELETE exactly).');
            return false;
        }
        return true;
    }
    return confirm(`Permanently delete "${name}" plan?`);
}

function togglePlan(id, btn) {
    fetch(`/superadmin/plans/${id}/toggle-active`, {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        const isActive = data.is_active;
        btn.dataset.active = isActive ? '1' : '0';
        btn.textContent = isActive ? 'Deactivate' : 'Activate';
        btn.style.borderColor = isActive ? 'rgba(255,77,77,.2)' : 'rgba(0,212,160,.2)';
        btn.style.color = isActive ? '#ff4d4d' : '#00d4a0';
        // Update status dot
        const dot = btn.closest('.rounded-xl').querySelector('.w-2.h-2');
        if (dot) {
            dot.style.background = isActive ? '#00d4a0' : '#ff4d4d';
            dot.style.opacity    = isActive ? '1' : '0.3';
        }
    })
    .catch(() => alert('Failed to toggle plan status.'));
}
</script>
@endpush

@endsection
