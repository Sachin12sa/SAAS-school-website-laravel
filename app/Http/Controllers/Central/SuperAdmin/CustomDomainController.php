<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CustomDomain;
use App\Models\Tenant;
use Illuminate\Http\Request;

class CustomDomainController extends Controller
{
    public function index(Request $request)
    {
        $query = CustomDomain::with('tenant')->latest();

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('custom_domain', 'like', "%{$q}%")
                   ->orWhere('origin_url', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $domains = $query->paginate(25)->withQueryString();

        return view('central.superadmin.custom-domains.index', compact('domains'));
    }

    public function approve(CustomDomain $domain)
    {
        $domain->update([
            'status'      => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" approved.");
    }

    public function reject(CustomDomain $domain)
    {
        $domain->update(['status' => 'rejected']);
        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" rejected.");
    }

    public function destroy(CustomDomain $domain)
    {
        $domain->delete();
        return back()->with('success', 'Domain request deleted.');
    }
}