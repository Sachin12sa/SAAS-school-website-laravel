<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\Page;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Event;
use App\Models\Teacher;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::all()->each(function (Tenant $tenant) {
            tenancy()->initialize($tenant);

            // Homepage page record
            Page::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => 'home'],
                ['title' => 'Home', 'is_visible' => true]
            );

            // Main nav menu
            $menu = Menu::firstOrCreate(
                ['tenant_id' => $tenant->id, 'location' => 'header'],
                ['name' => 'Main Menu', 'is_active' => true]
            );
            foreach ([
                ['About', '/about'],
                ['News', '/news'],
                ['Events', '/events'],
                ['Teachers', '/teachers'],
                ['Gallery', '/gallery'],
                ['Contact', '/contact'],
            ] as $i => [$title, $url]) {
                MenuItem::firstOrCreate(
                    ['menu_id' => $menu->id, 'url' => $url],
                    ['title' => $title, 'tenant_id' => $tenant->id, 'sort_order' => $i]
                );
            }

            // Demo news post
            NewsPost::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => 'welcome-to-our-school'],
                [
                    'title' => 'Welcome to ' . $tenant->name,
                    'excerpt' => 'We are thrilled to launch our new school website.',
                    'body' => 'Full article content here.',
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );

            // Demo event
            Event::firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => 'annual-day-2025'],
                [
                    'title' => 'Annual Day 2025',
                    'description' => 'Join us for a day of celebration and achievements.',
                    'venue' => 'School Grounds',
                    'start_date' => Carbon::now()->addDays(30),
                    'status' => 'upcoming',
                    'is_featured' => true,
                ]
            );

            // Demo teacher
            Teacher::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Dr. Jane Smith'],
                [
                    'designation' => 'Principal',
                    'department' => 'Administration',
                    'bio' => 'Leading our school with 20 years of educational excellence.',
                    'is_featured' => true,
                    'sort_order' => 1,
                ]
            );

            // Demo testimonial
            Testimonial::firstOrCreate(
                ['tenant_id' => $tenant->id, 'author_name' => 'A Happy Parent'],
                [
                    'author_title' => 'Parent of Grade 5 student',
                    'content' => 'This school has truly made a difference in my child\'s life.',
                    'rating' => 5,
                    'is_featured' => true,
                ]
            );

            tenancy()->end();
        });

        $this->command->info('Demo content seeded for all tenants.');
    }
}