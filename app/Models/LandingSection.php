<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingSection extends Model
{
    protected $fillable = [
        'key', 'type', 'eyebrow', 'title', 'subtitle', 'content',
        'items', 'settings', 'sort_order', 'is_visible',
    ];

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
            ['key'=>'hero','type'=>'hero','eyebrow'=>'Trusted by Schools Across Nepal','title'=>'Run Your School|With One Flow','subtitle'=>'Shikshara is a complete cloud-based school management platform. From admissions to exams, fees to hostel — every function connected in one structured system.','items'=>[
                ['label'=>'Register Your School','url'=>'#register','icon'=>'bi-rocket-takeoff-fill','style'=>'primary'],
                ['label'=>'See a Demo','url'=>'#demo','icon'=>'bi-play-circle-fill','style'=>'secondary'],
                ['label'=>'14-day free trial'],['label'=>'No credit card needed'],['label'=>'Setup in minutes'],
            ]],
            ['key'=>'stats','type'=>'stats','title'=>'Platform Metrics','items'=>[
                ['value'=>'{school_count}+','label'=>'Active Schools'],['value'=>'21+','label'=>'Modules Included'],['value'=>'99.9%','label'=>'Uptime Guarantee'],['value'=>'24/7','label'=>'Support Available'],
            ]],
            ['key'=>'features','type'=>'features','eyebrow'=>"WHAT'S INCLUDED",'title'=>'Everything Your School Needs','subtitle'=>'One platform to manage students, staff, academics, finances, and communication — designed for schools of all sizes.','items'=>[
                ['icon'=>'bi-people-fill','tone'=>'blue','title'=>'Student Management','description'=>'Complete student lifecycle — admissions, profiles, attendance, records, documents, and parent communication.'],
                ['icon'=>'bi-cash-coin','tone'=>'orange','title'=>'Fee Management','description'=>'Automated fee collection, invoicing, discounts, fine tracking, and detailed financial reporting.'],
                ['icon'=>'bi-journal-check','tone'=>'green','title'=>'Examinations & Results','description'=>'Scheduling, mark entry, report cards, merit lists, and online result publishing.'],
                ['icon'=>'bi-building','tone'=>'blue','title'=>'Hostel Management','description'=>'Room allotments, attendance, gate passes, violation tracking, and hostel fee billing.'],
                ['icon'=>'bi-bus-front-fill','tone'=>'orange','title'=>'Transport Management','description'=>'Routes, allotments, attendance tracking, and transport fee collection.'],
                ['icon'=>'bi-calendar3','tone'=>'green','title'=>'Academic Planning','description'=>'Timetables, lesson plans, homework assignments, and curriculum tools.'],
            ]],
            ['key'=>'steps','type'=>'steps','eyebrow'=>'THE PROCESS','title'=>'Up and Running in 3 Steps','subtitle'=>'Getting started with Shikshara is simple. We handle the technical setup so you can focus on your school.','items'=>[
                ['number'=>'1','title'=>'Register Your School','description'=>'Fill in your school details, choose a plan, and submit. Applications are reviewed within 24 hours.'],
                ['number'=>'2','title'=>'We Set Up Your Portal','description'=>'Our team approves your request, creates your portal, and emails login credentials.'],
                ['number'=>'3','title'=>'Start Managing Your School','description'=>'Add students, set up classes, collect fees, and run your school.'],
            ]],
            ['key'=>'modules','type'=>'modules','eyebrow'=>'21+ MODULES','title'=>'Complete School Coverage','subtitle'=>'Every module your school needs — included with no hidden extras or surprise charges.','items'=>[
                ['emoji'=>'🎓','title'=>'Student Management'],['emoji'=>'💰','title'=>'Fee Collection'],['emoji'=>'📝','title'=>'Examinations'],['emoji'=>'📊','title'=>'Results & Reports'],['emoji'=>'📅','title'=>'Attendance'],['emoji'=>'🚌','title'=>'Transport'],['emoji'=>'🏠','title'=>'Hostel'],['emoji'=>'📚','title'=>'Library'],['emoji'=>'🖥️','title'=>'E-Classroom'],['emoji'=>'📋','title'=>'Lesson Plans'],['emoji'=>'👨‍🏫','title'=>'Staff Management'],['emoji'=>'🔔','title'=>'Notifications'],['emoji'=>'📸','title'=>'Gallery'],['emoji'=>'📰','title'=>'News & Events'],['emoji'=>'🌐','title'=>'School Website'],['emoji'=>'📱','title'=>'Parent Portal'],['emoji'=>'🆔','title'=>'ID Cards'],['emoji'=>'📜','title'=>'Certificates'],['emoji'=>'⚖️','title'=>'Payroll'],['emoji'=>'🩺','title'=>'Health Records'],['emoji'=>'📊','title'=>'Analytics'],
            ]],
            ['key'=>'pricing','type'=>'pricing','eyebrow'=>'TRANSPARENT PRICING','title'=>'Simple, Honest Plans','subtitle'=>'No hidden fees. No long-term contracts. Choose the plan that works for your school and upgrade anytime.'],
            ['key'=>'feature_details','type'=>'feature_details','eyebrow'=>'FULL FEATURE MAP','title'=>'Explore Every Module','subtitle'=>'See the complete Shikshara feature library by category, from daily school operations to higher education, finance, hostel, transport, and add-ons.','settings'=>['colors'=>['background'=>'#F7FAFC','surface'=>'#FFFFFF','text'=>'#10233F','muted'=>'#64748B','accent'=>'#534AB7','primary'=>'#0C447C']]],
            ['key'=>'plan_details','type'=>'plan_details','eyebrow'=>'PLAN COMPARISON','title'=>'Compare Plans in Detail','subtitle'=>'Choose which live subscription plans appear here and compare every included module from your actual plan feature settings.','settings'=>['show_prices'=>true,'plan_ids'=>[],'colors'=>['background'=>'#F7FAFC','surface'=>'#FFFFFF','text'=>'#10233F','muted'=>'#64748B','accent'=>'#534AB7','primary'=>'#0C447C']]],
            ['key'=>'demo','type'=>'demo','eyebrow'=>'TRY BEFORE YOU BUY','title'=>'See Shikshara|in Action','subtitle'=>'Request a personalized demo. Our team will set up a live environment tailored to your school and walk you through every feature.','items'=>[
                ['label'=>'Live walkthrough of the full admin dashboard'],['label'=>'See all modules relevant to your school type'],['label'=>'Q&A session with our product team'],['label'=>'No obligations — completely free'],['label'=>'Demo environment ready within 24 hours'],
            ],'settings'=>['quote'=>'The demo helped us understand exactly how Shikshara would work for our school. The setup was faster than expected and the support team has been outstanding.','quote_author'=>'Ram Prasad Shrestha','quote_role'=>'Principal, Shree Secondary School, Kathmandu']],
            ['key'=>'register','type'=>'register','eyebrow'=>'GET STARTED FREE','title'=>'Register Your|School Today','subtitle'=>'Submit your details and our team will review your application within 24 hours. You will receive login credentials once approved.','items'=>[
                ['label'=>'14-day free trial — no credit card required to start'],['label'=>'Your own subdomain — a dedicated URL just for your school'],['label'=>'All 21+ modules included — no feature lock-outs'],['label'=>'Data migration support — we help import existing records'],['label'=>'Free onboarding session — personalized training'],['label'=>'24/7 support — always available when you need help'],
            ],'settings'=>['next_steps'=>['You submit this registration form','Our team reviews your application within 24 hours','We provision your school portal','We email login credentials and subdomain','Your free trial begins']]],
            ['key'=>'footer','type'=>'footer','title'=>'Shikshara','subtitle'=>'Where schools find their flow.','items'=>[
                ['group'=>'Product','links'=>[['label'=>'Features','url'=>'/features'],['label'=>'Modules','url'=>'/modules'],['label'=>'Pricing','url'=>'/plans']]],
                ['group'=>'Company','links'=>[['label'=>'Request Demo','url'=>'/#demo'],['label'=>'Contact','url'=>'/contact'],['label'=>'Register','url'=>'/#register'],['label'=>'School Login','url'=>'/login']]],
                ['group'=>'Legal','links'=>[['label'=>'Privacy Policy','url'=>'#'],['label'=>'Terms','url'=>'#']]],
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
