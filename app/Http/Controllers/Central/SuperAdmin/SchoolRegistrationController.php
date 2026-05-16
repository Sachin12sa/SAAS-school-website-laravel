<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\SchoolWelcomeMail;
use App\Models\CmsMenu;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\SchoolRegistration;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SchoolRegistrationController extends Controller
{
    public function index(Request $request)
    {
        $query = SchoolRegistration::latest();

        $status = $request->input('status', 'all');
        $type = $request->input('type', 'all');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($type === 'demo') {
            $query->where('request_type', 'demo');
        } elseif ($type === 'registration') {
            $query->where('request_type', 'registration');
        }

        $registrations = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => SchoolRegistration::count(),
            'pending' => SchoolRegistration::where('status', 'pending')->count(),
            'approved' => SchoolRegistration::where('status', 'approved')->count(),
            'rejected' => SchoolRegistration::where('status', 'rejected')->count(),
            'demo' => SchoolRegistration::where('request_type', 'demo')->count(),
        ];

        return view('central.superadmin.registrations.index', compact('registrations', 'stats', 'status', 'type'));
    }

    public function show(SchoolRegistration $reg)
    {
        return view('central.superadmin.registrations.show', compact('reg'));
    }

    public function approve(SchoolRegistration $reg)
    {
        abort_unless($reg->isPending(), 422, 'This registration is no longer pending.');

        // Ensure subdomain is still unique
        if (Tenant::where('subdomain', $reg->subdomain)->exists()) {
            return back()->with('error', "The subdomain \"{$reg->subdomain}\" is already in use. Cannot provision this school.");
        }

        // Create the tenant record (same logic as TenantController::store)
        $tenant = Tenant::create([
            'id' => Str::uuid(),
            'name' => $reg->school_name,
            'email' => $reg->admin_email,
            'subdomain' => $reg->subdomain,
            'plan' => $reg->plan_slug ?? 'starter',
            'status' => 'active',
            'mobile_no' => $reg->admin_phone,
            'city' => $reg->address,
        ]);

        $tenant->syncPrimaryDomain();

        tenancy()->initialize($tenant);

        // Default site settings
        foreach ([
            'school_name' => $reg->school_name,
            'cms_title' => $reg->school_name,
            'school_email' => $reg->admin_email,
            'email' => $reg->admin_email,
            'admission_open' => 'true',
            'cms_frontend' => 'disabled',
            'online_admission' => 'disabled',
            'website_template' => 'template_1',
            'school_phone' => $reg->admin_phone ?? '',
            'school_district' => '',
            'school_logo' => '',
            'primary_color' => '#0D1B2E',
            'secondary_color' => '#C9A227',
            'accent_color' => '#E2B93B',
            'surface_color' => '#FAF7F2',
            'nav_bg_color' => '#ffffff',
            'nav_text_color' => '#0D1B2E',
            'hero_bg_color' => '#060e1c',
            'hero_text_color' => '#ffffff',
            'footer_bg_color' => '#07172e',
            'footer_text_color' => '#d8d8d8',
            'display_font' => 'cormorant',
            'body_font' => 'jakarta',
            'button_radius' => '10',
            'card_radius' => '14',
            'animation_style' => 'elegant',
            'particle_style' => 'stars',
            'footer_about_text' => 'A complete school community built around excellence, care, and character.',
            'show_admit_card' => 'enabled',
            'show_exam_results' => 'enabled',
            'show_certificates' => 'enabled',
            'map_address' => '',
            'map_embed' => '',
        ] as $key => $value) {
            SiteSetting::set($key, $value);
        }

        // Admin user — password is already hashed
        User::create([
            'tenant_id' => $tenant->id,
            'name' => $reg->admin_name,
            'email' => $reg->admin_email,
            'password' => $reg->admin_password, // already bcrypt hashed
            'user_type' => 1,
        ]);

        // Default website pages + nav menu
        foreach ([
            ['home',            'Home',             ''],
            ['about',           'About Us',         '<p>Share the school history, mission, vision, and values here.</p>'],
            ['programs',        'Programs',         '<p>Describe academic levels, curriculum, activities, and student support.</p>'],
            ['life-at-ssss',    'Life at School',   '<p>Show campus life, clubs, celebrations, routines, and student culture.</p>'],
            ['boarding',        'Boarding',         '<p>Explain hostel facilities, daily routine, safety, care, and admission details.</p>'],
            ['transportation',  'Transportation',   '<p>List routes, bus safety, timings, and transport registration details.</p>'],
            ['admit-card',      'Admit Card',       '<p>Students can search and print admit cards using their SMS roll number, class, and exam.</p>'],
            ['exam-results',    'Exam Results',     '<p>Students can view published exam results from the SMS examination records.</p>'],
            ['certificates',    'Certificates',     '<p>Students can search and download available certificate records.</p>'],
        ] as [$slug, $title, $content]) {
            Page::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                ['tenant_id' => $tenant->id, 'title' => $title, 'content' => $content, 'is_visible' => true]
            );
        }

        PageHero::ensureDefaults();
        CmsMenu::seedDefaults($tenant->id);

        $menu = Menu::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Menu',
            'location' => 'header',
            'is_active' => true,
        ]);

        $more = null;
        foreach ([
            ['About', '/about'], ['Programs', '/programs'], ['Life at School', '/life-at-ssss'],
            ['Boarding', '/boarding'], ['Transportation', '/transportation'],
            ['Admissions', '/admissions'], ['Gallery', '/gallery'], ['More', '#'], ['Contact', '/contact'],
        ] as $i => [$t, $u]) {
            $item = MenuItem::create([
                'menu_id' => $menu->id,
                'tenant_id' => $tenant->id,
                'title' => $t,
                'url' => $u,
                'sort_order' => $i,
            ]);
            if ($t === 'More') {
                $more = $item;
            }
        }

        foreach ([
            ['News', '/news'], ['Events', '/events'], ['Testimonials', '/testimonials'],
            ['Admit Card', '/admit-card'], ['Exam Results', '/exam-results'], ['Certificates', '/certificates'],
        ] as $i => [$t, $u]) {
            MenuItem::create([
                'menu_id' => $menu->id,
                'tenant_id' => $tenant->id,
                'title' => $t,
                'url' => $u,
                'parent_id' => $more?->id,
                'sort_order' => $i,
            ]);
        }

        tenancy()->end();

        // Mark registration as approved
        $reg->update([
            'status' => 'approved',
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        // Send welcome email
        $centralDomain = config('tenancy.central_domains')[0];
        $loginUrl = 'https://'.$reg->subdomain.'.'.$centralDomain.'/admin/login';

        try {
            Mail::to($reg->admin_email)->send(new SchoolWelcomeMail(
                schoolName: $reg->school_name,
                adminName: $reg->admin_name,
                adminEmail: $reg->admin_email,
                adminPassword: '(the password you set during registration)',
                loginUrl: $loginUrl,
            ));
        } catch (\Throwable) {
            // Mail failure should not block school provisioning
        }

        return redirect()->route('superadmin.registrations.index')
            ->with('success', "School \"{$reg->school_name}\" has been provisioned and welcome email sent to {$reg->admin_email}.");
    }

    public function reject(Request $request, SchoolRegistration $reg)
    {
        abort_unless($reg->isPending(), 422, 'This registration is no longer pending.');

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $reg->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
        ]);

        // Send rejection email
        try {
            Mail::raw(
                "Dear {$reg->admin_name},\n\nThank you for your interest in VidyaSetu.\n\nUnfortunately, we were unable to approve your registration request for {$reg->school_name} at this time.\n\nReason: {$data['rejection_reason']}\n\nIf you have questions or would like to re-apply, please contact us.\n\nBest regards,\nThe VidyaSetu Team",
                function ($message) use ($reg) {
                    $message->to($reg->admin_email, $reg->admin_name)
                        ->subject('VidyaSetu — Registration request update');
                }
            );
        } catch (\Throwable) {
            // Mail failure should not block rejection
        }

        return redirect()->route('superadmin.registrations.index')
            ->with('success', "Registration from \"{$reg->school_name}\" has been rejected and the applicant notified.");
    }
}
