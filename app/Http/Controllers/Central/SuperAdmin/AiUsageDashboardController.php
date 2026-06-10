<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\Plan;
use App\Models\Tenant;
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
    // ── Main dashboard ────────────────────────────────────────────────────────

    public function index()
    {
        $now        = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd   = $now->copy()->endOfMonth();
        $todayStr   = $now->toDateString();

        // ── This-month summary ────────────────────────────────────────────────
        $monthSummary = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('
                COUNT(*)                                                         as total_calls,
                COALESCE(SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END),0) as successes,
                COALESCE(SUM(CASE WHEN status = "failed"  THEN 1 ELSE 0 END),0) as failures,
                COALESCE(SUM(total_tokens), 0)                                   as total_tokens,
                COALESCE(SUM(estimated_cost), 0)                                 as total_cost,
                COALESCE(AVG(CASE WHEN status="success" THEN duration_ms END),0) as avg_duration_ms,
                COUNT(DISTINCT tenant_id)                                         as active_schools
            ')
            ->first();

        // ── All-time summary ──────────────────────────────────────────────────
        $allTime = AiUsageLog::allTenants()
            ->selectRaw('
                COALESCE(SUM(estimated_cost), 0) as total_cost,
                COALESCE(SUM(total_tokens), 0)   as total_tokens,
                COUNT(*)                          as total_calls
            ')
            ->first();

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
            $day = now()->subDays($daysAgo)->toDateString();
            $row = AiUsageLog::allTenants()
                ->whereDate('created_at', $day)
                ->where('status', 'success')
                ->selectRaw('COUNT(*) as calls, COALESCE(SUM(total_tokens),0) as tokens')
                ->first();
            return [
                'date'   => $day,
                'label'  => now()->subDays($daysAgo)->format('d M'),
                'calls'  => (int)   ($row?->calls  ?? 0),
                'tokens' => (int)   ($row?->tokens ?? 0),
            ];
        });

        // ── Provider breakdown ────────────────────────────────────────────────
        $providerBreakdown = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->select('provider')
            ->selectRaw('
                COUNT(*)                                                          as calls,
                COALESCE(SUM(CASE WHEN status="success" THEN 1 ELSE 0 END),0)   as successes,
                COALESCE(SUM(CASE WHEN status="failed"  THEN 1 ELSE 0 END),0)   as failures,
                COALESCE(AVG(CASE WHEN status="success" THEN duration_ms END),0) as avg_ms,
                COALESCE(SUM(estimated_cost), 0)                                  as cost
            ')
            ->groupBy('provider')
            ->orderByDesc('calls')
            ->get()
            ->map(function ($p) {
                $p->success_rate = $p->calls > 0 ? round(($p->successes / $p->calls) * 100) : 100;
                $p->health       = match (true) {
                    $p->success_rate >= 98 => 'healthy',
                    $p->success_rate >= 90 => 'degraded',
                    default                => 'down',
                };
                return $p;
            });

        // ── Per-school usage this month (all schools, ranked by calls) ────────
        $schoolUsage = AiUsageLog::allTenants()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->where('status', 'success')
            ->select('tenant_id')
            ->selectRaw('
                COUNT(*)                                                        as total_calls,
                COALESCE(SUM(total_tokens),0)                                   as total_tokens,
                COUNT(DISTINCT user_id)                                          as unique_users,
                COALESCE(SUM(CASE WHEN feature_key="shikshara_bot" THEN 1 ELSE 0 END),0) as bot_calls,
                COALESCE(SUM(CASE WHEN feature_key!="shikshara_bot" THEN 1 ELSE 0 END),0) as gen_calls
            ')
            ->groupBy('tenant_id')
            ->orderByDesc('total_calls')
            ->get();

        // ── Recent failures ───────────────────────────────────────────────────
        $recentFailures = AiUsageLog::allTenants()
            ->where('status', 'failed')
            ->latest('created_at')
            ->limit(12)
            ->get();

        // Batch-load tenants + plans referenced by schoolUsage and recentFailures
        // (avoids Tenant::find() N+1 inside the map loops below)
        $usageTenantIds = $schoolUsage->pluck('tenant_id')
            ->merge($recentFailures->pluck('tenant_id'))
            ->unique()
            ->filter();

        $usageTenants = Tenant::whereIn('id', $usageTenantIds)->get()->keyBy('id');
        $usagePlans   = Plan::whereIn('slug', $usageTenants->pluck('plan')->filter()->unique())->get()->keyBy('slug');

        $schoolUsage = $schoolUsage->map(function ($row) use ($usageTenants, $usagePlans) {
            $row->tenant = $usageTenants->get($row->tenant_id);
            $row->plan   = $row->tenant ? $usagePlans->get($row->tenant->plan) : null;
            return $row;
        });

        $recentFailures = $recentFailures->map(function ($log) use ($usageTenants) {
            $log->tenant = $usageTenants->get($log->tenant_id);
            return $log;
        });

        // ── Groq today health (last 2 hours for near-realtime feel) ──────────
        $groqHealth = AiUsageLog::allTenants()
            ->where('provider', 'groq')
            ->where('created_at', '>=', now()->subHours(2))
            ->selectRaw('
                COUNT(*) as calls,
                SUM(CASE WHEN status="success" THEN 1 ELSE 0 END) as ok,
                AVG(CASE WHEN status="success" THEN duration_ms END) as avg_ms
            ')
            ->first();

        return view('central.superadmin.ai-usage.index', compact(
            'monthSummary',
            'allTime',
            'featureBreakdown',
            'dailyUsage',
            'providerBreakdown',
            'schoolUsage',
            'recentFailures',
            'groqHealth',
        ));
    }

    // ── Per-school drilldown ──────────────────────────────────────────────────

    public function school(string $tenantId)
    {
        $tenant = Tenant::findOrFail($tenantId);
        $plan   = $tenant->plan ? Plan::where('slug', $tenant->plan)->first() : null;

        $monthStart = now()->startOfMonth();
        $monthEnd   = now()->endOfMonth();

        // ── Monthly summary for this school ───────────────────────────────────
        $summary = AiUsageLog::allTenants()
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('
                COUNT(*)                                                           as total_calls,
                COALESCE(SUM(CASE WHEN status="success" THEN 1 ELSE 0 END),0)    as successes,
                COALESCE(SUM(CASE WHEN status="failed"  THEN 1 ELSE 0 END),0)    as failures,
                COALESCE(SUM(CASE WHEN status="success" THEN total_tokens END),0) as total_tokens,
                COALESCE(SUM(CASE WHEN status="success" THEN input_tokens END),0) as input_tokens,
                COALESCE(SUM(CASE WHEN status="success" THEN output_tokens END),0) as output_tokens,
                COALESCE(AVG(CASE WHEN status="success" THEN duration_ms END),0)  as avg_ms
            ')
            ->first();

        // ── Bot calls per user_type (join users table) ────────────────────────
        // user_type: 1=Admin 2=Teacher 3=Student 4=Parent 5=Staff 6=Librarian
        $roleBreakdown = DB::table('ai_usage_logs as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->where('l.tenant_id', $tenantId)
            ->where('l.feature_key', 'shikshara_bot')
            ->where('l.status', 'success')
            ->whereBetween('l.created_at', [$monthStart, $monthEnd])
            ->select('u.user_type')
            ->selectRaw('COUNT(*) as calls, COALESCE(SUM(l.total_tokens),0) as tokens')
            ->groupBy('u.user_type')
            ->get()
            ->keyBy('user_type');

        $roleMap = [
            1 => ['label' => 'Admin',    'limit_col' => 'admin_limit',   'color' => '#818cf8'],
            2 => ['label' => 'Teacher',  'limit_col' => 'teacher_limit', 'color' => '#38bdf8'],
            3 => ['label' => 'Student',  'limit_col' => 'student_limit', 'color' => '#00d4a0'],
            4 => ['label' => 'Parent',   'limit_col' => 'parents_limit', 'color' => '#f59e0b'],
            5 => ['label' => 'Staff',    'limit_col' => 'staff_limit',   'color' => '#a78bfa'],
            6 => ['label' => 'Librarian','limit_col' => 'staff_limit',   'color' => '#f87171'],
        ];

        // ── Feature breakdown (all AI, not just bot) ──────────────────────────
        $featureBreakdown = AiUsageLog::allTenants()
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->where('status', 'success')
            ->select('feature_key')
            ->selectRaw('COUNT(*) as calls, COALESCE(SUM(total_tokens),0) as tokens')
            ->groupBy('feature_key')
            ->orderByDesc('calls')
            ->get();

        // ── Daily usage — last 30 days ────────────────────────────────────────
        $dailyUsage = collect(range(29, 0))->map(function ($daysAgo) use ($tenantId) {
            $day = now()->subDays($daysAgo)->toDateString();
            $row = AiUsageLog::allTenants()
                ->where('tenant_id', $tenantId)
                ->whereDate('created_at', $day)
                ->where('status', 'success')
                ->selectRaw('COUNT(*) as calls, COALESCE(SUM(total_tokens),0) as tokens')
                ->first();
            return [
                'date'   => $day,
                'label'  => now()->subDays($daysAgo)->format('d M'),
                'calls'  => (int) ($row?->calls  ?? 0),
                'tokens' => (int) ($row?->tokens ?? 0),
            ];
        });

        // ── Recent logs ───────────────────────────────────────────────────────
        $recentLogs = AiUsageLog::allTenants()
            ->where('tenant_id', $tenantId)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('central.superadmin.ai-usage.school', compact(
            'tenant',
            'plan',
            'summary',
            'roleBreakdown',
            'roleMap',
            'featureBreakdown',
            'dailyUsage',
            'recentLogs',
        ));
    }
}
