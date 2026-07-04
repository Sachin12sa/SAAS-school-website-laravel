<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingSection extends Model
{
    protected $fillable = [
        'key', 'type', 'eyebrow', 'title', 'subtitle', 'content',
        'items', 'settings', 'sort_order', 'is_visible',
    ];

    protected static function booted(): void
    {
        // Landing content changed → home-page data cache is stale.
        $bust = fn () => \App\Http\Controllers\Central\LandingController::bustCache();
        static::saved($bust);
        static::deleted($bust);
    }

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'settings' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public static function defaults(): array
    {
        return [
            ['key'=>'hero','type'=>'hero','eyebrow'=>'Trusted by Schools Across Nepal','title'=>'Run Your School|With One Flow','subtitle'=>'Shikshara is a complete cloud-based school management platform with AI built into daily work. From admissions to exams, fees to hostel — every function stays connected, easier to understand, and faster to act on.','items'=>[
                ['label'=>'Register Your School','url'=>'#register','icon'=>'bi-rocket-takeoff-fill','style'=>'primary'],
                ['label'=>'See a Demo','url'=>'#demo','icon'=>'bi-play-circle-fill','style'=>'secondary'],
                ['label'=>'AI-assisted workflows'],['label'=>'14-day free trial'],['label'=>'Setup in minutes'],
            ]],
            ['key'=>'stats','type'=>'stats','title'=>'Platform Metrics','items'=>[
                ['value'=>'{school_count}+','label'=>'Active Schools'],['value'=>'21+','label'=>'Modules Included'],['value'=>'99.9%','label'=>'Uptime Guarantee'],['value'=>'24/7','label'=>'Support Available'],
            ]],
            ['key'=>'features','type'=>'features','eyebrow'=>"WHAT'S INCLUDED",'title'=>'Everything Your School Needs','subtitle'=>'One platform to manage students, staff, academics, finances, communication, and AI-assisted decisions — designed for schools of all sizes.','items'=>[
                ['icon'=>'bi-people-fill','tone'=>'blue','title'=>'Student Management','description'=>'Complete student lifecycle with AI signals for attendance risk, missing records, and parent follow-up.'],
                ['icon'=>'bi-cash-coin','tone'=>'orange','title'=>'Fee Management','description'=>'Automated billing plus AI-assisted fee reminders, overdue insights, and collection follow-up drafts.'],
                ['icon'=>'bi-journal-check','tone'=>'green','title'=>'Examinations & Results','description'=>'Scheduling, mark entry, report cards, and AI report remarks written from each student\'s performance.'],
                ['icon'=>'bi-stars','tone'=>'orange','title'=>'AI Copilot','description'=>'Ask questions in plain language and get quick answers across attendance, fees, exams, staff, and school records.'],
                ['icon'=>'bi-megaphone-fill','tone'=>'blue','title'=>'AI Notices & Messages','description'=>'Draft notices, SMS, fee reminders, and parent updates in seconds using your school tone.'],
                ['icon'=>'bi-graph-up-arrow','tone'=>'green','title'=>'AI Analytics','description'=>'Spot weak topics, absent students, fee pressure, and class performance patterns before they become bigger problems.'],
            ]],
            ['key'=>'steps','type'=>'steps','eyebrow'=>'THE PROCESS','title'=>'Up and Running in 3 Steps','subtitle'=>'Getting started with Shikshara is simple. We handle the technical setup and help you turn on AI tools so your team can work faster from day one.','items'=>[
                ['number'=>'1','title'=>'Register Your School','description'=>'Fill in your school details, choose a plan, and submit. Applications are reviewed within 24 hours.'],
                ['number'=>'2','title'=>'We Set Up Your Portal','description'=>'Our team creates your portal, enables the right modules, and prepares AI settings for your school workflow.'],
                ['number'=>'3','title'=>'Start Smarter Daily Work','description'=>'Add students, collect fees, run exams, draft notices, and use AI insights to know what needs attention.'],
            ]],
            ['key'=>'modules','type'=>'modules','eyebrow'=>'21+ MODULES','title'=>'Complete School Coverage','subtitle'=>'Every module your school needs — with AI helpers across communication, reports, analytics, and daily decisions.','items'=>[
                ['emoji'=>'🎓','title'=>'Student Management'],['emoji'=>'💰','title'=>'Fee Collection'],['emoji'=>'📝','title'=>'Examinations'],['emoji'=>'🤖','title'=>'AI Copilot'],['emoji'=>'✨','title'=>'AI Notices'],['emoji'=>'📊','title'=>'AI Analytics'],['emoji'=>'📅','title'=>'Attendance'],['emoji'=>'🚌','title'=>'Transport'],['emoji'=>'🏠','title'=>'Hostel'],['emoji'=>'📚','title'=>'Library'],['emoji'=>'🖥️','title'=>'E-Classroom'],['emoji'=>'📋','title'=>'Lesson Plans'],['emoji'=>'👨‍🏫','title'=>'Staff Management'],['emoji'=>'🔔','title'=>'Notifications'],['emoji'=>'📸','title'=>'Gallery'],['emoji'=>'📰','title'=>'News & Events'],['emoji'=>'🌐','title'=>'School Website'],['emoji'=>'📱','title'=>'Parent Portal'],['emoji'=>'🆔','title'=>'ID Cards'],['emoji'=>'📜','title'=>'Certificates'],['emoji'=>'⚖️','title'=>'Payroll'],['emoji'=>'🩺','title'=>'Health Records'],['emoji'=>'📊','title'=>'Reports'],
            ]],
            ['key'=>'pricing','type'=>'pricing','eyebrow'=>'TRANSPARENT PRICING','title'=>'Simple, Honest Plans','subtitle'=>'Choose a plan that fits your school today, then upgrade when you want more AI assistance, analytics, automation, and support.'],
            ['key'=>'feature_details','type'=>'feature_details','eyebrow'=>'FULL FEATURE MAP','title'=>'Explore Every Module','subtitle'=>'See the complete Shikshara feature library by category, including daily operations, finance, hostel, transport, communication, analytics, and AI-assisted workflows.','settings'=>['colors'=>['background'=>'#FFF8EE','surface'=>'#FFFFFF','text'=>'#23291F','muted'=>'#66705F','accent'=>'#F5A623','primary'=>'#2D6A4F']]],
            ['key'=>'plan_details','type'=>'plan_details','eyebrow'=>'PLAN COMPARISON','title'=>'Compare Plans in Detail','subtitle'=>'Compare modules, support, and AI capabilities so each school can choose the right level of automation and intelligence.','settings'=>['show_prices'=>true,'plan_ids'=>[],'colors'=>['background'=>'#FFF8EE','surface'=>'#FFFFFF','text'=>'#23291F','muted'=>'#66705F','accent'=>'#F5A623','primary'=>'#2D6A4F']]],
            ['key'=>'demo','type'=>'demo','eyebrow'=>'TRY BEFORE YOU BUY','title'=>'See Shikshara|in Action','subtitle'=>'Request a personalized demo. We will show your school workflows, then show how AI can draft messages, explain reports, and surface the records that need attention.','items'=>[
                ['label'=>'Live walkthrough of the full admin dashboard'],['label'=>'AI Copilot, AI notices, report remarks, and analytics demo'],['label'=>'See all modules relevant to your school type'],['label'=>'Q&A session with our product team'],['label'=>'Demo environment ready within 24 hours'],
            ],'settings'=>['quote'=>'The demo helped us understand exactly how Shikshara and its AI tools would reduce daily admin work for our school. The setup was faster than expected and the support team has been outstanding.','quote_author'=>'Ram Prasad Shrestha','quote_role'=>'Principal, Shree Secondary School, Kathmandu']],
            ['key'=>'register','type'=>'register','eyebrow'=>'GET STARTED FREE','title'=>'Register Your|School Today','subtitle'=>'Submit your details and our team will review your application within 24 hours. Once approved, your portal is ready with the right modules and AI options for your school.','items'=>[
                ['label'=>'14-day free trial — no credit card required to start'],['label'=>'AI-ready portal for notices, reports, insights, and Copilot'],['label'=>'Your own subdomain — a dedicated URL just for your school'],['label'=>'All 21+ modules included — no feature lock-outs'],['label'=>'Data migration support — we help import existing records'],['label'=>'Free onboarding session — personalized training'],
            ],'settings'=>['next_steps'=>['You submit this registration form','Our team reviews your application within 24 hours','We provision your school portal and enable eligible AI tools','We email login credentials and subdomain','Your team starts with guided onboarding']]],
            ['key'=>'footer','type'=>'footer','title'=>'Shikshara','subtitle'=>'Where schools find their flow.','items'=>[
                ['group'=>'Product','links'=>[['label'=>'Features','url'=>'/features'],['label'=>'Modules','url'=>'/modules'],['label'=>'Pricing','url'=>'/plans']]],
                ['group'=>'Company','links'=>[['label'=>'Request Demo','url'=>'/#demo'],['label'=>'Contact','url'=>'/contact'],['label'=>'Register','url'=>'/#register'],['label'=>'School Login','url'=>'/login']]],
                ['group'=>'Legal','links'=>[['label'=>'Privacy Policy','url'=>'#'],['label'=>'Terms','url'=>'#']]],
            ]],
            // ── AI showcase (home page) ──────────────────────────────────────
            ['key'=>'ai','type'=>'ai','eyebrow'=>'Built-in AI · Your unfair advantage','title'=>'AI in |every corner| of your school.','subtitle'=>"Most school software just stores your data. Shikshara works with it — drafting messages, writing report remarks, spotting risks, and answering questions across the entire platform.",'items'=>[
                ['icon'=>'bi-megaphone-fill','title'=>'AI Notice & SMS','description'=>"Draft fee reminders, holiday notices and circulars in your school's tone — in seconds."],
                ['icon'=>'bi-journal-check','title'=>'AI Report Remarks','description'=>'Personalised report-card comments for every student, written from their own marks.'],
                ['icon'=>'bi-graph-up-arrow','title'=>'AI Attendance Insight','description'=>'Surface chronic absentees and at-risk patterns before they become problems.'],
                ['icon'=>'bi-cash-stack','title'=>'AI Fee Insight','description'=>'Predict which families may miss payments and reach out early.'],
                ['icon'=>'bi-clipboard2-data-fill','title'=>'AI Exam Insight','description'=>'See where a class is slipping and which topics need re-teaching.'],
                ['icon'=>'bi-shield-exclamation','title'=>'AI Risk Analysis','description'=>'Early warnings for dropout risk, fee stress and teacher burnout.'],
                ['icon'=>'bi-pencil-square','title'=>'AI Homework Generator','description'=>'Subject-wise homework and rubrics, ready to assign in a click.'],
                ['icon'=>'bi-whatsapp','title'=>'WhatsApp Assistant','description'=>'Parents get instant answers on WhatsApp — no portal login needed.'],
            ],'settings'=>[
                'right_title'=>'Ask in plain language. Act in one click.',
                'right_text'=>"The Copilot understands your school's data — attendance, fees, exams, staff — and turns a question into an answer plus a ready-to-send action. No reports to dig through.",
                'points'=>['Trained on your own policies & documents','Answers in seconds — in Nepali or English','Drafts notices, SMS and report remarks for you'],
                'chat_question'=>'Which students are at risk of dropping out this term?',
            ]],
            // ── Getting Started / Docs page ──────────────────────────────────
            ['key'=>'docs','type'=>'docs','eyebrow'=>'Getting Started','title'=>'Set up your school in an afternoon.','subtitle'=>'A step-by-step guide from creating your account to going live with attendance, fees, exams and AI. Follow it top to bottom — each step takes a few minutes.','items'=>[
                ['id'=>'create-school','icon'=>'bi-buildings','title'=>'Create your school','summary'=>'Register your school and get your own subdomain in minutes.','steps'=>['Open the Register Free form and enter your school name, email and contact.','Pick a subdomain — this becomes your portal address.','Submit and verify your email. Your admin account is created instantly.'],'shot'=>'Screenshot: the school registration form'],
                ['id'=>'academic-setup','icon'=>'bi-mortarboard','title'=>'Set up your academic year','summary'=>'Define the session, classes, sections and subjects your school runs.','steps'=>['Go to Academic Upgrade → Manage Sessions and create your current session.','Add your Classes and Sections under Classes & Timetable.','Create Subjects and assign them to each class.'],'shot'=>'Screenshot: classes & subjects setup'],
                ['id'=>'add-people','icon'=>'bi-people','title'=>'Add students & staff','summary'=>'Bring in your students, teachers and parents — one by one or in bulk.','steps'=>['Use School & People → Students to add a student, or Import to upload a spreadsheet.','Add teachers and staff with their roles and permissions.','Parent logins are linked automatically to each student.'],'shot'=>'Screenshot: student import / add form'],
                ['id'=>'fees','icon'=>'bi-cash-coin','title'=>'Configure fees','summary'=>'Set up fee types, group them, and allocate to classes.','steps'=>['Create Fee Types (tuition, transport, exam, etc.).','Build a Fee Group and add the relevant items.','Allocate the group to classes or individual students.'],'shot'=>'Screenshot: fee group allocation'],
                ['id'=>'attendance-exams','icon'=>'bi-calendar-check','title'=>'Take attendance & run exams','summary'=>'Daily attendance and full exam-to-report-card flow.','steps'=>['Mark daily attendance from Attendance → Student Attendance.','Set up exams, schedules and mark distribution under Exam Master.','Enter marks and generate report cards.'],'shot'=>'Screenshot: attendance + marks entry'],
                ['id'=>'ai','icon'=>'bi-stars','title'=>'Turn on AI','summary'=>'Switch on the AI assistant and generators across the platform.','steps'=>['Ensure your plan includes AI (Pro or Max), or ask your provider to enable it.','Open AI Settings and accept the AI consent prompt.','Start using AI Notice/SMS, Report Remarks, Insights and the Copilot.'],'shot'=>'Screenshot: AI settings & Copilot'],
                ['id'=>'go-live','icon'=>'bi-rocket-takeoff','title'=>'Go live','summary'=>'Open the portals and put it in everyone\'s hands.','steps'=>['Share the School Login link with staff and the portal with parents/students.','Customise your public website under Website / CMS.','Install the mobile app and you\'re running.'],'shot'=>'Screenshot: parent / student portal'],
            ]],
        ];
    }

    public static function seedDefaults(bool $replace = false): void
    {
        if ($replace) static::query()->delete();
        foreach (static::defaults() as $i => $section) {
            static::updateOrCreate(['key'=>$section['key']], array_merge($section, ['sort_order'=>$i+1, 'is_visible'=>true]));
        }
    }

    public static function ensureDefaults(): void
    {
        foreach (static::defaults() as $i => $section) {
            static::firstOrCreate(
                ['key' => $section['key']],
                array_merge($section, ['sort_order' => $i + 1, 'is_visible' => true])
            );
        }
    }
}
