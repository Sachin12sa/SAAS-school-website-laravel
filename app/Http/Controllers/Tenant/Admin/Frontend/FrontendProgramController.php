<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FrontendProgramController extends Controller
{
    public function index()
    {
        // First visit seeds the 5 default programs for this school.
        CmsProgram::seedDefaults();

        $programs = CmsProgram::ordered()->withCount('galleries')->get();

        return view('tenant.admin.frontend.programs.index', compact('programs'));
    }

    public function create()
    {
        $program = new CmsProgram(['level_group' => 'school', 'is_published' => true, 'show_on_home' => true]);

        return view('tenant.admin.frontend.programs.form', compact('program'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $this->apply($program = new CmsProgram, $request, $data);
        $program->tenant_id  = tenant('id');
        $program->sort_order = (CmsProgram::max('sort_order') ?? 0) + 1;
        $program->save();

        return redirect()->route('admin.frontend.programs.index')->with('success', 'Program created.');
    }

    public function edit(CmsProgram $program)
    {
        return view('tenant.admin.frontend.programs.form', compact('program'));
    }

    public function update(Request $request, CmsProgram $program)
    {
        $data = $this->validateData($request, $program->id);
        $this->apply($program, $request, $data);
        $program->save();

        return redirect()->route('admin.frontend.programs.index')->with('success', 'Program updated.');
    }

    public function destroy(CmsProgram $program)
    {
        if ($program->cover_image) {
            Storage::disk('public')->delete($program->cover_image);
        }
        $program->delete();

        return back()->with('success', 'Program deleted.');
    }

    /** Re-create any missing default programs on demand. */
    public function restoreDefaults()
    {
        $created = CmsProgram::seedDefaults();

        return back()->with('success', $created > 0
            ? "Added {$created} default program".($created === 1 ? '' : 's').'.'
            : 'All default programs are already present.');
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function validateData(Request $request, $ignoreId = null): array
    {
        return $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'slug'          => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'level_group'   => ['required', Rule::in(['school', 'college'])],
            'badge'         => ['nullable', 'string', 'max:60'],
            'summary'       => ['nullable', 'string', 'max:600'],
            'welcome_intro' => ['nullable', 'string', 'max:1500'],
            'feature_cards' => ['nullable', 'string', 'max:2000'],
            'academics_intro' => ['nullable', 'string', 'max:2000'],
            'academic_structure' => ['nullable', 'string', 'max:3000'],
            'timetable' => ['nullable', 'string', 'max:3000'],
            'co_curricular_intro' => ['nullable', 'string', 'max:2000'],
            // Subjects, co-curricular, sports and music are repeatable card lists:
            // each item is a title + description + its own image.
            'subjects' => ['nullable', 'array'],
            'subjects.*.title' => ['nullable', 'string', 'max:120'],
            'subjects.*.description' => ['nullable', 'string', 'max:300'],
            'subjects.*.existing_image' => ['nullable', 'string', 'max:255'],
            'subjects.*.image' => ['nullable', 'image', 'max:4096'],
            'cocur' => ['nullable', 'array'],
            'cocur.*.title' => ['nullable', 'string', 'max:120'],
            'cocur.*.description' => ['nullable', 'string', 'max:300'],
            'cocur.*.existing_image' => ['nullable', 'string', 'max:255'],
            'cocur.*.image' => ['nullable', 'image', 'max:4096'],
            'sports' => ['nullable', 'array'],
            'sports.*.title' => ['nullable', 'string', 'max:120'],
            'sports.*.description' => ['nullable', 'string', 'max:300'],
            'sports.*.existing_image' => ['nullable', 'string', 'max:255'],
            'sports.*.image' => ['nullable', 'image', 'max:4096'],
            'music' => ['nullable', 'array'],
            'music.*.title' => ['nullable', 'string', 'max:120'],
            'music.*.description' => ['nullable', 'string', 'max:300'],
            'music.*.existing_image' => ['nullable', 'string', 'max:255'],
            'music.*.image' => ['nullable', 'image', 'max:4096'],
            'sections' => ['nullable', 'array'],
            'sections.*.tab' => ['nullable', Rule::in(array_keys(CmsProgram::TABS))],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:180'],
            'sections.*.content' => ['nullable', 'string', 'max:4000'],
            'sections.*.button_text' => ['nullable', 'string', 'max:80'],
            'sections.*.button_url' => ['nullable', 'string', 'max:255'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sections.*.is_visible' => ['nullable', 'boolean'],
            'accent_color'  => ['nullable', 'string', 'max:20'],
            'cover_image'   => ['nullable', 'image', 'max:4096'],
            'is_published'  => ['nullable', 'boolean'],
            'show_on_home'  => ['nullable', 'boolean'],
        ]);
    }

    private function apply(CmsProgram $program, Request $request, array $data): void
    {
        $program->name          = $data['name'];
        $program->slug          = $this->uniqueSlug($data['name'], $data['slug'] ?? null, $program->id);
        $program->level_group   = $data['level_group'];
        $program->badge         = $data['badge'] ?? null;
        $program->summary       = $data['summary'] ?? null;
        $program->welcome_intro = $data['welcome_intro'] ?? null;
        $program->accent_color  = $data['accent_color'] ?? null;
        $program->is_published  = $request->boolean('is_published');
        $program->show_on_home  = $request->boolean('show_on_home');

        // Textareas are stored in content JSON, keeping the program tabs editable from the backend.
        $content = $program->content ?? [];
        $content['feature_cards'] = $this->lines($request->input('feature_cards'));
        $content['academics_intro'] = $data['academics_intro'] ?? null;
        $content['academic_structure'] = $this->pairs($request->input('academic_structure'), 'title', 'description');
        $content['timetable'] = $this->pairs($request->input('timetable'), 'session', 'focus');
        $content['subjects'] = $this->cardItems($request, $program, 'subjects', 'subjects');
        $content['co_curricular_intro'] = $data['co_curricular_intro'] ?? null;
        $content['co_curricular_activities'] = $this->cardItems($request, $program, 'cocur', 'co_curricular_activities');
        $content['sports'] = $this->cardItems($request, $program, 'sports', 'sports');
        $content['music'] = $this->cardItems($request, $program, 'music', 'music');
        $content['custom_sections'] = $this->customSections($request->input('sections', []));
        $content = array_filter($content, fn ($value) => filled($value));
        $program->content = $content ?: null;

        if ($request->hasFile('cover_image')) {
            if ($program->cover_image) {
                Storage::disk('public')->delete($program->cover_image);
            }
            $program->cover_image = $request->file('cover_image')->store('tenant/programs', 'public');
        }
    }

    private function uniqueSlug(string $name, ?string $slug, $ignoreId = null): string
    {
        $base = Str::slug($slug ?: $name) ?: 'program';
        $slug = $base;
        $i = 1;
        while (
            CmsProgram::where('tenant_id', tenant('id'))
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }

    private function lines(?string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    private function pairs(?string $value, string $firstKey, string $secondKey): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(function ($line) use ($firstKey, $secondKey) {
                [$first, $second] = array_pad(explode('|', trim($line), 2), 2, '');

                return [
                    $firstKey => trim($first),
                    $secondKey => trim($second),
                ];
            })
            ->filter(fn ($row) => filled($row[$firstKey]) || filled($row[$secondKey]))
            ->values()
            ->all();
    }

    private function customSections(array $sections): array
    {
        return collect($sections)
            ->map(function ($section, int $index) {
                return [
                    'tab' => $section['tab'] ?? 'welcome',
                    'title' => trim((string) ($section['title'] ?? '')),
                    'subtitle' => trim((string) ($section['subtitle'] ?? '')),
                    'content' => trim((string) ($section['content'] ?? '')),
                    'button_text' => trim((string) ($section['button_text'] ?? '')),
                    'button_url' => trim((string) ($section['button_url'] ?? '')),
                    'sort_order' => (int) ($section['sort_order'] ?? ($index + 1)),
                    'is_visible' => ! empty($section['is_visible']),
                ];
            })
            ->filter(fn ($section) => filled($section['title']) || filled($section['content']))
            ->sortBy('sort_order')
            ->values()
            ->all();
    }

    /**
     * Repeatable image cards (subjects, co-curricular, sports, music): each item has
     * a title, description and its own image. Keeps the existing image unless a new one
     * is uploaded; drops empty rows and deletes images of removed/replaced rows.
     *
     * @param  string  $field   the request field name (e.g. 'cocur', 'subjects')
     * @param  string  $oldKey  the stored content key (e.g. 'co_curricular_activities')
     * @return array<int,array{title:string,description:string,image:?string}>
     */
    private function cardItems(Request $request, CmsProgram $program, string $field, string $oldKey): array
    {
        $kept = [];
        $items = [];

        foreach ((array) $request->input($field, []) as $i => $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $image = ($row['existing_image'] ?? null) ?: null;
            if ($request->hasFile("{$field}.{$i}.image")) {
                if ($image) {
                    Storage::disk('public')->delete($image);
                }
                $image = $request->file("{$field}.{$i}.image")->store('tenant/programs/cards', 'public');
            }

            if ($image) {
                $kept[] = $image;
            }
            $items[] = ['title' => $title, 'description' => trim((string) ($row['description'] ?? '')), 'image' => $image];
        }

        // Delete images of items that were removed entirely.
        foreach ((array) ($program->content[$oldKey] ?? []) as $old) {
            $oldImage = is_array($old) ? ($old['image'] ?? null) : null;
            if ($oldImage && ! in_array($oldImage, $kept, true)) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        return $items;
    }
}
