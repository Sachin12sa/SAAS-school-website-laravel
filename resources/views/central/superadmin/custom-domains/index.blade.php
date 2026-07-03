@extends('central.superadmin.layouts.app')
@section('heading', 'Custom Domains')
@section('subheading', 'School domain and subdomain mapping requests')

@section('content')
    <form method="GET" class="flex gap-3 mb-5">
        <input name="search" type="text" value="{{ request('search') }}" placeholder="Search domain..."
            class="flex-1 px-4 py-2.5 rounded-xl text-sm outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
            onfocus="this.style.borderColor='rgba(52,200,142,.4)'" onblur="this.style.borderColor='rgba(255,255,255,.07)'">
        <select name="status" class="px-4 py-2.5 rounded-xl text-xs outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            <option value="">All Status</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
        </select>
        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold"
            style="background:rgba(52,200,142,.12);color:#34c88e;border:1px solid rgba(52,200,142,.2)">Filter</button>
    </form>

    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach (['#', 'School Name', 'Origin URL', 'Custom Domain', 'Type', 'Request Date', 'Approved Date', 'Status', 'Actions'] as $h)
                        <th class="px-4 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($domains as $i => $d)
                    @php $badge = $d->statusBadge(); @endphp
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'" onmouseout="this.style.background=''">
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $domains->firstItem() + $i }}
                        </td>
                        <td class="px-4 py-4 text-xs font-medium" style="color:#e8e8f0">{{ $d->tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-4">
                            <a href="{{ $d->origin_url }}" target="_blank" class="font-mono text-[10px] transition-all"
                                style="color:#34c88e" onmouseover="this.style.opacity='.7'"
                                onmouseout="this.style.opacity='1'">
                                {{ $d->origin_url }} ↗
                            </a>
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px] font-bold" style="color:#e8e8f0">
                            {{ $d->custom_domain }}
                            @if ($d->isVerified())
                                <span style="color:#34c88e">&#10003; verified</span>
                            @else
                                <details style="margin-top:4px">
                                    <summary style="cursor:pointer;color:#f5a623;font-weight:600">DNS setup &#9662;</summary>
                                    <div style="margin-top:6px;color:#9b9bb0;font-weight:400;line-height:1.7">
                                        <div><strong style="color:#cfcfe0">1. Verify ownership</strong> — add a TXT record:</div>
                                        <div>Host: <span style="color:#e8e8f0">{{ $d->verificationHost() }}</span></div>
                                        <div>Value: <span style="color:#e8e8f0">{{ $d->verificationValue() }}</span></div>
                                        <div style="margin-top:5px"><strong style="color:#cfcfe0">2. Route traffic</strong> — point the domain (CNAME) to:</div>
                                        <div><span style="color:#e8e8f0">{{ $d->cnameTarget() ?: '—' }}</span></div>
                                        <div style="margin-top:5px;color:#6b6b80">3. SSL is issued by Cloudflare once the hostname is added there.</div>
                                    </div>
                                </details>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <span class="font-mono text-[9px] px-2 py-1 rounded uppercase"
                                style="background:rgba(255,255,255,.06);color:#e8e8f0">
                                {{ ucfirst($d->domain_type) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $d->created_at->format('d M, Y') }}</td>
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $d->approved_at ? $d->approved_at->format('d M, Y') : '—' }}
                        </td>
                        <td class="px-4 py-4">
                            <span class="font-mono text-[9px] px-2 py-1 rounded font-bold uppercase"
                                style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }}"
                                @if($d->status === 'rejected' && $d->rejection_reason) title="{{ $d->rejection_reason }}" @endif>
                                {{ ucfirst($d->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            @if(auth('admin')->user()?->isSuperAdmin())
                            <div class="flex items-center gap-1.5">
                                @if ($d->status === 'pending')
                                    @unless ($d->isVerified())
                                        <form method="POST" action="{{ route('superadmin.custom-domains.verify', $d) }}">
                                            @csrf
                                            <button class="p-1.5 rounded-lg" title="Check DNS ownership (TXT record)"
                                                style="border:1px solid rgba(129,140,248,.3);color:#818cf8">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('superadmin.custom-domains.approve', $d) }}">
                                        @csrf
                                        <button class="p-1.5 rounded-lg transition-all" title="Approve"
                                            style="border:1px solid rgba(52,200,142,.2);color:#34c88e"
                                            onmouseover="this.style.background='rgba(52,200,142,.08)'"
                                            onmouseout="this.style.background=''">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('superadmin.custom-domains.reject', $d) }}">
                                        @csrf
                                        <button class="p-1.5 rounded-lg" title="Reject"
                                            style="border:1px solid rgba(245,166,35,.2);color:#f5a623">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('superadmin.custom-domains.destroy', $d) }}"
                                    onsubmit="return confirm('Delete this domain request?')">
                                    @csrf @method('DELETE')
                                    <button class="p-1.5 rounded-lg"
                                        style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                            @else
                            <span class="font-mono text-[10px]" style="color:#475569">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">No domain
                            requests yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($domains->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">{{ $domains->links() }}</div>
        @endif
    </div>
@endsection
