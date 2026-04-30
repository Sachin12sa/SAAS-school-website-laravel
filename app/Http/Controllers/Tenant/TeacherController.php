<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\TeacherWebsite;

class TeacherController extends Controller
{
    public function index()
    {
        // Group teachers by department for a nicer layout
        $teachers = TeacherWebsite::ordered()->get()->groupBy('department');

        $hero = PageHero::forPage('teachers');
        return view('tenant.website.teachers.index', compact('teachers', 'hero'));
    }
}
