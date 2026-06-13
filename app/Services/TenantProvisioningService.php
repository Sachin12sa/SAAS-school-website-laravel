<?php

namespace App\Services;

use App\Models\CmsMenu;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Provisions a brand-new tenant (school) and seeds all the default
 * tenant-scoped data a fresh school needs to start using the system:
 * site settings, default CMS pages, the public navigation menu, and
 * the first school-admin user.
 *
 * This is the single source of truth for "what does a new school get
 * by default" — used by:
 *  - TenantController::store()                — super admin creates a school directly
 *  - SchoolRegistrationController::approve()  — a self-service registration is approved
 *
 * Keeping this in one place means both paths can never drift apart.
 */
class TenantProvisioningService
{
    /**
     * Create the tenant record, register its primary domain, and seed all
     * default tenant-scoped data.
     *
     * @param  array{
     *     name: string,
     *     email: string,
     *     subdomain: string,
     *     plan: string,
     *     mobile_no?: string|null,
     *     city?: string|null,
     *     system_logo?: string|null,
     *     school_logo?: string,
     *     website_template?: string|null,
     *     map_address?: string,
     *     admin_name: string,
     *     admin_email: string,
     *     admin_password: string,
     * }  $data  'admin_password' must already be hashed (Hash::make() or a
     *           pre-hashed value) — the User model's 'hashed' cast will not
     *           double-hash an already-hashed value.
     */
    public function provision(array $data): Tenant
    {
        $plan            = Plan::where('slug', $data['plan'])->first();
        $planHasWebsite  = in_array('website', $plan?->features ?? []);
        $websiteTemplate = $planHasWebsite ? ($data['website_template'] ?? 'template_1') : null;

        // Single-DB tenancy → every write below is on the default connection,
        // so one transaction makes provisioning all-or-nothing. Without this,
        // a failure after Tenant::create() (e.g. a duplicate admin email) left
        // an orphaned tenant + domain behind and blocked re-approval.
        return DB::transaction(function () use ($data, $websiteTemplate) {
            // A school admin's email must be unique system-wide so landing-page
            // login can route them to the right school. Guard here so neither
            // approval nor direct super-admin creation can mint a duplicate.
            $adminEmailTaken = User::withoutGlobalScope('tenant')
                ->where('user_type', 1)
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['admin_email'])])
                ->exists();

            if ($adminEmailTaken) {
                throw new \RuntimeException("A school admin with the email {$data['admin_email']} already exists.");
            }

            $tenant = Tenant::create([
                'id'               => (string) Str::uuid(),
                'name'             => $data['name'],
                'email'            => $data['email'],
                'subdomain'        => $data['subdomain'],
                'plan'             => $data['plan'],
                'status'           => 'active',
                'mobile_no'        => $data['mobile_no'] ?? null,
                'city'             => $data['city'] ?? null,
                'system_logo'      => $data['system_logo'] ?? null,
                'website_template' => $websiteTemplate,
            ]);

            $tenant->syncPrimaryDomain();

            tenancy()->initialize($tenant);

            try {
                $this->seedSiteSettings($tenant, $data, $websiteTemplate);
                $this->seedAdminUser($tenant, $data);
                $this->seedDefaultPages($tenant);
                $this->seedNavigation($tenant);
            } finally {
                tenancy()->end();
            }

