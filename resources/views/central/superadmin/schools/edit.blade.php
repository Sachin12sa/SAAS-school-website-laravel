@extends('central.superadmin.layouts.app')
@section('heading', 'Edit School — ' . $tenant->name)
@section('subheading', $tenant->subdomain . '.yoursaas.com · ' . ucfirst($tenant->plan) . ' plan')

@section('actions')
    <a href="{{ route('superadmin.schools.show', $tenant) }}"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80"
        onmouseover="this.style.color='#e8e8f0'" onmouseout="this.style.color='#6b6b80'">
        ← Back to school
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <form method="POST" action="{{ route('superadmin.schools.update', $tenant) }}">
        @csrf
        @method('PUT')

        {{-- School info --}}
        <div class="rounded-xl p-6 mb-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                School Information
            </h2>
            <div class="space-y-4">

                {{-- School name --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        School Name <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('name')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Subdomain (read-only — changing it breaks all links) --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Subdomain
                        <span class="font-mono text-[9px] ml-1" style="color:#6b6b80">(cannot change after creation)</span>
                    </label>
                    <div class="flex items-center">
                        <input type="text" readonly value="{{ $tenant->subdomain }}"
                            class="flex-1 px-4 py-2.5 rounded-l-xl text-sm cursor-not-allowed"
                            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-right:0;color:#6b6b80">
                        <span class="px-4 py-2.5 rounded-r-xl text-sm font-mono"
                            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-left:0;color:#6b6b80">
                            .yoursaas.com
                        </span>
                    </div>
                </div>

                {{-- Email --}}
                <div>
                    <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                        Contact Email <span style="color:#ff4d4d">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required
                        class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                        style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                    @error('email')
                        <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Plan, Status & Website Template --}}
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Plan <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="plan" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="trial" {{ old('plan', $tenant->plan) === 'trial' ? 'selected' : '' }}>
                                Trial (free)
                            </option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->slug }}"
                                    {{ old('plan', $tenant->plan) === $plan->slug ? 'selected' : '' }}>
                                    {{ $plan->name }} — {{ $plan->currency }} {{ number_format($plan->price) }}/{{ $plan->interval }}
                                </option>
                            @endforeach
                        </select>
                        @error('plan')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Status <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="status" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="active"    {{ old('status', $tenant->status) === 'active'    ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                        @error('status')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            Website Template <span style="color:#ff4d4d">*</span>
                        </label>
                        <select name="website_template" required
                            class="w-full px-4 py-2.5 rounded-xl text-sm outline-none transition-all"
                            style="background:#0a0a0f;border:1px solid rgba(255,255,255,.1);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.1)'">
                            <option value="template_1" {{ old('website_template', $tenant->website_template ?? 'template_1') === 'template_1' ? 'selected' : '' }}>
                                Template 1 — Premium School Website
                            </option>
                            <option value="template_2" disabled>
                                Template 2 — Premium Plus, coming after design approval
                            </option>
                        </select>
                        @error('website_template')
                            <p class="mt-1 font-mono text-[10px]" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

            </div>
        </div>

        {{-- Meta info (read-only) --}}
        <div class="rounded-xl p-5 mb-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h3 class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">Tenant Info</h3>
            <div class="grid grid-cols-2 gap-3 text-xs">
                @foreach ([
                    ['Tenant ID', substr($tenant->id, 0, 20) . '...'],
                    ['Created',   $tenant->created_at->format('M d, Y H:i')],
                    ['Updated',   $tenant->updated_at->format('M d, Y H:i')],
                    ['Domain',    $tenant->subdomain . '.yoursaas.com'],
                ] as [$k, $v])
                    <div class="flex flex-col gap-1">
                        <span class="font-mono text-[9px] uppercase tracking-widest" style="color:#6b6b80">{{ $k }}</span>
                        <span class="font-mono text-[10px]" style="color:#e8e8f0">{{ $v }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('superadmin.schools.show', $tenant) }}"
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
@endsection
