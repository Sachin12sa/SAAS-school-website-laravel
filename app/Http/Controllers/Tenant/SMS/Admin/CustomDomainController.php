<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomDomain;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * School-facing custom domain requests. A school submits the domain it owns;
 * the page then shows the DNS records to add. A Super Admin verifies + approves
 * from the central panel (which registers it with the tenancy engine).
 */
class CustomDomainController extends Controller
{
    public function index()
    {
        $request = CustomDomain::where('tenant_id', tenant('id'))
            ->latest()
            ->first();

        return view('tenant.sms.admin.custom-domain.index', compact('request'));
    }

    public function store(Request $request)
    {
        // One active request at a time.
        $hasActive = CustomDomain::where('tenant_id', tenant('id'))
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($hasActive) {
            return back()->with('error', 'You already have an active custom domain. Remove it before requesting a new one.');
        }

        $data = $request->validate([
            'custom_domain' => [
                'required', 'string', 'max:253',
                // basic hostname: labels separated by dots, no scheme/path
                'regex:/^(?!-)[a-zA-Z0-9-]{1,63}(\.[a-zA-Z0-9-]{1,63})+$/',
                Rule::unique('custom_domains', 'custom_domain'),
            ],
            'domain_type'   => ['required', Rule::in(['domain', 'subdomain'])],
        ], [
            'custom_domain.regex'  => 'Enter a valid domain like school.edu.np or www.yourschool.com (no http:// or path).',
            'custom_domain.unique' => 'That domain has already been requested.',
        ]);

        CustomDomain::create([
            'tenant_id'     => tenant('id'),
            'origin_url'    => tenant()->primaryDomain(),
            'custom_domain' => strtolower(trim($data['custom_domain'])),
            'domain_type'   => $data['domain_type'],
            'status'        => 'pending',
        ]);

        return redirect()
            ->route('admin.custom-domain.index')
            ->with('success', 'Domain submitted. Add the DNS records shown below — our team verifies and goes live after that.');
    }

    public function destroy(CustomDomain $domain)
    {
        abort_unless($domain->tenant_id === tenant('id'), 403);

        // If it was already live, stop routing it before deleting the request.
        tenant()->domains()->where('domain', $domain->custom_domain)->delete();
        $domain->delete();

        return redirect()
            ->route('admin.custom-domain.index')
            ->with('success', 'Custom domain removed.');
    }
}
