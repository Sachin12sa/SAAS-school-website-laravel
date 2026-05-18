<?php

namespace App\Http\Controllers\Tenant\SMS\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    public function index()
    {
        // Redirect to the unified employee dashboard which handles all roles
        // (teacher, accountant, librarian) with role-specific data
        return redirect()->route('sms.employee.dashboard');
    }
}
