<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;

class LandingController extends Controller
{
    public function index()
    {
        $schoolCount = Tenant::where('status', 'active')->count();
        return view('central.landing', compact('schoolCount'));
    }
}