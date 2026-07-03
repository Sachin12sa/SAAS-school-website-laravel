@extends('central.superadmin.layouts.app')
@section('heading', 'Subscription Transactions')
@section('subheading', 'Pending requests, payment records, and approvals')

@section('content')

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-3 mb-5">
        <input type="date" name="date_from" value="{{ request('date_from') }}"
            class="px-4 py-2.5 rounded-xl text-sm outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
        <input type="date" name="date_to" value="{{ request('date_to') }}"
            class="px-4 py-2.5 rounded-xl text-sm outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#e8e8f0">
        <select name="status" class="px-4 py-2.5 rounded-xl text-xs outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            <option value="">All Status</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
        </select>
        <select name="payment_status" class="px-4 py-2.5 rounded-xl text-xs outline-none"
            style="background:#111118;border:1px solid rgba(255,255,255,.07);color:#6b6b80">
            <option value="">All Payments</option>
            <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
            <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
            <option value="offline" {{ request('payment_status') === 'offline' ? 'selected' : '' }}>Offline</option>
        </select>
        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold"
            style="background:rgba(52,200,142,.12);color:#34c88e;border:1px solid rgba(52,200,142,.2)">Filter</button>
        <a href="{{ route('superadmin.subscriptions.transactions') }}" class="px-4 py-2.5 rounded-xl text-xs"
            style="color:#6b6b80">Clear</a>
    </form>

    <div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:rgba(255,255,255,.02)">
                    @foreach (['#', 'Reference', 'School Name', 'Plan', 'Price', 'Admin', 'Contact', 'Status', 'Payment', 'Date', 'Actions'] as $h)
                        <th class="px-4 py-3.5 text-left font-mono text-[9px] uppercase tracking-widest"
                            style="color:#6b6b80">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $i => $tx)
                    @php
                        $sBadge = $tx->statusBadge();
                        $pBadge = $tx->paymentBadge();
                        $tenant = $tx->tenant;
                    @endphp
                    <tr style="border-top:1px solid rgba(255,255,255,.04)"
                        onmouseover="this.style.background='rgba(255,255,255,.02)'" onmouseout="this.style.background=''">
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $transactions->firstItem() + $i }}</td>
                        <td class="px-4 py-4 font-mono text-[10px] font-bold" style="color:#e8e8f0">{{ $tx->reference_no }}
                        </td>
                        <td class="px-4 py-4">
                            <p class="text-xs font-medium" style="color:#e8e8f0">{{ $tenant?->name ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px] font-bold" style="color:#f5a623">
                            {{ $tx->plan?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px] font-bold" style="color:#e8e8f0">
                            {{ $tx->plan ? $tx->plan->currency . ' ' . number_format($tx->amount) : number_format($tx->amount) }}
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $tenant?->name ?? '—' }}</td>
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">{{ $tenant?->mobile_no ?? '—' }}
                        </td>
                        <td class="px-4 py-4">
                            <span class="font-mono text-[9px] px-2 py-1 rounded font-bold uppercase"
                                style="background:{{ $sBadge['bg'] }};color:{{ $sBadge['color'] }}">
                                {{ $tx->status }}
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            <span class="font-mono text-[9px] px-2 py-1 rounded font-bold"
                                style="background:{{ $pBadge['bg'] }};color:{{ $pBadge['color'] }}">
                                {{ $pBadge['label'] }}
                            </span>
                        </td>
                        <td class="px-4 py-4 font-mono text-[10px]" style="color:#6b6b80">
                            {{ $tx->created_at->format('d M, Y') }}<br>
                            <span style="color:#6b6b80;font-size:9px">{{ $tx->created_at->format('H:i A') }}</span>
                        </td>
                        <td class="px-4 py-4">
                            @if(auth('admin')->user()?->isSuperAdmin())
                            <div class="flex items-center gap-1.5">
                                @if ($tx->status === 'pending')
                                    <form method="POST" action="{{ route('superadmin.subscriptions.approve', $tx) }}">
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
                                    <form method="POST" action="{{ route('superadmin.subscriptions.reject', $tx) }}">
                                        @csrf
                                        <button class="p-1.5 rounded-lg transition-all" title="Reject"
                                            style="border:1px solid rgba(245,166,35,.2);color:#f5a623"
                                            onmouseover="this.style.background='rgba(245,166,35,.08)'"
                                            onmouseout="this.style.background=''">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('superadmin.subscriptions.destroy', $tx) }}"
                                    onsubmit="return confirm('Delete this transaction?')">
                                    @csrf @method('DELETE')
                                    <button class="p-1.5 rounded-lg transition-all" title="Delete"
                                        style="border:1px solid rgba(255,77,77,.2);color:#ff4d4d"
                                        onmouseover="this.style.background='rgba(255,77,77,.08)'"
                                        onmouseout="this.style.background=''">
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
                        <td colspan="11" class="px-5 py-14 text-center font-mono text-xs" style="color:#6b6b80">No
                            transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($transactions->hasPages())
            <div class="px-5 py-4" style="border-top:1px solid rgba(255,255,255,.07)">{{ $transactions->links() }}</div>
        @endif
    </div>
@endsection
