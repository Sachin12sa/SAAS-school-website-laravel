<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\TeacherWebsite;
use App\Support\WebsiteTemplate;

class TeacherController extends Controller
{
    public function index()
    {
        // Group teachers by department for a nicer layout
        $teachers = TeacherWebsite::ordered()->get()->groupBy('department');

        $hero = PageHero::forPage('teachers');
        return view(WebsiteTemplate::view('teachers.index'), compact('teachers', 'hero'));
    }
}
