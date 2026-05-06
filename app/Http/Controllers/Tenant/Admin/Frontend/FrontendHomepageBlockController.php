<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PageBlock;
use Illuminate\Http\Request;

class FrontendHomepageBlockController extends Controller
{
    public const BLOCK_TYPES = [
        'stats',
        'about_intro',
        'programs',
        'values',
        'legacy',
        'news_feed',
        'events_feed',
        'gallery_preview',
        'testimonial_slider',
        'contact_strip',
        'cta_banner',
    ];

    public function index()
    {
        $blocks = PageBlock::homepage(false)->ordered()->get();

        return view('tenant.admin.frontend.homepage-blocks.index', [
            'blocks' => $blocks,
            'blockMeta' => $this->blockMeta(),
        ]);
    }

    public function update(Request $request, PageBlock $block)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'is_visible' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
            'extra' => ['nullable', 'array'],
            'extra_json' => ['nullable', 'string'],
            'settings_json' => ['nullable', 'string'],
        ]);

        $extra = $block->extra ?? [];
        if ($request->has('extra')) {
            $extra = array_replace_recursive($extra, $request->input('extra', []));
        }

        if ($request->filled('extra_json')) {
            $decoded = json_decode($request->input('extra_json'), true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return back()
                    ->withErrors(['extra_json' => 'Structured items JSON is not valid. Please check quotes, commas, and brackets.'])
                    ->withInput();
            }
            $extra = array_replace_recursive($extra, $decoded);
        }

        $settings = $block->settings ?? [];
        if ($request->filled('settings_json')) {
            $decoded = json_decode($request->input('settings_json'), true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return back()
                    ->withErrors(['settings_json' => 'Section settings JSON is not valid. Please check quotes, commas, and brackets.'])
                    ->withInput();
            }
            $settings = array_replace_recursive($settings, $decoded);
        }

        unset($data['extra'], $data['extra_json'], $data['settings_json']);

        $data['extra'] = $extra ?: null;
        $data['settings'] = $settings ?: null;
        $data['is_visible'] = $request->boolean('is_visible');
        $data['order'] = (int) ($data['order'] ?? $block->order ?? $block->sort_order ?? 0);
        $data['sort_order'] = $data['order'];

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('homepage-blocks', 'public');
        }

        $block->update($data);

        return back()->with('success', 'Homepage block updated successfully.');
    }

    public function reorder(Request $request)
    {
        $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']]);

        foreach ($request->input('order') as $position => $id) {
            PageBlock::homepage()
                ->whereKey($id)
                ->update(['order' => $position + 1, 'sort_order' => $position + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function seedDefaults()
    {
        foreach ($this->defaultBlocks() as $block) {
            PageBlock::updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'page_id' => null,
                    'type' => $block['type'],
                ],
                array_merge($block, [
                    'tenant_id' => tenant('id'),
                    'page_id' => null,
                    'sort_order' => $block['order'],
                ])
            );
        }

        return back()->with('success', 'Template 1 homepage blocks are ready.');
    }

    public static function defaultBlocks(): array
    {
        return [
            [
                'type' => 'stats',
                'title' => 'Our Numbers',
                'subtitle' => null,
                'content' => null,
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 1,
                'extra' => ['students' => '500+', 'teachers' => '40+', 'years' => '26', 'programmes' => '3'],
                'settings' => ['background' => 'dark', 'accent' => '#C9A227'],
            ],
            [
                'type' => 'about_intro',
                'title' => 'About Our School',
                'subtitle' => 'A place where academic excellence and character grow together.',
                'content' => '<p>Use this space to share your school story, mission, learning culture, and the values that guide your community.</p>',
                'button_text' => 'Our Story',
                'button_url' => '/about',
                'image_path' => null,
                'is_visible' => true,
                'order' => 2,
                'extra' => ['badge' => 'Welcome'],
                'settings' => ['background' => 'cream', 'accent' => '#C9A227'],
            ],
            [
                'type' => 'programs',
                'title' => 'Academic Programs',
                'subtitle' => 'Show the major levels, streams, and learning pathways offered by the school.',
                'content' => null,
                'button_text' => 'Explore Programs',
                'button_url' => '/programs',
                'image_path' => null,
                'is_visible' => true,
                'order' => 3,
                'extra' => [
                    'items' => [
                        ['title' => 'Primary Level', 'badge' => 'Grades 1-5', 'description' => 'Strong foundations through caring classroom practice.'],
                        ['title' => 'Secondary Level', 'badge' => 'Grades 6-10', 'description' => 'Balanced academics, activities, and student guidance.'],
                        ['title' => '+2 Programs', 'badge' => 'Grades 11-12', 'description' => 'Focused preparation for higher studies and careers.'],
                    ],
                ],
                'settings' => ['background' => 'white', 'accent' => '#C9A227'],
            ],
            [
                'type' => 'values',
                'title' => 'Our Core Values',
                'subtitle' => 'Edit these values to match each school so Template 1 does not feel identical.',
                'content' => null,
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 4,
                'extra' => [
                    'items' => [
                        ['number' => '1', 'title' => 'Truth', 'description' => 'Honesty in thought, word, and action.'],
                        ['number' => '2', 'title' => 'Discipline', 'description' => 'Strong habits and responsible choices.'],
                        ['number' => '3', 'title' => 'Service', 'description' => 'Care for others and the wider community.'],
                    ],
                ],
                'settings' => ['background' => 'cream', 'accent' => '#C9A227'],
            ],
            [
                'type' => 'legacy',
                'title' => 'A Legacy of Excellence',
                'subtitle' => null,
                'content' => 'Share the school journey, founding purpose, milestones, and proud achievements.',
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 5,
                'extra' => ['timeline' => [['year' => '2000', 'text' => 'School founded with a clear mission.'], ['year' => '2026', 'text' => 'Continuing to grow with modern learning.']]],
                'settings' => ['background' => 'white', 'accent' => '#C9A227'],
            ],
            ['type' => 'news_feed', 'title' => 'Latest News & Updates', 'subtitle' => 'Stay informed', 'content' => null, 'button_text' => 'View All', 'button_url' => '/news', 'image_path' => null, 'is_visible' => true, 'order' => 6, 'extra' => null, 'settings' => ['background' => 'dark', 'accent' => '#C9A227']],
            ['type' => 'events_feed', 'title' => 'Upcoming Events', 'subtitle' => null, 'content' => null, 'button_text' => 'View All Events', 'button_url' => '/events', 'image_path' => null, 'is_visible' => true, 'order' => 7, 'extra' => null, 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            ['type' => 'gallery_preview', 'title' => 'Campus Life', 'subtitle' => null, 'content' => null, 'button_text' => 'View Gallery', 'button_url' => '/gallery', 'image_path' => null, 'is_visible' => true, 'order' => 8, 'extra' => null, 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            ['type' => 'testimonial_slider', 'title' => 'What Families Say', 'subtitle' => null, 'content' => null, 'button_text' => null, 'button_url' => null, 'image_path' => null, 'is_visible' => true, 'order' => 9, 'extra' => null, 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            ['type' => 'contact_strip', 'title' => 'Get in Touch', 'subtitle' => 'Reach out for admissions, enquiries, or campus visits.', 'content' => null, 'button_text' => 'Contact Us', 'button_url' => '/contact', 'image_path' => null, 'is_visible' => true, 'order' => 10, 'extra' => null, 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            ['type' => 'cta_banner', 'title' => 'Join Our Learning Community', 'subtitle' => 'Admissions are open. Give your child a confident start.', 'content' => null, 'button_text' => 'Apply Now', 'button_url' => '/admissions', 'image_path' => null, 'is_visible' => true, 'order' => 11, 'extra' => null, 'settings' => ['background' => 'dark', 'accent' => '#C9A227']],
        ];
    }

    private function blockMeta(): array
    {
        return [
            'stats' => ['icon' => 'bi-bar-chart-line-fill', 'guide' => 'Use short counters such as students, teachers, years, and programmes.'],
            'about_intro' => ['icon' => 'bi-info-circle-fill', 'guide' => 'Use title, story text, button, optional image, and school-specific colors.'],
            'programs' => ['icon' => 'bi-mortarboard-fill', 'guide' => 'Use structured items for program cards. Each item supports title, badge, description, image, and url.'],
            'values' => ['icon' => 'bi-heart-fill', 'guide' => 'Use structured items for value cards. Keep text short and meaningful.'],
            'legacy' => ['icon' => 'bi-clock-history', 'guide' => 'Use timeline items with year and text.'],
            'news_feed' => ['icon' => 'bi-newspaper', 'guide' => 'This pulls published news automatically. Edit title, subtitle, button, and style.'],
            'events_feed' => ['icon' => 'bi-calendar-event-fill', 'guide' => 'This pulls upcoming events automatically.'],
            'gallery_preview' => ['icon' => 'bi-images', 'guide' => 'This pulls gallery albums/images automatically.'],
            'testimonial_slider' => ['icon' => 'bi-chat-quote-fill', 'guide' => 'This pulls featured testimonials automatically.'],
            'contact_strip' => ['icon' => 'bi-telephone-fill', 'guide' => 'Use this for quick contact cards and contact page link.'],
            'cta_banner' => ['icon' => 'bi-megaphone-fill', 'guide' => 'Keep this above the footer. Use one clear admission or enquiry action.'],
        ];
    }
}
