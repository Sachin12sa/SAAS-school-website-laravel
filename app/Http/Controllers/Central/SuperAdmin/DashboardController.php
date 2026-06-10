<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\ImpersonationLog;
use App\Models\CustomDomain;
use App\Models\GlobalBroadcast;
use App\Models\ImpersonationRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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
            'expired'              => Tenant::whereNotNull('subscription_expiry')
                                            ->where('subscription_expiry', '<', $now)
                                            ->count(),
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
            'pending_domains'      => CustomDomain::where('status', 'pending')->count(),
            'support_requests'     => ImpersonationRequest::pending()->count(),
            'active_broadcasts'    => GlobalBroadcast::visible()->count(),
            'total_revenue'        => SubscriptionTransaction::where('status', 'approved')
                                            ->where('payment_status', 'paid')
                                            ->sum('amount'),
        ];

        $recentTenants = Tenant::latest()->take(8)->get();
        $planMap = Plan::query()->get()->keyBy('slug');

        $subscriptionWatch = Tenant::query()
            ->where('status', 'active')
            ->whereNotNull('subscription_expiry')
            ->orderBy('subscription_expiry')
            ->take(8)
            ->get();

        $topRevenueSchools = SubscriptionTransaction::query()
            ->select('tenant_id', DB::raw('SUM(amount) as total_amount'), DB::raw('MAX(approved_at) as last_paid_at'))
            ->where('status', 'approved')
            ->where('payment_status', 'paid')
            ->groupBy('tenant_id')
            ->orderByDesc('total_amount')
            ->take(6)
            ->get();

        $topRevenueTenants = Tenant::whereIn('id', $topRevenueSchools->pluck('tenant_id'))->get()->keyBy('id');
        $topRevenueSchools->each(function ($row) use ($topRevenueTenants) {
            $row->tenant = $topRevenueTenants->get($row->tenant_id);
        });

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

        $monthlyRevenue = collect(range(5, 0))->map(function ($i) {
            $month = Carbon::now()->subMonths($i);
            return [
                'label' => $month->format('M'),
                'amount' => (float) SubscriptionTransaction::where('status', 'approved')
                    ->where('payment_status', 'paid')
                    ->whereYear('approved_at', $month->year)
                    ->whereMonth('approved_at', $month->month)
                    ->sum('amount'),
            ];
        });

        $plans = Plan::withCount('tenants')->where('is_active', true)->get();
        $allPlans = Plan::withCount('tenants')->orderBy('price')->get();

        // Recent impersonation activity (last 6)
        $recentImpersonations = ImpersonationLog::latest('started_at')->take(6)->get();

        // Pending subscription transactions (last 5)
        $pendingTransactions = SubscriptionTransaction::where('status', 'pending')
                                ->with(['tenant', 'plan'])
                                ->latest()
                                ->take(5)
                                ->get();
        $pendingDomainRequests = CustomDomain::with('tenant')->where('status', 'pending')->latest()->take(5)->get();
        $supportRequests = ImpersonationRequest::pending()->latest()->take(5)->get();

        return view('central.superadmin.dashboard', compact(
            'stats', 'recentTenants', 'monthlySignups', 'monthlyRevenue', 'plans', 'allPlans',
            'planMap', 'subscriptionWatch', 'topRevenueSchools', 'recentImpersonations',
            'pendingTransactions', 'pendingDomainRequests', 'supportRequests'
        ));
    }
}
