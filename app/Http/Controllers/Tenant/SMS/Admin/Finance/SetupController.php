<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;

class SetupController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.finance.setup.index');
    }
}
