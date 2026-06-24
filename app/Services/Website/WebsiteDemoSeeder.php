<?php

namespace App\Services\Website;

use App\Http\Controllers\Tenant\Admin\Frontend\FrontendHomepageBlockController;
use App\Models\CmsFeature;
use App\Models\CmsGallery;
use App\Models\CmsGalleryCategory;
use App\Models\CmsMenu;
use App\Models\CmsPartner;
use App\Models\CmsProgram;
use App\Models\CmsService;
use App\Models\CmsSlider;
use App\Models\Event;
use App\Models\Faq;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * One-click demo content for the tenant's PUBLIC school website.
 *
 * Fills every page/section the public site renders (HomeController, PageController,
 * ContactController, …) with ready-made, editable demo copy so a fresh school has a
 * complete, presentable site instead of empty sections. CONTENT ONLY — no images.
 *
 * Idempotent: each item is keyed by a natural field per tenant and skipped if it
 * already exists, so the "Load Demo Website" button is safe to re-run and never
 * overwrites a school's own edits. The copy uses a generic demo identity
 * (Greenfield International School) that's obviously placeholder and easy to replace.
 *
 * Reuses the existing per-model seeders (CmsProgram / CmsPartner / CmsMenu) and adds
 * the sections that had no demo content (page heroes, page bodies, FAQs,
 * testimonials, features).
 */
class WebsiteDemoSeeder
{
    private const SCHOOL = 'Greenfield International School';
    private const SHORT  = 'Greenfield';

    /**
     * Seed demo content for the given tenant. Returns a per-section count summary.
     *
     * @return array<string,int>
     */
    public function seed(string $tenantId): array
    {
        return [
            'page_heroes'  => $this->heroes($tenantId),
            'pages'        => $this->pages($tenantId),
            'home_blocks'  => $this->homeBlocks($tenantId),
            'features'     => $this->features($tenantId),
            'services'     => $this->services($tenantId),
            'sliders'      => $this->sliders($tenantId),
            'faqs'         => $this->faqs($tenantId),
            'testimonials' => $this->testimonials($tenantId),
            'news'         => $this->news($tenantId),
            'events'       => $this->events($tenantId),
            'galleries'    => $this->galleries($tenantId),
            'programs'     => CmsProgram::seedDefaults($tenantId),
            'partners'     => CmsPartner::seedDefaults($tenantId),
            'menu'         => $this->menu($tenantId),
        ];
    }

    // ── Homepage body blocks (reuses the template's default block set) ──────────
    private function homeBlocks(string $tenantId): int
    {
        $template = tenant('website_template') ?: 'template_1';
        $created  = 0;

        foreach (FrontendHomepageBlockController::defaultBlocks($template) as $block) {
            $exists = PageBlock::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->whereNull('page_id')
                ->where('template_key', $template)->where('type', $block['type'])->exists();
            if ($exists) {
                continue;
            }
            PageBlock::create(array_merge($block, [
                'tenant_id'    => $tenantId,
                'page_id'      => null,
                'template_key' => $template,
                'sort_order'   => $block['order'] ?? 0,
            ]));
            $created++;
        }

        return $created;
    }

    // ── Services ────────────────────────────────────────────────────────────────
    private function services(string $tenantId): int
    {
        $items = [
            ['title' => 'Admissions', 'icon' => 'bi-pencil-square', 'description' => 'A simple, transparent admissions process with guidance at every step.'],
            ['title' => 'Quality Academics', 'icon' => 'bi-mortarboard-fill', 'description' => 'A strong, balanced curriculum from Grade 1 to +2, taught by experienced faculty.'],
            ['title' => 'Library & Labs', 'icon' => 'bi-book-half', 'description' => 'A well-stocked library and modern science and computer laboratories.'],
            ['title' => 'Transportation', 'icon' => 'bi-bus-front-fill', 'description' => 'Safe, GPS-tracked school buses covering major routes across the city.'],
            ['title' => 'Boarding', 'icon' => 'bi-house-heart-fill', 'description' => 'A caring residential facility with nutritious meals and supervised study.'],
            ['title' => 'Sports & Arts', 'icon' => 'bi-trophy-fill', 'description' => 'Sports, music, art, and clubs that nurture talent and teamwork.'],
        ];

        $created = 0;
        foreach ($items as $i => $item) {
            if (CmsService::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('title', $item['title'])->exists()) {
                continue;
            }
            CmsService::create($item + ['tenant_id' => $tenantId, 'sort_order' => $i + 1]);
            $created++;
        }

        return $created;
    }

