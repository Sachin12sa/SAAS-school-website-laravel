<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\Event;
use App\Support\WebsiteTemplate;

class EventController extends Controller
{
    public function index()
    {
        $upcoming  = Event::upcoming()->get();
        $completed = Event::where('status', 'completed')->orderBy('start_date', 'desc')->take(6)->get();

        $hero = PageHero::forPage('events');
        return view(WebsiteTemplate::view('events.index'), compact('upcoming', 'completed', 'hero'));
    }

    public function show(string $slug)
    {
        $event = Event::with(['gallery.photos'])->where('slug', $slug)->firstOrFail();
        return view(WebsiteTemplate::view('events.show'), compact('event'));
    }
}
