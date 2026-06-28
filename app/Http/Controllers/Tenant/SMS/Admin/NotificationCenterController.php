<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use App\Notifications\SchoolAlertNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationCenterController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $notifications = $user->notifications()->latest()->paginate(20);

        $categories = NotificationPreference::visibleCategoriesFor((int) $user->user_type);
        $channels   = NotificationPreference::visibleChannelsFor((int) $user->user_type);

        $preferences = collect($categories)
            ->mapWithKeys(fn ($label, $category) => [
                $category => NotificationPreference::forUser($user, $category),
            ]);

        return view('tenant.sms.notifications.index', [
            'notifications' => $notifications,
            'preferences'   => $preferences,
            'categories'    => $categories,
            'channels'      => $channels,
        ]);
    }

    public function global()
    {
        $user = Auth::user();
        $notifications = $user->unreadNotifications()->latest()->take(6)->get();

        return response()->json([
            'count' => $user->unreadNotifications()->count(),
            'html' => view('components.notifications.dropdown-list', [
                'notifications' => $notifications,
            ])->render(),
        ]);
    }

    public function markAllRead()
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['status' => true]);
    }

    public function read(string $id)
    {
        $notification = Auth::user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('admin.notifications.index'));
    }

    /**
     * Fire a real SchoolAlertNotification to the logged-in admin.
     * Used from the notification preferences page to verify the pipeline works.
     */
    public function sendTest()
    {
        $user = Auth::user();

        $user->notify(new SchoolAlertNotification(
            category: 'general',
            title:    '🔔 Test notification',
            body:     'Your notification system is working correctly. You\'ll see this in the bell menu.',
            url:      route('admin.notifications.index'),
            icon:     'bi-check-circle-fill',
            tone:     'success',
        ));

        return response()->json(['status' => true, 'message' => 'Test notification sent!']);
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'preferences' => ['array'],
            'preferences.*.database_enabled' => ['nullable', 'boolean'],
            'preferences.*.mail_enabled'     => ['nullable', 'boolean'],
            'preferences.*.sms_enabled'      => ['nullable', 'boolean'],
            'preferences.*.push_enabled'     => ['nullable', 'boolean'],
            'preferences.*.digest_enabled'   => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();

        // Only touch the categories & channels this user type is actually shown —
        // a hidden channel (e.g. SMS for a student) keeps its existing value instead
        // of being silently disabled because its checkbox was never rendered.
        $categories = NotificationPreference::visibleCategoriesFor((int) $user->user_type);
        $channels   = NotificationPreference::visibleChannelsFor((int) $user->user_type);

        foreach (array_keys($categories) as $category) {
            $input = $data['preferences'][$category] ?? [];
            $preference = NotificationPreference::forUser($user, $category);

            $update = [];
            foreach ($channels as $channel) {
                $update[$channel] = array_key_exists($channel, $input);
            }

            $preference->update($update);
        }

        return back()->with('success', 'Notification preferences updated.');
    }
}