    // ── Homepage sliders (text only — no images) ────────────────────────────────
    private function sliders(string $tenantId): int
    {
        $school = self::SCHOOL;
        $items = [
            ['title' => "Welcome to {$school}", 'description' => 'Nurturing excellence and character from Grade 1 to +2.', 'btn_text_1' => 'Apply Now', 'btn_url_1' => '/admissions', 'btn_text_2' => 'Learn More', 'btn_url_2' => '/about', 'position' => 'left'],
            ['title' => 'Education in Human Values', 'description' => 'Where academics and character grow together.', 'btn_text_1' => 'Our Programs', 'btn_url_1' => '/programs', 'position' => 'center'],
            ['title' => 'Admissions Open', 'description' => 'Join our community of learners for the new academic year.', 'btn_text_1' => 'Apply Online', 'btn_url_1' => '/admissions', 'position' => 'left'],
        ];

        $created = 0;
        foreach ($items as $i => $item) {
            if (CmsSlider::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('title', $item['title'])->exists()) {
                continue;
            }
            CmsSlider::create($item + ['tenant_id' => $tenantId, 'photo' => null, 'is_active' => true, 'sort_order' => $i + 1]);
            $created++;
        }

        return $created;
    }

    // ── News posts ────────────────────────────────────────────────────────────
    private function news(string $tenantId): int
    {
        $authorId = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->value('id');
        $items = [
            ['title' => 'Annual Sports Day Celebrated with Great Enthusiasm', 'excerpt' => 'Students, teachers, and parents came together for a day of energy, teamwork, and sportsmanship.', 'body' => '<p>Our Annual Sports Day was a resounding success, with students competing in athletics, team games, and house events. Congratulations to all participants and winning houses for their spirit and discipline.</p>'],
            ['title' => 'Students Shine at the Inter-School Science Exhibition', 'excerpt' => 'Young innovators showcased creative projects and won several awards.', 'body' => '<p>Our students presented impressive science projects at the inter-school exhibition, earning praise from judges and bringing home multiple awards. We are proud of their curiosity and hard work.</p>'],
            ['title' => 'Admissions Now Open for the New Academic Year', 'excerpt' => 'Applications are now being accepted for Grade 1 to +2.', 'body' => '<p>We are pleased to announce that admissions are open for the new academic year. Families are warmly invited to visit the campus, meet our teachers, and apply online through our Admissions page.</p>'],
        ];

        $created = 0;
        foreach ($items as $i => $item) {
            $slug = Str::slug($item['title']);
            if (NewsPost::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('slug', $slug)->exists()) {
                continue;
            }
            NewsPost::create([
                'tenant_id' => $tenantId, 'author_id' => $authorId, 'title' => $item['title'], 'slug' => $slug,
                'excerpt' => $item['excerpt'], 'body' => $item['body'], 'status' => 'published', 'is_featured' => $i === 0,
                'show_on_website' => true, 'published_at' => now()->subDays($i * 3 + 1), 'news_date' => now()->subDays($i * 3 + 1)->toDateString(),
            ]);
            $created++;
        }

        return $created;
    }

