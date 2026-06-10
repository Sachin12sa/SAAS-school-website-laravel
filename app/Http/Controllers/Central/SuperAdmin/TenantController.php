<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AddonCatalog;
use App\Models\ImpersonationLog;
use App\Models\ImpersonationRequest;
use App\Models\Tenant;
use App\Models\TenantAddon;
use App\Models\TenantFeature;
use App\Models\Plan;
use App\Models\User;
use App\Mail\SchoolWelcomeMail;
use App\Services\ImpersonationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

    public function checkSubdomain(Request $request): \Illuminate\Http\JsonResponse
    {
        $slug = Str::slug(strtolower((string) $request->input('subdomain', '')));
        if (strlen($slug) < 3) {
            return response()->json(['available' => false, 'message' => 'Too short']);
        }
        $taken = Tenant::where('subdomain', $slug)->exists();
        return response()->json([
            'available' => ! $taken,
            'slug'      => $slug,
            'message'   => $taken ? 'Already taken' : 'Available',
        ]);
    }

    public function create()
    {
        $plans = Plan::where('is_active', true)->get();
        $planHasWebsite = [];
        foreach ($plans as $p) {
            $planHasWebsite[$p->slug] = in_array('website', $p->features ?? []);
        }
        return view('central.superadmin.schools.create', compact('plans', 'planHasWebsite'));
    }

    public function store(Request $request)
    {
        if ($request->filled('subdomain')) {
            $request->merge(['subdomain' => Str::slug(strtolower((string) $request->subdomain))]);
        }

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'subdomain'        => ['required', 'string', 'max:63', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:tenants,subdomain'],
            'email'            => ['required', 'email', 'unique:tenants,email'],
            'contact_number'   => ['nullable', 'string', 'max:20'],
            'district'         => ['nullable', 'string', 'max:100'],
            'logo'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'plan'             => ['required', 'string'],
            'admin_name'       => ['required', 'string', 'max:150'],
            'admin_email'      => ['required', 'email'],
            'admin_password'   => ['required', 'string', 'min:8'],
            'website_template' => ['nullable', 'in:template_1,template_2'],
        ]);

        // Upload logo if provided
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos', 'public');
        }

        // Determine website template only when plan has the website feature
        $selectedPlan = Plan::where('slug', $data['plan'])->first();
        $planHasWebsite = in_array('website', $selectedPlan?->features ?? []);
        $websiteTemplate = $planHasWebsite ? ($data['website_template'] ?? 'template_1') : null;

        // Create the tenant record
        $tenant = Tenant::create([
            'id'               => Str::uuid(),
            'name'             => $data['name'],
            'email'            => $data['email'],
            'subdomain'        => $data['subdomain'],
            'plan'             => $data['plan'],
            'status'           => 'active',
            'mobile_no'        => $data['contact_number'] ?? null,
            'city'             => $data['district'] ?? null,
            'system_logo'      => $logoPath ? Storage::url($logoPath) : null,
            'website_template' => $websiteTemplate,
        ]);

        // Register domain
        $tenant->syncPrimaryDomain();

        // Boot tenant context and seed default data
        tenancy()->initialize($tenant);

        // Default site settings
        foreach ([
            'school_name'    => $data['name'],
            'cms_title'      => $data['name'],
            'school_email'   => $data['email'],
            'email'          => $data['email'],
            'admission_open' => 'true',
            'cms_frontend'     => 'disabled',
            'online_admission' => 'disabled',
            'website_template' => $websiteTemplate,
            'school_phone'     => $data['contact_number'] ?? '',
            'school_district'  => $data['district'] ?? '',
            'school_logo'      => $logoPath ? Storage::url($logoPath) : '',
            'primary_color'  => '#0D1B2E',
            'secondary_color'=> '#C9A227',
            'accent_color'   => '#E2B93B',
            'surface_color'  => '#FAF7F2',
            'nav_bg_color'   => '#ffffff',
            'nav_text_color' => '#0D1B2E',
            'hero_bg_color'  => '#060e1c',
            'hero_text_color'=> '#ffffff',
            'footer_bg_color'=> '#07172e',
            'footer_text_color' => '#d8d8d8',
            'display_font'   => 'cormorant',
            'body_font'      => 'jakarta',
            'button_radius'  => '10',
            'card_radius'    => '14',
            'animation_style'=> 'elegant',
            'particle_style' => 'stars',
            'footer_about_text' => 'A complete school community built around excellence, care, and character.',
            'show_admit_card' => 'enabled',
            'show_exam_results' => 'enabled',
            'show_certificates' => 'enabled',
            'map_address' => '123 School Lane, Education City, Country',
            'map_embed' => '',
        ] as $key => $value) {
            \App\Models\SiteSetting::set($key, $value);
        }

        // Admin user
        User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['admin_name'],
            'email'     => $data['admin_email'],
            'password'  => Hash::make($data['admin_password']),
            // 'role'      => 'admin',
            'user_type' => 1,
        ]);

        // Default website pages + nav menu
        foreach ([
            ['home', 'Home', ''],
            ['about', 'About Us', '<p>Share the school history, mission, vision, and values here.</p>'],
            ['programs', 'Programs', '<p>Describe academic levels, curriculum, activities, and student support.</p>'],
            ['life-at-ssss', 'Life at School', '<p>Show campus life, clubs, celebrations, routines, and student culture.</p>'],
            ['boarding', 'Boarding', '<p>Explain hostel facilities, daily routine, safety, care, and admission details.</p>'],
            ['transportation', 'Transportation', '<p>List routes, bus safety, timings, and transport registration details.</p>'],
            ['admit-card', 'Admit Card', '<p>Students can search and print admit cards using their SMS roll number, class, and exam.</p>'],
            ['exam-results', 'Exam Results', '<p>Students can view published exam results from the SMS examination records.</p>'],
            ['certificates', 'Certificates', '<p>Students can search and download available certificate records.</p>'],
        ] as [$slug, $title, $content]) {
            \App\Models\Page::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                ['tenant_id' => $tenant->id, 'title' => $title, 'content' => $content, 'is_visible' => true]
            );
        }
        \App\Models\PageHero::ensureDefaults();
        \App\Models\CmsMenu::seedDefaults($tenant->id);
        $menu = \App\Models\Menu::create(['tenant_id'=>$tenant->id,'name'=>'Main Menu','location'=>'header','is_active'=>true]);
        $more = null;
        foreach ([['About','/about'],['Programs','/programs'],['Life at School','/life-at-ssss'],['Boarding','/boarding'],['Transportation','/transportation'],['Admissions','/admissions'],['Gallery','/gallery'],['More','#'],['Contact','/contact']] as $i=>[$t,$u]) {
            $item = \App\Models\MenuItem::create(['menu_id'=>$menu->id,'tenant_id'=>$tenant->id,'title'=>$t,'url'=>$u,'sort_order'=>$i]);
            if ($t === 'More') {
                $more = $item;
            }
        }
        foreach ([['News','/news'],['Events','/events'],['Testimonials','/testimonials'],['Admit Card','/admit-card'],['Exam Results','/exam-results'],['Certificates','/certificates']] as $i=>[$t,$u]) {
            \App\Models\MenuItem::create(['menu_id'=>$menu->id,'tenant_id'=>$tenant->id,'title'=>$t,'url'=>$u,'parent_id'=>$more?->id,'sort_order'=>$i]);
        }

        tenancy()->end();

        // Send welcome email to the new school admin
        $centralDomain = config('tenancy.central_domains')[0];
        $loginUrl = 'https://' . $data['subdomain'] . '.' . $centralDomain . '/login';
        try {
            Mail::to($data['admin_email'])->send(new SchoolWelcomeMail(
                schoolName:    $data['name'],
                adminName:     $data['admin_name'],
                adminEmail:    $data['admin_email'],
                adminPassword: $data['admin_password'],
                loginUrl:      $loginUrl,
            ));
        } catch (\Throwable) {
            // Mail failure should not block school creation
        }

        return redirect()->route('superadmin.schools.show', $tenant)
                         ->with('success', "School \"{$data['name']}\" created. Welcome email sent to {$data['admin_email']}.");
    }

    public function show(Tenant $tenant)
    {
        // Load tenant-scoped stats by temporarily initializing the tenant
        tenancy()->initialize($tenant);

        $tenantStats = [
            'users'       => User::where('is_delete', 0)->count(),
            'students'    => User::where('user_type', 3)->where('is_delete', 0)->count(),
            'staff'       => User::whereIn('user_type', [1, 2])->where('is_delete', 0)->count(),
            'parents'     => User::where('user_type', 4)->where('is_delete', 0)->count(),
            'news'        => \App\Models\NewsPost::count(),
            'events'      => \App\Models\Event::count(),
            'admissions'  => \App\Models\Admission::count(),
            'pending_adm' => \App\Models\Admission::pending()->count(),
            'contacts'    => \App\Models\Contact::count(),
            'teachers'    => \App\Models\TeacherWebsite::count(),
        ];

        $adminUser = $this->primaryAdmin($tenant);
        $recentAdmissions = \App\Models\Admission::latest()->take(5)->get();

        tenancy()->end();

        $addons = TenantAddon::forTenant($tenant->id)->active()->pluck('addon_slug')->toArray();

        return view('central.superadmin.schools.show', compact('tenant', 'tenantStats', 'recentAdmissions', 'adminUser', 'addons'));
    }

    /** The school's primary admin (matches the tenant email, else the first admin). */
    private function primaryAdmin(Tenant $tenant): ?User
    {
        return User::where('user_type', 1)->where('is_delete', 0)
            ->when($tenant->email, fn ($q) => $q->orderByRaw('CASE WHEN email = ? THEN 0 ELSE 1 END', [$tenant->email]))
            ->orderBy('id')
            ->first();
    }

    /** Super admin resets a school's admin password and is shown the new one once. */
    public function resetAdminPassword(Tenant $tenant)
    {
        tenancy()->initialize($tenant);

        $admin = $this->primaryAdmin($tenant);
        if (! $admin) {
            tenancy()->end();
            return back()->with('error', 'No admin account found for this school.');
        }

        $newPassword = \Illuminate\Support\Str::password(10, true, true, false, false);
        $admin->password = \Illuminate\Support\Facades\Hash::make($newPassword);
        $admin->status   = 1; // ensure the account is enabled
        $admin->save();
        if (method_exists($admin, 'tokens')) {
            $admin->tokens()->delete();
        }

        $flash = ['email' => $admin->email, 'username' => $admin->username, 'password' => $newPassword];
        tenancy()->end();

        return back()->with('admin_password', $flash);
    }

    /**
     * Free per-tenant module overrides (slug => label).
     * Super admin can grant these without charge — via TenantFeature.
     * Health and Inventory are NOT here — they are paid add-ons (AddonCatalog).
     */
    public const TOGGLEABLE_FEATURES = [
        'higher_education' => 'Higher Education (Bachelors / Masters)',
        'course_planning'  => 'Course & Lesson Planning',
        'hostel'           => 'Hostel Management',
        'library'          => 'Library Management',
        'transport'        => 'Transport / Bus Management',
    ];

    public function edit(Tenant $tenant)
    {
        $plans = Plan::where('is_active', true)->get();
        $planHasWebsite = [];
        foreach ($plans as $p) {
            $planHasWebsite[$p->slug] = in_array('website', $p->features ?? []);
        }

        // Features already granted via plan (non-editable here — managed at plan level)
        $selectedPlan = Plan::where('slug', $tenant->plan)->first();
        $planFeatures = $selectedPlan?->features ?? [];

        // Per-tenant free overrides (TenantFeature)
        $grantedFeatures = TenantFeature::where('tenant_id', $tenant->id)
            ->active()
            ->pluck('feature')
            ->toArray();

        // Paid add-on catalog + which ones are active for this tenant
        $addonCatalog  = AddonCatalog::active()->get();
        $activeAddons  = TenantAddon::forTenant($tenant->id)->active()->pluck('addon_slug')->toArray();

        return view('central.superadmin.schools.edit', compact(
            'tenant', 'plans', 'planHasWebsite', 'planFeatures', 'grantedFeatures',
            'addonCatalog', 'activeAddons'
        ));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $validAddonSlugs = AddonCatalog::pluck('slug')->implode(',');

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email'],
            'contact_number'   => ['nullable', 'string', 'max:20'],
            'district'         => ['nullable', 'string', 'max:100'],
            'logo'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'plan'             => ['required', 'string'],
            'status'           => ['required', 'in:active,suspended'],
            'website_template' => ['nullable', 'in:template_1,template_2'],
            'extra_features'   => ['nullable', 'array'],
            'extra_features.*' => ['string', 'in:' . implode(',', array_keys(self::TOGGLEABLE_FEATURES))],
            'addon_slugs'      => ['nullable', 'array'],
            'addon_slugs.*'    => ['string', 'in:' . $validAddonSlugs],
        ]);

        // Upload new logo if provided
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos', 'public');
        }

        $selectedPlan = Plan::where('slug', $data['plan'])->first();
        // Website is now an add-on (not a base plan feature), so check the school's actual
        // entitlement — its plan, an active add-on/override, or one being granted in this save.
        $hasWebsite = in_array('website', $selectedPlan?->features ?? [])
            || in_array('website', $data['addon_slugs'] ?? [])
            || in_array('website', $data['extra_features'] ?? [])
            || $tenant->hasFeature('website');
        $websiteTemplate = $hasWebsite ? ($data['website_template'] ?? 'template_1') : null;

        $updateData = [
            'name'             => $data['name'],
            'email'            => $data['email'],
            'plan'             => $data['plan'],
            'status'           => $data['status'],
            'mobile_no'        => $data['contact_number'] ?? $tenant->mobile_no,
            'city'             => $data['district'] ?? $tenant->city,
            'website_template' => $websiteTemplate,
        ];
        if ($logoPath) {
            $updateData['system_logo'] = Storage::url($logoPath);
        }

        $tenant->update($updateData);

        // Module overrides (TenantFeature) are managed in Super Admin → Module Access,
        // not on this form — so we intentionally do NOT sync/clear them here. (Only sync
        // if the field is explicitly submitted, e.g. via API.)
        if ($request->has('extra_features')) {
            $requestedFeatures = $data['extra_features'] ?? [];
            TenantFeature::where('tenant_id', $tenant->id)
                ->whereIn('feature', array_keys(self::TOGGLEABLE_FEATURES))
                ->whereNotIn('feature', $requestedFeatures)
                ->delete();
            foreach ($requestedFeatures as $feature) {
                TenantFeature::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'feature' => $feature],
                    ['granted_by' => Auth::id(), 'expires_at' => null, 'note' => 'Enabled by super admin']
                );
            }
        }

        // ── Sync paid add-ons (TenantAddon — manual grants only) ─────────────
        $requestedAddons = $data['addon_slugs'] ?? [];

        // Cancel manually granted add-ons that were unchecked
        TenantAddon::where('tenant_id', $tenant->id)
            ->where('payment_method', 'manual')
            ->whereNotIn('addon_slug', $requestedAddons)
            ->update(['status' => 'cancelled']);

        // Grant newly checked add-ons
        foreach ($requestedAddons as $addonSlug) {
            TenantAddon::updateOrCreate(
                ['tenant_id' => $tenant->id, 'addon_slug' => $addonSlug, 'payment_method' => 'manual'],
                [
                    'price_paid'  => 0,
                    'currency'    => 'NPR',
                    'starts_at'   => now(),
                    'expires_at'  => null,
                    'status'      => 'active',
                    'granted_by'  => Auth::id(),
                    'note'        => 'Manually granted by super admin',
                ]
            );
        }
        // ─────────────────────────────────────────────────────────────────────

        tenancy()->initialize($tenant);
        \App\Models\SiteSetting::set('website_template', $websiteTemplate);
        if ($logoPath) {
            \App\Models\SiteSetting::set('school_logo', Storage::url($logoPath));
        }
        \App\Models\SiteSetting::set('school_phone', $data['contact_number'] ?? '');
        \App\Models\SiteSetting::set('school_district', $data['district'] ?? '');
        tenancy()->end();

        return redirect()->route('superadmin.schools.show', $tenant)
                         ->with('success', 'School updated successfully.');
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
        $tenant->syncPrimaryDomain();

        return redirect($tenant->primaryUrl('/admin/impersonate-entry?token=' . $token));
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
        $appUrl = (string) config('app.url', 'http://' . Tenant::centralDomain());
        $base = rtrim($appUrl, '/');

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
        $this->closeExpiredImpersonationLogs();

        $query = ImpersonationLog::orderByDesc('started_at');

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

    public function closeImpersonationLog(ImpersonationLog $log)
    {
        if (is_null($log->ended_at)) {
            $endedAt = now();
            $startedAt = $log->started_at;

            $log->ended_at = $endedAt;
            $log->duration_seconds = $startedAt
                ? max(0, $endedAt->getTimestamp() - $startedAt->getTimestamp())
                : 0;
            $log->save();
        }

        return back()->with('success', 'Impersonation session marked as closed.');
    }

    private function closeExpiredImpersonationLogs(): void
    {
        $sessionLifetime = max(1, (int) config('session.lifetime', 120));
        $expiresBefore = now()->subMinutes($sessionLifetime);

        ImpersonationLog::whereNull('ended_at')
            ->where('started_at', '<', $expiresBefore)
            ->get()
            ->each(function (ImpersonationLog $log) use ($sessionLifetime) {
                $endedAt = $log->started_at?->copy()->addMinutes($sessionLifetime) ?? now();

                $log->ended_at = $endedAt;
                $log->duration_seconds = $log->started_at
                    ? max(0, $endedAt->getTimestamp() - $log->started_at->getTimestamp())
                    : 0;
                $log->save();
            });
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

        $tenant->syncPrimaryDomain();

        return redirect($tenant->primaryUrl('/admin/impersonate-entry?token=' . $token));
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
