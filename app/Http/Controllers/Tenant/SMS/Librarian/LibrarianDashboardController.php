<?php

namespace App\Http\Controllers\Tenant\SMS\Librarian;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LibrarianDashboardController extends Controller
{
    public function index()
    {
        return view('tenant.sms.librarian.dashboard');
    }
}
