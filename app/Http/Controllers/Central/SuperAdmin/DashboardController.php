<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\ImpersonationLog;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now = now();

        $stats = [
            'total_schools'        => Tenant::count(),
            'active_schools'       => Tenant::where('status', 'active')->count(),
            'suspended'            => Tenant::where('status', 'suspended')->count(),
            'trial'                => Tenant::where('plan', 'trial')->count(),
            'new_this_month'       => Tenant::whereMonth('created_at', $now->month)
                                            ->whereYear('created_at', $now->year)
                                            ->count(),
            'mrr'                  => SubscriptionTransaction::where('status', 'approved')
                                            ->where('payment_status', 'paid')
                                            ->whereMonth('approved_at', $now->month)
                                            ->whereYear('approved_at', $now->year)
                                            ->sum('amount'),
            'pending_transactions' => SubscriptionTransaction::where('status', 'pending')->count(),
            'expiring_soon'        => Tenant::where('subscription_expiry', '<=', $now->copy()->addDays(14))
                                            ->where('subscription_expiry', '>=', $now)
                                            ->where('status', 'active')
                                            ->count(),
        ];

        $recentTenants = Tenant::latest()->take(8)->get();

        // Monthly signups for the last 6 months
        $monthlySignups = collect(range(5, 0))->map(function ($i) {
            $month = Carbon::now()->subMonths($i);
            return [
                'label' => $month->format('M'),
                'count' => Tenant::whereYear('created_at', $month->year)
                                 ->whereMonth('created_at', $month->month)
                                 ->count(),
            ];
        });

        $plans = Plan::withCount('tenants')->where('is_active', true)->get();

        // Recent impersonation activity (last 6)
        $recentImpersonations = ImpersonationLog::latest('started_at')->take(6)->get();

        // Pending subscription transactions (last 5)
        $pendingTransactions = SubscriptionTransaction::where('status', 'pending')
                                ->with(['tenant', 'plan'])
                                ->latest()
                                ->take(5)
                                ->get();

        return view('central.superadmin.dashboard', compact(
            'stats', 'recentTenants', 'monthlySignups', 'plans',
            'recentImpersonations', 'pendingTransactions'
        ));
    }
}