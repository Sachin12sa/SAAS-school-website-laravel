<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Event;

class EventController extends Controller
{
    public function index()
    {
        $upcoming  = Event::upcoming()->get();
        $completed = Event::where('status', 'completed')->orderBy('start_date', 'desc')->take(6)->get();

        return view('tenant.website.events.index', compact('upcoming', 'completed'));
    }

    public function show(string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        return view('tenant.website.events.show', compact('event'));
    }
}