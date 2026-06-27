<?php

namespace Tests\Feature\Website;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The 3 Template-1 navbars (classic / centered / modern) all render from one
 * source of truth in nav.blade.php, so every design must show the same pages,
 * never duplicate a link, and hide whatever the school disables in Settings.
 */
class NavConsistencyTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private const VARIANTS = ['classic', 'centered', 'modern'];

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        URL::defaults(['subdomain' => $this->tenant->subdomain]);
        $this->buildMenu();
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function buildMenu(): void
    {
        $menu = Menu::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Main Menu',
            'location'  => 'header',
            'is_active' => true,
        ]);

        $items = [
            ['Home',           '/'],            // dropped — Home has its own link
            ['About',          '/about'],
            ['Life at School', '/campus-life'],
            ['Life at School', '/campus-life'], // duplicate label — must collapse
            ['Boarding',       '/boarding'],
            ['Admissions',     '/admissions'],
            ['Calendar',       '/calendar'],    // dropped — the Calendar control covers it
            ['School App',     '/app'],         // dropped — replaced by Login
            ['FAQs',           '/faq'],
            ['Testimonials',   '/testimonials'],
            ['Contact Us',     '/contact'],     // same /contact path as the built-in "Contact"
        ];

        foreach ($items as $i => [$title, $url]) {
            MenuItem::create([
                'tenant_id'    => $this->tenant->id,
                'menu_id'      => $menu->id,
                'title'        => $title,
                'url'          => $url,
                'target'       => '_self',
                'sort_order'   => $i + 1,
                'is_visible'   => true,
                'template_key' => 'all',
            ]);
        }
    }

    private function renderNav(string $variant): string
    {
        SiteSetting::set('nav_variant', $variant);

        $settings = SiteSetting::pluck('value', 'key')->toArray();
        $mainMenu = Menu::with([
            'items'          => fn ($q) => $q->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order'),
            'items.children' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'),
        ])->where('location', 'header')->where('is_active', true)->first();

        return view('tenant.website.templates.website.partials.nav', compact('settings', 'mainMenu'))->render();
    }

    public function test_portal_is_reachable_in_every_navbar_when_enabled(): void
    {
        foreach (self::VARIANTS as $variant) {
            $html = $this->renderNav($variant);
            $this->assertStringContainsString(route('admit-card'), $html, "[$variant] missing Admit Card");
            $this->assertStringContainsString(route('exam-results'), $html, "[$variant] missing Exam Results");
            $this->assertStringContainsString(route('certificates'), $html, "[$variant] missing Certificates");
        }
    }

    public function test_disabling_a_portal_section_hides_it_in_every_navbar(): void
    {
        SiteSetting::set('show_admit_card', 'disabled');
        SiteSetting::set('show_exam_results', 'disabled');
        SiteSetting::set('show_certificates', 'disabled');

        foreach (self::VARIANTS as $variant) {
            $html = $this->renderNav($variant);
            $this->assertStringNotContainsString(route('admit-card'), $html, "[$variant] still shows Admit Card when disabled");
            $this->assertStringNotContainsString(route('exam-results'), $html, "[$variant] still shows Exam Results when disabled");
            $this->assertStringNotContainsString(route('certificates'), $html, "[$variant] still shows Certificates when disabled");
        }
    }

    public function test_no_link_is_duplicated_or_wrongly_kept(): void
    {
        foreach (self::VARIANTS as $variant) {
            $html = $this->renderNav($variant);

            // The duplicate "Life at School" collapses → it renders once on desktop + once in
            // the mobile drawer = 2, never 4.
            $this->assertSame(2, substr_count($html, 'Life at School'), "[$variant] duplicated 'Life at School'");

            // "Calendar" menu item is dropped in favour of the Calendar dropdown control.
            $this->assertStringNotContainsString('href="/calendar"', $html, "[$variant] kept a duplicate Calendar menu link");

            // "School App" is replaced by the Login button.
            $this->assertStringNotContainsString('School App', $html, "[$variant] still shows School App");

            // Path de-dup: the menu's "Contact Us" stays; the built-in absolute "Contact" is not re-added.
            $this->assertStringContainsString('Contact Us', $html, "[$variant] lost the Contact link");
            $this->assertStringNotContainsString(route('contact'), $html, "[$variant] re-added a duplicate Contact link");
        }
    }
}
