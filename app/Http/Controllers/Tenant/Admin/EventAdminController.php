<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventAdminController extends Controller
{
    public function index()
    {
        $events = Event::orderBy('start_date', 'desc')->paginate(15);
        return view('tenant.website.admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('tenant.website.admin.events.form');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Event::create($data);
        return redirect()->route('admin.events.index', [
    'subdomain' => request()->route('subdomain')
])->with('success', 'Event created.');    }

    public function edit(Event $event)
    {
        return view('tenant.website.admin.events.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validated($request));
        return redirect()->route('admin.events.index')->with('success', 'Event updated.');
    }

    public function destroy(Event $event)
    {
        $event->delete();
        return back()->with('success', 'Event deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'           => ['required', 'string', 'max:250'],
            'description'     => ['nullable', 'string'],
            'venue'           => ['nullable', 'string', 'max:200'],
            'start_date'      => ['required', 'date'],
            'end_date'        => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'          => ['required', 'in:upcoming,ongoing,completed,cancelled'],
            'is_featured'     => ['nullable'],
            'featured_image'  => ['nullable', 'image', 'max:4096'],
        ]);

        $data['slug']        = Str::slug($data['title']) . '-' . Str::random(4);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')
                ->store('tenant/events', 'public');
        } else {
            unset($data['featured_image']);
        }

        return $data;
    }
}