<?php

namespace Database\Seeders;

use App\Http\Controllers\Tenant\Admin\Frontend\FrontendHomepageBlockController;
use App\Models\CmsMenu;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class WebsiteTemplateOneSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::query()->each(function (Tenant $tenant): void {
            tenancy()->initialize($tenant);

            $tenant->forceFill([
                'website_template' => $tenant->website_template ?: 'template_1',
            ])->save();

            foreach ($this->settings($tenant) as $key => $value) {
                if (SiteSetting::get($key) === null) {
                    SiteSetting::set($key, $value);
                }
            }

            foreach ($this->pages() as [$slug, $title, $content]) {
                Page::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'slug' => $slug],
                    ['tenant_id' => $tenant->id, 'title' => $title, 'content' => $content, 'is_visible' => true]
                );
            }

            PageHero::ensureDefaults();
            $this->seedHomepageBlocks($tenant);
            CmsMenu::seedDefaults($tenant->id);
            $this->seedHeaderMenu($tenant);

            tenancy()->end();
        });
    }

    private function settings(Tenant $tenant): array
    {
        return [
            'school_name' => $tenant->name,
            'cms_title' => $tenant->name,
            'school_email' => $tenant->email,
            'email' => $tenant->email,
            'cms_frontend' => 'enabled',
            'online_admission' => 'enabled',
            'admission_open' => 'true',
            'website_template' => 'template_1',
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
            'nav_style' => 'two-tier',
            'hero_style' => 'centered',
            'animation_style' => 'elegant',
            'particle_style' => 'stars',
            'section_shape' => 'clean',
            'card_style' => 'lift',
            'button_radius' => '10',
            'card_radius' => '14',
            'section_spacing' => '96',
            'footer_about_text' => config('website_footer.about_text'),
            'footer_badge_text' => config('website_footer.badge_text'),
            'footer_cta_title' => config('website_footer.cta_title'),
            'footer_cta_text' => config('website_footer.cta_text'),
            'footer_cta_label' => config('website_footer.cta_label'),
            'footer_cta_url' => config('website_footer.cta_url'),
            'footer_link_groups' => config('website_footer.link_groups'),
            'footer_highlights' => config('website_footer.highlights'),
            'footer_legal_links' => config('website_footer.legal_links'),
            'show_admit_card' => 'enabled',
            'show_exam_results' => 'enabled',
            'show_certificates' => 'enabled',
            'map_address' => '123 School Lane, Education City, Country',
            'map_embed' => '',
        ];
    }

    private function pages(): array
    {
        return [
            ['home', 'Home', ''],
            ['about', 'About Us', '<p>Share the school history, mission, vision, and values here.</p>'],
            ['programs', 'Programs', '<p>Describe academic levels, curriculum, activities, and student support.</p>'],
            ['life-at-ssss', 'Life at School', '<p>Show campus life, clubs, celebrations, routines, and student culture.</p>'],
            ['boarding', 'Boarding', '<p>Explain hostel facilities, daily routine, safety, care, and admission details.</p>'],
            ['transportation', 'Transportation', '<p>List routes, bus safety, timings, and transport registration details.</p>'],
            ['admit-card', 'Admit Card', '<p>Students can search and print admit cards using their SMS roll number, class, and exam.</p>'],
            ['exam-results', 'Exam Results', '<p>Students can view published exam results from the SMS examination records.</p>'],
            ['certificates', 'Certificates', '<p>Students can search and download available certificate records.</p>'],
        ];
    }

    private function seedHeaderMenu(Tenant $tenant): void
    {
        $menu = Menu::firstOrCreate(
            ['tenant_id' => $tenant->id, 'location' => 'header'],
            ['tenant_id' => $tenant->id, 'name' => 'Main Menu', 'location' => 'header', 'is_active' => true]
        );

        $roots = [
            ['About','/about'],
            ['Programs','/programs'],
            ['Life at School','/life-at-ssss'],
            ['Boarding','/boarding'],
            ['Transportation','/transportation'],
            ['Admissions','/admissions'],
            ['Gallery','/gallery'],
            ['More','#'],
            ['Contact','/contact'],
        ];

        $more = null;
        foreach ($roots as $i => [$title, $url]) {
            $item = MenuItem::updateOrCreate(
                ['tenant_id' => $tenant->id, 'menu_id' => $menu->id, 'url' => $url],
                ['tenant_id' => $tenant->id, 'menu_id' => $menu->id, 'title' => $title, 'url' => $url, 'parent_id' => null, 'sort_order' => $i, 'is_visible' => true, 'template_key' => 'all']
            );

            if ($title === 'More') {
                $more = $item;
            }
        }

        if ($more) {
            foreach ([['News','/news'],['Events','/events'],['Testimonials','/testimonials'],['Admit Card','/admit-card'],['Exam Results','/exam-results'],['Certificates','/certificates']] as $i => [$title, $url]) {
                MenuItem::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'menu_id' => $menu->id, 'url' => $url],
                    ['tenant_id' => $tenant->id, 'menu_id' => $menu->id, 'title' => $title, 'url' => $url, 'parent_id' => $more->id, 'sort_order' => $i, 'is_visible' => true, 'template_key' => 'all']
                );
            }
        }
    }

    private function seedHomepageBlocks(Tenant $tenant): void
    {
        foreach (FrontendHomepageBlockController::defaultBlocks() as $block) {
            PageBlock::updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'page_id' => null,
                    'type' => $block['type'],
                ],
                array_merge($block, [
                    'tenant_id' => $tenant->id,
                    'page_id' => null,
                    'sort_order' => $block['order'],
                ])
            );
        }
    }
}
