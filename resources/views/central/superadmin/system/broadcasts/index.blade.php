@extends('central.superadmin.layouts.app')
@section('title', 'Global Broadcasts')
@section('heading', 'Global Broadcasts')
@section('subheading', 'Send platform-wide notices that appear as banners in every school\'s SMS panel')

@section('actions')
    <a href="{{ route('superadmin.broadcasts.create') }}"
        class="px-4 py-2 rounded-lg text-xs font-semibold transition-all"
        style="background:#34c88e;color:#0a0a0f"
        onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
        + New broadcast
    </a>
@endsection

@section('content')

    {{-- Active broadcast preview --}}
    @php $active = \App\Models\GlobalBroadcast::getActiveBanner(); @endphp
    @if($active)
        @php $colors = $active->severityColors(); @endphp
        <div class="mb-5 px-5 py-4 rounded-xl flex items-start gap-3"
            style="background:{{ $colors['bg'] }};border:1px solid {{ $colors['border'] }}">
            <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="{{ $colors['text'] }}" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $colors['icon'] }}"/>
            </svg>
            <div class="flex-1">
                <p class="text-xs font-semibold mb-0.5" style="color:{{ $colors['text'] }}">
                    LIVE: {{ $active->title }}
                </p>
                <p class="font-mono text-[10px]" style="color:{{ $colors['text'] }};opacity:.8">
                    {{ $active->message }}
                </p>
            </div>
            <span class="font-mono text-[9px] uppercase font-bold px-2 py-1 rounded"
                style="background:{{ $colors['bg'] }};color:{{ $colors['text'] }};border:1px solid {{ $colors['border'] }}">
                showing live
            </span>
        </div>
    @else
        <div class="mb-5 px-5 py-3 rounded-xl flex items-center gap-2"
            style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06)">
            <svg class="w-3.5 h-3.5" fill="none" stroke="#6b6b80" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
            <p class="font-mono text-[10px]" style="color:#6b6b80">No active broadcast — all school panels are clear.</p>
        </div>
    @endif

    {{-- Table --}}
    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach (['Title', 'Severity', 'Expires', 'Status', 'Created', 'Actions'] as $h)
                        <th class="px-5 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($broadcasts as $bc)
                    @php $colors = $bc->severityColors(); @endphp
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'"
                        onmouseout="this.style.background=''">
                        <td class="px-5 py-4">
                            <p class="text-xs font-medium" style="color:#e8e8f0">{{ $bc->title }}</p>
                            <p class="font-mono text-[10px] mt-0.5 truncate max-w-xs" style="color:#6b6b80">{{ Str::limit($bc->message, 60) }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <span class="font-mono text-[9px] uppercase font-bold px-2 py-1 rounded"
                                style="background:{{ $colors['bg'] }};color:{{ $colors['text'] }};border:1px solid {{ $colors['border'] }}">
                                {{ $bc->severity }}
                            </span>
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $bc->expires_at ? $bc->expires_at->format('M d, Y H:i') : '∞ No expiry' }}
                        </td>
                        <td class="px-5 py-4">
                            @if($bc->is_active && (!$bc->expires_at || $bc->expires_at->isFuture()))
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded font-mono text-[9px] font-bold"
                                    style="background:rgba(52,200,142,.12);color:#34c88e">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    LIVE
                                </span>
                            @elseif($bc->expires_at && $bc->expires_at->isPast())
                                <span class="font-mono text-[9px] px-2 py-1 rounded"
                                    style="background:rgba(255,255,255,.06);color:#6b6b80">Expired</span>
                            @else
                                <span class="font-mono text-[9px] px-2 py-1 rounded"
                                    style="background:rgba(255,255,255,.06);color:#6b6b80">Inactive</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $bc->created_at->format('M d, Y') }}
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                {{-- Toggle active --}}
                                <form method="POST" action="{{ route('superadmin.broadcasts.toggle', $bc) }}">
                                    @csrf
                                    <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                        style="border:1px solid {{ $bc->is_active ? 'rgba(245,166,35,.2)' : 'rgba(52,200,142,.2)' }};color:{{ $bc->is_active ? '#f5a623' : '#34c88e' }}"
                                        onmouseover="this.style.opacity='.8'" onmouseout="this.style.opacity='1'">
                                        {{ $bc->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                {{-- Delete --}}
                                <form method="POST" action="{{ route('superadmin.broadcasts.destroy', $bc) }}"
                                    onsubmit="return confirm('Delete this broadcast?')">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 rounded-lg font-mono text-[10px] transition-all"
                                        style="border:1px solid rgba(255,77,77,.15);color:#ff4d4d"
                                        onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                        onmouseout="this.style.background=''">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">
                            No broadcasts yet. Create one to send a notice to all schools.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if($broadcasts->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">
                {{ $broadcasts->links() }}
            </div>
        @endif
    </div>
@endsection