    // ── Events ──────────────────────────────────────────────────────────────────
    private function events(string $tenantId): int
    {
        $items = [
            ['title' => 'Annual Function & Prize Distribution', 'venue' => 'School Auditorium', 'days' => 14, 'description' => 'A celebration of the year\'s achievements with performances and prize distribution.'],
            ['title' => 'Parent-Teacher Meeting', 'venue' => 'School Premises', 'days' => 21, 'description' => 'An opportunity for parents to discuss their child\'s progress with teachers.'],
            ['title' => 'Inter-House Sports Week', 'venue' => 'School Grounds', 'days' => 30, 'description' => 'A week of friendly competition across athletics and team sports.'],
        ];

        $created = 0;
        foreach ($items as $item) {
            $slug = Str::slug($item['title']);
            if (Event::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('slug', $slug)->exists()) {
                continue;
            }
            Event::create([
                'tenant_id' => $tenantId, 'title' => $item['title'], 'slug' => $slug, 'description' => $item['description'],
                'venue' => $item['venue'], 'start_date' => now()->addDays($item['days']), 'end_date' => now()->addDays($item['days']),
                'status' => 'published', 'is_featured' => false,
            ]);
            $created++;
        }

        return $created;
    }

    // ── Gallery albums (titles only — no images) ────────────────────────────────
    private function galleries(string $tenantId): int
    {
        $catId = CmsGalleryCategory::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('name', 'School Events')->value('id');
        if (! $catId) {
            $catId = CmsGalleryCategory::create(['tenant_id' => $tenantId, 'name' => 'School Events', 'sort_order' => 1])->id;
        }

        $albums = ['Annual Function', 'Sports Day', 'Science Exhibition', 'Cultural Program'];
        $created = 0;
        foreach ($albums as $i => $title) {
            if (CmsGallery::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('title', $title)->exists()) {
                continue;
            }
            CmsGallery::create([
                'tenant_id' => $tenantId, 'category_id' => $catId, 'title' => $title,
                'description' => "Photos from our {$title} celebration.", 'thumb_image' => null,
                'show_on_website' => true, 'main_gallery' => $i === 0, 'sort_order' => $i + 1,
            ]);
            $created++;
        }

        return $created;
    }

