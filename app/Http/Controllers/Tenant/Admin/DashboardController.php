<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Contact;
use App\Models\Event;
use App\Models\NewsPost;
use App\Models\TeacherWebsite;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'news'       => NewsPost::count(),
            'events'     => Event::where('status', 'upcoming')->count(),
            'teachers'   => TeacherWebsite::count(),
            'admissions' => Admission::pending()->count(),
            'messages'   => Contact::unread()->count(),
        ];

        $recentAdmissions = Admission::latest()->take(5)->get();
        $recentMessages   = Contact::unread()->latest()->take(5)->get();
        $upcomingEvents   = Event::upcoming()->take(3)->get();

        return view('tenant.website.admin.dashboard', compact('stats', 'recentAdmissions', 'recentMessages', 'upcomingEvents'));
    }
}
