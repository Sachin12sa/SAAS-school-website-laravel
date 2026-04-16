<?php

namespace App\Http\Controllers\Tenant\SMS\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ParentDashboardController extends Controller
{
    public function index()
    {
        return view('tenant.sms.parent.dashboard');
    }
}
