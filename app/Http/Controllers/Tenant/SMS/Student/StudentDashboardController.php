<?php

namespace App\Http\Controllers\Tenant\SMS\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function index()
    {
        return view('tenant.sms.student.dashboard');
    }
}
