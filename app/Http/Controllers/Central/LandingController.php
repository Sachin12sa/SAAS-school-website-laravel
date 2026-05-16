<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;

class LandingController extends Controller
{
    public function index()
    {
        $schoolCount = Tenant::where('status', 'active')->count();
        $plans = Plan::where('is_active', true)
            ->whereNotIn('slug', ['demo'])
            ->orderBy('price')
            ->get();

        return view('central.landing', compact('schoolCount', 'plans'));
    }
}
