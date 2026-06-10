@extends('central.superadmin.layouts.app')
@section('heading', 'Edit School — ' . $tenant->name)
@section('subheading', $tenant->primaryDomain() . ' · ' . ucfirst($tenant->plan) . ' plan')

@section('actions')
    <a href="{{ route('superadmin.schools.show', $tenant) }}"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
        onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
        ← Back to school
    </a>
@endsection

@section('content')
<form method="POST"
      action="{{ route('superadmin.schools.update', $tenant) }}"
      enctype="multipart/form-data"
      class="max-w-2xl"
      x-data="editSchoolForm()">
    @csrf
    @method('PUT')

    <div class="space-y-5">

        {{-- ── School Information ──────────────────────────────────────────── --}}
        <div class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                School Information
            </h2>

            <div class="grid grid-cols-2 gap-4">

                {{-- School Name (full width) --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        School Name <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('name') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Subdomain (read-only) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Subdomain
                        <span class="ml-1 text-[9px]" style="color:#475569">(cannot change after creation)</span>
                    </label>
                    <div class="flex items-center">
                        <input type="text" readonly value="{{ $tenant->subdomain }}"
                            class="flex-1 px-4 py-2.5 rounded-l-xl text-sm cursor-not-allowed font-mono"
                            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-right:0;color:#6b6b80">
                        <span class="px-3 py-2.5 rounded-r-xl text-sm font-mono whitespace-nowrap"
                            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-left:0;color:#475569">
                            .{{ \App\Models\Tenant::centralDomain() }}
                        </span>
                    </div>
                </div>

                {{-- Contact Number --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Contact Number
                    </label>
                    <input type="text" name="contact_number"
                        value="{{ old('contact_number', $tenant->mobile_no) }}"
                        placeholder="+977-1-XXXXXXX"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('contact_number') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Contact Email --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Contact Email <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('email') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- District --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        District
                    </label>
                    <select name="district"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="">— Select District —</option>
                        @foreach ([
                            'Koshi'         => ['Taplejung','Sankhuwasabha','Terhathum','Dhankuta','Bhojpur','Solukhumbu','Okhaldhunga','Khotang','Udayapur','Sunsari','Morang','Saptari'],
                            'Madhesh'       => ['Siraha','Sarlahi','Mahottari','Dhanusha','Parsa','Bara','Rautahat'],
                            'Bagmati'       => ['Sindhuli','Ramechhap','Dolakha','Sindhupalchok','Kavrepalanchok','Lalitpur','Bhaktapur','Kathmandu','Nuwakot','Rasuwa','Dhading','Makwanpur','Chitwan'],
                            'Gandaki'       => ['Gorkha','Lamjung','Tanahun','Syangja','Kaski','Manang','Mustang','Myagdi','Parbat','Baglung','Nawalpur'],
                            'Lumbini'       => ['Arghakhanchi','Gulmi','Palpa','Nawalparasi East','Rupandehi','Kapilvastu','Dang','Pyuthan','Rolpa','Rukum East'],
                            'Karnali'       => ['Dolpa','Humla','Mugu','Kalikot','Jumla','Dailekh','Jajarkot','Surkhet','Salyan','Rukum West'],
                            'Sudurpashchim' => ['Bajura','Bajhang','Darchula','Achham','Doti','Kailali','Kanchanpur','Baitadi','Dadeldhura'],
                        ] as $province => $districts)
                            <optgroup label="{{ $province }} Province">
                                @foreach ($districts as $district)
                                    <option value="{{ $district }}"
                                        {{ old('district', $tenant->city) === $district ? 'selected' : '' }}>
                                        {{ $district }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('district') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Plan --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Plan <span style="color:#ff4d4d">*</span>
                    </label>
                    <select name="plan" required
                        x-model="selectedPlan"
                        @change="syncTemplate()"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->slug }}"
                                {{ old('plan', $tenant->plan) === $plan->slug ? 'selected' : '' }}>
                                {{ $plan->name }}
                                @if ($plan->price > 0) — {{ $plan->currency }} {{ number_format($plan->price) }}/{{ $plan->interval }} @else (Free Trial) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('plan') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Status --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Status <span style="color:#ff4d4d">*</span>
                    </label>
                    <select name="status" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="active"    {{ old('status', $tenant->status) === 'active'    ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                    @error('status') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- School Logo --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        School Logo
                    </label>
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 w-16 h-16 rounded-xl flex items-center justify-center overflow-hidden"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07)">
                            @if ($tenant->system_logo)
                                <img id="logo-preview" src="{{ $tenant->system_logo }}" alt="Logo"
                                    class="w-full h-full object-cover rounded-xl">
                                <i class="bi bi-building text-xl hidden" id="logo-placeholder" style="color:#6b6b80"></i>
                            @else
                                <img id="logo-preview" src="#" alt="Preview" class="w-full h-full object-cover hidden rounded-xl">
                                <i class="bi bi-building text-xl" id="logo-placeholder" style="color:#6b6b80"></i>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label for="logo-input" class="flex items-center gap-2 px-4 py-2.5 rounded-xl cursor-pointer text-sm transition-all"
                                style="background:#16161f;border:1px dashed rgba(0,212,160,.3);color:#6b6b80"
                                onmouseover="this.style.borderColor='rgba(0,212,160,.6)'"
                                onmouseout="this.style.borderColor='rgba(0,212,160,.3)'">
                                <i class="bi bi-cloud-arrow-up" style="color:#00d4a0"></i>
                                <span id="logo-label">
                                    {{ $tenant->system_logo ? 'Click to replace logo' : 'Click to upload logo (PNG, JPG, WebP · max 2 MB)' }}
                                </span>
                            </label>
                            <input id="logo-input" name="logo" type="file" accept="image/*" class="hidden"
                                onchange="previewLogo(this)">
                            @error('logo') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Website Template (conditional on plan having website feature) --}}
                <div class="col-span-2" x-show="showTemplate" x-transition>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Website Template <span style="color:#ff4d4d">*</span>
                    </label>
                    <select name="website_template"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="template_1"
                            {{ old('website_template', $tenant->website_template ?? 'template_1') === 'template_1' ? 'selected' : '' }}>
                            Template 1 — Premium School Website
                        </option>
                        <option value="template_2"
                            {{ old('website_template', $tenant->website_template ?? 'template_1') === 'template_2' ? 'selected' : '' }}>
                            Template 2 — Premium Plus Aurora
                        </option>
                    </select>
                    @error('website_template') <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p> @enderror
                    <p class="font-mono mt-1.5 text-[10px]" style="color:#6b6b80">
                        School admin can also change this from Website → Settings.
                    </p>
                </div>

            </div>
        </div>

        {{-- Module overrides are managed in Super Admin → Module Access. --}}
        @if(false)
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                    style="background:rgba(139,92,246,.15)">
                    <i class="bi bi-toggles text-sm" style="color:#8b5cf6"></i>
                </div>
                <div>
                    <h3 class="font-mono text-[10px] uppercase tracking-widest" style="color:#8b5cf6">Module Overrides</h3>
                    <p class="text-[10px] mt-0.5" style="color:#6b6b80">Grant extra modules for free — beyond what the plan includes.</p>
                </div>
            </div>

            @php
                $toggleable = [
                    'higher_education' => ['Higher Education', 'bi-mortarboard-fill', '#f59e0b', 'Bachelors / Masters programs (BBS, BBA, BSc CSIT, MBA…)'],
                    'hostel'           => ['Hostel Management', 'bi-house-door-fill', '#3b82f6', 'Dormitory & boarding management'],
                    'library'          => ['Library',           'bi-book-half',       '#10b981', 'Book lending & catalog management'],
                    'transport'        => ['Transport / Bus',   'bi-bus-front-fill',  '#6366f1', 'Bus routes, drivers & maintenance'],
                ];
            @endphp

            <div class="grid grid-cols-2 gap-3">
                @foreach($toggleable as $slug => [$label, $icon, $color, $desc])
                    @php
                        $inPlan    = in_array($slug, $planFeatures ?? []);
                        $granted   = in_array($slug, $grantedFeatures ?? []);
                        $isEnabled = $inPlan || $granted;
                    @endphp
                    <div class="flex items-start gap-3 p-3 rounded-xl transition-all"
                        style="cursor:{{ $inPlan ? 'default' : 'pointer' }}"
                        x-data="{ on: {{ $isEnabled ? 'true' : 'false' }} }"
                        :style="on ? 'background:#16161f;border:1px solid rgba(0,212,160,.3)' : 'background:#16161f;border:1px solid rgba(255,255,255,.05)'"
                        @if(! $inPlan) @click="on = !on" @endif>

                        <input type="checkbox" name="extra_features[]" value="{{ $slug }}"
                               x-effect="$el.checked = on"
                               style="position:absolute;opacity:0;pointer-events:none;width:0;height:0"
                               {{ $inPlan ? 'disabled' : '' }}>

                        <div class="flex-shrink-0 mt-0.5" style="pointer-events:none">
                            <div class="w-9 h-5 rounded-full relative"
                                :style="on ? 'background:#00d4a0' : 'background:#2a2a38'">
                                <div class="w-3.5 h-3.5 rounded-full absolute top-0.5"
                                    style="background:#fff;transition:transform .18s ease"
                                    :style="on ? 'transform:translateX(18px)' : 'transform:translateX(2px)'"></div>
                            </div>
                        </div>

                        <div class="flex-1 min-w-0" style="pointer-events:none">
                            <div class="flex items-center gap-1.5">
                                <i class="bi {{ $icon }} text-xs" style="color:{{ $color }}"></i>
                                <span class="text-xs font-medium" style="color:#e8e8f0">{{ $label }}</span>
                                @if($inPlan)
                                    <span class="text-[9px] font-mono px-1.5 py-0.5 rounded"
                                        style="background:rgba(0,212,160,.1);color:#00d4a0">via plan</span>
                                @elseif($granted)
                                    <span class="text-[9px] font-mono px-1.5 py-0.5 rounded"
                                        style="background:rgba(139,92,246,.15);color:#8b5cf6">override</span>
                                @endif
                            </div>
                            <p class="text-[10px] mt-0.5 truncate" style="color:#6b6b80">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="text-[10px] mt-3 font-mono" style="color:#6b6b80">
                <i class="bi bi-info-circle me-1"></i>
                Features included in the school's plan are shown as <span style="color:#00d4a0">via plan</span> and cannot be removed here — change the plan instead.
            </p>
        </div>
        @endif

        {{-- ── Extra Add-ons (Paid) ─────────────────────────────────────────── --}}
        @php
            $currentPlan     = $plans->firstWhere('slug', $tenant->plan);
            $planPrice       = $currentPlan?->price ?? 0;
            $addonPricesJson = $addonCatalog->pluck('price', 'slug')->toJson();
            $activeAddonsJson = json_encode(array_values(old('addon_slugs', $activeAddons ?? [])));
        @endphp

        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)"
            x-data="addonPicker({{ $planPrice }}, {{ $addonPricesJson }}, {{ $activeAddonsJson }})">

            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                        style="background:rgba(99,102,241,.15)">
                        <i class="bi bi-stars text-sm" style="color:#818cf8"></i>
                    </div>
                    <div>
                        <h3 class="font-mono text-[10px] uppercase tracking-widest" style="color:#818cf8">Extra Add-ons</h3>
                        <p class="text-[10px] mt-0.5" style="color:#6b6b80">Paid modules — manually grant for free or let the school purchase.</p>
                    </div>
                </div>

                {{-- Live total --}}
                <div class="text-right">
                    <div class="font-mono text-[10px] mb-0.5" style="color:#6b6b80">Est. monthly total</div>
                    <div class="font-mono font-bold text-sm" style="color:#00d4a0">
                        NPR <span x-text="total().toLocaleString()">{{ number_format($planPrice) }}</span>
                    </div>
                </div>
            </div>

            {{-- Plan base row --}}
            <div class="flex items-center justify-between px-3 py-2 rounded-lg mb-3"
                style="background:rgba(0,212,160,.05);border:1px solid rgba(0,212,160,.1)">
                <span class="text-xs" style="color:#6b6b80">
                    Base plan:
                    <span style="color:#e8e8f0">{{ $currentPlan?->name ?? 'None' }}</span>
                </span>
                <span class="font-mono text-xs font-semibold" style="color:#00d4a0">
                    NPR {{ number_format($planPrice) }}/mo
                </span>
            </div>

            {{-- Add-on cards grid --}}
            <div class="grid grid-cols-1 gap-2.5 mb-4">
                @foreach($addonCatalog as $addon)
                @php
                    $isActive  = in_array($addon->slug, $activeAddons ?? []);
                    $badgeColors = [
                        'New'        => ['rgba(16,185,129,.12)', '#10b981'],
                        'Popular'    => ['rgba(245,158,11,.12)',  '#f59e0b'],
                        'Best Value' => ['rgba(139,92,246,.12)',  '#8b5cf6'],
                    ];
                    [$badgeBg, $badgeColor] = $badgeColors[$addon->badge] ?? ['rgba(99,102,241,.12)', '#818cf8'];
                @endphp
                <div class="flex items-center gap-3 p-3 rounded-xl transition-all cursor-pointer select-none"
                    x-data
                    :style="isSelected('{{ $addon->slug }}')
                        ? 'background:#16161f;border:1px solid rgba(99,102,241,.4)'
                        : 'background:#16161f;border:1px solid rgba(255,255,255,.05)'"
                    @click="toggle('{{ $addon->slug }}')">

                    {{-- Hidden checkbox for form submission --}}
                    <input type="checkbox" name="addon_slugs[]" value="{{ $addon->slug }}"
                        x-effect="$el.checked = isSelected('{{ $addon->slug }}')"
                        style="position:absolute;opacity:0;pointer-events:none;width:0;height:0">

                    {{-- Toggle pill --}}
                    <div class="flex-shrink-0" style="pointer-events:none">
                        <div class="w-9 h-5 rounded-full relative transition-colors"
                            :style="isSelected('{{ $addon->slug }}') ? 'background:#6366f1' : 'background:#2a2a38'">
                            <div class="w-3.5 h-3.5 rounded-full absolute top-0.5 bg-white transition-transform"
                                :style="isSelected('{{ $addon->slug }}') ? 'transform:translateX(18px)' : 'transform:translateX(2px)'">
                            </div>
                        </div>
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 min-w-0" style="pointer-events:none">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-medium" style="color:#e8e8f0">{{ $addon->name }}</span>
                            @if($addon->badge)
                                <span class="text-[9px] font-mono px-1.5 py-0.5 rounded-full font-bold"
                                    style="background:{{ $badgeBg }};color:{{ $badgeColor }}">{{ $addon->badge }}</span>
                            @endif
                            <template x-if="isSelected('{{ $addon->slug }}')">
                                <span class="text-[9px] font-mono px-1.5 py-0.5 rounded"
                                    style="background:rgba(99,102,241,.15);color:#818cf8">granted</span>
                            </template>
                        </div>
                        <p class="text-[10px] mt-0.5 truncate" style="color:#6b6b80">{{ $addon->description }}</p>
                    </div>

                    {{-- Price --}}
                    <div class="flex-shrink-0 text-right" style="pointer-events:none">
                        <div class="font-mono text-xs font-semibold"
                            :style="isSelected('{{ $addon->slug }}') ? 'color:#818cf8' : 'color:#6b6b80'">
                            + NPR {{ number_format($addon->price) }}
                        </div>
                        <div class="font-mono text-[9px]" style="color:#475569">/month</div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Total breakdown --}}
            <div class="rounded-lg px-4 py-3 flex items-center justify-between"
                style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.15)">
                <div>
                    <p class="font-mono text-[10px]" style="color:#6b6b80">
                        Plan + <span x-text="selected.length">0</span> add-on<span x-if="selected.length !== 1">s</span>
                    </p>
                    <p class="font-mono text-[10px] mt-0.5" style="color:#475569">
                        Manually granted add-ons are given at NPR 0 (no charge tracked)
                    </p>
                </div>
                <div class="font-mono font-bold" style="color:#818cf8">
                    NPR <span x-text="total().toLocaleString()"></span>/mo
                </div>
            </div>
        </div>

        {{-- ── Tenant Meta (read-only) ─────────────────────────────────────── --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h3 class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">Tenant Info</h3>
            <div class="grid grid-cols-2 gap-3 text-xs">
                @foreach ([
                    ['Tenant ID', substr($tenant->id, 0, 20) . '...'],
                    ['Created',   $tenant->created_at->format('M d, Y H:i')],
                    ['Updated',   $tenant->updated_at->format('M d, Y H:i')],
                    ['Domain',    $tenant->primaryDomain()],
                ] as [$k, $v])
                    <div class="flex flex-col gap-1">
                        <span class="font-mono text-[9px] uppercase tracking-widest" style="color:#6b6b80">{{ $k }}</span>
                        <span class="font-mono text-[10px]" style="color:#e8e8f0">{{ $v }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── Actions ──────────────────────────────────────────────────────── --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('superadmin.schools.show', $tenant) }}"
                class="px-5 py-2.5 rounded-xl text-xs font-medium transition-all"
                style="color:#6b6b80"
                onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl text-xs font-semibold transition-all flex items-center gap-2"
                style="background:#00d4a0;color:#0a0a0f"
                onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                <i class="bi bi-check-lg"></i> Save Changes
            </button>
        </div>

    </div>
</form>

<script>
function previewLogo(input) {
    const preview = document.getElementById('logo-preview');
    const placeholder = document.getElementById('logo-placeholder');
    const label = document.getElementById('logo-label');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
        label.textContent = input.files[0].name;
    }
}

function editSchoolForm() {
    const planMap  = @json($planHasWebsite);
    const oldPlan  = @json(old('plan', $tenant->plan));

    return {
        selectedPlan: oldPlan,
        showTemplate: false,

        init() {
            this.syncTemplate();
        },

        syncTemplate() {
            this.showTemplate = !! planMap[this.selectedPlan];
        },
    };
}

function addonPicker(planPrice, prices, initial) {
    return {
        selected: initial || [],
        prices:   prices  || {},
        planPrice: planPrice || 0,

        isSelected(slug) {
            return this.selected.includes(slug);
        },

        toggle(slug) {
            if (this.isSelected(slug)) {
                this.selected = this.selected.filter(s => s !== slug);
            } else {
                this.selected.push(slug);
            }
        },

        total() {
            const addonSum = this.selected.reduce((sum, slug) => {
                return sum + (this.prices[slug] || 0);
            }, 0);
            return this.planPrice + addonSum;
        },
    };
}
</script>
@endsection
