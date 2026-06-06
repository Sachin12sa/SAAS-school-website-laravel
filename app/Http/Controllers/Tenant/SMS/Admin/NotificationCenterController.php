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
        $preferences = collect(NotificationPreference::CATEGORIES)
            ->mapWithKeys(fn ($label, $category) => [
                $category => NotificationPreference::forUser($user, $category),
            ]);

        return view('tenant.sms.notifications.index', [
            'notifications' => $notifications,
            'preferences' => $preferences,
            'categories' => NotificationPreference::CATEGORIES,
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

        foreach (NotificationPreference::CATEGORIES as $category => $label) {
            $input = $data['preferences'][$category] ?? [];
            $preference = NotificationPreference::forUser($user, $category);
            $preference->update([
                'database_enabled' => array_key_exists('database_enabled', $input),
                'mail_enabled'     => array_key_exists('mail_enabled', $input),
                'sms_enabled'      => array_key_exists('sms_enabled', $input),
                'push_enabled'     => array_key_exists('push_enabled', $input),
                'digest_enabled'   => array_key_exists('digest_enabled', $input),
            ]);
        }

        return back()->with('success', 'Notification preferences updated.');
    }
}
