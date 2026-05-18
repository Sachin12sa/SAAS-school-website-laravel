<?php

namespace Database\Seeders;

use App\Models\AcademicSessionModel;
use App\Models\Admission;
use App\Models\CertificateTemplate;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\CmsPageSection;
use App\Models\Event;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\Faq;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\MarksRegisterModel;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Models\Subject;
use App\Models\TeacherWebsite;
use App\Models\Tenant;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WebsiteShowcaseSeeder extends Seeder
{
    private array $galleryImages = [
        'cms/gallery/images/bDP4gFQvnEsLEpKvQh1CFNluDuwpUkgNjiMYQf03.jpg',
        'cms/gallery/images/2jnVzzFIJBod0aRi3sXvHyafDSuySdUtql4ubrYu.jpg',
        'cms/gallery/images/QMDFf4SeV5a1Nn8puitC1h4jNxt6PTH8P6LtCzSo.jpg',
        'cms/gallery/images/BoItW75GveF7Xoe4SEQAUx8QcHoJMvjhu4Y3o2bs.jpg',
        'cms/gallery/images/PqlfVlwILrfCxh03bdvMseuF7i30Oiof2tCCZxAI.jpg',
        'cms/gallery/images/0y9wC70bldh9eqEeJwRJL6kSdkNg2ij8hIxk9LS9.jpg',
    ];

    public function run(): void
    {
        $this->seedTenant('2633f8e8-bf94-4ee1-9422-a2bc4d69d6ac', $this->classic());
        $this->seedTenant('af2d6564-1bc1-455c-9421-0a25d41311db', $this->aurora());
    }

    private function seedTenant(string $tenantId, array $profile): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        tenancy()->initialize($tenant);

        $tenant->forceFill(['website_template' => $profile['template']])->save();
        $this->settings($profile['settings']);
        $this->pages($profile);
        $this->heroes($profile);
        $this->sections($profile);
        $this->homeBlocks($profile);
        $this->pageBlocks($profile);
        $this->navigation();
        $this->teachers($profile);
        $this->editorial($profile);
        $this->gallery($profile);
        $this->certificateTemplate($profile);
        $this->demoJourney($profile);

        tenancy()->end();
    }

    private function classic(): array
    {
        return [
            'template' => 'template_1',
            'settings' => [
                'school_name' => 'Evergreen International Academy',
                'cms_title' => 'Evergreen International Academy',
                'school_tagline' => 'Excellence from enquiry to graduation',
                'meta_description' => 'A flagship school website demo showing admissions, communication, results, certificates, galleries, and parent-ready digital services in one connected system.',
                'primary_color' => '#10233F', 'secondary_color' => '#C79A35', 'accent_color' => '#E8C765', 'surface_color' => '#F8F4EC',
                'nav_bg_color' => '#FFFFFF', 'nav_text_color' => '#10233F', 'hero_bg_color' => '#071427', 'hero_text_color' => '#FFFFFF',
                'footer_bg_color' => '#081526', 'footer_text_color' => '#E9E1D2', 'display_font' => 'cormorant', 'body_font' => 'jakarta',
                'nav_style' => 'two-tier', 'hero_style' => 'centered', 'animation_style' => 'elegant', 'particle_style' => 'stars',
                'section_shape' => 'clean', 'card_style' => 'lift', 'button_radius' => '12', 'card_radius' => '18', 'section_spacing' => '96',
                'school_email' => 'admissions@evergreenacademy.edu', 'email' => 'admissions@evergreenacademy.edu', 'mobile_no' => '+977 1 555 0188',
                'address' => 'Bansbari Heights, Kathmandu, Nepal', 'working_hours' => 'Sunday–Friday · 8:00 AM–4:30 PM',
                'online_admission' => 'enabled', 'admission_open' => 'true', 'show_admit_card' => 'enabled', 'show_exam_results' => 'enabled', 'show_certificates' => 'enabled',
                'admission_intro' => 'Complete a guided online application. Every submission reaches the SMS admissions desk instantly for review.',
                'admission_success_message' => 'Application received. Our admissions team will contact you within 2 working days.',
                'admission_class_options' => 'Grade 1|Grade 2|Grade 3|Grade 4|Grade 5|Grade 6|Grade 7|Grade 8|Grade 9|Grade 10|Grade 11|Grade 12',
                'footer_about_text' => 'A future-ready school where academic depth, digital operations, and human care work as one connected system.',
                'footer_badge_text' => 'Flagship Website Demo',
                'footer_cta_title' => 'See the full student journey in one school website',
                'footer_cta_text' => 'Admissions, notices, events, results, certificates, galleries, and parent confidence — beautifully connected to the system behind them.',
                'footer_cta_label' => 'Apply Online', 'footer_cta_url' => '/admissions',
            ],
            'hero' => ['scene' => 'classic', 'motion' => 'reveal'],
            'copy' => [
                'about' => 'Evergreen blends rigorous academics with warm pastoral care, expressive arts, and a digital backbone that keeps every family informed.',
                'mission' => 'Build capable, ethical learners who can think deeply, communicate clearly, and contribute generously.',
                'vision' => 'A school where excellence feels humane and every operational touchpoint earns trust.',
                'values' => 'Integrity, curiosity, compassion, discipline, and service.',
            ],
        ];
    }

    private function aurora(): array
    {
        return [
            'template' => 'template_2',
            'settings' => [
                'school_name' => 'Sathya Sai Sadan',
                'cms_title' => 'Sathya Sai Sadan',
                'school_tagline' => 'Education in Human Value',
                'meta_description' => 'A cinematic premium school website demo showing values-led education, admissions, student tools, galleries, results, and certificate workflows.',
                'primary_color' => '#0A1020', 'secondary_color' => '#22D3EE', 'accent_color' => '#A855F7', 'surface_color' => '#090B16',
                'nav_bg_color' => '#090B16', 'nav_text_color' => '#E9E8FF', 'hero_bg_color' => '#090B16', 'hero_text_color' => '#F7F3FF',
                'footer_bg_color' => '#090B16', 'footer_text_color' => '#D7D0EA', 'display_font' => 'cormorant', 'body_font' => 'jakarta',
                'nav_style' => 'glass', 'hero_style' => 'immersive', 'animation_style' => 'orbit', 'particle_style' => 'aurora',
                'section_shape' => 'glow', 'card_style' => 'glass', 'button_radius' => '999', 'card_radius' => '24', 'section_spacing' => '110',
                'school_email' => 'hello@sathyasaisadan.edu', 'email' => 'hello@sathyasaisadan.edu', 'mobile_no' => '+977 1 555 0244',
                'address' => 'Shanti Marg, Kathmandu, Nepal', 'working_hours' => 'Sunday–Friday · 8:00 AM–4:00 PM',
                'online_admission' => 'enabled', 'admission_open' => 'true', 'show_admit_card' => 'enabled', 'show_exam_results' => 'enabled', 'show_certificates' => 'enabled',
                'admission_intro' => 'Begin the journey online. Every family enquiry becomes a structured application inside the school system.',
                'admission_success_message' => 'Your application has entered our admissions desk. We will guide the next step shortly.',
                'admission_class_options' => 'Nursery|LKG|UKG|Grade 1|Grade 2|Grade 3|Grade 4|Grade 5|Grade 6|Grade 7|Grade 8|Grade 9|Grade 10',
                'footer_about_text' => 'A luminous school community where values-led education meets intelligent operations and parent-ready digital services.',
                'footer_badge_text' => 'Premium Plus Showcase',
                'footer_cta_title' => 'Where school identity meets school intelligence',
                'footer_cta_text' => 'A cinematic website that still works hard: admissions, galleries, outcomes, student tools, and storytelling in one orbit.',
                'footer_cta_label' => 'Begin the Journey', 'footer_cta_url' => '/admissions',
            ],
            'hero' => ['scene' => 'orbital', 'motion' => 'orbit'],
            'copy' => [
                'about' => 'Sathya Sai Sadan pairs timeless human values with modern learning systems so beauty, discipline, and usefulness move together.',
                'mission' => 'Nurture wisdom, compassion, and academic strength in every child.',
                'vision' => 'A campus where inner light and intelligent systems make education feel whole.',
                'values' => 'Truth, right conduct, peace, love, and non-violence.',
            ],
        ];
    }

    private function settings(array $settings): void
    {
        foreach ($settings as $key => $value) SiteSetting::set($key, $value);
    }

    private function pages(array $profile): void
    {
        foreach ([
            'home' => 'Home', 'about' => 'About Us', 'programs' => 'Programs', 'life-at-ssss' => 'Life at School',
            'boarding' => 'Boarding', 'transportation' => 'Transportation', 'admit-card' => 'Admit Card',
            'exam-results' => 'Exam Results', 'certificates' => 'Certificates',
        ] as $slug => $title) {
            Page::updateOrCreate(
                ['tenant_id' => tenant('id'), 'slug' => $slug],
                ['tenant_id' => tenant('id'), 'title' => $title, 'content' => '<p>'.e($profile['copy']['about']).'</p>', 'is_visible' => true]
            );
        }
    }

    private function heroes(array $profile): void
    {
        $heroes = [
            'home' => ['badge' => $profile['template'] === 'template_1' ? 'Flagship School Experience' : 'Premium Plus · Immersive Edition', 'heading' => $profile['template'] === 'template_1' ? 'A school website that carries the whole journey' : 'Where wisdom becomes a living system', 'sub' => $profile['template'] === 'template_1' ? 'From first enquiry to final certificate, every public touchpoint feels polished, useful, and connected.' : 'A cinematic school website where values, beauty, and essential student services remain within reach.', 'primary' => ['Apply Online','/admissions'], 'secondary' => ['View Results','/exam-results']],
            'about' => ['badge'=>'About Us','heading'=>'Built on trust, carried by excellence','sub'=>$profile['copy']['about']],
            'programs' => ['badge'=>'Academics','heading'=>'Pathways for every stage','sub'=>'Clear programmes, strong outcomes, and room for every learner to grow.'],
            'life-at-ssss' => ['badge'=>'Campus Life','heading'=>'A school life families can picture','sub'=>'Clubs, culture, care, celebrations, and visible student belonging.'],
            'boarding' => ['badge'=>'Residential Life','heading'=>'Boarding with warmth and structure','sub'=>'Safe routines, pastoral care, study support, and a true second home.'],
            'transportation' => ['badge'=>'Transport','heading'=>'Routes built around safety','sub'=>'Clear pickup plans, trusted staff, and confident daily movement.'],
            'admissions' => ['badge'=>'Admissions','heading'=>'Begin the journey online','sub'=>'A polished website form that lands directly inside the SMS admissions desk.'],
            'teachers' => ['badge'=>'Faculty','heading'=>'Mentors worth meeting','sub'=>'Experienced educators with warmth, clarity, and care.'],
            'gallery' => ['badge'=>'Gallery','heading'=>'Moments that make the school memorable','sub'=>'Campus life, events, classrooms, and culture in motion.'],
            'news' => ['badge'=>'News','heading'=>'Stories that keep families close','sub'=>'Announcements, achievements, and school updates.'],
            'events' => ['badge'=>'Events','heading'=>'A calendar with energy','sub'=>'Open houses, orientations, showcases, and community moments.'],
            'testimonials' => ['badge'=>'Families','heading'=>'Trust, in their own words','sub'=>'What parents notice when the school feels organized.'],
            'contact' => ['badge'=>'Contact','heading'=>'Visit, call, or write','sub'=>'A clear path from curiosity to conversation.'],
            'admit-card' => ['badge'=>'Student Portal','heading'=>'Admit cards without office queues','sub'=>'Students can search securely using school records already held in SMS.'],
            'exam-results' => ['badge'=>'Student Portal','heading'=>'Published results, instantly accessible','sub'=>'Marks entered in SMS become public results only when officially published.'],
            'certificates' => ['badge'=>'Student Portal','heading'=>'Certificates with a real system behind them','sub'=>'Active certificate templates and student records meet in one trustworthy flow.'],
        ];

        foreach ($heroes as $slug => $hero) {
            PageHero::updateOrCreate(
                ['tenant_id' => tenant('id'), 'page_slug' => $slug],
                [
                    'tenant_id' => tenant('id'), 'page_slug' => $slug, 'page_label' => Str::headline($slug).' Hero',
                    'badge_text' => $hero['badge'], 'heading' => $hero['heading'], 'subheading' => $hero['sub'],
                    'primary_button_text' => $hero['primary'][0] ?? null, 'primary_button_url' => $hero['primary'][1] ?? null,
                    'secondary_button_text' => $hero['secondary'][0] ?? null, 'secondary_button_url' => $hero['secondary'][1] ?? null,
                    'template_style' => $profile['hero']['scene'], 'animation_style' => $profile['hero']['motion'],
                    'min_height' => $slug === 'home' ? '100vh' : '62vh', 'text_align' => 'center', 'show_rings' => true,
                    'meta_title' => $hero['heading'], 'meta_description' => $hero['sub'], 'is_active' => true,
                ]
            );
        }
    }

    private function sections(array $profile): void
    {
        CmsPageSection::saveSection(tenant('id'), 'home', 'options', ['page_title' => SiteSetting::get('school_name'), 'meta_description' => SiteSetting::get('meta_description')]);
        CmsPageSection::saveSection(tenant('id'), 'about', 'about', [
            'title' => 'Our Story', 'description' => $profile['copy']['about'], 'who_we_are_title' => 'A school designed for both wonder and trust',
            'who_we_are_content' => $profile['copy']['about'].' Every classroom is supported by clear systems, thoughtful communication, and a culture that respects the whole child.',
            'mission_title' => 'Our Mission', 'mission_text' => $profile['copy']['mission'], 'vision_title' => 'Our Vision', 'vision_text' => $profile['copy']['vision'],
            'values_title' => 'Our Values', 'values_text' => $profile['copy']['values'],
        ]);
        CmsPageSection::saveSection(tenant('id'), 'admission', 'admission', ['title' => 'Online Admission', 'description' => 'Apply from anywhere. The application enters SMS immediately for staff review.']);
        CmsPageSection::saveSection(tenant('id'), 'contact', 'contact', ['box_title' => 'Talk to our admissions team', 'box_description' => 'Visit the campus, request a call, or send a message.', 'form_title' => 'Send us a message', 'submit_button_text' => 'Send enquiry']);
        foreach (['teachers','events','gallery','news','admit-card','exam-results','certificates','contact'] as $slug) {
            CmsPageSection::saveSection(tenant('id'), $slug, 'options', ['page_title' => Str::headline($slug), 'meta_description' => 'Explore '.Str::headline($slug).' at '.SiteSetting::get('school_name').'.']);
        }
    }

    private function homeBlocks(array $profile): void
    {
        PageBlock::homepage()->delete();
        $rows = $profile['template'] === 'template_1' ? [
            ['stats','School at a Glance','Proof in numbers',null,null,null,['items'=>[['value'=>'1,240+','label'=>'Students'],['value'=>'86','label'=>'Educators'],['value'=>'28','label'=>'Years'],['value'=>'98%','label'=>'Pass Rate']]]],
            ['about_intro','Built for trust. Designed for action.','Why Evergreen', '<p>Parents can explore academics, apply online, inspect events, read news, and use student services from one elegant experience.</p>', 'Explore Our Story','/about',[]],
            ['cards','One connected school journey','Platform Showcase',null,null,null,['items'=>[['title'=>'Online Admission','description'=>'Website applications arrive inside SMS for review.'],['title'=>'Exam Results','description'=>'Published marks become student-facing lookups.'],['title'=>'Certificates','description'=>'Templates and student records meet beautifully.']]]],
            ['programs','Academic pathways with operational depth','Programs',null,'View Programs','/programs',['items'=>[['title'=>'Primary School','badge'=>'Grades 1–5','description'=>'Strong foundations, care, and family trust.'],['title'=>'Middle School','badge'=>'Grades 6–8','description'=>'Inquiry, clubs, discipline, and progress.'],['title'=>'Senior School','badge'=>'Grades 9–12','description'=>'Results, certificates, and future readiness.']]]],
            ['steps','From first click to full enrolment','Workflow',null,null,null,['items'=>[['title'=>'Discover','description'=>'A premium public website earns attention.'],['title'=>'Apply','description'=>'Parents submit a guided digital form.'],['title'=>'Operate','description'=>'SMS carries admissions, results, and records forward.']]]],
            ['news_feed','Latest News & Updates','Communication',null,'View News','/news',[]],
            ['events_feed','Upcoming Events','Community',null,'View Events','/events',[]],
            ['testimonial_slider','What Families Notice','Trust',null,null,null,[]],
            ['cta_banner','A website that sells the school before the first visit','Admissions are open. Let the platform prove the school is ready.',null,'Apply Now','/admissions',[]],
        ] : [
            ['about_intro','A school where <em class="plus-gradient">light</em> meets infrastructure','About','<p>Human values remain the soul; digital systems remove friction from every family, student, and staff interaction.</p>',null,null,[]],
            ['programs','A pathway for every <em class="plus-gradient">stage</em>','Programmes',null,null,'/programs',['items'=>[['title'=>'Foundations','badge'=>'Primary','description'=>'Curiosity, care, attendance, and family trust.','icon'=>'book'],['title'=>'Discovery','badge'=>'Middle','description'=>'Activities, guidance, and visible progress.','icon'=>'compass'],['title'=>'Launch','badge'=>'Senior','description'=>'Exams, certificates, and confident outcomes.','icon'=>'award']]]],
            ['cards','The website is part of the system','Connected Services',null,null,null,['items'=>[['title'=>'Admissions','description'=>'Applications flow straight into SMS.','icon'=>'sparkles'],['title'=>'Results','description'=>'Published marks surface as student lookups.','icon'=>'award'],['title'=>'Certificates','description'=>'Templates become trusted records.','icon'=>'heart']]]],
            ['legacy','From first click to final certificate','Student Journey',null,null,null,['timeline'=>[['year'=>'01','title'=>'Discover','text'=>'Parents meet a premium website.'],['year'=>'02','title'=>'Apply','text'=>'Admissions arrive inside SMS.'],['year'=>'03','title'=>'Progress','text'=>'Exams and communication stay connected.'],['year'=>'04','title'=>'Graduate','text'=>'Certificates close the loop.']]]],
            ['gallery_preview','Life at <em class="plus-gradient">Sadan</em>','Moments',null,null,null,[]],
            ['values','The <em class="plus-gradient">lotus</em> of trust','Five Human Values',null,null,null,['items'=>[['title'=>'Sathya'],['title'=>'Dharma'],['title'=>'Shanti'],['title'=>'Prema'],['title'=>'Ahimsa']]]],
            ['cta_banner','Begin your child’s journey','Admissions are open. Experience a website that does more than look beautiful.',null,'Schedule a Visit','/admissions',['sanskrit'=>'विद्यां ददाति विनयम्']],
        ];

        foreach ($rows as $i => [$type,$title,$subtitle,$content,$button,$url,$extra]) {
            PageBlock::create(['tenant_id'=>tenant('id'),'page_id'=>null,'template_key'=>$profile['template'],'type'=>$type,'title'=>$title,'subtitle'=>$subtitle,'content'=>$content,'button_text'=>$button,'button_url'=>$url,'extra'=>$extra,'settings'=>[],'order'=>$i+1,'sort_order'=>$i+1,'is_visible'=>true]);
        }
    }

    private function pageBlocks(array $profile): void
    {
        $pages = [
            'programs' => [
                ['cards','Programmes that grow with the child','Academic Pathways',null,null,null,['items'=>[['title'=>'Foundation Years','description'=>'Literacy, numeracy, curiosity, and joyful routines.'],['title'=>'Middle Years','description'=>'Inquiry, projects, clubs, and visible confidence.'],['title'=>'Senior Years','description'=>'Exam readiness, leadership, and future planning.']]]],
                ['comparison','More than subjects','Whole-child development','<p>Academic systems, student support, arts, sports, and parent communication all reinforce one another.</p>',null,null,['items'=>[['title'=>'Learning','description'=>'Curriculum and assessment'],['title'=>'Care','description'=>'Attendance and wellbeing'],['title'=>'Growth','description'=>'Activities and leadership']]]],
            ],
            'life-at-ssss' => [
                ['cards','Life beyond the timetable','Campus Life',null,null,null,['items'=>[['title'=>'Clubs','description'=>'Music, robotics, debate, service, and arts.'],['title'=>'Celebrations','description'=>'Assemblies, festivals, showcases, and exhibitions.'],['title'=>'Wellbeing','description'=>'Counselling, mentoring, and student voice.']]]],
                ['timeline','A day with rhythm','Daily Experience',null,null,null,['timeline'=>[['year'=>'08:00','title'=>'Arrival','text'=>'Warm welcome and attendance.'],['year'=>'10:30','title'=>'Discovery','text'=>'Lessons, labs, and collaboration.'],['year'=>'15:30','title'=>'Enrichment','text'=>'Sports, clubs, reflection.']]]],
            ],
            'boarding' => [
                ['cards','Residential life with care','Boarding',null,null,null,['items'=>[['title'=>'Safe Homes','description'=>'Wardens, routines, health checks, and secure spaces.'],['title'=>'Study Support','description'=>'Supervised prep and academic mentoring.'],['title'=>'Balanced Living','description'=>'Nutrition, recreation, rest, and belonging.']]]],
            ],
            'transportation' => [
                ['routes','Transport parents can trust','Routes',null,null,null,['items'=>[['title'=>'North Route','description'=>'Bansbari · Maharajgunj · Campus'],['title'=>'East Route','description'=>'Chabahil · Bouddha · Campus'],['title'=>'South Route','description'=>'Lalitpur · Tripureshwor · Campus']]]],
                ['steps','How transport works','Safety Flow',null,null,null,['items'=>[['title'=>'Register','description'=>'Choose a route during admission.'],['title'=>'Track','description'=>'Admin keeps transport records centralized.'],['title'=>'Arrive','description'=>'Students move with predictable care.']]]],
            ],
        ];

        foreach ($pages as $slug => $blocks) {
            $page = Page::where('slug', $slug)->first();
            if (! $page) continue;
            PageBlock::where('page_id', $page->id)->delete();
            foreach ($blocks as $i => [$type,$title,$subtitle,$content,$button,$url,$extra]) {
                PageBlock::create(['tenant_id'=>tenant('id'),'page_id'=>$page->id,'template_key'=>$profile['template'],'type'=>$type,'title'=>$title,'subtitle'=>$subtitle,'content'=>$content,'button_text'=>$button,'button_url'=>$url,'extra'=>$extra,'settings'=>[],'order'=>$i+1,'sort_order'=>$i+1,'is_visible'=>true]);
            }
        }
    }

    private function navigation(): void
    {
        $menu = Menu::updateOrCreate(['tenant_id'=>tenant('id'),'location'=>'header'],['tenant_id'=>tenant('id'),'name'=>'Main Menu','location'=>'header','is_active'=>true]);
        MenuItem::where('menu_id',$menu->id)->delete();
        $roots = [['Home','/'],['About','/about'],['Programs','/programs'],['Life at School','/life-at-ssss'],['Boarding','/boarding'],['Transportation','/transportation'],['Admissions','/admissions'],['Gallery','/gallery'],['More','#'],['Contact','/contact']];
        $more = null;
        foreach ($roots as $i => [$title,$url]) { $item = MenuItem::create(['tenant_id'=>tenant('id'),'menu_id'=>$menu->id,'title'=>$title,'url'=>$url,'target'=>'_self','sort_order'=>$i,'is_visible'=>true,'template_key'=>'all']); if ($title === 'More') $more = $item; }
        foreach ([['News','/news'],['Events','/events'],['Testimonials','/testimonials'],['Teachers','/teachers'],['Admit Card','/admit-card'],['Exam Results','/exam-results'],['Certificates','/certificates']] as $i => [$title,$url]) MenuItem::create(['tenant_id'=>tenant('id'),'menu_id'=>$menu->id,'title'=>$title,'url'=>$url,'target'=>'_self','parent_id'=>$more->id,'sort_order'=>$i,'is_visible'=>true,'template_key'=>'all']);
    }

    private function teachers(array $profile): void
    {
        TeacherWebsite::where('tenant_id', tenant('id'))->delete();
        foreach ([
            ['Dr. Maya Shrestha','Principal','Leadership','Guides school culture with academic rigour and compassionate clarity.'],
            ['Arjun Koirala','STEM Lead','Science','Builds inquiry-led classrooms where concepts become confidence.'],
            ['Nisha Rai','Wellbeing Coordinator','Student Care','Connects pastoral support, communication, and family trust.'],
            ['Sanjay Gurung','Arts Mentor','Creative Arts','Helps students speak with imagination, discipline, and joy.'],
        ] as $i => [$name,$designation,$department,$bio]) {
            TeacherWebsite::create(['tenant_id'=>tenant('id'),'name'=>$name,'designation'=>$designation,'department'=>$department,'bio'=>$bio,'is_featured'=>true,'sort_order'=>$i+1]);
        }
    }

    private function editorial(array $profile): void
    {
        foreach ([
            ['Why connected admissions change parent trust','Families judge school readiness from the first form they fill.'],
            ['Results day without office queues','Published marks become self-service student lookups.'],
            ['A certificate journey that feels official','Templates, records, and verification can live in one ecosystem.'],
            ['How digital communication strengthens school culture','News, events, and notices keep families close to the school story.'],
        ] as $i => [$title,$excerpt]) NewsPost::updateOrCreate(['tenant_id'=>tenant('id'),'slug'=>Str::slug($title)],['tenant_id'=>tenant('id'),'title'=>$title,'excerpt'=>$excerpt,'body'=>'<p>'.$excerpt.'</p>','status'=>'published','published_at'=>now()->subDays($i),'show_on_website'=>true,'news_date'=>now()->subDays($i)]);
        foreach ([['Open House & Campus Tour',7],['Digital Parent Orientation',14],['Student Showcase Evening',21]] as [$title,$days]) Event::updateOrCreate(['tenant_id'=>tenant('id'),'slug'=>Str::slug($title)],['tenant_id'=>tenant('id'),'title'=>$title,'description'=>'A showcase event for families exploring the school experience.','venue'=>'Main Campus','start_date'=>now()->addDays($days),'end_date'=>now()->addDays($days)->addHours(2),'status'=>'upcoming','is_featured'=>true]);
        foreach ([['Aarati Sharma','Parent','The website made the school feel organized before we even visited.'],['Rohan Karki','Alumni Parent','Admissions, notices, and results felt connected instead of scattered.'],['Sujata Basnet','Parent','It looked premium, but what impressed us most was how useful every page was.']] as [$name,$role,$content]) Testimonial::updateOrCreate(['tenant_id'=>tenant('id'),'author_name'=>$name],['tenant_id'=>tenant('id'),'author_name'=>$name,'author_title'=>$role,'content'=>$content,'rating'=>5,'is_featured'=>true]);
        foreach ([['Can parents apply online?','Yes. Website applications appear inside SMS under Online Admission.'],['Can students check results online?','Yes. Once marks are published in SMS, students can search results by class and roll or admission number.'],['Can certificates be shown publicly?','Yes. Active student certificate templates appear on the certificate lookup page.'],['Can every school keep its own colors?','Yes. Both templates inherit each tenant’s color system and typography choices.']] as $i => [$q,$a]) Faq::updateOrCreate(['tenant_id'=>tenant('id'),'question'=>$q],['tenant_id'=>tenant('id'),'answer'=>$a,'sort_order'=>$i+1,'is_visible'=>true]);
    }

    private function gallery(array $profile): void
    {
        Gallery::where('tenant_id', tenant('id'))->delete();
        foreach ([['Campus & Classrooms','Spaces designed for focus, warmth, and belonging.'],['Events & Culture','Celebrations, exhibitions, and community life.']] as $g => [$name,$description]) {
            $gallery = Gallery::create(['tenant_id'=>tenant('id'),'name'=>$name,'description'=>$description,'cover_image'=>$this->galleryImages[$g * 3],'sort_order'=>$g+1]);
            foreach (array_slice($this->galleryImages, $g * 3, 3) as $i => $path) GalleryImage::create(['tenant_id'=>tenant('id'),'gallery_id'=>$gallery->id,'caption'=>$name.' '.($i+1),'image_path'=>$path,'sort_order'=>$i+1]);
        }
    }

    private function certificateTemplate(array $profile): void
    {
        CertificateTemplate::updateOrCreate(['tenant_id'=>tenant('id'),'name'=>'Student Achievement Certificate'],['tenant_id'=>tenant('id'),'applicable_user'=>'student','page_layout'=>'A4_landscape','content'=>'<h1>Certificate of Achievement</h1><p>This certifies that {student_name} has successfully completed the school requirement.</p>','status'=>1,'is_delete'=>0,'template_style'=>$profile['template']==='template_1'?'classic':'modern','accent_color'=>SiteSetting::get('secondary_color'),'text_color'=>SiteSetting::get('primary_color'),'font_family'=>'serif','border_style'=>'double','background_opacity'=>10]);
    }

    private function demoJourney(array $profile): void
    {
        $creatorId = User::where('tenant_id', tenant('id'))->where('user_type', 1)->value('id') ?: User::where('tenant_id', tenant('id'))->value('id');
        $session = AcademicSessionModel::updateOrCreate(['tenant_id'=>tenant('id'),'name'=>'DEMO-2083-'.tenant('subdomain')],['tenant_id'=>tenant('id'),'label'=>'Academic Year 2083','start_date'=>'2026-04-14','end_date'=>'2027-04-13','is_current'=>1,'status'=>0,'is_delete'=>0,'created_by'=>$creatorId]);
        $class = ClassModel::updateOrCreate(['tenant_id'=>tenant('id'),'name'=>'Grade 1'],['tenant_id'=>tenant('id'),'status'=>0,'is_delete'=>0,'created_by'=>$creatorId]);
        $section = ClassSectionModel::updateOrCreate(['tenant_id'=>tenant('id'),'class_id'=>$class->id,'name'=>'A'],['tenant_id'=>tenant('id'),'capacity'=>30,'status'=>0,'is_delete'=>0,'created_by'=>$creatorId]);
        $student = User::updateOrCreate(['tenant_id'=>tenant('id'),'admission_number'=>'DEMO-2083-001'],['tenant_id'=>tenant('id'),'user_type'=>3,'name'=>'Aarav','last_name'=>'Sharma','username'=>Str::slug(tenant('subdomain').'-demo-student'), 'password'=>Hash::make('password123'),'admission_number'=>'DEMO-2083-001','roll_number'=>'101','class_id'=>$class->id,'section_id'=>$section->id,'session_id'=>$session->id,'gender'=>'Male','status'=>1,'is_delete'=>0]);
        $subject = Subject::updateOrCreate(['tenant_id'=>tenant('id'),'name'=>'Integrated Studies'],['tenant_id'=>tenant('id'),'code'=>'DEMO-IS','type'=>0,'credit_hour'=>4,'theory_full_marks'=>75,'practical_full_marks'=>25,'status'=>0,'is_delete'=>0,'created_by'=>$creatorId]);
        $exam = ExamModel::updateOrCreate(['tenant_id'=>tenant('id'),'name'=>'Showcase Term Examination'],['tenant_id'=>tenant('id'),'academic_session_id'=>$session->id,'exam_type'=>'term','note'=>'Public demo result for website showcase','is_publish'=>1,'is_delete'=>0,'created_by'=>$creatorId]);
        $schedule = ExamScheduleModel::updateOrCreate(['tenant_id'=>tenant('id'),'exam_id'=>$exam->id,'class_id'=>$class->id,'section_id'=>$section->id,'subject_id'=>$subject->id],['tenant_id'=>tenant('id'),'exam_date'=>now()->subDays(10)->toDateString(),'start_time'=>'10:00:00','end_time'=>'12:00:00','room_number'=>'A-101','full_mark'=>100,'passing_mark'=>35,'theory_full_marks'=>75,'practical_full_marks'=>25,'created_by'=>$creatorId]);
        MarksRegisterModel::updateOrCreate(['tenant_id'=>tenant('id'),'student_id'=>$student->id,'exam_schedule_id'=>$schedule->id],['tenant_id'=>tenant('id'),'exam_id'=>$exam->id,'class_id'=>$class->id,'class_work'=>10,'home_work'=>10,'test_work'=>10,'exam'=>56,'theory_obtained'=>56,'practical_obtained'=>20,'full_mark'=>100,'passing_mark'=>35,'created_by'=>$creatorId]);
        Admission::updateOrCreate(['tenant_id'=>tenant('id'),'parent_email'=>'demo.parent@example.com'],['tenant_id'=>tenant('id'),'student_name'=>'Mira Sharma','date_of_birth'=>'2019-05-12','gender'=>'female','applying_for_class'=>'Grade 1','parent_name'=>'Sita Sharma','parent_email'=>'demo.parent@example.com','parent_phone'=>'9800000000','address'=>'Kathmandu, Nepal','message'=>'Submitted from the public website demo flow.','status'=>'reviewing']);
    }
}
