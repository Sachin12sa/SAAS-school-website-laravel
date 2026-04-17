@extends('central.superadmin.layouts.app')
@section('title', 'Edit Plan')
@section('heading', 'Edit Plan — ' . $plan->name)
@section('subheading', $plan->tenants_count . ' school(s) on this plan · slug: ' . $plan->slug)

@section('actions')
    <a href="{{ route('superadmin.plans.index') }}"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
        onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
        ← Back to plans
    </a>
@endsection

@section('content')
<div class="max-w-3xl">
    <form method="POST" action="{{ route('superadmin.plans.update', $plan) }}">
        @csrf
        @method('PUT')

        {{-- Basic info --}}
        <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between mb-5 pb-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Plan Details</h2>
                {{-- Active toggle --}}
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <div class="relative">
                        <input type="checkbox" name="is_active" value="1" {{ $plan->is_active ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-9 h-5 rounded-full peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:transition-all"
                            style="background:rgba(255,255,255,.12)"
                            onclick="this.previousElementSibling.checked=!this.previousElementSibling.checked;this.style.background=this.previousElementSibling.checked?'#00d4a0':'rgba(255,255,255,.12)';this.querySelector(':scope').style.transform=this.previousElementSibling.checked?'translateX(16px)':''">
                            <div class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full transition-all" style="background:#e8e8f0;transform:{{ $plan->is_active ? 'translateX(16px)' : '' }}"></div>
                        </div>
                    </div>
                    <span class="font-mono text-[10px]" style="color:#6b6b80">Active</span>
                </label>
            </div>

            <div class="grid grid-cols-2 gap-5">
                {{-- Name --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Plan Name <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $plan->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('name')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Price --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Price <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="number" name="price" value="{{ old('price', $plan->price) }}" required min="0" step="0.01"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('price')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Currency (read-only on edit to not break billing) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Currency
                        <span class="font-mono text-[9px] ml-1" style="color:#6b6b80">(locked after creation)</span>
                    </label>
                    <input type="text" readonly value="{{ $plan->currency }}"
                        class="w-full px-4 py-2.5 rounded-xl text-sm cursor-not-allowed"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80">
                </div>

                {{-- Interval (read-only on edit) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Billing Interval
                        <span class="font-mono text-[9px] ml-1" style="color:#6b6b80">(locked after creation)</span>
                    </label>
                    <input type="text" readonly value="{{ ucfirst($plan->interval) . 'ly' }}"
                        class="w-full px-4 py-2.5 rounded-xl text-sm cursor-not-allowed"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80">
                </div>

                {{-- Stripe Price ID --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Stripe Price ID <span class="font-mono text-[9px]" style="color:#6b6b80">(optional)</span>
                    </label>
                    <input type="text" name="stripe_price_id" value="{{ old('stripe_price_id', $plan->stripe_price_id) }}"
                        placeholder="price_xxxxxxxxxxxxxxxx"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all font-mono"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                </div>

                {{-- Schools on this plan --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Schools on this plan
                    </label>
                    <div class="px-4 py-2.5 rounded-xl font-mono text-sm"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#e8e8f0">
                        {{ $plan->tenants_count ?? 0 }} school(s)
                    </div>
                </div>
            </div>
        </div>

        {{-- Features checkbox grid --}}
        <div class="rounded-xl p-6 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between mb-5 pb-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                <div>
                    <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Feature Access</h2>
                    <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">Changes apply immediately to all {{ $plan->tenants_count ?? 0 }} schools on this plan</p>
                </div>
                <button type="button" onclick="toggleAll()"
                    class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                    style="border:1px solid rgba(0,212,160,.2);color:#00d4a0"
                    onmouseover="this.style.background='rgba(0,212,160,.08)'"
                    onmouseout="this.style.background=''">
                    Toggle all
                </button>
            </div>

            @php
                $currentFeatures = old('features', $plan->features ?? []);
            @endphp

            <div class="grid grid-cols-2 gap-3" id="features-grid">
                @foreach($features as $key => $label)
                    <label class="flex items-start gap-3 p-4 rounded-xl cursor-pointer transition-all feature-card"
                        style="border:1px solid {{ in_array($key, $currentFeatures) ? 'rgba(0,212,160,.4)' : 'rgba(255,255,255,.06)' }};background:{{ in_array($key, $currentFeatures) ? 'rgba(0,212,160,.06)' : 'rgba(255,255,255,.02)' }}"
                        onmouseover="this.style.borderColor='rgba(0,212,160,.25)'"
                        onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='rgba(255,255,255,.06)'">
                        <input type="checkbox" name="features[]" value="{{ $key }}"
                            {{ in_array($key, $currentFeatures) ? 'checked' : '' }}
                            class="mt-0.5 w-4 h-4 rounded flex-shrink-0 accent-teal-400"
                            onchange="updateCardStyle(this)">
                        <div>
                            <p class="text-xs font-medium" style="color:#e8e8f0">{{ $label }}</p>
                            <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">{{ $key }}</p>
                        </div>
                    </label>
                @endforeach
            </div>

            @error('features')
                <p class="mt-2 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
            @enderror

            {{-- Warning if schools are on this plan --}}
            @if(($plan->tenants_count ?? 0) > 0)
                <div class="mt-4 flex items-start gap-2.5 px-4 py-3 rounded-xl"
                    style="background:rgba(245,166,35,.08);border:1px solid rgba(245,166,35,.2)">
                    <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <p class="font-mono text-[10px]" style="color:#f5a623">
                        Removing a feature will immediately lock it for all <strong>{{ $plan->tenants_count }}</strong> school(s) on this plan.
                    </p>
                </div>
            @endif
        </div>

        {{-- Submit --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('superadmin.plans.index') }}"
                class="px-5 py-2.5 rounded-xl text-xs font-medium transition-all"
                style="color:#6b6b80"
                onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl text-xs font-semibold transition-all"
                style="background:#00d4a0;color:#0a0a0f"
                onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                Save Changes
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function updateCardStyle(checkbox) {
    const card = checkbox.closest('label');
    if (checkbox.checked) {
        card.style.borderColor = 'rgba(0,212,160,.4)';
        card.style.background = 'rgba(0,212,160,.06)';
    } else {
        card.style.borderColor = 'rgba(255,255,255,.06)';
        card.style.background = 'rgba(255,255,255,.02)';
    }
}

function toggleAll() {
    const checkboxes = document.querySelectorAll('#features-grid input[type="checkbox"]');
    const allChecked = Array.from(checkboxes).every(c => c.checked);
    checkboxes.forEach(c => {
        c.checked = !allChecked;
        updateCardStyle(c);
    });
}

// Active toggle fix
const toggle = document.querySelector('input[name="is_active"]');
const track  = toggle?.nextElementSibling;
const thumb  = track?.querySelector('div');
if (toggle && track && thumb) {
    track.style.background = toggle.checked ? '#00d4a0' : 'rgba(255,255,255,.12)';
    track.addEventListener('click', () => {
        toggle.checked = !toggle.checked;
        track.style.background = toggle.checked ? '#00d4a0' : 'rgba(255,255,255,.12)';
        thumb.style.transform   = toggle.checked ? 'translateX(16px)' : '';
    });
}
</script>
@endpush
@endsection
