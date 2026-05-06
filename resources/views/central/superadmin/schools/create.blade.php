@extends('central.superadmin.layouts.app')
@section('heading', 'Create new school')
@section('subheading', 'Provisions a new tenant with admin account and default content')

@section('content')
    <form method="POST" action="{{ route('superadmin.schools.store') }}" class="max-w-2xl">
        @csrf
        <div class="space-y-5">

            {{-- School info --}}
            <div class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                    School information
                </h2>
                <div class="grid grid-cols-2 gap-4">
                    @foreach ([['School name *', 'name', 'text', 'Green Valley School'], ['Subdomain *', 'subdomain', 'text', 'greenvalley'], ['Admin email *', 'email', 'email', 'admin@greenvalley.edu.np']] as [$label, $name, $type, $placeholder])
                        <div class="{{ $name === 'name' ? 'col-span-2' : '' }}">
                            <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5"
                                style="color:#6b6b80">{{ $label }}</label>
                            <input name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}"
                                placeholder="{{ $placeholder }}"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                                style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                                onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                            @error($name)
                                <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">Plan *</label>
                        <select name="plan" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                            <option value="trial">Trial (free)</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->slug }}">{{ $plan->name }} — {{ $plan->currency }}
                                    {{ number_format($plan->price) }}/{{ $plan->interval }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">Website Template *</label>
                        <select name="website_template" class="w-full px-4 py-2.5 rounded-xl text-sm outline-none"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                            <option value="template_1" {{ old('website_template', 'template_1') === 'template_1' ? 'selected' : '' }}>
                                Template 1 — Premium School Website
                            </option>
                            <option value="template_2" disabled>
                                Template 2 — Premium Plus, coming after design approval
                            </option>
                        </select>
                        @error('website_template')
                            <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <p class="font-mono mt-3 text-[10px]" style="color:#6b6b80">
                    Subdomain must be lowercase letters, numbers and hyphens only. School will be accessible at
                    <span style="color:#00d4a0">{subdomain}.yoursaas.com</span>
                </p>
            </div>

            {{-- Admin account --}}
            <div class="rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                    style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                    School admin account
                </h2>
                <div class="grid grid-cols-2 gap-4">
                    @foreach ([['Admin full name *', 'admin_name', 'text', 'School Administrator'], ['Admin email *', 'admin_email', 'email', 'admin@greenvalley.edu.np'], ['Admin password *', 'admin_password', 'password', '']] as [$label, $name, $type, $placeholder])
                        <div>
                            <label class="block font-mono text-[10px] uppercase tracking-widest mb-1.5"
                                style="color:#6b6b80">{{ $label }}</label>
                            <input name="{{ $name }}" type="{{ $type }}"
                                value="{{ $type !== 'password' ? old($name) : '' }}" placeholder="{{ $placeholder }}"
                                class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                                style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                                onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                                onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                            @error($name)
                                <p class="text-[10px] mt-1 font-mono" style="color:#ff4d4d">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
                <p class="font-mono mt-3 text-[10px]" style="color:#6b6b80">
                    The admin logs in at <span style="color:#00d4a0">{subdomain}.yoursaas.com/admin/login</span>
                </p>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="px-7 py-3 rounded-xl text-sm font-semibold transition-all"
                    style="background:#00d4a0;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Create school →
                </button>
                <a href="{{ route('superadmin.schools.index') }}"
                    class="px-7 py-3 rounded-xl text-sm font-medium transition-all"
                    style="border:1px solid rgba(255,255,255,.07);color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
                    onmouseout="this.style.color='#6b6b80'">
                    Cancel
                </a>
            </div>
        </div>
    </form>
@endsection
