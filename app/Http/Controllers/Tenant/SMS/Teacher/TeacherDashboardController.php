<?php

namespace App\Http\Controllers\Tenant\SMS\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    public function index()
    {
        return view('tenant.sms.teacher.dashboard');
    }
}
