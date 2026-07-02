@extends('central.superadmin.layouts.app')

@section('title', 'Subscription Plans')

@section('content')
<div class="max-w-6xl mx-auto px-6 py-10">

    {{-- Header --}}
    <div class="mb-10 text-center">
        <h1 class="text-3xl font-bold text-sa-text">Choose a Plan</h1>
        <p class="text-sa-muted mt-2">All plans include a 14-day free trial. Cancel anytime.</p>
    </div>

    @php $billingCycles = $billingCycles ?? ['monthly' => ['label' => 'Monthly', 'months' => 1, 'discount' => 0.0]]; @endphp
    @if (count($billingCycles) > 1)
        {{-- Billing-cycle switcher (configured in Super Admin → Landing Page → pricing) --}}
        <div class="mb-10 flex justify-center gap-2 flex-wrap" id="billingCycleToggle">
            @foreach ($billingCycles as $cKey => $c)
                <button type="button" data-cycle="{{ $cKey }}" data-months="{{ $c['months'] }}" data-discount="{{ $c['discount'] }}"
                    class="cycle-pick rounded-full border px-5 py-2 text-sm font-semibold transition
                           {{ $loop->first ? 'border-sa-teal bg-sa-teal/10 text-sa-text' : 'border-sa-border text-sa-muted hover:text-sa-text' }}">
                    {{ $c['label'] }}
                    @if ($c['discount'] > 0)
                        <span class="ml-1 rounded-full bg-sa-teal px-2 py-0.5 text-[11px] font-bold text-gray-900">−{{ rtrim(rtrim(number_format($c['discount'], 1), '0'), '.') }}%</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-red-400 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Plans Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($plans as $plan)
            <div class="relative rounded-2xl border {{ $plan->is_recommended ? 'border-sa-teal' : 'border-sa-border' }} bg-sa-faint p-6 flex flex-col">

                @if ($plan->is_recommended)
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-sa-teal px-4 py-1 text-xs font-semibold text-gray-900">
                        Recommended
                    </span>
                @endif

                <div class="mb-4">
                    <h2 class="text-xl font-semibold text-sa-text">{{ $plan->name }}</h2>
                    <p class="text-sa-muted text-sm mt-1">{{ $plan->periodLabel() }}</p>
                </div>

                <div class="mb-6 js-plan-price" data-base="{{ (float) $plan->price }}">
                    <span class="text-4xl font-bold text-sa-text">
                        {{ $plan->currency === 'NPR' ? 'Rs.' : '$' }}<span data-amt>{{ number_format($plan->price) }}</span>
                    </span>
                    <span class="text-sa-muted text-sm" data-suffix>/ {{ $plan->interval ?? 'month' }}</span>
                    <div class="text-sa-muted text-xs mt-1 min-h-[16px]" data-billed>&nbsp;</div>
                </div>

                {{-- Feature list --}}
                @if ($plan->features)
                    <ul class="mb-6 space-y-2 flex-1">
                        @foreach ($plan->features as $feature)
                            <li class="flex items-center gap-2 text-sa-muted text-sm">
                                <svg class="w-4 h-4 text-sa-teal flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                {{ ucwords(str_replace('_', ' ', $feature)) }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Payment buttons --}}
                <div class="mt-auto space-y-3">
                    @if ($plan->stripe_price_id)
                        {{-- Stripe uses a fixed monthly price object — hidden when a longer cycle is selected --}}
                        <form method="POST" action="{{ route('billing.stripe.checkout', $plan) }}" class="js-stripe-form">
                            @csrf
                            <input type="hidden" name="tenant_id" value="{{ auth()->user()->id ?? '' }}">
                            <button type="submit"
                                class="w-full rounded-lg bg-sa-blue py-2.5 text-sm font-semibold text-white hover:opacity-90 transition">
                                Pay with Stripe
                            </button>
                        </form>
                        <p class="js-stripe-note hidden text-center text-xs text-sa-muted">Stripe supports monthly billing — pick Monthly above, or pay with Khalti.</p>
                    @endif

                    @if ($plan->khalti_product_id)
                        <form method="POST" action="{{ route('billing.khalti.initiate', $plan) }}">
                            @csrf
                            <input type="hidden" name="tenant_id" value="{{ auth()->user()->id ?? '' }}">
                            <input type="hidden" name="billing_cycle" value="monthly" class="js-cycle-input">
                            <button type="submit"
                                class="w-full rounded-lg bg-purple-600 py-2.5 text-sm font-semibold text-white hover:opacity-90 transition">
                                Pay with Khalti
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center py-16 text-sa-muted">
                No active plans configured yet.
                <a href="{{ route('superadmin.plans.index') }}" class="text-sa-blue hover:underline ml-1">Add a plan</a>
            </div>
        @endforelse
    </div>
</div>

@if (count($billingCycles) > 1)
<script>
(function () {
    const btns = Array.from(document.querySelectorAll('#billingCycleToggle .cycle-pick'));
    if (!btns.length) return;
    const fmt = n => Math.round(n).toLocaleString('en-US');
    const ON  = ['border-sa-teal', 'bg-sa-teal/10', 'text-sa-text'];
    const OFF = ['border-sa-border', 'text-sa-muted'];

    function apply(btn) {
        const months = parseInt(btn.dataset.months, 10) || 1;
        const disc = parseFloat(btn.dataset.discount) || 0;
        const cycle = btn.dataset.cycle || 'monthly';
        btns.forEach(b => {
            const on = b === btn;
            ON.forEach(c => b.classList.toggle(c, on));
            OFF.forEach(c => b.classList.toggle(c, !on));
        });
        document.querySelectorAll('.js-plan-price').forEach(el => {
            const base = parseFloat(el.dataset.base) || 0;
            const perMo = Math.round(base * (1 - disc / 100));
            const total = perMo * months;
            // Big number = what you pay per period; small line = per-month equivalent
            const amt = el.querySelector('[data-amt]');
            const suf = el.querySelector('[data-suffix]');
            if (amt) amt.textContent = fmt(months === 1 ? base : total);
            if (suf) suf.textContent = months === 1 ? '/ month' : (months === 12 ? '/ year' : '/ quarter');
            const billed = el.querySelector('[data-billed]');
            if (billed) billed.innerHTML = (base <= 0 || months === 1)
                ? '&nbsp;'
                : fmt(perMo) + ' per month';
        });
        document.querySelectorAll('.js-cycle-input').forEach(i => { i.value = cycle; });
        document.querySelectorAll('.js-stripe-form').forEach(f => f.classList.toggle('hidden', months !== 1));
        document.querySelectorAll('.js-stripe-note').forEach(p => p.classList.toggle('hidden', months === 1));
    }

    btns.forEach(b => b.addEventListener('click', () => apply(b)));
})();
</script>
@endif
@endsection
