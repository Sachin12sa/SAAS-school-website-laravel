<?php

namespace App\Http\Controllers\Tenant\SMS\Accountant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AccountantDashboardController extends Controller
{
    public function index()
    {
        return view('tenant.sms.accountant.dashboard');
    }
}