            return $tenant;
        });
    }

    /**
     * Build the absolute URL for the school admin's login page on its
     * primary subdomain — used in welcome / approval emails.
     */
    public function loginUrl(Tenant $tenant): string
    {
        // /login is the canonical tenant login page (/admin/login 301s to it)
        return 'https://' . $tenant->subdomain . '.' . Tenant::centralDomain() . '/login';
    }

    private function seedSiteSettings(Tenant $tenant, array $data, ?string $websiteTemplate): void
    {
        foreach ([
            'school_name'       => $data['name'],
            'cms_title'         => $data['name'],
            'school_email'      => $data['email'],
            'email'             => $data['email'],
            'admission_open'    => 'true',
            'cms_frontend'      => 'disabled',
            'online_admission'  => 'disabled',
            'website_template'  => $websiteTemplate ?? 'template_1',
            'school_phone'      => $data['mobile_no'] ?? '',
            'school_district'   => $data['city'] ?? '',
            'school_logo'       => $data['school_logo'] ?? '',
            'primary_color'     => '#0D1B2E',
            'secondary_color'   => '#C9A227',
            'accent_color'      => '#E2B93B',
            'surface_color'     => '#FAF7F2',
            'nav_bg_color'      => '#ffffff',
            'nav_text_color'    => '#0D1B2E',
            'hero_bg_color'     => '#060e1c',
            'hero_text_color'   => '#ffffff',
            'footer_bg_color'   => '#07172e',
            'footer_text_color' => '#d8d8d8',
            'display_font'      => 'cormorant',
            'body_font'         => 'jakarta',
            'button_radius'     => '10',
            'card_radius'       => '14',
            'animation_style'   => 'elegant',
            'particle_style'    => 'stars',
            'footer_about_text' => 'A complete school community built around excellence, care, and character.',
            'show_admit_card'   => 'enabled',
            'show_exam_results' => 'enabled',
            'show_certificates' => 'enabled',
            'map_address'       => $data['map_address'] ?? '123 School Lane, Education City, Country',
            'map_embed'         => '',
        ] as $key => $value) {
            SiteSetting::set($key, $value);
        }
    }

    private function seedAdminUser(Tenant $tenant, array $data): void
    {
        User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['admin_name'],
            'email'     => $data['admin_email'],
            'password'  => $data['admin_password'],
            'user_type' => 1,
        ]);
    }

    private function seedDefaultPages(Tenant $tenant): void
    {
        foreach ([
            ['home',           'Home',           ''],
            ['about',          'About Us',       '<p>Share the school history, mission, vision, and values here.</p>'],
            ['programs',       'Programs',       '<p>Describe academic levels, curriculum, activities, and student support.</p>'],
            ['life-at-ssss',   'Life at School', '<p>Show campus life, clubs, celebrations, routines, and student culture.</p>'],
            ['boarding',       'Boarding',       '<p>Explain hostel facilities, daily routine, safety, care, and admission details.</p>'],
            ['transportation', 'Transportation', '<p>List routes, bus safety, timings, and transport registration details.</p>'],
            ['admit-card',     'Admit Card',     '<p>Students can search and print admit cards using their SMS roll number, class, and exam.</p>'],
            ['exam-results',   'Exam Results',   '<p>Students can view published exam results from the SMS examination records.</p>'],
            ['certificates',   'Certificates',   '<p>Students can search and download available certificate records.</p>'],
        ] as [$slug, $title, $content]) {
            Page::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                ['tenant_id' => $tenant->id, 'title' => $title, 'content' => $content, 'is_visible' => true]
            );
        }

        PageHero::ensureDefaults();
        CmsMenu::seedDefaults($tenant->id);
    }

    private function seedNavigation(Tenant $tenant): void
    {
        $menu = Menu::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Main Menu',
            'location'  => 'header',
            'is_active' => true,
        ]);

        $more = null;

        foreach ([
            ['About', '/about'], ['Programs', '/programs'], ['Life at School', '/life-at-ssss'],
            ['Boarding', '/boarding'], ['Transportation', '/transportation'],
            ['Admissions', '/admissions'], ['Gallery', '/gallery'], ['More', '#'], ['Contact', '/contact'],
        ] as $i => [$title, $url]) {
            $item = MenuItem::create([
                'menu_id'    => $menu->id,
                'tenant_id'  => $tenant->id,
                'title'      => $title,
                'url'        => $url,
                'sort_order' => $i,
            ]);

            if ($title === 'More') {
                $more = $item;
            }
        }

        foreach ([
            ['News', '/news'], ['Events', '/events'], ['Testimonials', '/testimonials'],
            ['Admit Card', '/admit-card'], ['Exam Results', '/exam-results'], ['Certificates', '/certificates'],
        ] as $i => [$title, $url]) {
            MenuItem::create([
                'menu_id'    => $menu->id,
                'tenant_id'  => $tenant->id,
                'title'      => $title,
                'url'        => $url,
                'parent_id'  => $more?->id,
                'sort_order' => $i,
            ]);
        }
    }
}
