<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;

class HealthWorkspaceController extends Controller
{
    public function dashboard()
    {
        return view('tenant.sms.admin.health.dashboard');
    }
}
