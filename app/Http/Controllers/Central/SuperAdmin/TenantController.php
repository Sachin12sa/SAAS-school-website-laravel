<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\User;
use App\Models\ImpersonationRequest;
use App\Services\ImpersonationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('subdomain', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan')) {
            $query->where('plan', $request->plan);
        }

        $tenants = $query->latest()->paginate(20)->withQueryString();
        $plans   = Plan::where('is_active', true)->get();

        return view('central.superadmin.schools.index', compact('tenants', 'plans'));
    }

    public function create()
    {
        $plans = Plan::where('is_active', true)->get();
        return view('central.superadmin.schools.create', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:150'],
            'subdomain'      => ['required', 'string', 'max:63', 'alpha_dash', 'unique:tenants,subdomain'],
            'email'          => ['required', 'email', 'unique:tenants,email'],
            'plan'           => ['required', 'string'],
            'admin_name'     => ['required', 'string', 'max:150'],
            'admin_email'    => ['required', 'email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        // Create the tenant record
        $tenant = Tenant::create([
            'id'       => Str::uuid(),
            'name'     => $data['name'],
            'email'    => $data['email'],
            'subdomain'=> $data['subdomain'],
            'plan'     => $data['plan'],
            'status'   => 'active',
        ]);

        // Register domain
        $centralDomain = config('tenancy.central_domains')[0]; // yoursaas.test
        $tenant->domains()->create([
            'domain' => $data['subdomain'] . '.' . $centralDomain,
        ]);

        // Boot tenant context and seed default data
        tenancy()->initialize($tenant);

        // Default site settings
        foreach ([
            'school_name'    => $data['name'],
            'school_email'   => $data['email'],
            'admission_open' => 'true',
            'primary_color'  => '#0d2545',
            'secondary_color'=> '#c8922a',
        ] as $key => $value) {
            \App\Models\SiteSetting::set($key, $value);
        }

        // Admin user
        User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['admin_name'],
            'email'     => $data['admin_email'],
            'password'  => Hash::make($data['admin_password']),
            'role'      => 'admin',
            'user_type' => 1,
        ]);

        // Homepage + nav menu
        \App\Models\Page::create(['tenant_id'=>$tenant->id,'slug'=>'home','title'=>'Home','is_visible'=>true]);
        $menu = \App\Models\Menu::create(['tenant_id'=>$tenant->id,'name'=>'Main Menu','location'=>'header','is_active'=>true]);
        foreach ([['About','/about'],['News','/news'],['Events','/events'],['Teachers','/teachers'],['Contact','/contact']] as $i=>[$t,$u]) {
            \App\Models\MenuItem::create(['menu_id'=>$menu->id,'tenant_id'=>$tenant->id,'title'=>$t,'url'=>$u,'sort_order'=>$i]);
        }

        tenancy()->end();

        return redirect()->route('superadmin.schools.show', $tenant)
                         ->with('success', "School \"{$data['name']}\" created successfully.");
    }

    public function show(Tenant $tenant)
    {
        // Load tenant-scoped stats by temporarily initializing the tenant
        tenancy()->initialize($tenant);

        $tenantStats = [
            'users'       => User::count(),
            'news'        => \App\Models\NewsPost::count(),
            'events'      => \App\Models\Event::count(),
            'admissions'  => \App\Models\Admission::count(),
            'pending_adm' => \App\Models\Admission::pending()->count(),
            'contacts'    => \App\Models\Contact::count(),
            'teachers'    => \App\Models\TeacherWebsite::count(),
        ];

        $recentAdmissions = \App\Models\Admission::latest()->take(5)->get();

        tenancy()->end();

        return view('central.superadmin.schools.show', compact('tenant', 'tenantStats', 'recentAdmissions'));
    }

    public function edit(Tenant $tenant)
    {
        $plans = Plan::where('is_active', true)->get();
        return view('central.superadmin.schools.edit', compact('tenant', 'plans'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:150'],
            'email'  => ['required', 'email'],
            'plan'   => ['required', 'string'],
            'status' => ['required', 'in:active,suspended'],
        ]);

        $tenant->update($data);

        return redirect()->route('superadmin.schools.show', $tenant)
                         ->with('success', 'School updated.');
    }

    public function suspend(Tenant $tenant)
    {
        $tenant->update(['status' => 'suspended']);
        return back()->with('success', "\"{$tenant->name}\" has been suspended.");
    }

    public function activate(Tenant $tenant)
    {
        $tenant->update(['status' => 'active']);
        return back()->with('success', "\"{$tenant->name}\" has been reactivated.");
    }

    public function destroy(Tenant $tenant)
    {
        // End any active tenancy
        tenancy()->initialize($tenant);
        tenancy()->end();

        $tenant->domains()->delete();
        $tenant->delete();

        return redirect()->route('superadmin.schools.index')
                         ->with('success', 'School permanently deleted.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // IMPERSONATION
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Super admin impersonates a school's admin account.
     *
     * Strategy (single-database tenancy):
     *  1. Store the current super admin's identity and the target tenant in session.
     *  2. Find the tenant's admin User (user_type = 1) and log in as them via Auth::loginUsingId().
     *  3. Redirect to the tenant admin dashboard.
     *
     * The persistent banner in the tenant layout reads session('impersonating') to
     * display the "Exit impersonation" bar.
     */
    public function impersonate(Tenant $tenant, Request $request, ImpersonationService $svc)
    {
        // Server-side guard — suspended schools cannot be entered, even via direct POST
        if ($tenant->status === 'suspended') {
            return back()->with('error', "\"{$tenant->name}\" is suspended and cannot be impersonated.");
        }

        $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reason.required' => 'You must provide a reason before impersonating a school.',
            'reason.min'      => 'Reason must be at least 10 characters — be specific.',
        ]);

        try {
            $token = $svc->start($tenant, auth('admin')->user(), $request->reason, $request);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Redirect to the CORRECT school subdomain with the one-time token.
        // We cannot use a relative redirect here because the super admin panel
        // may be served on a different subdomain, which would land on the wrong school.
        $centralDomain = config('tenancy.central_domains')[0];
        $scheme        = $request->getScheme();
        $tenantUrl     = $scheme . '://' . $tenant->subdomain . '.' . $centralDomain;

        return redirect($tenantUrl . '/admin/impersonate-entry?token=' . $token);
    }

    /**
     * Exit impersonation — stamps ended_at on the log and restores session.
     */
    public function exitImpersonation(Request $request, ImpersonationService $svc)
    {
        $data = $svc->end($request);

        // Always redirect to the central domain — NOT a relative URL.
        // This method may be called from a tenant subdomain (e.g. madane.yoursaas.test/impersonate/exit).
        // A relative redirect would resolve to that subdomain and keep the user trapped there.
        $centralDomain = config('tenancy.central_domains')[0];
        $scheme        = $request->getScheme();
        $base          = $scheme . '://' . $centralDomain;

        if (! $data) {
            return redirect($base . '/superadmin/dashboard');
        }

        return redirect($base . '/superadmin/schools/' . $data['tenant_id'])
            ->with('success', "Exited impersonation for \"{$data['tenant_name']}\".");
    }

    /**
     * Audit log — all impersonation sessions, newest first.
     */
    public function impersonationLogs(Request $request)
    {
        $query = \App\Models\ImpersonationLog::orderByDesc('started_at');

        if ($request->filled('tenant')) {
            $query->where('tenant_name', 'like', '%' . $request->tenant . '%');
        }
        if ($request->filled('admin')) {
            $query->where('super_admin_name', 'like', '%' . $request->admin . '%');
        }
        if ($request->filled('status')) {
            $request->status === 'active'
                ? $query->whereNull('ended_at')
                : $query->whereNotNull('ended_at');
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('central.superadmin.schools.impersonation-logs', compact('logs'));
    }

    // ── Support Request Queue ─────────────────────────────────────────────────

    /**
     * All pending support requests from school admins.
     */
    public function supportRequests(Request $request)
    {
        // Auto-expire stale pending requests first
        ImpersonationRequest::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $query = ImpersonationRequest::orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['pending', 'approved']); // default: active
        }

        if ($request->filled('tenant')) {
            $query->where('tenant_name', 'like', '%' . $request->tenant . '%');
        }

        $requests      = $query->paginate(20)->withQueryString();
        $pendingCount  = ImpersonationRequest::pending()->count();

        return view('central.superadmin.schools.support-requests', compact('requests', 'pendingCount'));
    }

    /**
     * Approve a support request → immediately start impersonation session.
     */
    public function approveRequest(
        ImpersonationRequest $impersonationRequest,
        Request              $request,
        ImpersonationService $svc
    ) {
        abort_unless($impersonationRequest->isPending(), 422, 'This request is no longer pending.');

        $tenant = Tenant::findOrFail($impersonationRequest->tenant_id);

        if ($tenant->status === 'suspended') {
            return back()->with('error', "\"{$tenant->name}\" is currently suspended. Reactivate the school before approving support access.");
        }

        try {
            $token = $svc->start(
                $tenant,
                auth('admin')->user(),
                $impersonationRequest->issue_title . ': ' . $impersonationRequest->issue_description,
                $request,
                $impersonationRequest
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $centralDomain = config('tenancy.central_domains')[0];
        $scheme        = $request->getScheme();
        $tenantUrl     = $scheme . '://' . $tenant->subdomain . '.' . $centralDomain;

        return redirect($tenantUrl . '/admin/impersonate-entry?token=' . $token);
    }

    /**
     * Reject a support request with an optional note back to the school.
     */
    public function rejectRequest(ImpersonationRequest $impersonationRequest, Request $request)
    {
        abort_unless($impersonationRequest->isPending(), 422, 'This request is no longer pending.');

        $request->validate([
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        $impersonationRequest->update([
            'status'                => 'rejected',
            'handled_by_admin_id'   => auth('admin')->id(),
            'handled_by_admin_name' => auth('admin')->user()->name,
            'handled_at'            => now(),
            'rejection_note'        => $request->rejection_note,
        ]);

        return back()->with('success', "Request from \"{$impersonationRequest->tenant_name}\" rejected.");
    }
}