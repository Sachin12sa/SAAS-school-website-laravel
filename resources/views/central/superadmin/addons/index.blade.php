@extends('central.superadmin.layouts.app')
@section('heading', 'Extra Add-ons')
@section('subheading', 'Paid modules schools can purchase on top of any plan — edit prices and descriptions here')

@section('content')

<style>
    .addon-toggle { position:relative; display:inline-block; width:38px; height:21px; flex-shrink:0; }
    .addon-toggle input { position:absolute; opacity:0; width:0; height:0; }
    .addon-toggle-slider { position:absolute; inset:0; cursor:pointer; background:#2a2a38; border-radius:999px; transition:background .2s; }
    .addon-toggle-slider::before { content:''; position:absolute; height:15px; width:15px; left:3px; top:3px; background:#fff; border-radius:50%; transition:transform .2s; }
    .addon-toggle input:checked + .addon-toggle-slider { background:#34c88e; }
    .addon-toggle input:checked + .addon-toggle-slider::before { transform:translateX(17px); }
    .addon-toggle input:focus-visible + .addon-toggle-slider { box-shadow:0 0 0 2px rgba(52,200,142,.4); }
</style>

@if(session('success'))
    <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-mono"
        style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.2);color:#34c88e">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        {{ session('success') }}
    </div>
@endif

{{-- Intro note --}}
<div class="mb-6 flex items-start gap-3 px-4 py-3 rounded-xl text-xs"
    style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.15);color:#a5b4fc">
    <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span>Add-ons are sold separately from subscription plans. Any school on any plan can purchase them. You can also grant them for free from a school's edit page.</span>
</div>

<div class="grid grid-cols-1 gap-5">
@foreach($addons as $addon)
@php
    $badgeColors = [
        'New'        => ['rgba(16,185,129,.12)', '#10b981', 'rgba(16,185,129,.25)'],
        'Popular'    => ['rgba(245,158,11,.12)',  '#f59e0b', 'rgba(245,158,11,.25)'],
        'Best Value' => ['rgba(139,92,246,.12)',  '#8b5cf6', 'rgba(139,92,246,.25)'],
    ];
    [$badgeBg, $badgeColor, $badgeBorder] = $badgeColors[$addon->badge] ?? ['rgba(99,102,241,.12)', '#818cf8', 'rgba(99,102,241,.25)'];
@endphp
<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">

    {{-- Header --}}
    <div class="px-6 py-4 flex items-center justify-between gap-4"
        style="border-bottom:1px solid rgba(255,255,255,.05)">
        <div class="flex items-center gap-3">
            <div class="w-2 h-2 rounded-full flex-shrink-0"
                style="background:{{ $addon->is_active ? '#34c88e' : '#ff4d4d' }}"></div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="font-semibold text-sm" style="color:#e8e8f0">{{ $addon->name }}</h3>
                    @if($addon->badge)
                        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider"
                            style="background:{{ $badgeBg }};color:{{ $badgeColor }};border:1px solid {{ $badgeBorder }}">
                            {{ $addon->badge }}
                        </span>
                    @endif
                    @if(!$addon->is_active)
                        <span class="font-mono text-[9px] px-2 py-0.5 rounded-full"
                            style="background:rgba(255,77,77,.1);color:#ff4d4d;border:1px solid rgba(255,77,77,.15)">Inactive</span>
                    @endif
                </div>
                <p class="text-xs mt-0.5" style="color:#6b6b80">{{ $addon->description }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 flex-shrink-0">
            <div class="text-right">
                <div class="font-mono font-bold text-sm" style="color:#34c88e">
                    NPR {{ number_format($addon->price) }}
                </div>
                <div class="font-mono text-[10px]" style="color:#475569">per {{ $addon->billing_interval }}</div>
            </div>
            <button onclick="openEdit('{{ $addon->id }}')"
                class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                style="border:1px solid rgba(52,200,142,.2);color:#34c88e"
                onmouseover="this.style.background='rgba(52,200,142,.08)'" onmouseout="this.style.background=''">
                Edit
            </button>
        </div>
    </div>

    {{-- Feature slugs this add-on unlocks --}}
    <div class="px-6 py-3 flex flex-wrap gap-1.5">
        @foreach($addon->features as $slug)
            <span class="inline-flex items-center gap-1 font-mono text-[10px] px-2 py-0.5 rounded-md"
                style="background:rgba(99,102,241,.08);color:#818cf8;border:1px solid rgba(99,102,241,.15)">
                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                {{ $slug }}
            </span>
        @endforeach
    </div>

    {{-- Inline edit form (hidden by default) --}}
    <div id="edit-{{ $addon->id }}" style="display:none;border-top:1px solid rgba(255,255,255,.06)">
        <form method="POST" action="{{ route('superadmin.addons.update', $addon) }}"
            class="px-6 py-5">
            @csrf @method('PUT')

            <div class="grid grid-cols-2 gap-4 mb-4">
                {{-- Name --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Add-on Name
                    </label>
                    <input type="text" name="name" value="{{ old('name', $addon->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                </div>

                {{-- Price --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Price (NPR / month)
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 font-mono text-xs" style="color:#6b6b80">NPR</span>
                        <input type="number" name="price" value="{{ old('price', $addon->price) }}" min="0" required
                            class="w-full pl-12 pr-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    </div>
                </div>

                {{-- Badge --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Badge Label <span style="color:#475569">(optional)</span>
                    </label>
                    <input type="text" name="badge" value="{{ old('badge', $addon->badge) }}"
                        placeholder="e.g. Popular, New, Best Value"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                </div>

                {{-- Description --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Description
                    </label>
                    <textarea name="description" rows="2"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all resize-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">{{ old('description', $addon->description) }}</textarea>
                </div>

                {{-- Active toggle --}}
                <div class="col-span-2 flex items-center justify-between p-3 rounded-xl"
                    style="background:#16161f;border:1px solid rgba(255,255,255,.06)">
                    <div>
                        <p class="text-xs font-medium" style="color:#e8e8f0">Active</p>
                        <p class="font-mono text-[10px]" style="color:#6b6b80">Schools can purchase this add-on</p>
                    </div>
                    {{-- Native checkbox toggle — no JS dependency, so is_active always submits correctly --}}
                    <label class="addon-toggle">
                        <input type="checkbox" name="is_active" value="1" {{ $addon->is_active ? 'checked' : '' }}>
                        <span class="addon-toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                    class="px-5 py-2 rounded-xl text-xs font-semibold transition-all"
                    style="background:#34c88e;color:#0a0a0f"
                    onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                    Save Changes
                </button>
                <button type="button" onclick="closeEdit('{{ $addon->id }}')"
                    class="px-4 py-2 rounded-xl text-xs transition-all" style="color:#6b6b80"
                    onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                    Cancel
                </button>
                <span class="font-mono text-[10px] ml-auto" style="color:#475569">
                    slug: {{ $addon->slug }} · unlocks {{ count($addon->features) }} feature{{ count($addon->features) !== 1 ? 's' : '' }}
                </span>
            </div>
        </form>
    </div>

</div>
@endforeach
</div>

<script>
function openEdit(id) {
    document.querySelectorAll('[id^="edit-"]').forEach(el => {
        if (el.id !== 'edit-' + id) el.style.display = 'none';
    });
    const el = document.getElementById('edit-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    if (el.style.display === 'block') {
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}
function closeEdit(id) {
    document.getElementById('edit-' + id).style.display = 'none';
}
</script>

@endsection
