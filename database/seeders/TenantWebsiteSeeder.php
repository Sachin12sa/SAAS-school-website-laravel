<?php

namespace Database\Seeders;

use App\Models\CmsGallery;
use App\Models\CmsGalleryCategory;
use App\Models\CmsGalleryImage;
use App\Models\CmsMenu;
use App\Models\CmsPageSection;
use App\Models\CmsPartner;
use App\Models\CmsProgram;
use App\Models\Event;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Models\TeacherWebsite;
use App\Models\Tenant;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TenantWebsiteSeeder extends Seeder
{
    private const TEMPLATE = 'template_1';

    public function run(): void
    {
        $tenants = $this->tenants();

        if ($tenants->isEmpty()) {
            $tenants = collect([$this->createDemoTenant()]);
        }

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            $this->seedTenant($tenant);

            tenancy()->end();
        }

        $this->command?->info('Website dummy content seeded for '.$tenants->count().' tenant(s).');
    }

    private function tenants()
    {
        $target = env('WEBSITE_SEED_TENANT') ?: env('SEED_SUBDOMAIN');

        return Tenant::query()
            ->when($target, function ($query) use ($target) {
                $query->where('id', $target)
                    ->orWhere('subdomain', $target)
                    ->orWhere('name', 'like', '%'.$target.'%');
            })
            ->get();
    }

    private function createDemoTenant(): Tenant
    {
        $tenant = Tenant::firstOrCreate(
            ['subdomain' => 'himalayan-scholars'],
            [
                'name' => 'Himalayan Scholars Academy',
                'email' => 'admin@himalayanscholars.test',
                'plan' => 'lite',
                'status' => 'active',
                'website_template' => self::TEMPLATE,
            ]
        );

        $tenant->syncPrimaryDomain();

        tenancy()->initialize($tenant);

        User::firstOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'admin@himalayanscholars.test'],
            [
                'name' => 'School Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'user_type' => 1,
                'status' => 1,
                'is_delete' => 0,
            ]
        );

        tenancy()->end();

        return $tenant->fresh();
    }

    private function seedTenant(Tenant $tenant): void
    {
        $tenant->forceFill([
            'website_template' => $tenant->website_template ?: self::TEMPLATE,
            'plan' => $tenant->plan ?: 'lite',
            'status' => $tenant->status ?: 'active',
        ])->save();

        $assets = $this->assets($tenant);

        $this->settings($tenant, $assets);
        $this->pages($tenant, $assets);
        $this->heroes($tenant, $assets);
        $this->pageSections($tenant, $assets);
        $this->homeBlocks($tenant, $assets);
        $this->pageBlocks($tenant, $assets);
        $this->academicPrograms($tenant, $assets);
        $this->navigation($tenant);
        $this->teachers($tenant, $assets);
        $this->editorial($tenant, $assets);
        $this->gallery($tenant, $assets);

        CmsMenu::seedDefaults($tenant->id);
    }

    private function settings(Tenant $tenant, array $assets): void
    {
        foreach ([
            'school_name' => $tenant->name ?: 'Himalayan Scholars Academy',
            'cms_title' => $tenant->name ?: 'Himalayan Scholars Academy',
            'school_tagline' => 'Learning with character, courage, and care',
            'meta_description' => 'A complete school website with admissions, academics, campus life, news, events, gallery, student services, and parent-ready information.',
            'school_email' => $tenant->email ?: 'info@school.test',
            'email' => $tenant->email ?: 'info@school.test',
            'school_phone' => '+977 1 555 0135',
            'mobile_no' => '+977 9800000000',
            'address' => 'Knowledge Marg, Kathmandu, Nepal',
            'working_hours' => 'Sunday to Friday, 8:00 AM - 4:30 PM',
            'cms_frontend' => 'enabled',
            'online_admission' => 'enabled',
            'admission_open' => 'true',
            'website_template' => $tenant->website_template ?: self::TEMPLATE,
            'primary_color' => '#0F2D3A',
            'secondary_color' => '#D6A63A',
            'accent_color' => '#2A9D8F',
            'surface_color' => '#F7F8F3',
            'nav_bg_color' => '#FFFFFF',
            'nav_text_color' => '#0F2D3A',
            'hero_bg_color' => '#0B1F2A',
            'hero_text_color' => '#FFFFFF',
            'footer_bg_color' => '#081B24',
            'footer_text_color' => '#E8EEE9',
            'display_font' => 'cormorant',
            'body_font' => 'jakarta',
            'nav_style' => 'two-tier',
            'hero_style' => 'centered',
            'animation_style' => 'elegant',
            'particle_style' => 'stars',
            'section_shape' => 'clean',
            'card_style' => 'lift',
            'button_radius' => '12',
            'card_radius' => '18',
            'section_spacing' => '96',
            'show_admit_card' => 'enabled',
            'show_exam_results' => 'enabled',
            'show_certificates' => 'enabled',
            'admission_intro' => 'Apply online in a few guided steps. Each application reaches the school admissions desk for review and follow-up.',
            'admission_success_message' => 'Thank you. Your application has been received, and our admissions team will contact you shortly.',
            'admission_class_options' => 'Nursery|LKG|UKG|Grade 1|Grade 2|Grade 3|Grade 4|Grade 5|Grade 6|Grade 7|Grade 8|Grade 9|Grade 10|Grade 11|Grade 12',
            'footer_about_text' => 'A future-ready school community where strong academics, student wellbeing, and clear family communication work together.',
            'footer_badge_text' => 'Complete School Website',
            'footer_cta_title' => 'Start your child\'s journey with confidence',
            'footer_cta_text' => 'Explore the campus, meet the community, and apply online when your family is ready.',
            'footer_cta_label' => 'Apply Online',
            'footer_cta_url' => '/admissions',
            'map_address' => 'Knowledge Marg, Kathmandu, Nepal',
            'map_embed' => '',
            'default_banner_photo' => $assets['campus'],
            'facebook_url' => 'https://www.facebook.com/',
            'instagram_url' => 'https://www.instagram.com/shiksha__sadan/',
            'youtube_url' => 'https://www.youtube.com/',
            'linkedin_url' => 'https://www.linkedin.com/',
        ] as $key => $value) {
            SiteSetting::set($key, $value);
        }
    }

    private function pages(Tenant $tenant, array $assets): void
    {
        foreach ($this->pageCopy() as $slug => $page) {
            Page::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                [
                    'tenant_id' => $tenant->id,
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'meta_title' => $page['title'].' | '.($tenant->name ?: 'Our School'),
                    'meta_description' => $page['description'],
                    'meta_image' => $assets[$page['asset']] ?? $assets['campus'],
                    'is_visible' => true,
                ]
            );
        }
    }

    private function heroes(Tenant $tenant, array $assets): void
    {
        foreach ($this->heroCopy() as $slug => $hero) {
            PageHero::updateOrCreate(
                ['tenant_id' => $tenant->id, 'page_slug' => $slug],
                [
                    'tenant_id' => $tenant->id,
                    'page_slug' => $slug,
                    'page_label' => $hero['label'],
                    'badge_text' => $hero['badge'],
                    'heading' => $hero['heading'],
                    'subheading' => $hero['subheading'],
                    'primary_button_text' => $hero['primary'][0] ?? null,
                    'primary_button_url' => $hero['primary'][1] ?? null,
                    'secondary_button_text' => $hero['secondary'][0] ?? null,
                    'secondary_button_url' => $hero['secondary'][1] ?? null,
                    'bg_image_path' => $assets[$hero['asset']] ?? $assets['campus'],
                    'bg_image_opacity' => $slug === 'home' ? 0.42 : 0.28,
                    'bg_overlay_style' => 'dark',
                    'badge_style' => 'gold',
                    'template_style' => 'classic',
                    'animation_style' => 'reveal',
                    'min_height' => $slug === 'home' ? '92vh' : '58vh',
                    'text_align' => 'center',
                    'show_rings' => true,
                    'stats' => $slug === 'home' ? [
                        ['value' => '1,200+', 'label' => 'Students'],
                        ['value' => '80+', 'label' => 'Educators'],
                        ['value' => '28', 'label' => 'Years'],
                    ] : null,
                    'meta_title' => $hero['heading'],
                    'meta_description' => $hero['subheading'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function pageSections(Tenant $tenant, array $assets): void
    {
        CmsPageSection::saveSection($tenant->id, 'home', 'options', [
            'page_title' => $tenant->name,
            'meta_description' => SiteSetting::get('meta_description'),
            'banner_photo' => $assets['home'],
        ]);

        CmsPageSection::saveSection($tenant->id, 'home', 'welcome_message', [
            'title' => 'A school where every child is known by name',
            'subtitle' => 'Confident learning, warm guidance, and clear parent communication from the first visit.',
            'photo' => $assets['students'],
        ]);

        CmsPageSection::saveSection($tenant->id, 'home', 'statistics', [
            'students' => '1,200+',
            'teachers' => '80+',
            'years' => '28',
            'programmes' => '6',
        ]);

        CmsPageSection::saveSection($tenant->id, 'home', 'cta', [
            'cta_title' => 'Admissions are open for the new academic year',
            'cta_text' => 'Book a campus visit, speak with our admissions team, or submit the online application today.',
            'button_text' => 'Apply Online',
            'button_url' => '/admissions',
        ]);

        CmsPageSection::saveSection($tenant->id, 'about', 'about', [
            'title' => 'Our Story',
            'description' => 'We combine academic excellence with careful mentoring so students grow in knowledge, confidence, discipline, and kindness.',
            'photo' => $assets['about'],
            'who_we_are_title' => 'A school built around trust',
            'who_we_are_content' => 'Families choose us for our balanced approach: strong classroom teaching, visible values, responsible technology, safe routines, and a culture where every learner is encouraged to participate.',
            'mission_title' => 'Our Mission',
            'mission_text' => 'To prepare thoughtful, capable, and compassionate learners who can serve their community with courage and humility.',
            'vision_title' => 'Our Vision',
            'vision_text' => 'To be a school where academic strength, human values, and modern systems make education feel purposeful and personal.',
            'values_title' => 'Our Values',
            'values_text' => 'Respect, curiosity, integrity, resilience, service, and joyful effort.',
        ]);

        CmsPageSection::saveSection($tenant->id, 'admission', 'admission', [
            'title' => 'Online Admission',
            'description' => 'Share your child\'s details online. Our team reviews each application carefully and guides the next step.',
            'photo' => $assets['admissions'],
        ]);

        CmsPageSection::saveSection($tenant->id, 'contact', 'contact', [
            'box_title' => 'Talk to our admissions team',
            'box_description' => 'Visit the campus, request a call, or send a message. We will help you choose the right starting point.',
            'box_photo' => $assets['contact'],
            'form_title' => 'Send us a message',
            'submit_button_text' => 'Send Enquiry',
        ]);

        foreach (array_keys($this->heroCopy()) as $slug) {
            CmsPageSection::saveSection($tenant->id, $slug, 'options', [
                'page_title' => Str::headline($slug),
                'meta_description' => 'Explore '.Str::headline($slug).' at '.($tenant->name ?: 'our school').'.',
                'banner_photo' => $assets[$this->assetKeyForSlug($slug)] ?? $assets['campus'],
            ]);
        }
    }

    private function homeBlocks(Tenant $tenant, array $assets): void
    {
        PageBlock::homepage()
            ->where('settings->seeded_by', 'TenantWebsiteSeeder')
            ->delete();

        $this->pointHomepageProgramsToAcademics($tenant);

        $blocks = [
            ['stats', 1, 'School at a Glance', 'Proof in numbers', null, null, null, null, [
                'students' => '1,200+', 'teachers' => '80+', 'years' => '28', 'programmes' => '6',
            ], ['background' => 'navy']],
            ['about_intro', 2, 'A caring campus with high expectations', 'Why families choose us', '<p>Our school balances academic focus with warmth, guidance, creativity, and student wellbeing. Every family receives clear communication, every child receives attentive support, and every classroom has a purpose.</p>', $assets['about'], 'Read Our Story', '/about', ['badge' => 'About Us'], ['background' => 'white']],
            ['programs', 3, 'Academics at SSSS School & College', 'Programs', null, null, 'Explore Academics', '/academics', [
                'items' => [
                    ['title' => 'Primary Level', 'badge' => 'Grades 1 - 5', 'description' => 'Foundation skills, creativity, confidence, discipline, values, and joyful learning.', 'url' => '/academics/primary-level', 'image' => Storage::disk('public')->url($assets['program_primary'])],
                    ['title' => 'Middle School', 'badge' => 'Grades 6 - 8', 'description' => 'Deeper subject learning, teamwork, communication, and responsibility.', 'url' => '/academics/middle-school', 'image' => Storage::disk('public')->url($assets['program_middle'])],
                    ['title' => 'Secondary Level', 'badge' => 'Grades 9 - 10', 'description' => 'SEE preparation, subject mastery, leadership, and confident study habits.', 'url' => '/academics/secondary-level', 'image' => Storage::disk('public')->url($assets['program_secondary'])],
                    ['title' => '+2 Science', 'badge' => 'Grades 11 - 12', 'description' => 'Science, laboratory work, entrance preparation, and research thinking.', 'url' => '/academics/plus-2-science', 'image' => Storage::disk('public')->url($assets['program_science'])],
                    ['title' => '+2 Management', 'badge' => 'Grades 11 - 12', 'description' => 'Business, accounting, communication, entrepreneurship, and leadership.', 'url' => '/academics/plus-2-management', 'image' => Storage::disk('public')->url($assets['program_management'])],
                ],
            ], ['background' => 'cream']],
            ['cards', 4, 'What makes the experience complete', 'Student Journey', null, null, null, null, [
                'items' => [
                    ['title' => 'Connected Admissions', 'description' => 'Parents can apply online and the school team can review applications from the admin panel.'],
                    ['title' => 'Visible Progress', 'description' => 'News, events, galleries, results, and student services help families stay connected.'],
                    ['title' => 'Editable Website', 'description' => 'Every seeded section can be updated later from the website management screens.'],
                ],
            ], ['background' => 'white']],
            ['gallery_preview', 5, 'Campus life in pictures', 'Gallery', null, $assets['gallery'], 'View Gallery', '/gallery', [], ['background' => 'white']],
            ['news_feed', 6, 'Latest News and Updates', 'Communication', null, null, 'View News', '/news', ['limit' => 3], ['background' => 'cream']],
            ['events_feed', 7, 'Upcoming Events', 'Calendar', null, null, 'View Events', '/events', ['limit' => 3], ['background' => 'white']],
            ['testimonial_slider', 8, 'What families say', 'Trust', null, null, null, null, ['limit' => 3], ['background' => 'white']],
            ['social_embed', 9, 'Stay Connected - Follow Life at SSSS', 'On Social Media', '<p>See school updates, campus moments, announcements, and student life highlights.</p>', null, null, null, [
                'links' => [
                    ['label' => 'f', 'name' => 'Facebook', 'url' => 'https://www.facebook.com/'],
                    ['label' => 'ig', 'name' => 'Instagram', 'url' => 'https://www.instagram.com/shiksha__sadan/'],
                    ['label' => 'yt', 'name' => 'YouTube', 'url' => 'https://www.youtube.com/'],
                    ['label' => 'in', 'name' => 'LinkedIn', 'url' => 'https://www.linkedin.com/'],
                    ['label' => 'tt', 'name' => 'TikTok', 'url' => 'https://www.tiktok.com/'],
                ],
                'embed' => [
                    'type' => 'instagram',
                    'title' => 'Field Visit',
                    'handle' => 'shiksha__sadan',
                    'followers' => '601 followers',
                    'permalink' => 'https://www.instagram.com/shiksha__sadan/',
                    'url' => 'https://www.instagram.com/shiksha__sadan/',
                ],
                'cards' => [
                    ['title' => 'SEE Graduates 2082', 'url' => 'https://www.instagram.com/shiksha__sadan/'],
                    ['title' => 'Field Visit', 'url' => 'https://www.instagram.com/shiksha__sadan/', 'featured' => true],
                    ['title' => 'Value Education', 'url' => 'https://www.instagram.com/shiksha__sadan/'],
                ],
            ], ['background' => 'white']],
            ['values', 10, 'Values that shape daily life', 'Our Culture', null, null, null, null, [
                'items' => [
                    ['title' => 'Respect', 'description' => 'We listen, include, and treat every person with dignity.'],
                    ['title' => 'Curiosity', 'description' => 'We ask better questions and learn with open minds.'],
                    ['title' => 'Integrity', 'description' => 'We do the right thing, even when no one is watching.'],
                    ['title' => 'Service', 'description' => 'We use our strengths to help others.'],
                ],
            ], ['background' => 'cream']],
            ['faq_feed', 11, 'Questions parents often ask', 'FAQ', null, null, 'Read FAQs', '/faq', ['limit' => 6], ['background' => 'white']],
            ['cta_banner', 12, 'Ready to visit the campus?', 'Admissions are open. Meet our team and see how the school feels in person.', null, null, 'Apply Online', '/admissions', [], ['background' => 'navy']],
        ];

        foreach ($blocks as $block) {
            $this->upsertBlock($tenant, null, ...$block);
        }
    }

    private function pointHomepageProgramsToAcademics(Tenant $tenant): void
    {
        PageBlock::homepage()
            ->where('type', 'programs')
            ->get()
            ->each(function (PageBlock $block): void {
                $extra = $block->extra ?? [];

                if (! empty($extra['items']) && is_array($extra['items'])) {
                    foreach ($extra['items'] as &$item) {
                        if (($item['url'] ?? null) === '/programs') {
                            $item['url'] = '/academics';
                        }
                    }
                    unset($item);
                }

                $block->forceFill([
                    'button_url' => $block->button_url === '/programs' ? '/academics' : $block->button_url,
                    'extra' => $extra,
                ])->save();
            });
    }

    private function pageBlocks(Tenant $tenant, array $assets): void
    {
        $blocks = [
            'about' => [
                ['about_intro', 'A story of care, clarity, and ambition', 'Who We Are', '<p>We are a learning community where children are challenged without being rushed, supported without being limited, and celebrated for the effort behind their growth.</p>', $assets['about'], null, null, ['badge' => 'Our Story']],
                ['values', 'Values we practice every day', 'Culture', null, null, null, null, ['items' => [
                    ['title' => 'Respect', 'description' => 'Healthy relationships begin with dignity.'],
                    ['title' => 'Discipline', 'description' => 'Good habits help students do difficult things well.'],
                    ['title' => 'Compassion', 'description' => 'Achievement matters most when it keeps people kind.'],
                    ['title' => 'Excellence', 'description' => 'We teach students to improve with patience and purpose.'],
                ]]],
                ['timeline', 'Our journey', 'Milestones', null, null, null, null, ['timeline' => [
                    ['year' => '1998', 'title' => 'Founded', 'text' => 'Opened with a small team and a clear promise to families.'],
                    ['year' => '2008', 'title' => 'Expanded', 'text' => 'Added modern labs, library spaces, and student clubs.'],
                    ['year' => '2020', 'title' => 'Digital Systems', 'text' => 'Strengthened communication, records, and online services.'],
                    ['year' => 'Today', 'title' => 'Future Ready', 'text' => 'Continues to blend values, academics, and smart operations.'],
                ]]],
            ],
            'programs' => [
                ['cards', 'Programs designed around growth', 'Academic Pathways', null, null, null, null, ['items' => [
                    ['title' => 'Early Childhood', 'badge' => 'Nursery - UKG', 'description' => 'Language, motor skills, number sense, play, music, and social confidence.'],
                    ['title' => 'Primary Level', 'badge' => 'Grades 1 - 5', 'description' => 'Strong foundations with projects, reading culture, art, sports, and life skills.'],
                    ['title' => 'Secondary Level', 'badge' => 'Grades 6 - 10', 'description' => 'Concept mastery, leadership, examination habits, clubs, and guided mentoring.'],
                    ['title' => 'Senior Secondary', 'badge' => 'Grades 11 - 12', 'description' => 'Focused pathways, career conversations, independent study, and future readiness.'],
                ]]],
                ['comparison', 'Balanced learning, not only textbooks', 'Whole Child Development', '<p>Every program connects academic progress with wellbeing, creativity, physical activity, and family communication.</p>', null, null, null, ['items' => [
                    ['title' => 'Classroom Learning', 'basic' => 'Structured lessons', 'premium' => 'Projects, feedback, and support'],
                    ['title' => 'Student Care', 'basic' => 'Attendance follow-up', 'premium' => 'Mentoring and wellbeing routines'],
                    ['title' => 'Parent Updates', 'basic' => 'Notices', 'premium' => 'News, events, results, and service pages'],
                ]], ['columns' => ['Area', 'Foundation', 'Our Approach']]],
            ],
            'life-at-ssss' => [
                ['cards', 'Life beyond the timetable', 'Campus Life', null, null, null, null, ['items' => [
                    ['title' => 'Clubs and Houses', 'description' => 'Students discover leadership through arts, debate, service, STEM, sports, and house events.'],
                    ['title' => 'Celebrations', 'description' => 'Assemblies, festivals, exhibitions, and student showcases keep the community alive.'],
                    ['title' => 'Wellbeing', 'description' => 'Mentoring, counselling, routines, and student voice help every child feel noticed.'],
                ]]],
                ['timeline', 'A day with healthy rhythm', 'Daily Routine', null, null, null, null, ['timeline' => [
                    ['year' => '08:00', 'title' => 'Arrival', 'text' => 'Warm welcome, attendance, and morning preparation.'],
                    ['year' => '10:30', 'title' => 'Discovery', 'text' => 'Lessons, labs, reading, discussion, and collaboration.'],
                    ['year' => '13:30', 'title' => 'Expression', 'text' => 'Sports, arts, clubs, presentations, and reflection.'],
                    ['year' => '15:30', 'title' => 'Departure', 'text' => 'Safe dismissal, transport routines, and family updates.'],
                ]]],
            ],
            'boarding' => [
                ['cards', 'Boarding with structure and warmth', 'Residential Life', null, null, null, null, ['items' => [
                    ['title' => 'Safe Homes', 'description' => 'Caring wardens, secure spaces, health routines, and age-appropriate supervision.'],
                    ['title' => 'Study Support', 'description' => 'Evening prep, mentoring, quiet study habits, and academic accountability.'],
                    ['title' => 'Balanced Living', 'description' => 'Nutrition, recreation, hygiene, rest, and a genuine sense of belonging.'],
                ]]],
                ['bullet_list', 'Boarding highlights', 'Student Care', '<p>Parents can edit these points later to match actual hostel facilities.</p>', null, null, null, ['items' => [
                    ['text' => 'Separate residential wings with responsible supervision.'],
                    ['text' => 'Healthy meals and predictable daily routines.'],
                    ['text' => 'Regular parent communication and student wellbeing check-ins.'],
                    ['text' => 'Weekend enrichment, recreation, and guided study.'],
                ]]],
            ],
            'transportation' => [
                ['routes', 'Transport parents can trust', 'Routes and Safety', null, null, null, null, ['items' => [
                    ['title' => 'North Route', 'area' => 'Bansbari - Maharajgunj', 'time' => '7:00 AM', 'description' => 'Morning pickup with staff-supported boarding points.'],
                    ['title' => 'East Route', 'area' => 'Bouddha - Chabahil', 'time' => '7:10 AM', 'description' => 'Predictable daily movement and route supervision.'],
                    ['title' => 'South Route', 'area' => 'Lalitpur - Tripureshwor', 'time' => '6:55 AM', 'description' => 'Safe drop-off planning and parent communication.'],
                ]]],
                ['steps', 'How transport registration works', 'Simple Process', null, null, null, null, ['items' => [
                    ['title' => 'Choose Route', 'description' => 'Select the nearest pickup point during admission or transport registration.'],
                    ['title' => 'Confirm Seat', 'description' => 'The office verifies route availability and timing.'],
                    ['title' => 'Start Safely', 'description' => 'Students follow safe boarding, attendance, and dismissal routines.'],
                ]]],
            ],
            'campus' => [
                ['gallery_mosaic', 'Spaces made for learning', 'Campus', null, null, null, null, ['items' => [
                    ['title' => 'Classrooms', 'description' => 'Bright, organized rooms for discussion and independent work.', 'image' => Storage::disk('public')->url($assets['classroom'])],
                    ['title' => 'Library', 'description' => 'Reading corners, reference materials, and quiet study space.', 'image' => Storage::disk('public')->url($assets['library'])],
                    ['title' => 'Playgrounds', 'description' => 'Movement, teamwork, sports, and celebration.', 'image' => Storage::disk('public')->url($assets['sports'])],
                ]]],
                ['cards', 'Facilities families ask about', 'Facilities', null, null, null, null, ['items' => [
                    ['title' => 'Digital Classrooms', 'description' => 'Teachers use smart tools where they improve understanding.'],
                    ['title' => 'Science and Computer Labs', 'description' => 'Practical learning spaces help students test ideas safely.'],
                    ['title' => 'Health and Counselling', 'description' => 'Student care includes wellbeing, first aid, and pastoral support.'],
                ]]],
            ],
            'faq' => [
                ['faq_feed', 'Frequently asked questions', 'Parent Help', '<p>These questions are seeded as editable FAQ records in the admin website panel.</p>', null, null, null, ['limit' => 12]],
            ],
            'admit-card' => [
                ['admit_card_lookup', 'Download admit cards online', 'Student Service', '<p>Students can search for available admit cards using the details configured in the SMS examination module.</p>', $assets['portal'], 'Open Admit Card', '/admit-card', []],
                ['steps', 'Before you search', 'Checklist', null, null, null, null, ['items' => [
                    ['title' => 'Use correct details', 'description' => 'Enter the student information exactly as recorded by the school.'],
                    ['title' => 'Check published exams', 'description' => 'Admit cards appear only when the exam setup is ready.'],
                    ['title' => 'Print clearly', 'description' => 'Use a clean printout and bring it on exam day.'],
                ]]],
            ],
            'exam-results' => [
                ['exam_result_lookup', 'Published results at your fingertips', 'Student Service', '<p>When the school publishes marks, students and parents can check results through this public service page.</p>', $assets['results'], 'Check Results', '/exam-results', []],
                ['bullet_list', 'Result day guidance', 'Helpful Notes', null, null, null, null, ['items' => [
                    ['text' => 'Results are visible only after official publication.'],
                    ['text' => 'Contact the exam office if details do not match.'],
                    ['text' => 'Final printed reports are issued according to school policy.'],
                    ['text' => 'Use the official result only for school communication.'],
                ]]],
            ],
            'certificates' => [
                ['certificate_lookup', 'Certificates backed by school records', 'Student Service', '<p>Students can search for available certificates when the school has enabled the template and record.</p>', $assets['certificates'], 'Find Certificate', '/certificates', []],
                ['download_list', 'Common certificate requests', 'Documents', null, null, null, null, ['items' => [
                    ['title' => 'Character Certificate', 'description' => 'Issued after school approval.', 'url' => '/certificates'],
                    ['title' => 'Transfer Certificate', 'description' => 'Available after clearance.', 'url' => '/certificates'],
                    ['title' => 'Achievement Certificate', 'description' => 'Published by the school as needed.', 'url' => '/certificates'],
                ]]],
            ],
        ];

        foreach ($blocks as $slug => $rows) {
            $page = Page::where('tenant_id', $tenant->id)->where('slug', $slug)->first();

            if (! $page) {
                continue;
            }

            foreach ($rows as $index => $row) {
                $this->upsertBlock($tenant, $page, $row[0], $index + 1, $row[1], $row[2], $row[3] ?? null, $row[4] ?? null, $row[5] ?? null, $row[6] ?? null, $row[7] ?? [], $row[8] ?? []);
            }
        }
    }

    private function academicPrograms(Tenant $tenant, array $assets): void
    {
        CmsProgram::seedDefaults($tenant->id);
        CmsPartner::seedDefaults($tenant->id);

        $category = CmsGalleryCategory::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Program Life'],
            ['tenant_id' => $tenant->id, 'sort_order' => 2]
        );

        foreach ($this->programDetails($assets) as $slug => $detail) {
            $program = CmsProgram::where('tenant_id', $tenant->id)->where('slug', $slug)->first();

            if (! $program) {
                continue;
            }

            $content = $program->content ?? [];
            foreach ($detail['content'] as $key => $value) {
                if (empty($content[$key])) {
                    $content[$key] = $value;
                }
            }

            $program->forceFill([
                'cover_image' => $program->cover_image ?: $detail['cover'],
                'content' => $content,
            ])->save();

            $gallery = CmsGallery::updateOrCreate(
                ['tenant_id' => $tenant->id, 'program_id' => $program->id, 'title' => $program->name.' Gallery'],
                [
                    'tenant_id' => $tenant->id,
                    'category_id' => $category->id,
                    'program_id' => $program->id,
                    'description' => 'Editable gallery moments for '.$program->name.'.',
                    'thumb_image' => $detail['cover'],
                    'show_on_website' => true,
                    'main_gallery' => false,
                    'sort_order' => $program->sort_order,
                ]
            );

            foreach ($detail['gallery'] as $index => [$image, $caption]) {
                CmsGalleryImage::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'gallery_id' => $gallery->id, 'sort_order' => $index + 1, 'media_type' => 'image'],
                    [
                        'tenant_id' => $tenant->id,
                        'gallery_id' => $gallery->id,
                        'media_type' => 'image',
                        'image_path' => $image,
                        'caption' => $caption,
                        'is_visible' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }

            CmsGalleryImage::updateOrCreate(
                ['tenant_id' => $tenant->id, 'gallery_id' => $gallery->id, 'sort_order' => 50, 'media_type' => 'video'],
                    [
                        'tenant_id' => $tenant->id,
                        'gallery_id' => $gallery->id,
                        'media_type' => 'video',
                        'image_path' => $detail['cover'],
                        'video_url' => 'https://www.youtube.com/',
                        'caption' => $program->name.' Program Highlights',
                        'is_visible' => true,
                    'sort_order' => 50,
                ]
            );
        }
    }

    private function programDetails(array $assets): array
    {
        $schoolStructure = [
            ['title' => 'Concept Clarity', 'description' => 'Lessons are planned around clear understanding, guided practice, and regular feedback.'],
            ['title' => 'Reading and Expression', 'description' => 'Students build language, presentation, writing, and communication confidence.'],
            ['title' => 'Practical Learning', 'description' => 'Projects, activities, experiments, and demonstrations connect lessons to real life.'],
            ['title' => 'Mentoring Support', 'description' => 'Teachers monitor progress and support students who need extra guidance.'],
            ['title' => 'Digital Readiness', 'description' => 'Age-appropriate technology supports research, creativity, and responsible learning.'],
            ['title' => 'Assessment Routine', 'description' => 'Classwork, tests, projects, and feedback help families understand progress.'],
        ];

        $collegeStructure = [
            ['title' => 'Subject Mastery', 'description' => 'Focused teaching builds depth in each chosen stream.'],
            ['title' => 'Practical and Lab Work', 'description' => 'Students learn through observation, records, demonstrations, and applied tasks.'],
            ['title' => 'Entrance and Career Guidance', 'description' => 'Regular guidance helps students prepare for higher study and professional pathways.'],
            ['title' => 'Independent Study', 'description' => 'Learners build discipline, research habits, note-making, and self-review.'],
            ['title' => 'Presentation and Projects', 'description' => 'Students practice communication, teamwork, and applied problem solving.'],
            ['title' => 'Continuous Evaluation', 'description' => 'Assignments, tests, and mentoring keep academic progress visible.'],
        ];

        $schoolTimetable = [
            ['session' => 'Morning Assembly', 'focus' => 'Reflection, values, announcements, and readiness for learning.'],
            ['session' => 'Core Periods', 'focus' => 'Language, mathematics, science, social studies, and guided practice.'],
            ['session' => 'Activity Block', 'focus' => 'Projects, reading, ICT, art, music, sports, clubs, or practical work.'],
            ['session' => 'Assessment and Feedback', 'focus' => 'Classwork checking, mentoring, correction, and next-step support.'],
        ];

        $collegeTimetable = [
            ['session' => 'Morning Mentoring', 'focus' => 'Planning, attendance, announcements, and academic discipline.'],
            ['session' => 'Theory Classes', 'focus' => 'Stream-focused subject teaching and guided problem solving.'],
            ['session' => 'Lab / Tutorial', 'focus' => 'Practical work, assignments, project discussion, or doubt clearing.'],
            ['session' => 'Career Session', 'focus' => 'Entrance preparation, presentation, counselling, and future pathway guidance.'],
        ];

        $commonCoCurricular = [
            'Sports', 'Music', 'Arts and Creativity', 'Clubs and Houses',
            'Leadership Activities', 'Community Service', 'Competitions and Events', 'Field Visits',
        ];

        return [
            'primary-level' => [
                'cover' => $assets['program_primary'],
                'gallery' => [[$assets['program_primary'], 'Primary classroom learning'], [$assets['students'], 'Primary student activities']],
                'content' => [
                    'feature_cards' => ['Warm Classrooms', 'Reading Culture', 'Creative Activities', 'Foundational Numeracy', 'Values and Habits'],
                    'academics_intro' => 'Primary Level builds reading, writing, numbers, curiosity, confidence, manners, and joyful classroom habits through guided learning and creative activities.',
                    'academic_structure' => $schoolStructure,
                    'timetable' => $schoolTimetable,
                    'co_curricular_intro' => 'Co-curricular learning at Primary Level helps children express themselves, play fairly, listen well, and grow confident in front of others.',
                    'co_curricular_activities' => $commonCoCurricular,
                    'sports' => ['Running Games', 'Football Basics', 'Indoor Games', 'Relay Activities', 'Yoga and Movement'],
                    'music' => ['Rhymes and Songs', 'Vocal Practice', 'Assembly Performances', 'Rhythm Activities', 'Cultural Songs'],
                    'custom_sections' => [[
                        'tab' => 'welcome', 'title' => 'Parent Partnership', 'subtitle' => 'Support', 'content' => 'Teachers keep families informed about routines, reading habits, class participation, and areas where young learners need encouragement.', 'button_text' => 'Contact Admissions', 'button_url' => '/admissions', 'sort_order' => 20, 'is_visible' => true,
                    ]],
                ],
            ],
            'middle-school' => [
                'cover' => $assets['program_middle'],
                'gallery' => [[$assets['program_middle'], 'Middle school project work'], [$assets['library'], 'Reading and research habits']],
                'content' => [
                    'feature_cards' => ['Subject Confidence', 'Teamwork', 'ICT Readiness', 'Project Learning', 'Responsibility'],
                    'academics_intro' => 'Middle School strengthens subject understanding, study habits, teamwork, communication, digital skills, and responsibility.',
                    'academic_structure' => $schoolStructure,
                    'timetable' => $schoolTimetable,
                    'co_curricular_intro' => 'Middle School activities help students discover interests, work in teams, lead small responsibilities, and participate in competitions.',
                    'co_curricular_activities' => $commonCoCurricular,
                    'sports' => ['Football', 'Basketball', 'Volleyball', 'Athletics', 'Table Tennis', 'Chess'],
                    'music' => ['Vocal Music', 'Instrumental Practice', 'School Band Basics', 'Cultural Programs', 'House Performances'],
                    'custom_sections' => [[
                        'tab' => 'academics', 'title' => 'Study Habits and Responsibility', 'subtitle' => 'Guidance', 'content' => 'Students are guided to maintain notebooks, complete assignments, ask questions, participate in groups, and prepare for assessments with increasing independence.', 'button_text' => '', 'button_url' => '', 'sort_order' => 20, 'is_visible' => true,
                    ]],
                ],
            ],
            'secondary-level' => [
                'cover' => $assets['program_secondary'],
                'gallery' => [[$assets['program_secondary'], 'Secondary classroom focus'], [$assets['sports'], 'Team activities and leadership']],
                'content' => [
                    'feature_cards' => ['SEE Preparation', 'Subject Mastery', 'Career Awareness', 'Leadership', 'Study Discipline'],
                    'academics_intro' => 'Secondary Level prepares students for SEE, stronger subject mastery, career awareness, leadership, and disciplined independent study.',
                    'academic_structure' => $schoolStructure,
                    'timetable' => $schoolTimetable,
                    'co_curricular_intro' => 'Secondary students take part in clubs, sports, competitions, service, public speaking, and leadership activities that support confidence and discipline.',
                    'co_curricular_activities' => $commonCoCurricular,
                    'sports' => ['Football', 'Basketball', 'Volleyball', 'Athletics', 'Badminton', 'Table Tennis'],
                    'music' => ['Vocal Music', 'Guitar / Keyboard Practice', 'Assembly Performances', 'Cultural Events', 'Inter-House Performances'],
                    'custom_sections' => [[
                        'tab' => 'academics', 'title' => 'SEE Readiness Plan', 'subtitle' => 'Preparation', 'content' => 'Regular revision, model tests, feedback sessions, counselling, and parent updates help students prepare steadily for SEE and future academic choices.', 'button_text' => '', 'button_url' => '', 'sort_order' => 20, 'is_visible' => true,
                    ]],
                ],
            ],
            'plus-2-science' => [
                'cover' => $assets['program_science'],
                'gallery' => [[$assets['program_science'], '+2 Science lab learning'], [$assets['classroom'], 'Advanced classroom discussion']],
                'content' => [
                    'feature_cards' => ['Science Foundation', 'Lab Practice', 'Entrance Preparation', 'Research Thinking', 'Future Readiness'],
                    'academics_intro' => '+2 Science develops depth in science and mathematics through theory, laboratory practice, entrance preparation, and analytical thinking.',
                    'academic_structure' => $collegeStructure,
                    'timetable' => $collegeTimetable,
                    'co_curricular_intro' => '+2 Science students balance academics with presentations, science exhibitions, clubs, sports, service, and leadership opportunities.',
                    'co_curricular_activities' => ['Science Club', 'STEM Exhibition', 'Sports', 'Music', 'Presentations', 'Community Service', 'Career Seminars', 'Field Visits'],
                    'sports' => ['Football', 'Basketball', 'Volleyball', 'Athletics', 'Table Tennis'],
                    'music' => ['Vocal Music', 'Instrumental Practice', 'Cultural Programs', 'College Events'],
                    'custom_sections' => [[
                        'tab' => 'academics', 'title' => 'Lab and Entrance Support', 'subtitle' => 'Science Pathway', 'content' => 'Students receive practical lab exposure, guided problem solving, and pathway conversations for medicine, engineering, technology, research, and related fields.', 'button_text' => 'Apply for +2 Science', 'button_url' => '/admissions', 'sort_order' => 20, 'is_visible' => true,
                    ]],
                ],
            ],
            'plus-2-management' => [
                'cover' => $assets['program_management'],
                'gallery' => [[$assets['program_management'], '+2 Management presentation'], [$assets['event3'], 'Student leadership showcase']],
                'content' => [
                    'feature_cards' => ['Business Thinking', 'Accounting Practice', 'Entrepreneurship', 'Communication', 'Leadership'],
                    'academics_intro' => '+2 Management builds business understanding, accounting practice, communication, entrepreneurship, leadership, and readiness for higher study.',
                    'academic_structure' => $collegeStructure,
                    'timetable' => $collegeTimetable,
                    'co_curricular_intro' => '+2 Management students grow through business projects, leadership roles, presentations, sports, cultural activities, and community engagement.',
                    'co_curricular_activities' => ['Business Club', 'Entrepreneurship Projects', 'Sports', 'Music', 'Debate and Presentation', 'Community Service', 'Career Seminars', 'Field Visits'],
                    'sports' => ['Football', 'Basketball', 'Volleyball', 'Athletics', 'Table Tennis'],
                    'music' => ['Vocal Music', 'Instrumental Practice', 'Cultural Programs', 'College Events'],
                    'custom_sections' => [[
                        'tab' => 'co-curricular', 'title' => 'Business Projects and Leadership', 'subtitle' => 'Experience', 'content' => 'Learners practice teamwork, communication, event planning, presentation, and entrepreneurship through practical management activities.', 'button_text' => 'Apply for +2 Management', 'button_url' => '/admissions', 'sort_order' => 20, 'is_visible' => true,
                    ]],
                ],
            ],
        ];
    }

    private function navigation(Tenant $tenant): void
    {
        $menu = Menu::updateOrCreate(
            ['tenant_id' => $tenant->id, 'location' => 'header'],
            ['tenant_id' => $tenant->id, 'name' => 'Main Menu', 'location' => 'header', 'is_active' => true]
        );

        MenuItem::where('tenant_id', $tenant->id)->where('menu_id', $menu->id)->delete();

        $roots = [
            ['Home', '/'],
            ['About', '/about'],
            ['Insights', '#'],
            ['Programs', '/academics'],
            ['Boarding', '/boarding'],
            ['Life at SSSS', '/life-at-ssss'],
            ['School App', '/school-app'],
            ['Admissions', '/admissions'],
        ];

        $parents = [];

        foreach ($roots as $index => [$title, $url]) {
            $item = MenuItem::create([
                'tenant_id' => $tenant->id,
                'menu_id' => $menu->id,
                'title' => $title,
                'url' => $url,
                'target' => '_self',
                'sort_order' => $index,
                'is_visible' => true,
                'template_key' => 'all',
            ]);

            $parents[$title] = $item;
        }

        $children = [
            'Insights' => [
                ['News', '/news'],
                ['Events', '/events'],
                ['Gallery', '/gallery'],
                ['Testimonials', '/testimonials'],
                ['FAQ', '/faq'],
            ],
            'Programs' => [
                ['Primary Level', '/academics/primary-level'],
                ['Middle School', '/academics/middle-school'],
                ['Secondary Level', '/academics/secondary-level'],
                ['+2 Science', '/academics/plus-2-science'],
                ['+2 Management', '/academics/plus-2-management'],
            ],
            'School App' => [
                ['Student Login', '/login'],
                ['Admit Card', '/admit-card'],
                ['Exam Results', '/exam-results'],
                ['Certificates', '/certificates'],
            ],
        ];

        foreach ($children as $parentTitle => $items) {
            foreach ($items as $index => [$title, $url]) {
                MenuItem::create([
                    'tenant_id' => $tenant->id,
                    'menu_id' => $menu->id,
                    'title' => $title,
                    'url' => $url,
                    'target' => '_self',
                    'parent_id' => $parents[$parentTitle]?->id,
                    'sort_order' => $index,
                    'is_visible' => true,
                    'template_key' => 'all',
                ]);
            }
        }
    }

    private function teachers(Tenant $tenant, array $assets): void
    {
        foreach ([
            ['Dr. Maya Shrestha', 'Principal', 'School Leadership', 'Guides the school with academic clarity, thoughtful culture, and parent trust.', $assets['teacher1']],
            ['Arjun Koirala', 'STEM Coordinator', 'Science and Technology', 'Makes science practical through inquiry, labs, projects, and confident questioning.', $assets['teacher2']],
            ['Nisha Rai', 'Student Wellbeing Lead', 'Pastoral Care', 'Supports student voice, mentoring, counselling routines, and safe school culture.', $assets['teacher3']],
            ['Sanjay Gurung', 'Creative Arts Mentor', 'Arts and Activities', 'Helps students express ideas through music, theatre, visual arts, and exhibitions.', $assets['teacher4']],
        ] as $index => [$name, $designation, $department, $bio, $photo]) {
            TeacherWebsite::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $name],
                [
                    'tenant_id' => $tenant->id,
                    'designation' => $designation,
                    'department' => $department,
                    'bio' => $bio,
                    'photo' => $photo,
                    'email' => Str::slug($name, '.').'@school.test',
                    'is_featured' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    private function editorial(Tenant $tenant, array $assets): void
    {
        foreach ([
            ['New Academic Session Orientation Announced', 'Families are invited to meet class teachers, understand routines, and prepare for a confident start.', $assets['news1']],
            ['Students Shine at STEAM Exhibition', 'Young innovators presented working models, research posters, and creative solutions for everyday problems.', $assets['news2']],
            ['Reading Week Builds a Stronger Library Culture', 'Story circles, book reviews, author talks, and reading challenges brought the campus together.', $assets['news3']],
            ['Sports Meet Celebrates Teamwork and Courage', 'Students competed with energy while learning discipline, fairness, leadership, and school spirit.', $assets['sports']],
        ] as $index => [$title, $excerpt, $image]) {
            NewsPost::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => Str::slug($title)],
                [
                    'tenant_id' => $tenant->id,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => '<p>'.$excerpt.'</p><p>This seeded article gives the school a polished starting point. Editors can replace it with real announcements, achievements, notices, and stories from the website news panel.</p>',
                    'featured_image' => $this->newsEventImagePath($tenant, $image),
                    'is_featured' => $index < 2,
                    'status' => 'published',
                    'published_at' => now()->subDays($index + 1),
                    'show_on_website' => true,
                    'news_date' => now()->subDays($index + 1),
                    'meta_title' => $title,
                    'meta_description' => $excerpt,
                ]
            );
        }

        foreach ([
            ['Open House and Campus Tour', 10, 'Main Campus', 'Families can visit classrooms, meet the admissions team, and understand the school routine.'],
            ['Parent Orientation Morning', 18, 'School Auditorium', 'A guided session for parents covering academics, communication, transport, and student wellbeing.'],
            ['Student Talent Showcase', 28, 'Multipurpose Hall', 'Students present music, theatre, art, speech, projects, and club work to the community.'],
            ['Annual Sports and Wellness Day', 45, 'Sports Ground', 'A celebration of teamwork, fitness, courage, and school spirit.'],
        ] as $index => [$title, $days, $venue, $description]) {
            Event::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => Str::slug($title)],
                [
                    'tenant_id' => $tenant->id,
                    'title' => $title,
                    'description' => $description,
                    'featured_image' => $this->newsEventImagePath($tenant, $assets['event'.min($index + 1, 3)]),
                    'venue' => $venue,
                    'start_date' => now()->addDays($days)->setTime(10, 0),
                    'end_date' => now()->addDays($days)->setTime(12, 30),
                    'status' => 'upcoming',
                    'is_featured' => true,
                ]
            );
        }

        foreach ([
            ['Aarati Sharma', 'Parent of Grade 4 Student', 'The school communicates clearly, and our child feels both challenged and cared for.'],
            ['Rohan Karki', 'Alumni Parent', 'The teachers know students personally. That human attention made the biggest difference for our family.'],
            ['Sujata Basnet', 'Parent of Grade 9 Student', 'We appreciate the balance of academics, discipline, activities, and timely updates.'],
            ['Milan Gurung', 'Guardian', 'The campus visit felt organized from the first conversation. It gave us confidence.'],
        ] as $index => [$name, $role, $content]) {
            Testimonial::updateOrCreate(
                ['tenant_id' => $tenant->id, 'author_name' => $name],
                [
                    'tenant_id' => $tenant->id,
                    'author_title' => $role,
                    'avatar' => $assets['parent'.min($index + 1, 3)],
                    'content' => $content,
                    'rating' => 5,
                    'is_featured' => true,
                ]
            );
        }

        foreach ([
            ['How do parents apply online?', 'Open the Admissions page, complete the online form, and submit accurate contact and student details. The school team will review the application and contact you.'],
            ['Can students check exam results from the website?', 'Yes. Published results can be checked from the Exam Results page when the school has released marks through the SMS system.'],
            ['Can students download admit cards?', 'Yes. When admit cards are prepared and enabled by the school, students can search and print them from the Admit Card page.'],
            ['Does the school provide transport?', 'Transport routes can be edited by the school. The seeded transport page includes sample route content that can be replaced with real bus routes.'],
            ['Can the website content be edited later?', 'Yes. Pages, heroes, menus, news, events, gallery albums, testimonials, FAQs, and settings are all editable from the website admin area.'],
            ['How can parents contact the school?', 'Parents can use the Contact page, call the listed phone number, email the school, or visit during working hours.'],
        ] as $index => [$question, $answer]) {
            Faq::updateOrCreate(
                ['tenant_id' => $tenant->id, 'question' => $question],
                [
                    'tenant_id' => $tenant->id,
                    'answer' => $answer,
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                ]
            );
        }
    }

    private function gallery(Tenant $tenant, array $assets): void
    {
        $category = CmsGalleryCategory::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'School Life'],
            ['tenant_id' => $tenant->id, 'sort_order' => 1]
        );

        foreach ([
            ['Campus and Classrooms', 'Bright learning spaces, reading corners, labs, and student-friendly campus routines.', ['campus', 'classroom', 'library']],
            ['Activities and Events', 'Assemblies, performances, exhibitions, sports, clubs, and celebrations.', ['students', 'sports', 'event1']],
            ['Admissions and Community', 'Family visits, orientations, parent conversations, and school community moments.', ['admissions', 'contact', 'event2']],
        ] as $index => [$title, $description, $keys]) {
            $gallery = CmsGallery::updateOrCreate(
                ['tenant_id' => $tenant->id, 'title' => $title],
                [
                    'tenant_id' => $tenant->id,
                    'category_id' => $category->id,
                    'description' => $description,
                    'thumb_image' => $assets[$keys[0]],
                    'show_on_website' => true,
                    'main_gallery' => true,
                    'sort_order' => $index + 1,
                ]
            );

            foreach ($keys as $imageIndex => $key) {
                CmsGalleryImage::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'gallery_id' => $gallery->id, 'sort_order' => $imageIndex + 1],
                    [
                        'tenant_id' => $tenant->id,
                        'gallery_id' => $gallery->id,
                        'media_type' => 'image',
                        'image_path' => $assets[$key],
                        'caption' => $title.' '.($imageIndex + 1),
                        'is_visible' => true,
                        'sort_order' => $imageIndex + 1,
                    ]
                );
            }
        }
    }

    private function upsertBlock(
        Tenant $tenant,
        ?Page $page,
        string $type,
        int $order,
        ?string $title,
        ?string $subtitle,
        ?string $content,
        ?string $imagePath,
        ?string $buttonText,
        ?string $buttonUrl,
        array $extra = [],
        array $settings = []
    ): void {
        PageBlock::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'page_id' => $page?->id,
                'type' => $type,
                'sort_order' => $order,
            ],
            [
                'tenant_id' => $tenant->id,
                'page_id' => $page?->id,
                'template_key' => null,
                'type' => $type,
                'title' => $title,
                'subtitle' => $subtitle,
                'content' => $content,
                'image_path' => $imagePath,
                'button_text' => $buttonText,
                'button_url' => $buttonUrl,
                'extra' => $extra,
                'settings' => $settings + ['seeded_by' => 'TenantWebsiteSeeder'],
                'order' => $order,
                'sort_order' => $order,
                'is_visible' => true,
            ]
        );
    }

    private function pageCopy(): array
    {
        return [
            'home' => ['title' => 'Home', 'asset' => 'home', 'description' => 'A warm, complete overview of the school experience.', 'content' => '<p>Welcome to a school community shaped by care, academic focus, and confident communication.</p>'],
            'about' => ['title' => 'About Us', 'asset' => 'about', 'description' => 'Learn about our story, mission, values, and approach to education.', 'content' => '<p>We help students grow into capable, curious, and compassionate young people.</p>'],
            'life-at-ssss' => ['title' => 'Life at School', 'asset' => 'students', 'description' => 'Discover activities, clubs, celebrations, routines, and student wellbeing.', 'content' => '<p>School life includes clubs, sports, assemblies, celebrations, mentoring, and student leadership.</p>'],
            'boarding' => ['title' => 'Boarding', 'asset' => 'boarding', 'description' => 'Residential care with safety, study support, and warm routines.', 'content' => '<p>Our boarding content can be edited to match real hostel facilities, routines, and admission rules.</p>'],
            'school-app' => ['title' => 'School App', 'asset' => 'portal', 'description' => 'Download and app support for students and families.', 'content' => '<p>Use the school app and online services for login, admit cards, exam results, certificates, and parent communication.</p>'],
            'transportation' => ['title' => 'Transportation', 'asset' => 'transportation', 'description' => 'Safe, organized transport information for families.', 'content' => '<p>Transport routes, timings, safety rules, and registration details can be updated by the school.</p>'],
            'campus' => ['title' => 'Campus', 'asset' => 'campus', 'description' => 'Explore classrooms, library, labs, playgrounds, and student spaces.', 'content' => '<p>Our campus is designed for learning, wellbeing, creativity, and community.</p>'],
            'faq' => ['title' => 'FAQ', 'asset' => 'faq', 'description' => 'Answers to common parent and student questions.', 'content' => '<p>Find quick answers about admissions, transport, results, documents, and communication.</p>'],
            'admit-card' => ['title' => 'Admit Card', 'asset' => 'portal', 'description' => 'Student admit-card lookup page.', 'content' => '<p>Students can access admit-card services when enabled by the school.</p>'],
            'exam-results' => ['title' => 'Exam Results', 'asset' => 'results', 'description' => 'Published student result lookup page.', 'content' => '<p>Students and parents can check published results through the school website.</p>'],
            'certificates' => ['title' => 'Certificates', 'asset' => 'certificates', 'description' => 'Student certificate lookup page.', 'content' => '<p>Students can search for certificates when records and templates are available.</p>'],
        ];
    }

    private function heroCopy(): array
    {
        return [
            'home' => ['label' => 'Home Hero', 'badge' => 'Admissions Open', 'heading' => 'A school where children grow with confidence', 'subheading' => 'Strong academics, caring teachers, active campus life, and parent-ready digital services in one complete school website.', 'asset' => 'home', 'primary' => ['Apply Online', '/admissions'], 'secondary' => ['Explore Programs', '/programs']],
            'about' => ['label' => 'About Hero', 'badge' => 'About Us', 'heading' => 'Built on trust, learning, and care', 'subheading' => 'Meet a school community where every child is encouraged to think clearly, act kindly, and keep improving.', 'asset' => 'about'],
            'life-at-ssss' => ['label' => 'Life at School Hero', 'badge' => 'Campus Life', 'heading' => 'A school day full of discovery', 'subheading' => 'Clubs, sports, arts, assemblies, service, and student leadership make learning visible beyond the classroom.', 'asset' => 'students'],
            'boarding' => ['label' => 'Boarding Hero', 'badge' => 'Residential Life', 'heading' => 'Boarding with warmth and structure', 'subheading' => 'Safe routines, supervised study, balanced living, and caring adults create a second home for students.', 'asset' => 'boarding'],
            'school-app' => ['label' => 'School App Hero', 'badge' => 'School App', 'heading' => 'Download and app support', 'subheading' => 'Access student login, admit cards, results, certificates, and family communication from one support page.', 'asset' => 'portal'],
            'transportation' => ['label' => 'Transportation Hero', 'badge' => 'Transport', 'heading' => 'Safe routes, clear routines', 'subheading' => 'Helpful route information, student safety habits, and reliable communication for daily travel.', 'asset' => 'transportation'],
            'campus' => ['label' => 'Campus Hero', 'badge' => 'Campus', 'heading' => 'Spaces designed for learning', 'subheading' => 'Classrooms, library, labs, playgrounds, and community spaces support every part of student growth.', 'asset' => 'campus'],
            'faq' => ['label' => 'FAQ Hero', 'badge' => 'Help Center', 'heading' => 'Questions parents ask most', 'subheading' => 'Find quick answers about admissions, transport, results, documents, and school communication.', 'asset' => 'faq'],
            'admissions' => ['label' => 'Admissions Hero', 'badge' => 'Admissions', 'heading' => 'Begin the journey online', 'subheading' => 'Submit your child\'s application and let our team guide the next step.', 'asset' => 'admissions'],
            'teachers' => ['label' => 'Teachers Hero', 'badge' => 'Faculty', 'heading' => 'Mentors worth meeting', 'subheading' => 'Experienced educators who bring clarity, warmth, discipline, and care to the classroom.', 'asset' => 'teachers'],
            'gallery' => ['label' => 'Gallery Hero', 'badge' => 'Gallery', 'heading' => 'Moments from school life', 'subheading' => 'Campus spaces, events, activities, classrooms, and celebrations captured in one place.', 'asset' => 'gallery'],
            'news' => ['label' => 'News Hero', 'badge' => 'News', 'heading' => 'Stories and updates from campus', 'subheading' => 'Announcements, achievements, notices, and school stories for families and visitors.', 'asset' => 'news1'],
            'events' => ['label' => 'Events Hero', 'badge' => 'Events', 'heading' => 'A calendar with energy', 'subheading' => 'Open houses, orientations, performances, exhibitions, competitions, and community gatherings.', 'asset' => 'event1'],
            'testimonials' => ['label' => 'Testimonials Hero', 'badge' => 'Families', 'heading' => 'Trust in their own words', 'subheading' => 'Hear what families notice when a school feels organized, caring, and ambitious.', 'asset' => 'parents'],
            'contact' => ['label' => 'Contact Hero', 'badge' => 'Contact', 'heading' => 'Visit, call, or write to us', 'subheading' => 'We are ready to help you understand admissions, programs, transport, and school life.', 'asset' => 'contact'],
            'admit-card' => ['label' => 'Admit Card Hero', 'badge' => 'Student Service', 'heading' => 'Admit cards without office queues', 'subheading' => 'Students can search for admit cards when the school has enabled examination records.', 'asset' => 'portal'],
            'exam-results' => ['label' => 'Exam Results Hero', 'badge' => 'Student Service', 'heading' => 'Published results, easy access', 'subheading' => 'Officially published marks can be checked through the school website.', 'asset' => 'results'],
            'certificates' => ['label' => 'Certificates Hero', 'badge' => 'Student Service', 'heading' => 'Certificates backed by records', 'subheading' => 'Students can search available certificates when templates and records are ready.', 'asset' => 'certificates'],
        ];
    }

    private function assets(Tenant $tenant): array
    {
        $assets = [
            'home' => ['Learning Campus', '#0F2D3A', '#D6A63A'],
            'campus' => ['Campus View', '#123C4A', '#2A9D8F'],
            'about' => ['Our Story', '#1D3557', '#F4A261'],
            'classroom' => ['Classroom Learning', '#264653', '#E9C46A'],
            'students' => ['Student Life', '#2A9D8F', '#0F2D3A'],
            'program_primary' => ['Primary Level', '#2A9D8F', '#F4A261'],
            'program_middle' => ['Middle School', '#1D3557', '#A8DADC'],
            'program_secondary' => ['Secondary Level', '#0F2D3A', '#D6A63A'],
            'program_science' => ['+2 Science', '#073B4C', '#06D6A0'],
            'program_management' => ['+2 Management', '#3C096C', '#C77DFF'],
            'boarding' => ['Boarding Care', '#3D405B', '#81B29A'],
            'transportation' => ['Safe Transport', '#0B3D91', '#F4D35E'],
            'admissions' => ['Admissions Desk', '#006D77', '#FFDDD2'],
            'contact' => ['Contact Office', '#355070', '#EAAC8B'],
            'teachers' => ['Faculty Team', '#283618', '#DDA15E'],
            'teacher1' => ['Principal', '#14213D', '#FCA311'],
            'teacher2' => ['STEM Lead', '#005F73', '#94D2BD'],
            'teacher3' => ['Wellbeing Lead', '#6D597A', '#E56B6F'],
            'teacher4' => ['Arts Mentor', '#3A5A40', '#A3B18A'],
            'parents' => ['Parent Voices', '#4A4E69', '#C9ADA7'],
            'parent1' => ['Parent Voice', '#4A4E69', '#F2E9E4'],
            'parent2' => ['Family Trust', '#5F0F40', '#FB8B24'],
            'parent3' => ['Guardian Story', '#0F4C5C', '#E36414'],
            'gallery' => ['Gallery Moments', '#2B2D42', '#8D99AE'],
            'library' => ['Library Culture', '#403D39', '#CCC5B9'],
            'sports' => ['Sports Spirit', '#386641', '#A7C957'],
            'news1' => ['School News', '#003049', '#F77F00'],
            'news2' => ['STEAM Exhibition', '#023047', '#FFB703'],
            'news3' => ['Reading Week', '#606C38', '#DDA15E'],
            'event1' => ['Open House', '#1B4332', '#95D5B2'],
            'event2' => ['Parent Orientation', '#3C096C', '#C77DFF'],
            'event3' => ['Student Showcase', '#9D0208', '#FFBA08'],
            'faq' => ['Helpful Answers', '#457B9D', '#A8DADC'],
            'portal' => ['Student Portal', '#03045E', '#00B4D8'],
            'results' => ['Exam Results', '#073B4C', '#06D6A0'],
            'certificates' => ['Certificates', '#540B0E', '#E09F3E'],
        ];

        return collect($assets)
            ->map(fn ($item, $key) => $this->writeSvg($tenant, $key, $item[0], $item[1], $item[2]))
            ->all();
    }

    private function writeSvg(Tenant $tenant, string $key, string $title, string $primary, string $accent): string
    {
        $path = 'website-dummy/'.$tenant->id.'/'.$key.'.svg';
        $school = htmlspecialchars($tenant->name ?: 'Our School', ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1600" height="1000" viewBox="0 0 1600 1000" role="img" aria-label="{$label}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$primary}"/>
      <stop offset="1" stop-color="{$accent}"/>
    </linearGradient>
    <pattern id="grid" width="80" height="80" patternUnits="userSpaceOnUse">
      <path d="M80 0H0V80" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="2"/>
    </pattern>
  </defs>
  <rect width="1600" height="1000" fill="url(#bg)"/>
  <rect width="1600" height="1000" fill="url(#grid)" opacity=".45"/>
  <circle cx="1280" cy="220" r="260" fill="rgba(255,255,255,.16)"/>
  <circle cx="260" cy="780" r="220" fill="rgba(255,255,255,.12)"/>
  <path d="M160 650 C390 520 520 720 760 560 S1190 430 1440 590 V1000 H160 Z" fill="rgba(255,255,255,.16)"/>
  <rect x="150" y="150" width="760" height="430" rx="34" fill="rgba(255,255,255,.16)" stroke="rgba(255,255,255,.32)" stroke-width="3"/>
  <text x="200" y="275" fill="#fff" font-family="Arial, Helvetica, sans-serif" font-size="34" font-weight="700" letter-spacing="3">{$school}</text>
  <text x="200" y="390" fill="#fff" font-family="Georgia, serif" font-size="76" font-weight="700">{$label}</text>
  <text x="202" y="470" fill="rgba(255,255,255,.84)" font-family="Arial, Helvetica, sans-serif" font-size="28">Editable demo website image</text>
  <g transform="translate(1120 630)">
    <rect x="0" y="0" width="230" height="170" rx="26" fill="rgba(255,255,255,.22)"/>
    <rect x="36" y="42" width="158" height="18" rx="9" fill="rgba(255,255,255,.72)"/>
    <rect x="36" y="78" width="116" height="18" rx="9" fill="rgba(255,255,255,.55)"/>
    <rect x="36" y="114" width="140" height="18" rx="9" fill="rgba(255,255,255,.45)"/>
  </g>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    private function newsEventImagePath(Tenant $tenant, string $path): string
    {
        return ($tenant->website_template ?: self::TEMPLATE) === 'template_2'
            ? $path
            : Storage::disk('public')->url($path);
    }

    private function assetKeyForSlug(string $slug): string
    {
        return [
            'home' => 'home',
            'about' => 'about',
            'life-at-ssss' => 'students',
            'boarding' => 'boarding',
            'school-app' => 'portal',
            'transportation' => 'transportation',
            'campus' => 'campus',
            'faq' => 'faq',
            'admissions' => 'admissions',
            'teachers' => 'teachers',
            'gallery' => 'gallery',
            'news' => 'news1',
            'events' => 'event1',
            'testimonials' => 'parents',
            'contact' => 'contact',
            'admit-card' => 'portal',
            'exam-results' => 'results',
            'certificates' => 'certificates',
        ][$slug] ?? 'campus';
    }
}
