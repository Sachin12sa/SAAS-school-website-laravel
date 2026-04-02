<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Teacher;

class TeacherController extends Controller
{
    public function index()
    {
        // Group teachers by department for a nicer layout
        $teachers = Teacher::ordered()->get()->groupBy('department');

        return view('tenant.teachers.index', compact('teachers'));
    }
}