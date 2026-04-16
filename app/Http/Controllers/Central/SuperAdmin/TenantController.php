<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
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
}