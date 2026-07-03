@extends('central.superadmin.layouts.app')
@section('title', 'Create Plan')
@section('heading', 'Create Plan')
@section('subheading', 'Define a new subscription tier for schools')

@section('actions')
    <a href="{{ route('superadmin.plans.index') }}" class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
        onmouseout="this.style.color='#6b6b80'">
        ← Back to plans
    </a>
@endsection

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('superadmin.plans.store') }}">
            @csrf

            {{-- ── Basic info ────────────────────────────────────────── --}}
            <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                    Plan Details
                </h2>

                <div class="grid grid-cols-2 gap-5">

                    {{-- Name --}}
                    <div class="col-span-2">
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Plan Name <span style="color:#ff4d4d">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="e.g. Starter, Pro, Enterprise"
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
                        <input type="number" name="price" value="{{ old('price', '0') }}" required min="0" step="0.01"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                        @error('price')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Currency --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Currency <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="currency" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="NPR" {{ old('currency', 'NPR') === 'NPR' ? 'selected' : '' }}>NPR — Nepali Rupee</option>
                            <option value="USD" {{ old('currency') === 'USD' ? 'selected' : '' }}>USD — US Dollar</option>
                        </select>
                        @error('currency')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Discount --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Discount
                        </label>
                        <input type="number" name="discount" value="{{ old('discount', 0) }}" min="0" step="0.01"
                            placeholder="0.00"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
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
                                <option value="days"     {{ old('period_type') === 'days'     ? 'selected' : '' }}>Days</option>
                                <option value="months"   {{ old('period_type','months') === 'months' ? 'selected' : '' }}>Monthly</option>
                                <option value="years"    {{ old('period_type') === 'years'    ? 'selected' : '' }}>Yearly</option>
                                <option value="lifetime" {{ old('period_type') === 'lifetime' ? 'selected' : '' }}>Lifetime</option>
                            </select>
                            <div id="period_value_wrap" class="flex-1">
                                <input type="number" name="period_value" value="{{ old('period_value', 1) }}" min="1"
                                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                    style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                    onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                                    onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            </div>
                        </div>
                    </div>

                    {{-- Billing Interval --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Billing Interval <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="interval" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="month" {{ old('interval', 'month') === 'month' ? 'selected' : '' }}>Monthly</option>
                            <option value="year"  {{ old('interval') === 'year'  ? 'selected' : '' }}>Yearly</option>
                        </select>
                        @error('interval')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Stripe Price ID --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Stripe Price ID <span class="font-mono text-[9px]">(optional)</span>
                        </label>
                        <input type="text" name="stripe_price_id" value="{{ old('stripe_price_id') }}"
                            placeholder="price_xxxxxxxxxxxxxxxx"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none font-mono transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>

                    {{-- Shikshara AI daily limits per role --}}
                    <div class="col-span-2">
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-1" style="color:#6b6b80">
                            🤖 Shikshara AI — Daily Messages per Role
                            <span class="font-mono text-[9px]" style="color:#f59e0b">(0 = disabled for that role)</span>
                        </label>
                        <p class="font-mono text-[9px] mb-3" style="color:#4b4b60">How many Shikshara AI messages each user type may send per day on this plan.</p>
                        <div class="grid grid-cols-5 gap-3">
                            @foreach([['admin_limit','Admin',20],['teacher_limit','Teachers',10],['staff_limit','Staff',5],['parents_limit','Parents',5],['student_limit','Students',5]] as [$n,$l,$def])
                                <div>
                                    <label class="block font-mono text-[9px] mb-1" style="color:#6b6b80">{{ $l }}</label>
                                    <input type="number" name="{{ $n }}" value="{{ old($n, $def) }}" min="0"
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
                                <input type="number" name="ai_max_tokens" value="{{ old('ai_max_tokens', 500) }}"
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
                                <label class="flex items-center gap-2.5 cursor-pointer" id="toggle_{{ $n }}_wrap">
                                    <div class="relative w-9 h-5 rounded-full transition-colors duration-200 toggle-track"
                                        id="track_{{ $n }}"
                                        style="background:{{ old($n) ? '#34c88e' : 'rgba(255,255,255,.12)' }}">
                                        <input type="checkbox" name="{{ $n }}" value="1"
                                            id="cb_{{ $n }}" class="sr-only"
                                            {{ old($n) ? 'checked' : '' }}
                                            onchange="syncToggle('{{ $n }}',this.checked)">
                                        <div class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white transition-transform duration-200"
                                            id="thumb_{{ $n }}"
                                            style="transform:{{ old($n) ? 'translateX(16px)' : 'translateX(0)' }}"></div>
                                    </div>
                                    <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $l }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>

            {{-- ── Feature Access ────────────────────────────────────── --}}
            <div class="rounded-xl p-6 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="flex items-center justify-between mb-5 pb-4"
                    style="border-bottom:1px solid rgba(255,255,255,.07)">
                    <div>
                        <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Feature Access</h2>
                        <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">
                            Select which modules schools on this plan can access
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

                @php $selectedFeatures = old('features', []); @endphp

                <div class="space-y-6" id="features-root">
                    @foreach($groups as $groupName => $items)
                        @php
                            $groupId = \Illuminate\Support\Str::slug($groupName);
                            $groupKeys = array_keys($items);
                        @endphp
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
                                    @php $checked = in_array($key, $selectedFeatures); @endphp
                                    <label class="feature-card flex items-start gap-3 p-4 rounded-xl cursor-pointer transition-all"
                                        style="border:1px solid {{ $checked ? 'rgba(52,200,142,.4)' : 'rgba(255,255,255,.06)' }};background:{{ $checked ? 'rgba(52,200,142,.06)' : 'rgba(255,255,255,.02)' }}"
                                        onmouseover="if(!this.querySelector('input').checked)this.style.borderColor='rgba(52,200,142,.2)'"
                                        onmouseout="if(!this.querySelector('input').checked){this.style.borderColor='rgba(255,255,255,.06)'}">
                                        {{-- SVG icon --}}
                                        <div class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center mt-0.5"
                                            style="background:rgba(52,200,142,.08)">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                                style="color:#34c88e">
                                                <path d="{{ $iconPath }}"/>
                                            </svg>
                                        </div>
                                        {{-- Text --}}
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

                {{-- Selected counter --}}
                <div class="mt-4 font-mono text-[10px]" style="color:#6b6b80">
                    <span id="selected-count">{{ count($selectedFeatures) }}</span> feature(s) selected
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
                    Create Plan
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        // ── Toggle helpers ────────────────────────────────────────────
        function syncToggle(name, checked) {
            document.getElementById('track_' + name).style.background = checked ? '#34c88e' : 'rgba(255,255,255,.12)';
            document.getElementById('thumb_' + name).style.transform  = checked ? 'translateX(16px)' : 'translateX(0)';
        }

        // Click on track triggers checkbox
        document.querySelectorAll('.toggle-track').forEach(track => {
            track.addEventListener('click', () => {
                const cb = track.querySelector('input[type="checkbox"]');
                cb.checked = !cb.checked;
                cb.dispatchEvent(new Event('change'));
            });
        });

        // ── Feature card helpers ─────────────────────────────────────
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

        // Init on load
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('#features-root input[type="checkbox"]:checked')
                .forEach(c => updateCard(c));

            // Period type: hide value on lifetime
            const pt = document.getElementById('period_type');
            if (pt && pt.value === 'lifetime') {
                document.getElementById('period_value_wrap').style.display = 'none';
            }
        });
    </script>
    @endpush
@endsection
