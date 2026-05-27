@extends('central.superadmin.layouts.app')

@php
    $pageTitle = 'AI Model Policies';
@endphp

@section('content')
<div class="container-fluid py-4" style="max-width:1100px;">

    {{-- Header --}}
    <div class="d-flex align-items-start justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-sliders text-primary me-2"></i>AI Model Policies
            </h4>
            <p class="text-muted small mt-1 mb-0">
                Control which AI providers are active, their credit weights, and quality tier mapping.
                Schools see <strong>Standard / Enhanced / Deep Think</strong> — never raw provider names.
            </p>
        </div>
        <a href="{{ route('superadmin.ai-usage.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-graph-up me-1"></i>Usage Dashboard
        </a>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small">
        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- ── How Credits Work ─────────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4" style="background:linear-gradient(135deg,#1e3a5f,#1d4ed8);">
        <div class="card-body p-4">
            <div class="row g-3 text-white">
                <div class="col-md-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-lightning-charge-fill me-1"></i>Virtual Credit System</h6>
                    <p class="small mb-0 opacity-75">Schools buy plans with daily credit budgets. Every AI call costs credits based on the provider weight. You control weights → you control costs.</p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-shield-fill me-1"></i>Hidden Routing</h6>
                    <p class="small mb-0 opacity-75">Schools pick Standard / Enhanced / Deep Think. The system picks the provider. Schools never know if it's Groq or Gemini — only the quality matters.</p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-currency-dollar me-1"></i>Margin Control</h6>
                    <p class="small mb-0 opacity-75">Increase credit weight to make a provider "cost more" credits. Schools exhaust budget faster → upgrade incentive. You protect margins without changing prices.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Today's Provider Usage ──────────────────────────────────────────── --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <h6 class="fw-semibold text-muted mb-2" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;">
                Today's Usage (All Schools)
            </h6>
        </div>
        @foreach($policies as $pol)
        @php
            $todayCalls   = $todayUsage[$pol->provider]->calls   ?? 0;
            $todayCredits = $todayUsage[$pol->provider]->credits  ?? 0;
            $monthCalls   = $monthUsage[$pol->provider]->calls   ?? 0;
            $monthCost    = $monthUsage[$pol->provider]->cost_usd ?? 0;
            $capPct       = $pol->daily_global_limit
                ? min(100, round($todayCalls / $pol->daily_global_limit * 100))
                : 0;
        @endphp
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge rounded-pill bg-{{ $pol->enabled ? 'success' : 'secondary' }} text-white"
                              style="font-size:.65rem;padding:3px 7px;">
                            {{ $pol->enabled ? 'ON' : 'OFF' }}
                        </span>
                        <span class="fw-semibold" style="font-size:.82rem;color:#1e293b;">{{ $pol->display_name }}</span>
                    </div>
                    <div class="mb-1" style="font-size:.72rem;color:#64748b;">
                        Tier: <strong class="text-{{ $pol->tierBadgeClass() }}">{{ ucfirst($pol->quality_tier) }}</strong>
                        &bull; Weight: <strong>{{ $pol->credit_weight }} cr</strong>
                    </div>
                    <div class="d-flex justify-content-between" style="font-size:.75rem;">
                        <span class="text-muted">Today calls</span>
                        <strong>{{ number_format($todayCalls) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between" style="font-size:.75rem;">
                        <span class="text-muted">This month</span>
                        <strong>{{ number_format($monthCalls) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between" style="font-size:.75rem;">
                        <span class="text-muted">Month cost</span>
                        <strong>${{ number_format($monthCost, 4) }}</strong>
                    </div>
                    @if($pol->daily_global_limit)
                    <div class="mt-2">
                        <div class="d-flex justify-content-between mb-1" style="font-size:.7rem;color:#64748b;">
                            <span>Daily cap</span><span>{{ $todayCalls }} / {{ number_format($pol->daily_global_limit) }}</span>
                        </div>
                        <div class="progress" style="height:4px;">
                            <div class="progress-bar {{ $capPct >= 90 ? 'bg-danger' : ($capPct >= 70 ? 'bg-warning' : 'bg-primary') }}"
                                 style="width:{{ $capPct }}%;"></div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Policy Edit Cards ────────────────────────────────────────────────── --}}
    <h6 class="fw-semibold text-muted mb-3" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;">
        Edit Policies
    </h6>

    <div class="row g-3 mb-4">
        @foreach($policies as $pol)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-2">
                    <div class="d-flex align-items-center gap-2">
                        <span>{{ $pol->tierIcon() }}</span>
                        <span class="fw-semibold" style="font-size:.88rem;">{{ $pol->display_name }}</span>
                        <code class="text-muted" style="font-size:.7rem;">{{ $pol->provider }}</code>
                    </div>
                    {{-- Quick toggle --}}
                    <form method="POST" action="{{ route('superadmin.ai-policies.toggle', $pol) }}" class="d-inline">
                        @csrf @method('PATCH')
                        <button type="submit"
                                class="btn btn-sm btn-{{ $pol->enabled ? 'success' : 'secondary' }}"
                                style="font-size:.7rem;padding:2px 10px;"
                                onclick="return confirm('{{ $pol->enabled ? 'Disable' : 'Enable' }} {{ $pol->display_name }}?')">
                            {{ $pol->enabled ? 'Enabled' : 'Disabled' }}
                        </button>
                    </form>
                </div>
                <div class="card-body p-3">
                    <form method="POST" action="{{ route('superadmin.ai-policies.update', $pol) }}">
                        @csrf @method('PUT')
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:.75rem;font-weight:600;color:#475569;">
                                    Quality Tier
                                    <i class="bi bi-info-circle text-muted" title="What schools see"></i>
                                </label>
                                <select name="quality_tier" class="form-select form-select-sm">
                                    @foreach(['standard' => '🟢 Standard','enhanced' => '🟡 Enhanced','premium' => '🔴 Deep Think'] as $v => $l)
                                    <option value="{{ $v }}" {{ $pol->quality_tier === $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:.75rem;font-weight:600;color:#475569;">
                                    Credit Weight
                                    <i class="bi bi-info-circle text-muted" title="Credits charged per call"></i>
                                </label>
                                <input type="number" name="credit_weight" value="{{ $pol->credit_weight }}"
                                       min="1" max="100" class="form-control form-control-sm"
                                       required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:.75rem;font-weight:600;color:#475569;">
                                    Daily Global Cap
                                    <i class="bi bi-info-circle text-muted" title="Max calls across ALL schools/day. Blank = no cap."></i>
                                </label>
                                <input type="number" name="daily_global_limit"
                                       value="{{ $pol->daily_global_limit }}"
                                       min="1" placeholder="Unlimited"
                                       class="form-control form-control-sm">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:.75rem;font-weight:600;color:#475569;">Priority</label>
                                <input type="number" name="priority" value="{{ $pol->priority }}"
                                       min="1" max="99" class="form-control form-control-sm">
                                <div class="form-text" style="font-size:.65rem;">Lower = preferred within tier</div>
                            </div>
                            <div class="col-12 mt-1">
                                <input type="hidden" name="enabled" value="{{ $pol->enabled ? 1 : 0 }}">
                                <button type="submit" class="btn btn-primary btn-sm w-100" style="font-size:.78rem;">
                                    <i class="bi bi-check-lg me-1"></i>Save Policy
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Plan Daily Credit Budgets ─────────────────────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-2">
            <h6 class="mb-0 fw-semibold" style="font-size:.85rem;">
                <i class="bi bi-wallet2 text-success me-1"></i>Plan Daily Credit Budgets
            </h6>
            <p class="text-muted mb-0 mt-1" style="font-size:.72rem;">
                How many virtual credits each plan gets per day.
                Standard tier (weight=1) → budget = max calls/day.
                Budget is shared across ALL AI features on the plan.
            </p>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="font-size:.72rem;">Plan</th>
                            <th style="font-size:.72rem;">Daily Credits</th>
                            <th style="font-size:.72rem;">Standard msgs/day</th>
                            <th style="font-size:.72rem;">Enhanced msgs/day</th>
                            <th style="font-size:.72rem;">Deep Think msgs/day</th>
                            <th style="font-size:.72rem;">Weekly Budget</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $budgets = \App\Services\AI\AiCreditService::DAILY_BUDGETS;
                            $weekly  = \App\Services\AI\AiCreditService::WEEKLY_BUDGETS;
                            $stdW = 1; $enhW = 3; $preW = 8;
                            $colors = ['free'=>'secondary','silver'=>'info','gold'=>'warning','premium'=>'primary','pro'=>'success','max'=>'danger'];
                        @endphp
                        @foreach(['free','silver','gold','premium','pro','max'] as $plan)
                        @php $b = $budgets[$plan]; $w = $weekly[$plan]; @endphp
                        <tr>
                            <td>
                                <span class="badge bg-{{ $colors[$plan] ?? 'secondary' }} rounded-pill" style="font-size:.68rem;">
                                    {{ ucfirst($plan) }}
                                </span>
                            </td>
                            <td class="fw-semibold" style="font-size:.82rem;">
                                {{ $b === PHP_INT_MAX ? '∞' : number_format($b) }}
                            </td>
                            <td class="text-muted" style="font-size:.78rem;">
                                {{ $b === PHP_INT_MAX ? '∞' : number_format((int)($b/$stdW)) }}
                            </td>
                            <td class="text-muted" style="font-size:.78rem;">
                                {{ $b === PHP_INT_MAX ? '∞' : number_format((int)($b/$enhW)) }}
                            </td>
                            <td class="text-muted" style="font-size:.78rem;">
                                {{ $b === PHP_INT_MAX ? '∞' : number_format((int)($b/$preW)) }}
                            </td>
                            <td class="text-muted" style="font-size:.78rem;">
                                {{ $w === PHP_INT_MAX ? '∞' : number_format($w) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-muted mt-2 mb-0" style="font-size:.7rem;">
                <i class="bi bi-info-circle me-1"></i>
                To change these budgets, update <code>AiCreditService::DAILY_BUDGETS</code> in code.
                Future: DB-editable budgets per plan via a system_settings table.
            </p>
        </div>
    </div>

    {{-- ── Routing Logic Explanation ────────────────────────────────────────── --}}
    <div class="card border-0 bg-light mb-4">
        <div class="card-body p-3">
            <h6 class="fw-semibold mb-2" style="font-size:.82rem;color:#374151;">
                <i class="bi bi-diagram-3 me-1 text-primary"></i>How Routing Works
            </h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-2">
                        <span style="font-size:1rem;">🟢</span>
                        <div>
                            <strong style="font-size:.78rem;color:#166534;">Standard</strong>
                            <p class="text-muted mb-0" style="font-size:.72rem;">
                                Routes to the lowest-priority enabled provider with <code>quality_tier = standard</code>.
                                Currently: Groq (weight=1). Fastest, free, ideal for most queries.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-2">
                        <span style="font-size:1rem;">🟡</span>
                        <div>
                            <strong style="font-size:.78rem;color:#854d0e;">Enhanced</strong>
                            <p class="text-muted mb-0" style="font-size:.72rem;">
                                Routes to <code>quality_tier = enhanced</code> provider.
                                Currently: Gemini 2.5 Flash (weight=3). Smarter reasoning, still very affordable.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-2">
                        <span style="font-size:1rem;">🔴</span>
                        <div>
                            <strong style="font-size:.78rem;color:#991b1b;">Deep Think</strong>
                            <p class="text-muted mb-0" style="font-size:.72rem;">
                                Routes to <code>quality_tier = premium</code> provider with highest priority.
                                Currently: GPT-4o Mini (weight=8) or Claude (weight=10). Best quality, higher credit cost.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <hr class="my-2">
            <p class="text-muted mb-0" style="font-size:.72rem;">
                <strong>Fallback chain:</strong> If a premium provider is disabled, the system falls back to enhanced, then standard — so schools always get a response.
                <br>
                <strong>Upgrade incentive:</strong> Increase <code>credit_weight</code> on premium providers → schools burn through their daily budget faster → they upgrade plans for more credits.
            </p>
        </div>
    </div>

</div>
@endsection
