<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingPopup;
use Illuminate\Http\Request;

/**
 * Super Admin → Landing Page → Popup Banner.
 *
 * Create offer/notice popups for the public landing site: image-only
 * (upload a photo) or a text card (heading + body + CTA). One popup is
 * active at a time; enable/disable with a single toggle.
 */
class LandingPopupController extends Controller
{
    public function index()
    {
        $popups = LandingPopup::latest('updated_at')->get();

        return view('central.superadmin.landing.popups', compact('popups'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image_path'] = $request->file('image')?->store('landing/popups', 'public');

        $popup = LandingPopup::create($data);
        if ($popup->is_active) {
            $this->deactivateOthers($popup);
        }

        return back()->with('success', 'Popup created.'.($popup->is_active ? ' It is now live on the landing page.' : ''));
    }

    public function update(Request $request, LandingPopup $popup)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $popup->deleteImage();
            $data['image_path'] = $request->file('image')->store('landing/popups', 'public');
        } elseif ($request->boolean('remove_image')) {
            $popup->deleteImage();
            $data['image_path'] = null;
        }

        $popup->update($data);
        if ($popup->is_active) {
            $this->deactivateOthers($popup);
        }

        return back()->with('success', 'Popup updated.');
    }

    public function toggle(LandingPopup $popup)
    {
        $popup->update(['is_active' => ! $popup->is_active]);
        if ($popup->is_active) {
            $this->deactivateOthers($popup);
        }

        return back()->with('success', $popup->is_active ? 'Popup enabled — it is live on the landing page.' : 'Popup disabled.');
    }

    public function destroy(LandingPopup $popup)
    {
        $popup->deleteImage();
        $popup->delete();

        return back()->with('success', 'Popup deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'badge' => ['nullable', 'string', 'max:80'],
            'heading' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'frequency_hours' => ['required', 'integer', 'min:0', 'max:720'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        return $data;
    }

    /** Single-active rule: enabling one popup switches every other one off. */
    private function deactivateOthers(LandingPopup $popup): void
    {
        LandingPopup::whereKeyNot($popup->id)->where('is_active', true)->update(['is_active' => false]);
    }
}
