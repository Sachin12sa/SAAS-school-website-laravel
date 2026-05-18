<?php

namespace App\Http\Controllers\Tenant\SMS\Librarian;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LibrarianDashboardController extends Controller
{
    public function index()
    {
        // Redirect to the unified employee dashboard which handles all roles
        return redirect()->route('sms.employee.dashboard');
    }
}
