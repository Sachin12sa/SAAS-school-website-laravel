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

    /**
     * Check the ownership TXT record and mark the domain verified.
     */
    public function verify(CustomDomain $domain)
    {
        if ($domain->checkOwnershipDns()) {
            $domain->update(['verified_at' => now()]);

            return back()->with('success', "Ownership of \"{$domain->custom_domain}\" verified.");
        }

        return back()->with('error', "TXT record not found yet for \"{$domain->custom_domain}\". DNS can take a few minutes to propagate — try again shortly.");
    }

    public function approve(CustomDomain $domain)
    {
        // Confirm ownership first (auto-verify if the TXT record is now present).
        if (! $domain->isVerified()) {
            if ($domain->checkOwnershipDns()) {
                $domain->verified_at = now();
                $domain->save();
            } else {
                return back()->with('error', "Cannot approve \"{$domain->custom_domain}\" — ownership not verified. Ask the school to add the TXT record, then click Verify.");
            }
        }

        $tenant = $domain->tenant;
        if (! $tenant) {
            return back()->with('error', 'This domain request is not linked to a school.');
        }

        // Register the domain with the tenancy engine so requests on it resolve to
        // this school (InitializeTenancyByDomain reads the domains table).
        $tenant->domains()->updateOrCreate(
            ['domain' => $domain->custom_domain],
            ['domain' => $domain->custom_domain]
        );

        $domain->update([
            'status'      => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" approved and routed to {$tenant->name}. Make sure DNS (CNAME) and SSL (Cloudflare) are configured.");
    }

    public function reject(CustomDomain $domain)
    {
        // Stop routing this domain to the school.
        $domain->tenant?->domains()->where('domain', $domain->custom_domain)->delete();
        $domain->update(['status' => 'rejected']);

        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" rejected.");
    }

    public function destroy(CustomDomain $domain)
    {
        $domain->tenant?->domains()->where('domain', $domain->custom_domain)->delete();
        $domain->delete();

        return back()->with('success', 'Domain request deleted.');
    }
}