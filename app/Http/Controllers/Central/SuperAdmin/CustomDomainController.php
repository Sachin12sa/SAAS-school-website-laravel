<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\CustomDomainApprovedMail;
use App\Mail\CustomDomainRejectedMail;
use App\Models\CustomDomain;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Stancl\Tenancy\Database\Models\Domain;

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
        if ($domain->status === 'approved') {
            return back()->with('error', "\"{$domain->custom_domain}\" has already been approved.");
        }

        $tenant = $domain->tenant;

        if (! $tenant) {
            return back()->with('error', 'Cannot approve — the related school no longer exists.');
        }

        // A domain can only be routed to one tenant. If another tenant already
        // registered this exact domain, refuse to silently steal it.
        $existing = Domain::where('domain', $domain->custom_domain)->first();

        if ($existing && $existing->tenant_id !== $tenant->id) {
            return back()->with('error', "Cannot approve — \"{$domain->custom_domain}\" is already registered to another school. Resolve the conflict before approving.");
        }

        DB::transaction(function () use ($domain, $tenant) {
            $domain->update([
                'status'      => 'approved',
                'approved_at' => now(),
                'approved_by' => auth('admin')->id(),
            ]);

            // Register the domain with stancl/tenancy so requests to it actually route to this tenant.
            $tenant->domains()->firstOrCreate(['domain' => $domain->custom_domain]);
        });

        try {
            if ($tenant->email) {
                Mail::to($tenant->email)->queue(new CustomDomainApprovedMail($tenant, $domain));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" approved and is now live.");
    }

    public function reject(Request $request, CustomDomain $domain)
    {
        if ($domain->status === 'rejected') {
            return back()->with('error', "\"{$domain->custom_domain}\" has already been rejected.");
        }

        $reason = $request->input('reason');
        $tenant = $domain->tenant;

        DB::transaction(function () use ($domain, $tenant, $reason) {
            // If it was previously approved and routed, deregister it from stancl/tenancy.
            if ($tenant) {
                $tenant->domains()->where('domain', $domain->custom_domain)->delete();
            }

            $domain->update([
                'status'      => 'rejected',
                'approved_at' => now(),
                'approved_by' => auth('admin')->id(),
                'rejection_reason' => $reason,
            ]);
        });

        if ($tenant && $tenant->email) {
            try {
                Mail::to($tenant->email)->queue(new CustomDomainRejectedMail($tenant, $domain, $reason));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', "Custom domain \"{$domain->custom_domain}\" rejected.");
    }

    public function destroy(CustomDomain $domain)
    {
        // Deregister the routed domain from stancl/tenancy before deleting the request,
        // so the school's site doesn't keep responding on a domain we no longer track.
        if ($domain->status === 'approved' && $domain->tenant) {
            $domain->tenant->domains()->where('domain', $domain->custom_domain)->delete();
        }

        $domain->delete();

        return back()->with('success', 'Domain request deleted.');
    }
}