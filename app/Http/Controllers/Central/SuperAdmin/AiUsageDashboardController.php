<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin — AI Usage Dashboard.
 *
 * Runs on the central domain where tenancy()->initialized is false,
 * so HasTenantScope's WHERE clause is never added. We query across
 * all schools freely using AiUsageLog::allTenants() (the escape hatch
 * defined in the HasTenantScope trait).
 */
class AiUsageDashboardController extends Controller
{
    public function index()
    {
        $now          = now();
        $monthStart   = $now->copy()->startOfMonth();
        $monthEnd     = $now->copy()->endOfMonth();

        // ── This-month summary ────────────────────────────────────────────────
        $monthSummary = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('
                COUNT(*)                                    as total_calls,
                COALESCE(SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END), 0) as successes,
                COALESCE(SUM(CASE WHEN status = "failed"  THEN 1 ELSE 0 END), 0) as failures,
                COALESCE(SUM(total_tokens), 0)              as total_tokens,
                COALESCE(SUM(estimated_cost), 0)            as total_cost,
                COALESCE(AVG(duration_ms), 0)               as avg_duration_ms,
                COUNT(DISTINCT tenant_id)                   as active_schools
            ')
            ->first();

        // ── All-time summary ──────────────────────────────────────────────────
        $allTime = AiUsageLog::allTenants()
            ->selectRaw('
                COALESCE(SUM(estimated_cost), 0) as total_cost,
                COALESCE(SUM(total_tokens), 0)   as total_tokens,
                COUNT(*)                         as total_calls
            ')
            ->first();

        // ── Top schools by cost this month ────────────────────────────────────
        $topSchools = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->where('status', 'success')
            ->select('tenant_id')
            ->selectRaw('
                COUNT(*)                         as generations,
                COALESCE(SUM(total_tokens), 0)   as tokens,
                COALESCE(SUM(estimated_cost), 0) as cost
            ')
            ->groupBy('tenant_id')
            ->orderByDesc('cost')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $row->tenant = Tenant::find($row->tenant_id);
                return $row;
            });

        // ── Feature breakdown this month ──────────────────────────────────────
        $featureBreakdown = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->where('status', 'success')
            ->select('feature_key')
            ->selectRaw('
                COUNT(*)                         as calls,
                COALESCE(SUM(total_tokens), 0)   as tokens,
                COALESCE(SUM(estimated_cost), 0) as cost
            ')
            ->groupBy('feature_key')
            ->orderByDesc('calls')
            ->get();

        // ── Daily usage — last 14 days ────────────────────────────────────────
        $dailyUsage = collect(range(13, 0))->map(function ($daysAgo) {
            $day   = now()->subDays($daysAgo)->toDateString();
            $row   = AiUsageLog::allTenants()
                ->whereDate('created_at', $day)
                ->where('status', 'success')
                ->selectRaw('COUNT(*) as calls, COALESCE(SUM(estimated_cost), 0) as cost')
                ->first();
            return [
                'date'  => $day,
                'label' => now()->subDays($daysAgo)->format('d M'),
                'calls' => (int)   ($row?->calls ?? 0),
                'cost'  => (float) ($row?->cost  ?? 0),
            ];
        });

        // ── Provider breakdown ────────────────────────────────────────────────
        $providerBreakdown = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->select('provider')
            ->selectRaw('
                COUNT(*)                         as calls,
                COALESCE(SUM(estimated_cost), 0) as cost
            ')
            ->groupBy('provider')
            ->orderByDesc('calls')
            ->get();

        // ── Recent failures ───────────────────────────────────────────────────
        $recentFailures = AiUsageLog::allTenants()
            ->where('status', 'failed')
            ->latest('created_at')
            ->limit(12)
            ->get()
            ->map(function ($log) {
                $log->tenant = Tenant::find($log->tenant_id);
                return $log;
            });

        return view('central.superadmin.ai-usage.index', compact(
            'monthSummary',
            'allTime',
            'topSchools',
            'featureBreakdown',
            'dailyUsage',
            'providerBreakdown',
            'recentFailures',
        ));
    }
}
