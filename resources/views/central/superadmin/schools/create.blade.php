@extends('central.superadmin.layouts.app')
@section('heading', 'Create new school')
@section('subheading', 'Provisions a new tenant with admin account and default content')

@section('content')
<form method="POST"
      action="{{ route('superadmin.schools.store') }}"
      enctype="multipart/form-data"
      class="max-w-2xl"
      x-data="schoolForm()"
      @submit.prevent="submitForm">
    @csrf
    <div class="space-y-5">

        {{-- ── School Information ──────────────────────────────────────────── --}}
        <div class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                School information
            </h2>

            <div class="grid grid-cols-2 gap-4">

                {{-- School Name (full width) --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        School Name *
                    </label>
                    <input name="name" type="text" value="{{ old('name') }}" placeholder="Green Valley School"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('name') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Subdomain (with real-time check) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Subdomain *
                    </label>
                    <div class="relative">
                        <input name="subdomain" type="text" value="{{ old('subdomain') }}" placeholder="greenvalley"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            x-model="subdomain"
                            x-on:input.debounce.500ms="checkSubdomain()"
                            :style="subdomainBorder">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-mono font-semibold transition-all"
                            :style="{ color: subdomainColor }"
                            x-text="subdomainMsg"></span>
                    </div>
                    @error('subdomain') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                    <p class="font-mono mt-1.5 text-[10px]" style="color:#6b6b80">
                        Accessible at <span style="color:#34c88e" x-text="subdomain || '{subdomain}'"></span>.{{ \App\Models\Tenant::centralDomain() }}
                    </p>
                </div>

                {{-- Contact Number --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Contact Number
                    </label>
                    <input name="contact_number" type="text" value="{{ old('contact_number') }}" placeholder="+977-1-XXXXXXX"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('contact_number') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- School Email --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        School Email *
                    </label>
                    <input name="email" type="email" value="{{ old('email') }}" placeholder="info@greenvalley.edu.np"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    @error('email') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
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
                            'Koshi' => ['Taplejung','Sankhuwasabha','Terhathum','Dhankuta','Bhojpur','Solukhumbu','Okhaldhunga','Khotang','Udayapur','Sunsari','Morang','Saptari'],
                            'Madhesh' => ['Siraha','Sarlahi','Mahottari','Dhanusha','Parsa','Bara','Rautahat'],
                            'Bagmati' => ['Sindhuli','Ramechhap','Dolakha','Sindhupalchok','Kavrepalanchok','Lalitpur','Bhaktapur','Kathmandu','Nuwakot','Rasuwa','Dhading','Makwanpur','Chitwan'],
                            'Gandaki' => ['Gorkha','Lamjung','Tanahun','Syangja','Kaski','Manang','Mustang','Myagdi','Parbat','Baglung','Nawalpur'],
                            'Lumbini' => ['Arghakhanchi','Gulmi','Palpa','Nawalparasi East','Rupandehi','Kapilvastu','Dang','Pyuthan','Rolpa','Rukum East'],
                            'Karnali' => ['Dolpa','Humla','Mugu','Kalikot','Jumla','Dailekh','Jajarkot','Surkhet','Salyan','Rukum West'],
                            'Sudurpashchim' => ['Bajura','Bajhang','Darchula','Achham','Doti','Kailali','Kanchanpur','Baitadi','Dadeldhura'],
                        ] as $province => $districts)
                            <optgroup label="{{ $province }} Province">
                                @foreach ($districts as $district)
                                    <option value="{{ $district }}" {{ old('district') === $district ? 'selected' : '' }}>
                                        {{ $district }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('district') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- Plan --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Plan *
                    </label>
                    <select name="plan" id="plan-select"
                        x-model="selectedPlan"
                        @change="syncTemplate()"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->slug }}" {{ old('plan') === $plan->slug ? 'selected' : '' }}>
                                {{ $plan->name }}
                                @if ($plan->price > 0) — {{ $plan->currency }} {{ number_format($plan->price) }}/{{ $plan->interval }} @else (Free Trial) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('plan') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                </div>

                {{-- School Logo --}}
                <div class="col-span-2">
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        School Logo
                    </label>
                    <div class="flex items-start gap-4">
                        {{-- Preview --}}
                        <div class="flex-shrink-0 w-16 h-16 rounded-xl flex items-center justify-center overflow-hidden"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07)">
                            <img id="logo-preview" src="#" alt="Preview"
                                class="w-full h-full object-cover hidden rounded-xl">
                            <i class="bi bi-building text-xl" id="logo-placeholder" style="color:#6b6b80"></i>
                        </div>
                        {{-- Upload --}}
                        <div class="flex-1">
                            <label for="logo-input" class="flex items-center gap-2 px-4 py-2.5 rounded-xl cursor-pointer text-sm transition-all"
                                style="background:#16161f;border:1px dashed rgba(52,200,142,.3);color:#6b6b80"
                                onmouseover="this.style.borderColor='rgba(52,200,142,.6)'"
                                onmouseout="this.style.borderColor='rgba(52,200,142,.3)'">
                                <i class="bi bi-cloud-arrow-up" style="color:#34c88e"></i>
                                <span id="logo-label">Click to upload logo (PNG, JPG, WebP · max 2 MB)</span>
                            </label>
                            <input id="logo-input" name="logo" type="file" accept="image/*" class="hidden"
                                onchange="previewLogo(this)">
                            @error('logo') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Website Template (conditional) --}}
                <div class="col-span-2" x-show="showTemplate" x-transition>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                        Website Template *
                    </label>
                    <select name="website_template"
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="template_1" {{ old('website_template', 'template_1') === 'template_1' ? 'selected' : '' }}>
                            Template 1 — Premium School Website
                        </option>
                        <option value="template_2" {{ old('website_template') === 'template_2' ? 'selected' : '' }}>
                            Template 2 — Premium Plus Aurora
                        </option>
                    </select>
                    @error('website_template') <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                    <p class="font-mono mt-1.5 text-[10px]" style="color:#6b6b80">
                        Admin can change the template later from Website → Settings.
                    </p>
                </div>

            </div>
        </div>

        {{-- ── School Admin Account ─────────────────────────────────────────── --}}
        <div class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                School admin account
            </h2>
            <div class="grid grid-cols-2 gap-4">
                @foreach ([
                    ['Admin full name *', 'admin_name', 'text', 'School Administrator'],
                    ['Admin email *', 'admin_email', 'email', 'admin@greenvalley.edu.np'],
                    ['Admin password *', 'admin_password', 'password', ''],
                ] as [$label, $name, $type, $placeholder])
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">
                            {{ $label }}
                        </label>
                        <input name="{{ $name }}" type="{{ $type }}"
                            value="{{ $type !== 'password' ? old($name) : '' }}"
                            placeholder="{{ $placeholder }}"
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                        @error($name) <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            <p class="font-mono mt-3 text-[10px]" style="color:#6b6b80">
                A welcome email with login credentials will be sent to the admin email.
                Login URL: <span style="color:#34c88e" x-text="(subdomain || '{subdomain}') + '.{{ \App\Models\Tenant::centralDomain() }}/login'"></span>
            </p>
        </div>

        {{-- ── Submit ───────────────────────────────────────────────────────── --}}
        <div class="flex gap-3">
            <button type="submit"
                class="px-7 py-3 rounded-xl text-sm font-semibold transition-all flex items-center gap-2"
                style="background:#34c88e;color:#0a0a0f"
                onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                <i class="bi bi-plus-circle"></i> Create school
            </button>
            <a href="{{ route('superadmin.schools.index') }}"
                class="px-7 py-3 rounded-xl text-sm font-medium transition-all"
                style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
                onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
                Cancel
            </a>
        </div>

    </div>