    // ── Page heroes (home / about / contact / programs / admissions / news / events / testimonials) ──
    private function heroes(string $tenantId): int
    {
        $school = self::SCHOOL;
        $short  = self::SHORT;

        $heroes = [
            [
                'page_slug' => 'home', 'page_label' => 'Home Page Hero',
                'badge_text' => 'Grade 1 to +2 · Value-Based Education',
                'heading' => $school,
                'subheading' => 'Nurturing excellence and character from Grade 1 to +2, with a dedicated focus on holistic development and human values.',
                'primary_button_text' => 'Apply for Admission', 'primary_button_url' => '/admissions',
                'secondary_button_text' => 'Learn More', 'secondary_button_url' => '/about',
                'badge_style' => 'white', 'min_height' => '100dvh', 'text_align' => 'center', 'show_rings' => false,
                'stats' => [['value' => '500+', 'label' => 'Students'], ['value' => '40+', 'label' => 'Teachers'], ['value' => '25', 'label' => 'Years'], ['value' => '4', 'label' => 'Programmes']],
                'meta_title' => "{$school} — Education in Human Values",
                'meta_description' => "{$school}: a value-based school from Grade 1 to +2. Admissions open for the new academic year.",
            ],
            [
                'page_slug' => 'about', 'page_label' => 'About Us Hero',
                'badge_text' => 'Transforming Lives Since 2000',
                'heading' => 'About Us',
                'subheading' => 'Education in Human Values — a place where every student is seen, valued, and guided to grow.',
                'badge_style' => 'white', 'min_height' => '68vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "About Us — {$school}",
                'meta_description' => 'Learn about our mission, values, and journey of value-based education.',
            ],
            [
                'page_slug' => 'programs', 'page_label' => 'Academic Programs Hero',
                'badge_text' => 'Grade 1 to +2 Level',
                'heading' => 'Academic Programs',
                'subheading' => "Comprehensive education from foundation to specialisation, unlocking every student's potential.",
                'primary_button_text' => 'Explore Programs', 'primary_button_url' => '#programs-overview',
                'secondary_button_text' => 'Apply Today', 'secondary_button_url' => '/admissions',
                'badge_style' => 'gold', 'min_height' => '68vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "Academic Programs — {$school}",
                'meta_description' => 'Explore our Primary, Secondary, +2 Science and +2 Management programs.',
            ],
            [
                'page_slug' => 'admissions', 'page_label' => 'Admissions Hero',
                'badge_text' => 'Admissions Open',
                'heading' => "Apply to {$short}",
                'subheading' => 'Join our community of learners and begin a journey of excellence, character, and human values.',
                'primary_button_text' => 'Apply Online Now', 'primary_button_url' => '#form',
                'secondary_button_text' => 'Required Documents', 'secondary_button_url' => '#documents',
                'badge_style' => 'gold', 'min_height' => '68vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "Admissions — {$school}",
                'meta_description' => 'Apply for admission. Admissions open for the new academic year.',
            ],
            [
                'page_slug' => 'contact', 'page_label' => 'Contact Hero',
                'badge_text' => 'We Are Here to Help',
                'heading' => 'Contact Us',
                'subheading' => 'Reach our admissions, transport, academic, and school office teams from one friendly place.',
                'primary_button_text' => 'Send a Message', 'primary_button_url' => '#contact-form',
                'secondary_button_text' => 'View Location', 'secondary_button_url' => '#map',
                'badge_style' => 'gold', 'min_height' => '68vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "Contact Us — {$school}",
                'meta_description' => "Contact {$school} for admissions, school visits, transport, accounts, and general enquiries.",
            ],
            [
                'page_slug' => 'news', 'page_label' => 'News Hero',
                'badge_text' => 'School Updates', 'heading' => 'News & Updates',
                'subheading' => 'Stay informed about achievements, events, announcements, and stories from our school community.',
                'badge_style' => 'gold', 'min_height' => '48vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "News & Updates — {$school}",
                'meta_description' => 'Read the latest news, announcements, achievements, and school updates.',
            ],
            [
                'page_slug' => 'events', 'page_label' => 'Events Hero',
                'badge_text' => 'School Calendar', 'heading' => 'Events',
                'subheading' => 'Stay up to date with upcoming school events, competitions, celebrations, and important programmes.',
                'primary_button_text' => 'Open Calendar', 'primary_button_url' => '/calendar',
                'badge_style' => 'gold', 'min_height' => '48vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "Events — {$school}",
                'meta_description' => 'View upcoming events, competitions, celebrations, and school programmes.',
            ],
            [
                'page_slug' => 'testimonials', 'page_label' => 'Testimonials Hero',
                'badge_text' => 'Parent & Student Voices', 'heading' => 'Testimonials',
                'subheading' => 'Real experiences from families, students, and alumni who have grown with value-based education.',
                'primary_button_text' => 'Apply for Admission', 'primary_button_url' => '/admissions',
                'secondary_button_text' => 'Contact Us', 'secondary_button_url' => '/contact',
                'badge_style' => 'gold', 'min_height' => '68vh', 'text_align' => 'center', 'show_rings' => true,
                'meta_title' => "Testimonials — {$school}",
                'meta_description' => 'Read testimonials from parents, students, and alumni.',
            ],
        ];

        $created = 0;
        foreach ($heroes as $h) {
            $exists = PageHero::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->where('page_slug', $h['page_slug'])->exists();
            if ($exists) {
                continue;
            }
            PageHero::create($h + [
                'tenant_id' => $tenantId, 'bg_image_path' => null, 'bg_image_opacity' => 0.22,
                'bg_overlay_style' => 'dark', 'is_active' => true,
            ]);
            $created++;
        }

        return $created;
    }

