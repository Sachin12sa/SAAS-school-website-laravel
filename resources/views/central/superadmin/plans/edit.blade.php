@extends('central.superadmin.layouts.app')
@section('title', 'Edit Plan — ' . $plan->name)
@section('heading', 'Edit Plan — ' . $plan->name)
@section('subheading', ($plan->tenants_count ?? 0) . ' school(s) on this plan · slug: ' . $plan->slug)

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

        {{-- ── Plan Details ──────────────────────────────────────────── --}}
        <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between mb-5 pb-4"
                style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Plan Details</h2>

                {{-- Active toggle --}}
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <div class="relative w-9 h-5 rounded-full transition-colors duration-200 toggle-track"
                        id="track_is_active"
                        style="background:{{ $plan->is_active ? '#34c88e' : 'rgba(255,255,255,.12)' }}">
                        <input type="checkbox" name="is_active" value="1" id="cb_is_active"
                            {{ $plan->is_active ? 'checked' : '' }} class="sr-only"
                            onchange="syncToggle('is_active',this.checked)">
                        <div class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white transition-transform duration-200"
                            id="thumb_is_active"
                            style="transform:{{ $plan->is_active ? 'translateX(16px)' : 'translateX(0)' }}"></div>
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
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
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
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('price')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Discount --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">Discount</label>
                    <input type="number" name="discount" value="{{ old('discount', $plan->discount ?? 0) }}" min="0" step="0.01"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                </div>

                {{-- Currency (locked) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Currency <span class="font-mono text-[9px] ml-1">(locked after creation)</span>
                    </label>
                    <input type="text" readonly value="{{ $plan->currency }}"
                        class="w-full px-4 py-2.5 rounded-xl text-sm cursor-not-allowed"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80">
                </div>

                {{-- Billing interval (locked) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Billing Interval <span class="font-mono text-[9px] ml-1">(locked after creation)</span>
                    </label>
                    <input type="text" readonly value="{{ ucfirst($plan->interval) . 'ly' }}"
                        class="w-full px-4 py-2.5 rounded-xl text-sm cursor-not-allowed"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80">
                </div>

                {{-- Period Type + Value --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Subscription Period <span style="color:#ff4d4d">*</span>
                    </label>
                    <div class="flex gap-2">
                        <select name="period_type" id="period_type" required
                            class="flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onchange="document.getElementById('period_value_wrap').style.display=this.value==='lifetime'?'none':'block'">
                            <option value="days"     {{ old('period_type', $plan->period_type) === 'days'     ? 'selected' : '' }}>Days</option>
                            <option value="months"   {{ old('period_type', $plan->period_type) === 'months'   ? 'selected' : '' }}>Monthly</option>
                            <option value="years"    {{ old('period_type', $plan->period_type) === 'years'    ? 'selected' : '' }}>Yearly</option>
                            <option value="lifetime" {{ old('period_type', $plan->period_type) === 'lifetime' ? 'selected' : '' }}>Lifetime</option>
                        </select>
                        <div id="period_value_wrap" class="flex-1"
                            style="display:{{ ($plan->period_type ?? '') === 'lifetime' ? 'none' : 'block' }}">
                            <input type="number" name="period_value"
                                value="{{ old('period_value', $plan->period_value ?? 1) }}" min="1"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                                onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                        </div>
                    </div>
                </div>

                {{-- Stripe Price ID --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Stripe Price ID <span class="font-mono text-[9px]">(optional)</span>
                    </label>
                    <input type="text" name="stripe_price_id"
                        value="{{ old('stripe_price_id', $plan->stripe_price_id) }}"
                        placeholder="price_xxxxxxxxxxxxxxxx"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none font-mono transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                </div>

                {{-- Schools on this plan --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">Schools on this plan</label>
                    <div class="px-4 py-2.5 rounded-xl font-mono text-sm"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#e8e8f0">
                        {{ $plan->tenants_count ?? 0 }} school(s)
                    </div>
                </div>

                {{-- Shikshara AI daily limits per role --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1" style="color:#6b6b80">
                        🤖 Shikshara AI — Daily Messages per Role
                        <span class="font-mono text-[9px]" style="color:#f59e0b">(0 = disabled for that role)</span>
                    </label>
                    <p class="font-mono text-[9px] mb-3" style="color:#4b4b60">How many Shikshara AI messages each user type may send per day on this plan.</p>
                    <div class="grid grid-cols-5 gap-3">
                        @foreach([['admin_limit','Admin'],['teacher_limit','Teachers'],['staff_limit','Staff'],['parents_limit','Parents'],['student_limit','Students']] as [$n,$l])
                            <div>
                                <label class="block font-mono text-[9px] mb-1" style="color:#6b6b80">{{ $l }}</label>
                                <input type="number" name="{{ $n }}"
                                    value="{{ old($n, $plan->$n ?? 0) }}" min="0"
                                    class="w-full px-3 py-2 rounded-xl text-sm outline-none"
                                    style="background:#0a0a0f;border:1px solid rgba(245,158,11,.25);color:#e8e8f0"
                                    onfocus="this.style.borderColor='rgba(245,158,11,.6)'"
                                    onblur="this.style.borderColor='rgba(245,158,11,.25)'">
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Shikshara AI max response tokens --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1" style="color:#6b6b80">
                        🤖 Shikshara AI — Max Response Length (tokens)
                    </label>
                    <p class="font-mono text-[9px] mb-3" style="color:#4b4b60">
                        Controls how long Shikshara's answers can be. Bigger schools on higher plans need more tokens for full daily reports.
                        Suggested: Free = 400 · Lite = 500 · Pro = 800 · Max = 1200. Range: 200–2000.
                    </p>
                    <div class="grid grid-cols-3 gap-5 items-end">
                        <div class="col-span-1">
                            <input type="number" name="ai_max_tokens"
                                value="{{ old('ai_max_tokens', $plan->ai_max_tokens ?? 500) }}"
                                min="200" max="2000" step="50"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                style="background:#0a0a0f;border:1px solid rgba(245,158,11,.25);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(245,158,11,.6)'"
                                onblur="this.style.borderColor='rgba(245,158,11,.25)'">
                            @error('ai_max_tokens')
                                <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="col-span-2 flex gap-2">
                            @foreach([['Free','400'],['Lite','500'],['Pro','800'],['Max','1200']] as [$t,$v])
                                <button type="button"
                                    onclick="document.querySelector('[name=ai_max_tokens]').value='{{ $v }}'"
                                    class="px-3 py-1.5 rounded-lg font-mono text-[9px] transition-all"
                                    style="border:1px solid rgba(245,158,11,.2);color:#f59e0b"
                                    onmouseover="this.style.background='rgba(245,158,11,.08)'"
                                    onmouseout="this.style.background=''">
                                    {{ $t }} ({{ $v }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Toggles --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">Options</label>
                    <div class="flex items-center gap-6">
                        @foreach([['is_recommended','Recommended'],['is_free_trial','Free Trial'],['show_website','Show on Website']] as [$n,$l])
                            @php $isOn = old($n, $plan->$n ?? false); @endphp
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <div class="relative w-9 h-5 rounded-full transition-colors duration-200 toggle-track"
                                    id="track_{{ $n }}"
                                    style="background:{{ $isOn ? '#34c88e' : 'rgba(255,255,255,.12)' }}">
                                    <input type="checkbox" name="{{ $n }}" value="1"
                                        id="cb_{{ $n }}" class="sr-only"
                                        {{ $isOn ? 'checked' : '' }}
                                        onchange="syncToggle('{{ $n }}',this.checked)">
                                    <div class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white transition-transform duration-200"
                                        id="thumb_{{ $n }}"
                                        style="transform:{{ $isOn ? 'translateX(16px)' : 'translateX(0)' }}"></div>
                                </div>
                                <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $l }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>

        {{-- ── Feature Access ────────────────────────────────────────── --}}
        <div class="rounded-xl p-6 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center justify-between mb-5 pb-4"
                style="border-bottom:1px solid rgba(255,255,255,.07)">
                <div>
                    <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Feature Access</h2>
                    <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">
                        Changes apply immediately to all {{ $plan->tenants_count ?? 0 }} school(s) on this plan
                    </p>
                </div>
                <button type="button" onclick="toggleAll()"
                    class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                    style="border:1px solid rgba(52,200,142,.2);color:#34c88e"
                    onmouseover="this.style.background='rgba(52,200,142,.08)'"
                    onmouseout="this.style.background=''">
                    Toggle All
                </button>
            </div>

            @php $currentFeatures = old('features', $plan->features ?? []); @endphp

            <div class="space-y-6" id="features-root">
                @foreach($groups as $groupName => $items)
                    @php $groupId = \Illuminate\Support\Str::slug($groupName); @endphp
                    <div class="feature-group" data-group="{{ $groupId }}">
                        {{-- Group header --}}
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono text-[10px] uppercase tracking-widest font-semibold"
                                style="color:#34c88e">{{ $groupName }}</span>
                            <button type="button"
                                onclick="toggleGroup('{{ $groupId }}')"
                                class="px-2.5 py-1 rounded-lg font-mono text-[9px] transition-all"
                                style="border:1px solid rgba(255,255,255,.08);color:#6b6b80"
                                onmouseover="this.style.borderColor='rgba(52,200,142,.3)';this.style.color='#34c88e'"
                                onmouseout="this.style.borderColor='rgba(255,255,255,.08)';this.style.color='#6b6b80'">
                                Select all
                            </button>
                        </div>

                        {{-- Feature cards --}}
                        <div class="grid grid-cols-2 gap-3">
                            @foreach($items as $key => [$label, $desc, $iconPath])
                                @php $checked = in_array($key, $currentFeatures); @endphp
                                <label class="feature-card flex items-start gap-3 p-4 rounded-xl cursor-pointer transition-all"
                                    style="border:1px solid {{ $checked ? 'rgba(52,200,142,.4)' : 'rgba(255,255,255,.06)' }};background:{{ $checked ? 'rgba(52,200,142,.06)' : 'rgba(255,255,255,.02)' }}"
                                    onmouseover="if(!this.querySelector('input').checked)this.style.borderColor='rgba(52,200,142,.2)'"
                                    onmouseout="if(!this.querySelector('input').checked){this.style.borderColor='rgba(255,255,255,.06)'}">
                                    {{-- Icon --}}
                                    <div class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center mt-0.5"
                                        style="background:rgba(52,200,142,.08)">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                            style="color:#34c88e">
                                            <path d="{{ $iconPath }}"/>
                                        </svg>
                                    </div>
                                    {{-- Text + checkbox --}}
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <p class="text-xs font-semibold leading-tight" style="color:#e8e8f0">{{ $label }}</p>
                                            <input type="checkbox" name="features[]" value="{{ $key }}"
                                                {{ $checked ? 'checked' : '' }}
                                                class="ml-auto w-4 h-4 rounded flex-shrink-0 accent-teal-400"
                                                onchange="updateCard(this)">
                                        </div>
                                        <p class="font-mono text-[9px] mt-1 leading-snug" style="color:#6b6b80">{{ $desc }}</p>
                                        <span class="font-mono text-[8px]" style="color:#374151">{{ $key }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if(!$loop->last)
                        <hr style="border-color:rgba(255,255,255,.05)">
                    @endif
                @endforeach
            </div>

            @error('features')
                <p class="mt-3 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
            @enderror

            {{-- Counter + warning --}}
            <div class="mt-4 flex items-center justify-between">
                <span class="font-mono text-[10px]" style="color:#6b6b80">
                    <span id="selected-count">{{ count($currentFeatures) }}</span> feature(s) selected
                </span>
                @if(($plan->tenants_count ?? 0) > 0)
                    <div class="flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"
                            style="color:#f5a623">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span class="font-mono text-[10px]" style="color:#f5a623">
                            Removing a feature locks it for all {{ $plan->tenants_count }} school(s) immediately
                        </span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Submit --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('superadmin.plans.index') }}"
                class="px-5 py-2.5 rounded-xl text-xs font-medium transition-all"
                style="color:#6b6b80"
                onmouseover="this.style.color='#e8e8f0'"
                onmouseout="this.style.color='#6b6b80'">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl text-xs font-semibold transition-all"
                style="background:#34c88e;color:#0a0a0f"
                onmouseover="this.style.opacity='.9'"
                onmouseout="this.style.opacity='1'">
                Save Changes
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // ── Toggle helpers ────────────────────────────────────────────────
    function syncToggle(name, checked) {
        document.getElementById('track_' + name).style.background = checked ? '#34c88e' : 'rgba(255,255,255,.12)';
        document.getElementById('thumb_' + name).style.transform  = checked ? 'translateX(16px)' : 'translateX(0)';
    }

    document.querySelectorAll('.toggle-track').forEach(track => {
        track.addEventListener('click', () => {
            const cb = track.querySelector('input[type="checkbox"]');
            cb.checked = !cb.checked;
            cb.dispatchEvent(new Event('change'));
        });
    });

    // ── Feature card helpers ──────────────────────────────────────────
    function updateCard(checkbox) {
        const card = checkbox.closest('label.feature-card');
        if (checkbox.checked) {
            card.style.borderColor = 'rgba(52,200,142,.4)';
            card.style.background  = 'rgba(52,200,142,.06)';
        } else {
            card.style.borderColor = 'rgba(255,255,255,.06)';
            card.style.background  = 'rgba(255,255,255,.02)';
        }
        updateCounter();
    }

    function toggleGroup(groupId) {
        const group = document.querySelector(`.feature-group[data-group="${groupId}"]`);
        const boxes = group.querySelectorAll('input[type="checkbox"]');
        const allOn = Array.from(boxes).every(c => c.checked);
        boxes.forEach(c => { c.checked = !allOn; updateCard(c); });
    }

    function toggleAll() {
        const boxes = document.querySelectorAll('#features-root input[type="checkbox"]');
        const allOn = Array.from(boxes).every(c => c.checked);
        boxes.forEach(c => { c.checked = !allOn; updateCard(c); });
    }

    function updateCounter() {
        const count = document.querySelectorAll('#features-root input[type="checkbox"]:checked').length;
        document.getElementById('selected-count').textContent = count;
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Re-apply styles for already-checked boxes (old() flashes)
        document.querySelectorAll('#features-root input[type="checkbox"]:checked')
            .forEach(c => updateCard(c));

        // Period type: hide value on lifetime
        const pt = document.getElementById('period_type');
        if (pt) {
            pt.addEventListener('change', () => {
                document.getElementById('period_value_wrap').style.display =
                    pt.value === 'lifetime' ? 'none' : 'block';
            });
        }
    });
</script>
@endpush
@endsection
