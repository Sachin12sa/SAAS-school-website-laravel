<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {

        $stats = [
            'total_schools'   => Tenant::count(),
            'active_schools'  => Tenant::where('status', 'active')->count(),
            'suspended'       => Tenant::where('status', 'suspended')->count(),
            'trial'           => Tenant::where('plan', 'trial')->count(),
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

        return view('central.superadmin.dashboard', compact(
            'stats', 'recentTenants', 'monthlySignups', 'plans'
        ));
    }
}