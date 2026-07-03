@extends('central.superadmin.layouts.app')
@section('heading', 'Edit Admin User')
@section('subheading', $admin->name . ' — ' . $admin->email)

@section('content')
    <div class="max-w-lg rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <h2 class="font-head text-sm font-semibold mb-5 pb-4"
            style="color:#e8e8f0;border-bottom:1px solid rgba(255,255,255,.07)">
            Edit admin
        </h2>

        <form method="POST" action="{{ route('superadmin.admins.update', $admin) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">Full
                    name</label>
                <input name="name" type="text" value="{{ old('name', $admin->name) }}"
                    class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                    style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                    onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                    onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                @error('name')
                    <p class="font-mono text-[9px] mt-1" style="color:#ff4d4d">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">Email</label>
                <input name="email" type="email" value="{{ old('email', $admin->email) }}"
                    class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                    style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                    onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                    onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                @error('email')
                    <p class="font-mono text-[9px] mt-1" style="color:#ff4d4d">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5" style="color:#6b6b80">Role</label>
                @if ($admin->id === auth('admin')->id())
                    <input type="hidden" name="role" value="{{ $admin->role }}">
                    <p class="px-3 py-2.5 rounded-xl text-xs"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
                        {{ $admin->role === 'super_admin' ? 'Super Admin (full access)' : 'Support (read-only)' }}
                        <span class="font-mono text-[9px]" style="color:#6b6b80"> — you cannot change your own role</span>
                    </p>
                @else
                    <select name="role" class="w-full px-3 py-2.5 rounded-xl text-xs outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
                        <option value="super_admin" @selected(old('role', $admin->role) === 'super_admin')>Super Admin (full access)</option>
                        <option value="support" @selected(old('role', $admin->role) === 'support')>Support (read-only)</option>
                    </select>
                @endif
                @error('role')
                    <p class="font-mono text-[9px] mt-1" style="color:#ff4d4d">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2" style="border-top:1px solid rgba(255,255,255,.07)">
                <p class="font-mono text-[9px] uppercase tracking-widest mb-3" style="color:#6b6b80">Change password
                    (optional)</p>

                <div class="space-y-4">
                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">New password</label>
                        <input name="password" type="password" placeholder="Leave blank to keep current password"
                            class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                        @error('password')
                            <p class="font-mono text-[9px] mt-1" style="color:#ff4d4d">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-mono text-[9px] uppercase tracking-widest mb-1.5"
                            style="color:#6b6b80">Confirm new password</label>
                        <input name="password_confirmation" type="password"
                            class="w-full px-3 py-2.5 rounded-xl text-xs outline-none transition-all"
                            style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                            onfocus="this.style.borderColor='rgba(52,200,142,.4)'"
                            onblur="this.style.borderColor='rgba(255,255,255,.07)'">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="px-5 py-3 rounded-xl text-xs font-semibold transition-all"
                    style="background:#34c88e;color:#0a0a0f" onmouseover="this.style.opacity='.9'"
                    onmouseout="this.style.opacity='1'">
                    Save changes
                </button>
                <a href="{{ route('superadmin.admins.index') }}" class="font-mono text-[10px] transition-all"
                    style="color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
                    onmouseout="this.style.color='#6b6b80'">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
