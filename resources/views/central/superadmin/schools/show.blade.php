@extends('central.superadmin.layouts.app')
@section('heading', $tenant->name)
@section('subheading', $tenant->primaryDomain() . ' · ' . ucfirst($tenant->plan) . ' plan')

@section('actions')
    <a href="{{ $tenant->primaryUrl() }}" target="_blank"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(52,200,142,.2);color:#34c88e" onmouseover="this.style.background='rgba(52,200,142,.08)'"
        onmouseout="this.style.background=''">
        Open site ↗
    </a>
    <a href="{{ $tenant->primaryUrl('/admin/dashboard') }}" target="_blank"
        class="px-4 py-2 rounded-lg font-mono text-[10px] transition-all"
        style="border:1px solid rgba(255,255,255,.07);color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
        onmouseout="this.style.color='#6b6b80'">
        Admin panel ↗
    </a>
    @if(auth('admin')->user()?->isSuperAdmin())
        <a href="{{ route('superadmin.schools.edit', $tenant) }}" class="px-4 py-2 rounded-lg text-xs font-semibold"
            style="background:#34c88e;color:#0a0a0f">
            Edit school
        </a>
    @endif
@endsection

@section('content')
    @if(session('admin_password'))
        @php $ap = session('admin_password'); @endphp
        <div class="rounded-xl p-4 mb-5" style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.3)">
            <p class="font-mono text-[10px] uppercase tracking-widest mb-2" style="color:#34c88e">Admin password reset — shown once</p>
            <div class="flex flex-wrap gap-x-8 gap-y-1 font-mono text-xs" style="color:#e8e8f0">
                <span><span style="color:#6b6b80">Email:</span> {{ $ap['email'] }}</span>
                @if(!empty($ap['username']))<span><span style="color:#6b6b80">Username:</span> {{ $ap['username'] }}</span>@endif
                <span><span style="color:#6b6b80">New password:</span> <strong style="color:#34c88e">{{ $ap['password'] }}</strong></span>
            </div>
            <p class="font-mono text-[10px] mt-2" style="color:#6b6b80">Copy and share it now — it won't be shown again.</p>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl p-4 mb-5 font-mono text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.3);color:#ff8a8a">{{ session('error') }}</div>
    @endif
    <div class="grid grid-cols-3 gap-5">

        {{-- Left: school info + actions --}}
        <div class="space-y-4">

            {{-- Info card --}}
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="flex items-center gap-3 mb-5 pb-5" style="border-bottom:1px solid rgba(255,255,255,.07)">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center font-head font-bold text-base"
                        style="background:rgba(52,200,142,.12);color:#34c88e">
                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold" style="color:#e8e8f0">{{ $tenant->name }}</p>
                        <span
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded font-mono text-[9px] font-bold uppercase mt-1"
                            style="background:{{ $tenant->status === 'active' ? 'rgba(52,200,142,.12)' : 'rgba(255,77,77,.12)' }};
                       color:{{ $tenant->status === 'active' ? '#34c88e' : '#ff4d4d' }}">
                            {{ $tenant->status }}
                        </span>
                    </div>
                </div>
                @foreach ([['Subdomain', $tenant->primaryDomain()], ['Email', $tenant->email], ['Plan', strtoupper($tenant->plan)], ['Students', $tenantStats['students'] ?? 0], ['Staff', $tenantStats['staff'] ?? 0], ['Parents', $tenantStats['parents'] ?? 0], ['Add-ons', count($addons) ? implode(', ', $addons) : '—'], ['Created', $tenant->created_at->format('M d, Y')], ['Tenant ID', substr($tenant->id, 0, 8) . '...']] as [$k, $v])
                    <div class="flex justify-between items-start py-2.5"
                        style="border-bottom:1px solid rgba(255,255,255,.04)">
                        <span class="font-mono text-[10px]" style="color:#6b6b80">{{ $k }}</span>
                        <span class="font-mono text-[10px] text-right"
                            style="color:#e8e8f0;max-width:160px;word-break:break-all">{{ $v }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Admin account + password reset --}}
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h3 class="font-mono text-[10px] uppercase tracking-widest mb-3" style="color:#6b6b80">Admin Account</h3>
                @if($adminUser)
                    <div class="space-y-1.5 mb-4 font-mono text-[10px]">
                        <div class="flex justify-between"><span style="color:#6b6b80">Name</span><span style="color:#e8e8f0">{{ $adminUser->name }}</span></div>
                        <div class="flex justify-between"><span style="color:#6b6b80">Email</span><span style="color:#e8e8f0;word-break:break-all">{{ $adminUser->email }}</span></div>
                        <div class="flex justify-between"><span style="color:#6b6b80">Username</span><span style="color:#e8e8f0">{{ $adminUser->username ?: '—' }}</span></div>
                    </div>
                    <form method="POST" action="{{ route('superadmin.schools.reset-admin-password', $tenant) }}"
                          onsubmit="return confirm('Reset this school admin\'s password? A new password will be shown to you once.')">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold transition-all"
                                style="background:rgba(139,92,246,.12);color:#a78bfa;border:1px solid rgba(139,92,246,.3)">
                            Reset admin password
                        </button>
                    </form>
                @else
                    <p class="font-mono text-[10px]" style="color:#6b6b80">No admin account found for this school.</p>
                @endif
            </div>

            {{-- Impersonate --}}
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(52,200,142,.15)">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="#34c88e" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <h3 class="font-mono text-[10px] uppercase tracking-widest" style="color:#34c88e">Impersonate School</h3>
                </div>
                <p class="font-mono text-[10px] mb-4 leading-relaxed" style="color:#6b6b80">
                    Log in as this school's admin to manage their data directly. A persistent banner lets you exit at any time.
                </p>
                @if(auth('admin')->user()?->isSuperAdmin())
                    @if($tenant->status === 'active')
                        <form method="POST" action="{{ route('superadmin.schools.impersonate', $tenant) }}">
                            @csrf
                            <input type="hidden" name="reason" value="Direct superadmin access from school detail page">
                            <button class="w-full py-2.5 rounded-xl text-xs font-semibold transition-all flex items-center justify-center gap-2"
                                style="background:rgba(52,200,142,.12);border:1px solid rgba(52,200,142,.25);color:#34c88e"
                                onmouseover="this.style.background='rgba(52,200,142,.2)'"
                                onmouseout="this.style.background='rgba(52,200,142,.12)'">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                </svg>
                                Login as this school
                            </button>
                        </form>
                    @else
                        <div class="w-full py-2.5 rounded-xl text-xs font-mono text-center"
                            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80">
                            School is suspended
                        </div>
                    @endif
                @else
                    <a href="{{ route('superadmin.support-requests') }}"
                        class="w-full py-2.5 rounded-xl text-xs font-semibold transition-all flex items-center justify-center gap-2"
                        style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);color:#6b6b80;text-decoration:none">
                        Use Support Requests to enter this school
                    </a>
                @endif
            </div>

            {{-- Actions --}}
            @if(auth('admin')->user()?->isSuperAdmin())
            <div class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <h3 class="font-mono text-[10px] uppercase tracking-widest mb-4" style="color:#6b6b80">Actions</h3>
                <div class="space-y-2">
                    @if ($tenant->status === 'active')
                        <form method="POST" action="{{ route('superadmin.schools.suspend', $tenant) }}">
                            @csrf
                            <button class="w-full py-2.5 rounded-xl text-xs font-semibold transition-all"
                                style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d;background:transparent"
                                onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                onmouseout="this.style.background='transparent'">
                                Suspend school
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('superadmin.schools.activate', $tenant) }}">
                            @csrf
                            <button class="w-full py-2.5 rounded-xl text-xs font-semibold transition-all"
                                style="border:1px solid rgba(52,200,142,.2);color:#34c88e;background:transparent"
                                onmouseover="this.style.background='rgba(52,200,142,.08)'"
                                onmouseout="this.style.background='transparent'">
                                Reactivate school
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('superadmin.schools.destroy', $tenant) }}"
                        onsubmit="return confirm('Permanently delete {{ $tenant->name }} and all its data? This CANNOT be undone.')">
                        @csrf @method('DELETE')
                        <button class="w-full py-2.5 rounded-xl text-xs font-medium transition-all"
                            style="border:1px solid rgba(255,255,255,.07);color:#6b6b80;background:transparent"
                            onmouseover="this.style.background='rgba(255,77,77,.08)';this.style.color='#ff4d4d'"
                            onmouseout="this.style.background='transparent';this.style.color='#6b6b80'">
                            Delete permanently
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>

        {{-- Right: stats + admissions --}}
        <div class="col-span-2 space-y-4">

            {{-- Stats --}}
            <div class="grid grid-cols-4 gap-3">
                @foreach ([['Users', $tenantStats['users']], ['News posts', $tenantStats['news']], ['Events', $tenantStats['events']], ['Teachers', $tenantStats['teachers']], ['Admissions', $tenantStats['admissions']], ['Pending', $tenantStats['pending_adm']], ['Messages', $tenantStats['contacts']]] as [$label, $num])
                    <div class="rounded-xl p-4" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                        <p class="font-mono text-[9px] uppercase tracking-widest mb-2" style="color:#6b6b80">
                            {{ $label }}</p>
                        <p class="font-head text-2xl font-bold" style="color:#e8e8f0">{{ $num }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Recent admissions --}}
            <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
                <div class="px-5 py-4" style="border-bottom:1px solid rgba(255,255,255,.07)">
                    <h2 class="font-head text-sm font-semibold" style="color:#e8e8f0">Recent admissions</h2>
                </div>
                @forelse($recentAdmissions as $a)
                    <div class="px-5 py-3.5 flex items-center justify-between"
                        style="border-top:1px solid rgba(255,255,255,.04)">
                        <div>
                            <p class="text-xs font-medium" style="color:#e8e8f0">{{ $a->student_name }}</p>
                            <p class="font-mono mt-0.5" style="font-size:10px;color:#6b6b80">{{ $a->applying_for_class }} ·
                                {{ $a->parent_email }}</p>
                        </div>
                        <span class="font-mono text-[9px] font-bold uppercase px-2 py-1 rounded"
                            style="background:{{ match ($a->status) {'pending' => 'rgba(245,166,35,.12)','accepted' => 'rgba(52,200,142,.12)','rejected' => 'rgba(255,77,77,.12)',default => 'rgba(255,255,255,.06)'} }};
                       color:{{ match ($a->status) {'pending' => '#f5a623','accepted' => '#34c88e','rejected' => '#ff4d4d',default => '#6b6b80'} }}">
                            {{ $a->status }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-8 font-mono text-xs text-center" style="color:#6b6b80">No admissions submitted yet.
                    </p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
