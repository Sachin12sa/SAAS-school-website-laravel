@extends('central.superadmin.layouts.app')
@section('heading', 'Billing Plans')
@section('subheading', 'Manage what schools pay for access to the platform')

@section('content')
    <div class="grid grid-cols-3 gap-5">

        {{-- Plan list --}}
        <div class="col-span-2 rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="px-5 py-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Active plans</h2>
            </div>
            @forelse($plans as $plan)
                <div class="px-5 py-5" style="border-top:1px solid rgba(255,255,255,.04)">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="font-head font-semibold text-sm" style="color:#e8e8f0">{{ $plan->name }}</h3>
                                <span class="font-mono text-[10px] font-bold" style="color:#00d4a0">
                                    {{ $plan->currency }} {{ number_format($plan->price) }}/{{ $plan->interval }}
                                </span>
                                @if (!$plan->is_active)
                                    <span class="font-mono text-[9px] px-2 py-0.5 rounded uppercase"
                                        style="background:rgba(255,77,77,.12);color:#ff4d4d">inactive</span>
                                @endif
                            </div>
                            @if ($plan->features)
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($plan->features as $feature)
                                        <span class="font-mono text-[10px] px-2 py-0.5 rounded"
                                            style="background:rgba(0,212,160,.08);color:#00d4a0">{{ $feature }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <span class="font-mono text-xs font-bold" style="color:#e8e8f0">
                                {{ $plan->tenants_count }} schools
                            </span>
                            <a href="{{ route('superadmin.plans.edit', $plan) }}"
                                class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                style="border:1px solid rgba(0,212,160,.2);color:#00d4a0"
                                onmouseover="this.style.background='rgba(0,212,160,.08)'"
                                onmouseout="this.style.background=''">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}"
                                onsubmit="return confirm('Delete this plan?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                    style="border:1px solid rgba(255,77,77,.15);color:#ff4d4d"
                                    onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                    onmouseout="this.style.background=''">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="px-5 py-10 font-mono text-xs text-center" style="color:#6b6b80">No plans yet. Create one on the
                    right.</p>
            @endforelse
        </div>

        {{-- Create plan --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between mb-5 pb-4"
                style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Quick create</h2>
                <a href="{{ route('superadmin.plans.create') }}"
                    class="font-mono text-[10px] transition-all" style="color:#00d4a0"
                    onmouseover="this.style.opacity='.7'" onmouseout="this.style.opacity='1'">
                    Full form →
                </a>
            </div>
            <form method="POST" action="{{ route('superadmin.plans.store') }}" class="space-y-4">
                @csrf
                @foreach ([['Plan name', 'name', 'text', 'Pro'], ['Price', 'price', 'number', '2999'], ['Stripe Price ID', 'stripe_price_id', 'text', 'price_xxxxx']] as [$label, $name, $type, $placeholder])
                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">{{ $label }}</label>
                        <input name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}"
                            class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    </div>
                @endforeach
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">Currency</label>
                        <select name="currency" class="w-full px-3 py-2.5 rounded-xl text-xs outline-none"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                            <option value="NPR">NPR</option>
                            <option value="USD">USD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">Interval</label>
                        <select name="interval" class="w-full px-3 py-2.5 rounded-xl text-xs outline-none"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                            <option value="month">Monthly</option>
                            <option value="year">Yearly</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                        style="color:#6b6b80">Features (one per line)</label>
                    <textarea name="features" rows="4"
                        placeholder="Unlimited pages&#10;News & events&#10;Gallery&#10;Online admissions"
                        class="w-full px-3 py-2.5 rounded-xl text-xs outline-none resize-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0;font-family:var(--mono, monospace)"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.07)'"></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl text-xs font-semibold transition-all"
                    style="background:#00d4a0;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Create plan
                </button>
            </form>
        </div>
    </div>
@endsection
