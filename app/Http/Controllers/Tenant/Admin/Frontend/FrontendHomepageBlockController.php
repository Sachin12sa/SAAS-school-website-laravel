<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsSlider;
use App\Models\PageBlock;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
        $template = $this->currentTemplate();
        $blocks = PageBlock::homepage()->forTemplate($template)->ordered()->get();

        return view('tenant.admin.frontend.homepage-blocks.index', [
            'blocks' => $blocks,
            'blockMeta' => $this->blockMeta($template),
            'layouts' => $this->layoutsForTemplate($template),
            'layoutGuides' => $this->layoutGuidesForTemplate($template),
            'layoutExamples' => $this->layoutExamplesForTemplate($template),
            'template' => $template,
            'templateLabel' => $this->templateLabel($template),
            'sliders' => CmsSlider::orderBy('sort_order')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $template = $this->currentTemplate();
        $data = $this->validatedBlock($request, $template);
        $extra = $this->decodeJson($request, 'extra_json', 'Structured items JSON');
        $settings = $this->decodeJson($request, 'settings_json', 'Section settings JSON');
        unset($data['extra_json'], $data['settings_json']);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('homepage-blocks', 'public');
        }

        $order = (int) ($data['order'] ?? (PageBlock::homepage()->forTemplate($template)->max('order') + 1));

        PageBlock::create($data + [
            'tenant_id' => tenant('id'),
            'page_id' => null,
            'template_key' => $template,
            'type' => $data['type'],
            'extra' => $extra ?: null,
            'settings' => $settings ?: null,
            'order' => $order,
            'sort_order' => $order,
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return redirect()->route('admin.frontend.homepage-blocks.index')
            ->with('success', 'Homepage section added.');
    }

    public function edit(PageBlock $block)
    {
        $this->abortUnlessHomepageBlock($block);
        $template = $this->currentTemplate();

        return view('tenant.admin.frontend.homepage-blocks.edit', [
            'block' => $block,
            'layouts' => $this->layoutsForTemplate($template),
            'layoutGuides' => $this->layoutGuidesForTemplate($template),
            'layoutExamples' => $this->layoutExamplesForTemplate($template),
            'extraJson' => json_encode($block->extra ?? new \stdClass, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'settingsJson' => json_encode($block->settings ?? new \stdClass, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'template' => $template,
            'templateLabel' => $this->templateLabel($template),
        ]);
    }

    public function update(Request $request, PageBlock $block)
    {
        $this->abortUnlessHomepageBlock($block);

        $data = $request->validate([
            'type' => ['nullable', 'string', 'max:80'],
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

        return redirect()->route('admin.frontend.homepage-blocks.index')
            ->with('success', 'Homepage block updated successfully.');
    }

    public function destroy(PageBlock $block)
    {
        $this->abortUnlessHomepageBlock($block);
        $block->delete();

        return back()->with('success', 'Homepage section deleted.');
    }

    public function reorder(Request $request)
    {
        $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']]);

        foreach ($request->input('order') as $position => $id) {
            PageBlock::homepage()
                ->forTemplate($this->currentTemplate())
                ->whereKey($id)
                ->update(['order' => $position + 1, 'sort_order' => $position + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function seedDefaults()
    {
        $template = $this->currentTemplate();

        foreach ($this->defaultBlocks($template) as $block) {
            PageBlock::updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'page_id' => null,
                    'template_key' => $template,
                    'type' => $block['type'],
                ],
                array_merge($block, [
                    'tenant_id' => tenant('id'),
                    'page_id' => null,
                    'template_key' => $template,
                    'sort_order' => $block['order'],
                ])
            );
        }

        return back()->with('success', $this->templateLabel($template).' homepage blocks are ready.');
    }

    public static function defaultBlocks(?string $template = null): array
    {
        if (($template ?: tenant('website_template') ?: 'template_1') === 'template_2') {
            return static::templateTwoBlocks();
        }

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

    private static function templateTwoBlocks(): array
    {
        return [
            [
                'type' => 'about_intro',
                'title' => 'An institution where <em class="plus-gradient">light</em> meets learning.',
                'subtitle' => 'About',
                'content' => '<p>For three decades we have nurtured young minds in an environment where academic rigour walks hand in hand with character, compassion and culture.</p><p>Each child is honoured as a unique flame — kindled, never molded.</p>',
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 1,
                'extra' => ['image_alt' => 'School campus at golden hour'],
                'settings' => ['scene' => 'image_glow', 'accent' => '#22d3ee', 'animation' => 'reveal'],
            ],
            [
                'type' => 'programs',
                'title' => 'A path for every <em class="plus-gradient">stage</em>',
                'subtitle' => 'Programmes',
                'content' => null,
                'button_text' => null,
                'button_url' => '/programs',
                'image_path' => null,
                'is_visible' => true,
                'order' => 2,
                'extra' => [
                    'items' => [
                        ['title' => 'Primary Wing', 'badge' => 'Grade 1 - 5', 'description' => 'Foundation of curiosity, character and confidence.', 'icon' => 'book'],
                        ['title' => 'Middle School', 'badge' => 'Grade 6 - 8', 'description' => 'Discovery through inquiry, arts and inner growth.', 'icon' => 'compass'],
                        ['title' => 'Senior Secondary', 'badge' => 'Grade 9 - 12', 'description' => 'Excellence with humility for university and life.', 'icon' => 'award'],
                    ],
                ],
                'settings' => ['scene' => 'glass_cards', 'accent' => '#22d3ee', 'animation' => 'float'],
            ],
            [
                'type' => 'legacy',
                'title' => 'Three decades of <em class="plus-gradient">light</em>',
                'subtitle' => 'Our Journey',
                'content' => null,
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 3,
                'extra' => [
                    'timeline' => [
                        ['year' => '1992', 'title' => 'Founded', 'text' => 'Opened with a vision of values-based education.'],
                        ['year' => '2001', 'title' => 'Senior Wing', 'text' => 'Expanded to higher grades with focused academic pathways.'],
                        ['year' => '2010', 'title' => 'Recognition', 'text' => 'Recognized for excellence in holistic education.'],
                        ['year' => '2018', 'title' => 'Digital Campus', 'text' => 'Smart classrooms and modern learning spaces added.'],
                    ],
                ],
                'settings' => ['scene' => 'neon_timeline', 'accent' => '#22d3ee', 'animation' => 'drift'],
            ],
            [
                'type' => 'gallery_preview',
                'title' => 'Life at <em class="plus-gradient">Sadan</em>',
                'subtitle' => 'Moments',
                'content' => null,
                'button_text' => 'View Gallery',
                'button_url' => '/gallery',
                'image_path' => null,
                'is_visible' => true,
                'order' => 4,
                'extra' => null,
                'settings' => ['scene' => 'mosaic', 'accent' => '#22d3ee', 'animation' => 'reveal'],
            ],
            [
                'type' => 'values',
                'title' => 'The <em class="plus-gradient">lotus</em> of character',
                'subtitle' => 'Five Human Values',
                'content' => null,
                'button_text' => null,
                'button_url' => null,
                'image_path' => null,
                'is_visible' => true,
                'order' => 5,
                'extra' => ['items' => [['title' => 'Sathya'], ['title' => 'Dharma'], ['title' => 'Shanti'], ['title' => 'Prema'], ['title' => 'Ahimsa']]],
                'settings' => ['scene' => 'orbit', 'accent' => '#22d3ee', 'animation' => 'pulse'],
            ],
            [
                'type' => 'cta_banner',
                'title' => 'Begin your child’s journey',
                'subtitle' => 'Admissions are open. Visit our campus and feel the difference.',
                'content' => null,
                'button_text' => 'Schedule a Visit',
                'button_url' => '/admissions',
                'image_path' => null,
                'is_visible' => true,
                'order' => 6,
                'extra' => ['sanskrit' => 'विद्यां ददाति विनयम्'],
                'settings' => ['scene' => 'glass_cta', 'accent' => '#22d3ee', 'animation' => 'pulse'],
            ],
        ];
    }

    private function blockMeta(?string $template = null): array
    {
        if (($template ?: $this->currentTemplate()) === 'template_2') {
            return [
                'about_intro' => ['icon' => 'bi-stars', 'guide' => 'Template 2 opening story section. Use HTML in the title for gradient words, add a campus image, and choose scene/animation in settings.'],
                'programs' => ['icon' => 'bi-mortarboard-fill', 'guide' => 'Three premium glass cards. Structured items support title, badge, description, and icon: book, compass, award, heart, sparkles.'],
                'legacy' => ['icon' => 'bi-clock-history', 'guide' => 'Neon vertical timeline. Add timeline items with year, title, and text.'],
                'gallery_preview' => ['icon' => 'bi-images', 'guide' => 'Pulls real gallery images automatically. Edit the section title, subtitle, button, and animation.'],
                'values' => ['icon' => 'bi-heart-fill', 'guide' => 'Orbit-style values section. Keep exactly 5 short values for the cleanest circle.'],
                'cta_banner' => ['icon' => 'bi-megaphone-fill', 'guide' => 'Premium glass CTA above the footer. One strong admission or campus visit action works best.'],
            ];
        }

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

    private function layoutsForTemplate(?string $template = null): array
    {
        $template ??= $this->currentTemplate();

        $semantic = $template === 'template_2'
            ? [
                'about_intro' => 'Aurora Story / Image Glow',
                'programs' => 'Aurora Program Cards',
                'legacy' => 'Aurora Journey Timeline',
                'gallery_preview' => 'Aurora Gallery Moments',
                'values' => 'Aurora Values Orbit',
                'cta_banner' => 'Aurora Glass CTA',
            ]
            : [
                'stats' => 'Stats Strip',
                'about_intro' => 'About Intro',
                'programs' => 'Program Cards',
                'values' => 'Value Cards',
                'legacy' => 'History Timeline',
                'news_feed' => 'News Feed',
                'events_feed' => 'Events Feed',
                'gallery_preview' => 'Gallery Preview',
                'testimonial_slider' => 'Testimonial Slider',
                'contact_strip' => 'Contact Strip',
                'cta_banner' => 'CTA Banner',
            ];

        return $semantic + FrontendPageSectionController::LAYOUTS;
    }

    private function layoutGuidesForTemplate(?string $template = null): array
    {
        $guides = FrontendPageSectionController::LAYOUT_GUIDES;

        foreach ($this->blockMeta($template) as $type => $meta) {
            $guides[$type] = $meta['guide'];
        }

        return $guides;
    }

    private function layoutExamplesForTemplate(?string $template = null): array
    {
        $template ??= $this->currentTemplate();
        $examples = FrontendPageSectionController::layoutExamples();

        foreach (self::defaultBlocks($template) as $block) {
            $examples[$block['type']] = [
                'extra' => $block['extra'] ?? [],
                'settings' => $block['settings'] ?? [],
            ];
        }

        if ($template === 'template_2') {
            $examples['cards'] = [
                'extra' => ['items' => [
                    ['title' => 'Creative Studios', 'description' => 'A glowing glass card for a custom highlight.', 'icon' => 'sparkles'],
                    ['title' => 'Mentorship', 'description' => 'Show unique support systems or learning pathways.', 'icon' => 'heart'],
                    ['title' => 'Innovation Lab', 'description' => 'Use this for premium features with Aurora styling.', 'icon' => 'compass'],
                ]],
                'settings' => ['background' => 'aurora', 'accent' => '#22d3ee', 'animation' => 'float'],
            ];
        }

        return $examples;
    }

    private function validatedBlock(Request $request, ?string $template = null): array
    {
        $types = implode(',', array_keys($this->layoutsForTemplate($template)));

        return $request->validate([
            'type' => ['required', 'string', 'max:80', 'in:'.$types],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'extra_json' => ['nullable', 'string'],
            'settings_json' => ['nullable', 'string'],
        ]);
    }

    private function decodeJson(Request $request, string $field, string $label): array
    {
        if (! $request->filled($field)) {
            return [];
        }

        $decoded = json_decode($request->input($field), true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw ValidationException::withMessages([$field => "{$label} is not valid."]);
        }

        return $decoded;
    }

    private function abortUnlessHomepageBlock(PageBlock $block): void
    {
        abort_unless($block->page_id === null, 404);
        abort_unless((string) $block->tenant_id === (string) tenant('id'), 404);
        abort_unless(($block->template_key ?: 'template_1') === $this->currentTemplate(), 404);
    }

    private function currentTemplate(): string
    {
        return tenant('website_template') ?: 'template_1';
    }

    private function templateLabel(string $template): string
    {
        return $template === 'template_2' ? 'Template 2 Premium Plus' : 'Template 1';
    }
}