    // ── Page bodies (home / about / contact) ────────────────────────────────────
    private function pages(string $tenantId): int
    {
        $school = self::SCHOOL;

        $pages = [
            [
                'slug' => 'home', 'title' => $school, 'is_visible' => true,
                'meta_title' => "{$school} — Education in Human Values",
                'meta_description' => "Welcome to {$school}, a value-based school nurturing excellence and character from Grade 1 to +2.",
                'content' => "<p>Welcome to {$school} — where academic excellence meets character and human values. For over two decades we have nurtured confident, compassionate, and capable young people, guiding every child from Grade 1 to +2.</p>",
            ],
            [
                'slug' => 'about', 'title' => "About {$school}", 'is_visible' => true,
                'meta_title' => "About Us — {$school}",
                'meta_description' => "Our mission, values, and journey of value-based education at {$school}.",
                'content' =>
                    "<h2>Our Story</h2>".
                    "<p>{$school} was founded with a simple belief: that true education shapes not only the mind but also the heart. Since 2000 we have grown into a vibrant learning community, blending a strong academic curriculum with Education in Human Values.</p>".
                    "<h2>Our Mission</h2>".
                    "<p>To provide holistic, value-based education that empowers every student to achieve academic excellence, develop strong character, and become a responsible citizen and lifelong learner.</p>".
                    "<h2>Our Vision</h2>".
                    "<p>To be a centre of learning where knowledge, discipline, and human values come together — preparing students to lead meaningful, purposeful lives.</p>".
                    "<h2>Core Values</h2>".
                    "<ul><li><strong>Truth</strong> — honesty and integrity in all we do.</li>".
                    "<li><strong>Right Conduct</strong> — discipline, responsibility, and respect.</li>".
                    "<li><strong>Peace</strong> — calm focus and self-confidence.</li>".
                    "<li><strong>Love</strong> — compassion and care for one another.</li>".
                    "<li><strong>Non-Violence</strong> — kindness towards people and the environment.</li></ul>",
            ],
            [
                'slug' => 'contact', 'title' => 'Contact Us', 'is_visible' => true,
                'meta_title' => "Contact Us — {$school}",
                'meta_description' => "Get in touch with {$school} for admissions, visits, and general enquiries.",
                'content' =>
                    "<p>We would love to hear from you. Whether you are exploring admissions, planning a school visit, or have a general question, our team is here to help.</p>".
                    "<ul><li><strong>Address:</strong> School Road, Kathmandu, Nepal</li>".
                    "<li><strong>Phone:</strong> +977-1-4000000</li>".
                    "<li><strong>Email:</strong> info@greenfield.edu.np</li>".
                    "<li><strong>Office Hours:</strong> Sunday–Friday, 9:00 AM – 4:00 PM</li></ul>",
            ],
        ];

        $created = 0;
        foreach ($pages as $p) {
            $exists = Page::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->where('slug', $p['slug'])->exists();
            if ($exists) {
                continue;
            }
            Page::create($p + ['tenant_id' => $tenantId]);
            $created++;
        }

        return $created;
    }

    // ── Features ────────────────────────────────────────────────────────────────
    private function features(string $tenantId): int
    {
        $items = [
            ['title' => 'Experienced Faculty', 'icon' => 'bi-person-video3', 'description' => 'Dedicated, qualified teachers who mentor every student academically and personally.'],
            ['title' => 'Value-Based Education', 'icon' => 'bi-heart-fill', 'description' => 'Human values woven into daily learning — truth, right conduct, peace, love, and non-violence.'],
            ['title' => 'Modern Facilities', 'icon' => 'bi-building-gear', 'description' => 'Well-equipped science and computer labs, a rich library, and safe, spacious classrooms.'],
            ['title' => 'Sports & Co-Curriculars', 'icon' => 'bi-trophy-fill', 'description' => 'A vibrant programme of sports, arts, music, and clubs that build confidence and teamwork.'],
            ['title' => 'Safe Transportation', 'icon' => 'bi-bus-front-fill', 'description' => 'GPS-tracked school buses with trained staff so every journey is safe and monitored.'],
            ['title' => 'Boarding Facility', 'icon' => 'bi-house-heart-fill', 'description' => 'A caring, structured home-away-from-home with nutritious meals and 24/7 supervision.'],
        ];

        $created = 0;
        foreach ($items as $i => $item) {
            $exists = CmsFeature::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->where('title', $item['title'])->exists();
            if ($exists) {
                continue;
            }
            CmsFeature::create($item + ['tenant_id' => $tenantId, 'sort_order' => $i + 1]);
            $created++;
        }

        return $created;
    }

