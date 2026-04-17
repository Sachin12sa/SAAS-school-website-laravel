<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\GlobalBroadcast;
use Illuminate\Http\Request;

class GlobalBroadcastController extends Controller
{
    public function index()
    {
        $broadcasts = GlobalBroadcast::latest()->paginate(20);
        return view('central.superadmin.system.broadcasts.index', compact('broadcasts'));
    }

    public function create()
    {
        return view('central.superadmin.system.broadcasts.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => ['required', 'string', 'max:200'],
            'message'    => ['required', 'string'],
            'severity'   => ['required', 'in:info,warning,danger'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        GlobalBroadcast::create([
            'title'      => $data['title'],
            'message'    => $data['message'],
            'severity'   => $data['severity'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_active'  => true,
            'created_by' => auth('admin')->id(),
        ]);

        return redirect()->route('superadmin.broadcasts.index')
                         ->with('success', 'Broadcast published. All tenant panels will show the banner.');
    }

    public function toggle(GlobalBroadcast $broadcast)
    {
        $broadcast->update(['is_active' => ! $broadcast->is_active]);

        $status = $broadcast->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Broadcast \"{$broadcast->title}\" {$status}.");
    }

    public function destroy(GlobalBroadcast $broadcast)
    {
        $broadcast->delete();
        return back()->with('success', 'Broadcast deleted.');
    }
}
