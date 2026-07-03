@extends('central.superadmin.layouts.app')
@section('heading', 'Admin Users')
@section('subheading', 'People who can access this super admin panel')

@section('content')
    <div class="grid grid-cols-3 gap-5">

        {{-- Admin list --}}
        <div class="col-span-2 rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <div class="px-5 py-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">{{ $admins->count() }} admin accounts</h2>
            </div>
            @foreach ($admins as $admin)
                <div class="px-5 py-4 flex items-center justify-between" style="border-top:1px solid rgba(255,255,255,.04)">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-mono font-bold text-xs"
                            style="background:rgba(52,200,142,.12);border:1px solid rgba(52,200,142,.2);color:#34c88e">
                            {{ strtoupper(substr($admin->name, 0, 2)) }}
                        </div>
                        <div>
                            <p class="text-xs font-medium" style="color:#e8e8f0">
                                {{ $admin->name }}
                                @if ($admin->id === auth('admin')->id())
                                    <span class="font-mono text-[9px] px-1.5 py-0.5 rounded ml-1"
                                        style="background:rgba(52,200,142,.12);color:#34c88e">you</span>
                                @endif
                            </p>
                            <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">{{ $admin->email }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-[9px] uppercase px-2 py-1 rounded"
                            style="background:rgba(255,255,255,.06);color:#6b6b80">{{ $admin->role }}</span>
                        <p class="font-mono text-[9px]" style="color:#6b6b80">
                            Last: {{ $admin->last_login_at?->diffForHumans() ?? 'never' }}
                        </p>
                        <a href="{{ route('superadmin.admins.edit', $admin) }}"
                            class="font-mono text-[10px] transition-all" style="color:#6b6b80"
                            onmouseover="this.style.color='#34c88e'" onmouseout="this.style.color='#6b6b80'">
                            Edit
                        </a>
                        @if ($admin->id !== auth('admin')->id())
                            <form method="POST" action="{{ route('superadmin.admins.destroy', $admin) }}"
                                onsubmit="return confirm('Remove this admin?')">
                                @csrf @method('DELETE')
                                <button class="font-mono text-[10px] transition-all" style="color:#6b6b80"
                                    onmouseover="this.style.color='#ff4d4d'" onmouseout="this.style.color='#6b6b80'">
                                    Remove
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Add admin --}}
        <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
            <h2 class="font-head text-sm font-semibold mb-5 pb-4"
                style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
                Add admin
            </h2>
            <form method="POST" action="{{ route('superadmin.admins.store') }}" class="space-y-4">
                @csrf
                @foreach ([['Full name', 'name', 'text', ''], ['Email', 'email', 'email', ''], ['Password', 'password', 'password', ''], ['Confirm password', 'password_confirmation', 'password', '']] as [$label, $name, $type, $ph])
                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">{{ $label }}</label>
                        <input name="{{ $name }}" type="{{ $type }}" placeholder="{{ $ph }}"
                            class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                        @error($name)
                            <p class="font-mono text-[9px] mt-1" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                <div>
                    <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                        style="color:#6b6b80">Role</label>
                    <select name="role" class="w-full px-3 py-2.5 rounded-xl text-xs outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="super_admin">Super Admin (full access)</option>
                        <option value="support">Support (read-only)</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl text-xs font-semibold transition-all"
                    style="background:#34c88e;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Add admin user
                </button>
            </form>
        </div>
    </div>
@endsection
