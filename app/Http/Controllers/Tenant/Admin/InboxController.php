<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Contact;

class InboxController extends Controller
{
    public function contacts()
    {
        $contacts = Contact::latest()->paginate(20);
        Contact::unread()->update(['is_read' => true]); // mark all read on view
        return view('tenant.website.admin.inbox.contacts', compact('contacts'));
    }

    public function markRead(Contact $contact)
    {
        $contact->markRead();
        return back();
    }

    public function destroyContact(Contact $contact)
    {
        $contact->delete();
        return back()->with('success', 'Message deleted.');
    }

    public function admissions()
    {
        $admissions = Admission::latest()->paginate(20);
        return view('tenant.website.admin.inbox.admissions', compact('admissions'));
    }

    public function updateStatus(Admission $admission)
    {
        $admission->update([
            'status' => request()->validate(['status' => 'required|in:pending,reviewing,accepted,rejected'])['status']
        ]);
        return back()->with('success', 'Status updated.');
    }
}