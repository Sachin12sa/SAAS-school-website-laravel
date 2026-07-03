<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;

/**
 * Super Admin → Contact Page.
 *
 * Two jobs on one screen:
 *  1. Edit every piece of public Contact page content (hero, intro, the
 *     three support cards, phone/email/location) — stored in PlatformSetting.
 *  2. Read and manage messages submitted through the Contact form.
 */
class ContactPageController extends Controller
{
    /** Editable content keys with their sensible defaults. */
    public const DEFAULTS = [
        'contact_eyebrow' => 'Customer Support',
        'contact_title' => 'Contact Our Team',
        'contact_intro' => 'Talk to us about demos, pricing, onboarding, school setup, data migration, or technical support. We will route your message to the right person.',
        'contact_card1_title' => 'Support',
        'contact_card1_text' => 'Login, setup and technical help',
        'contact_card2_title' => 'Demo',
        'contact_card2_text' => 'Book a guided product walkthrough',
        'contact_card3_title' => 'Sales',
        'contact_card3_text' => 'Plans, pricing and onboarding',
        'contact_services_eyebrow' => 'Customer Services',
        'contact_services_title' => 'Reach us by phone, email, or the contact form.',
        'contact_services_text' => 'Send the details once and our team can follow up with the right context.',
        'contact_phone' => '+977-9800000000',
        'contact_phone_hours' => 'Sunday to Friday, 8 AM - 5 PM',
        'contact_email_primary' => 'support@shikshara.com',
        'contact_email_secondary' => 'sales@shikshara.com',
        'contact_location' => 'Nepal',
        'contact_location_note' => 'Remote onboarding available for schools across the country.',
        'contact_form_note' => '',
    ];

    /** Merge saved settings over defaults so a view always has every key. */
    public static function content(): array
    {
        $saved = PlatformSetting::all()->pluck('value', 'key')->all();

        return collect(self::DEFAULTS)
            ->map(fn ($default, $key) => $saved[$key] ?? $default)
            ->all();
    }

    public function index(Request $request)
    {
        $content = self::content();

        $filter = $request->query('filter', 'all');
        $query = ContactMessage::latest();
        if ($filter === 'unread') {
            $query->unread();
        }
        $messages = $query->paginate(15)->withQueryString();
        $unreadCount = ContactMessage::unread()->count();

        return view('central.superadmin.contact.index', compact('content', 'messages', 'unreadCount', 'filter'));
    }

    public function updateContent(Request $request)
    {
        $rules = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $rules[$key] = ['nullable', 'string', 'max:1000'];
        }
        $data = $request->validate($rules);

        // Store only the keys we manage; blanks fall back to defaults on read.
        PlatformSetting::setMany(collect(self::DEFAULTS)->keys()
            ->mapWithKeys(fn ($key) => [$key => $data[$key] ?? ''])
            ->all());

        return back()->with('success', 'Contact page content saved.');
    }

    public function markRead(ContactMessage $message)
    {
        $message->markRead();

        return back()->with('success', 'Marked as read.');
    }

    public function toggleRead(ContactMessage $message)
    {
        $message->update([
            'is_read' => ! $message->is_read,
            'read_at' => $message->is_read ? null : now(),
        ]);

        return back();
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
