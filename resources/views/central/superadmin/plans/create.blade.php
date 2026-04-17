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

            {{-- Basic info --}}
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
                            placeholder="e.g. Pro, Basic, Enterprise"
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
                        <input type="number" name="price" value="{{ old('price', '0') }}" required min="0"
                            step="0.01" placeholder="0.00"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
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
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="NPR" {{ old('currency') === 'NPR' ? 'selected' : '' }}>NPR — Nepali Rupee
                            </option>
                            <option value="USD" {{ old('currency') === 'USD' ? 'selected' : '' }}>USD — US Dollar
                            </option>
                        </select>
                        @error('currency')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>
                    {{-- Discount --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2"
                            style="color:#6b6b80">Discount</label>
                        <input type="number" name="discount" value="{{ old('discount', 0) }}" min="0" step="0.01"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>

                    {{-- Period Type + Value --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2"
                            style="color:#6b6b80">Subscription Period <span style="color:#ff4d4d">*</span></label>
                        <div class="flex gap-2">
                            <select name="period_type" id="period_type" required
                                class="flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"
                                style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                onchange="document.getElementById('period_value_wrap').style.display=this.value==='lifetime'?'none':'block'">
                                <option value="days" {{ old('period_type') === 'days' ? 'selected' : '' }}>Days
                                </option>
                                <option value="months" {{ old('period_type', 'months') === 'months' ? 'selected' : '' }}>
                                    Monthly</option>
                                <option value="years" {{ old('period_type') === 'years' ? 'selected' : '' }}>Yearly
                                </option>
                                <option value="lifetime" {{ old('period_type') === 'lifetime' ? 'selected' : '' }}>Lifetime
                                </option>
                            </select>
                            <div id="period_value_wrap" class="flex-1">
                                <input type="number" name="period_value" value="{{ old('period_value', 1) }}"
                                    min="1" placeholder="Enter value"
                                    class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                                    style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                    onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                                    onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            </div>
                        </div>
                    </div>

                    {{-- Limits row --}}
                    <div class="col-span-2">
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Limits <span class="font-mono text-[9px]" style="color:#6b6b80">(0 = unlimited)</span>
                        </label>
                        <div class="grid grid-cols-4 gap-3">
                            @foreach ([['student_limit', 'Students'], ['parents_limit', 'Parents'], ['staff_limit', 'Staff'], ['teacher_limit', 'Teachers']] as [$name, $lbl])
                                <div>
                                    <label class="block font-mono text-[9px] mb-1"
                                        style="color:#6b6b80">{{ $lbl }}</label>
                                    <input type="number" name="{{ $name }}" value="{{ old($name, 0) }}"
                                        min="0" class="w-full px-3 py-2 rounded-xl text-sm outline-none"
                                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Toggles --}}
                    <div class="col-span-2 flex items-center gap-6 pt-2">
                        @foreach ([['is_recommended', 'Recommended Plan'], ['is_free_trial', 'Free Trial'], ['show_website', 'Show on Website']] as [$name, $lbl])
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <div class="relative w-9 h-5 rounded-full transition-all toggle-track"
                                    style="background:{{ old($name) ? '#00d4a0' : 'rgba(255,255,255,.12)' }}"
                                    onclick="let cb=this.previousElementSibling.querySelector('input');cb.checked=!cb.checked;this.style.background=cb.checked?'#00d4a0':'rgba(255,255,255,.12)';this.querySelector('div').style.transform=cb.checked?'translateX(16px)':''">
                                    <input type="checkbox" name="{{ $name }}" value="1" class="sr-only"
                                        {{ old($name) ? 'checked' : '' }}>
                                    <div class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white transition-all"
                                        style="transform:{{ old($name) ? 'translateX(16px)' : '' }}"></div>
                                </div>
                                <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Billing interval --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Billing Interval <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="interval" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="month" {{ old('interval') === 'month' ? 'selected' : '' }}>Monthly</option>
                            <option value="year" {{ old('interval') === 'year' ? 'selected' : '' }}>Yearly</option>
                        </select>
                        @error('interval')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Stripe Price ID --}}
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Stripe Price ID <span class="font-mono text-[9px]" style="color:#6b6b80">(optional)</span>
                        </label>
                        <input type="text" name="stripe_price_id" value="{{ old('stripe_price_id') }}"
                            placeholder="price_xxxxxxxxxxxxxxxx"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all font-mono"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    </div>
                </div>
            </div>

            {{-- Features checkbox grid --}}
            <div class="rounded-xl p-6 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="flex items-center justify-between mb-5 pb-4"
                    style="border-bottom:1px solid rgba(255,255,255,.07)">
                    <div>
                        <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Feature Access</h2>
                        <p class="font-mono text-[10px] mt-0.5" style="color:#6b6b80">Select which modules schools on this
                            plan can access</p>
                    </div>
                    <button type="button" onclick="toggleAll(this)"
                        class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                        style="border:1px solid rgba(0,212,160,.2);color:#00d4a0"
                        onmouseover="this.style.background='rgba(0,212,160,.08)'" onmouseout="this.style.background=''">
                        Toggle all
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3" id="features-grid">
                    @foreach ($features as $key => $label)
                        <label class="flex items-start gap-3 p-4 rounded-xl cursor-pointer transition-all feature-card"
                            style="border:1px solid rgba(255,255,255,.06);background:rgba(255,255,255,.02)"
                            onmouseover="this.style.borderColor='rgba(0,212,160,.25)'"
                            onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='rgba(255,255,255,.06)'">
                            <input type="checkbox" name="features[]" value="{{ $key }}"
                                {{ in_array($key, old('features', [])) ? 'checked' : '' }}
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
            </div>

            {{-- Submit --}}
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('superadmin.plans.index') }}"
                    class="px-5 py-2.5 rounded-xl text-xs font-medium transition-all" style="color:#6b6b80"
                    onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-semibold transition-all"
                    style="background:#00d4a0;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Create Plan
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

            function toggleAll(btn) {
                const checkboxes = document.querySelectorAll('#features-grid input[type="checkbox"]');
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                checkboxes.forEach(c => {
                    c.checked = !allChecked;
                    updateCardStyle(c);
                });
            }

            // Init checked state styles on page load
            document.querySelectorAll('#features-grid input[type="checkbox"]').forEach(c => {
                if (c.checked) updateCardStyle(c);
            });
        </script>
    @endpush
@endsection