    // ── FAQs ──────────────────────────────────────────────────────────────────
    private function faqs(string $tenantId): int
    {
        $items = [
            ['q' => 'What grades does the school offer?', 'a' => 'We offer education from Grade 1 to +2 (Science and Management streams).'],
            ['q' => 'When do admissions open?', 'a' => 'Admissions open at the start of each academic year. Please see the Admissions page or contact the school office for the current schedule.'],
            ['q' => 'What documents are required for admission?', 'a' => 'A completed application form, the previous school’s transcript/marksheet, birth certificate, recent photographs, and a transfer certificate (for transferring students).'],
            ['q' => 'Does the school provide transportation?', 'a' => 'Yes. We operate GPS-tracked school buses on several routes with trained staff and real-time parent updates.'],
            ['q' => 'Is a boarding facility available?', 'a' => 'Yes, we offer a safe, supervised residential boarding facility with nutritious meals and structured study routines.'],
            ['q' => 'How can I contact the school?', 'a' => 'You can reach us via the Contact page, by phone, or by email — our office is open Sunday to Friday, 9:00 AM to 4:00 PM.'],
        ];

        $created = 0;
        foreach ($items as $i => $item) {
            $exists = Faq::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->where('question', $item['q'])->exists();
            if ($exists) {
                continue;
            }
            Faq::create(['tenant_id' => $tenantId, 'question' => $item['q'], 'answer' => $item['a'], 'sort_order' => $i + 1, 'is_visible' => true]);
            $created++;
        }

        return $created;
    }

    // ── Testimonials ────────────────────────────────────────────────────────────
    private function testimonials(string $tenantId): int
    {
        $items = [
            ['name' => 'Sita', 'surname' => 'Sharma', 'title' => 'Parent', 'rating' => 5, 'content' => 'The teachers truly care about each child. My daughter has grown in confidence and discipline, and she genuinely enjoys going to school every day.'],
            ['name' => 'Ramesh', 'surname' => 'Karki', 'title' => 'Parent', 'rating' => 5, 'content' => 'A wonderful balance of strong academics and good values. The communication from the school is excellent and the environment is safe and caring.'],
            ['name' => 'Anjali', 'surname' => 'Gurung', 'title' => 'Alumna, Class of 2021', 'rating' => 5, 'content' => 'The values I learned here shaped who I am today. The teachers pushed me to do my best while always being supportive. I am proud to be an alumna.'],
        ];

        $created = 0;
        foreach ($items as $item) {
            $exists = Testimonial::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)->where('author_name', $item['name'])->where('content', $item['content'])->exists();
            if ($exists) {
                continue;
            }
            Testimonial::create([
                'tenant_id' => $tenantId, 'author_name' => $item['name'], 'surname' => $item['surname'],
                'author_title' => $item['title'], 'content' => $item['content'], 'rating' => $item['rating'], 'is_featured' => true,
            ]);
            $created++;
        }

        return $created;
    }

    private function menu(string $tenantId): int
    {
        $before = CmsMenu::withoutGlobalScopes()->where('tenant_id', $tenantId)->count();
        CmsMenu::seedDefaults($tenantId);

        return CmsMenu::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() - $before;
    }
}