</form>

<script>
// Logo preview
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

// Alpine component
function schoolForm() {
    const planMap = @json($planHasWebsite);
    const firstPlan = @json($plans->first()?->slug ?? '');
    const oldPlan   = @json(old('plan') ?? '');

    return {
        subdomain: '{{ old('subdomain', '') }}',
        subdomainMsg: '',
        subdomainColor: '#6b6b80',
        subdomainBorder: 'background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0',
        selectedPlan: oldPlan || firstPlan,
        showTemplate: false,

        init() {
            this.syncTemplate();
            if (this.subdomain) this.checkSubdomain();
        },

        syncTemplate() {
            this.showTemplate = !! planMap[this.selectedPlan];
        },

        async checkSubdomain() {
            const val = this.subdomain.trim();
            if (val.length < 3) {
                this.subdomainMsg = '';
                this.subdomainBorder = 'background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0';
                return;
            }
            this.subdomainMsg = '…';
            this.subdomainColor = '#6b6b80';
            try {
                const res = await fetch('{{ route('superadmin.schools.check-subdomain') }}?subdomain=' + encodeURIComponent(val), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                if (json.available) {
                    this.subdomainMsg = '✓ Available';
                    this.subdomainColor = '#34c88e';
                    this.subdomainBorder = 'background:#16161f;border:1px solid rgba(52,200,142,.4);color:#e8e8f0';
                } else {
                    this.subdomainMsg = '✗ Taken';
                    this.subdomainColor = '#ff4d4d';
                    this.subdomainBorder = 'background:#16161f;border:1px solid rgba(255,77,77,.4);color:#e8e8f0';
                }
            } catch {
                this.subdomainMsg = '';
            }
        },

        submitForm() {
            this.$el.submit();
        },
    };
}
</script>
@endsection
