<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsGallery;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FrontendEventController extends Controller
{
    public function index()
    {
        $events = Event::orderByDesc('start_date')->get();
        $galleries = CmsGallery::orderBy('title')->get();

        return view('tenant.admin.frontend.event.index', compact('events', 'galleries'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['tenant_id'] = tenant('id');
        $data['slug'] = Str::slug($data['title']) . '-' . time();
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('tenant/events', 'public');
        }

        Event::create($data);

        return redirect()->route('admin.frontend.events.index')->with('success', 'Event created.');
    }

    public function edit(Event $event)
    {
        $events = Event::orderByDesc('start_date')->get();
        $galleries = CmsGallery::orderBy('title')->get();

        return view('tenant.admin.frontend.event.index', compact('events', 'galleries', 'event'));
    }

    public function update(Request $request, Event $event)
    {
        $data = $this->validated($request);
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('tenant/events', 'public');
        }

        $event->update($data);

        return redirect()->route('admin.frontend.events.index')->with('success', 'Event updated.');
    }

    public function toggleWebsite(Event $event)
    {
        $event->update([
            'status' => $event->status === 'cancelled' ? 'upcoming' : 'cancelled',
        ]);

        return response()->json(['status' => $event->status]);
    }

    public function destroy(Event $event)
    {
        $event->delete();

        return redirect()->route('admin.frontend.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string'],
            'gallery_id' => ['nullable', Rule::exists('cms_galleries', 'id')->where('tenant_id', tenant('id'))],
            'venue' => ['nullable', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:upcoming,ongoing,completed,cancelled'],
            'is_featured' => ['nullable'],
            'featured_image' => ['nullable', 'image', 'max:10240'],
        ]);
    }
}
