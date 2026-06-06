<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizTopic;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CurriculumController extends Controller
{
    public function index(Request $request)
    {
        $chapters = QuizChapter::withoutGlobalScope('tenant')
            ->with('topics')
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where('name', 'like', $term)
                    ->orWhereHas('topics', fn ($topic) => $topic->where('name', 'like', $term));
            })
            ->orderBy('class_id')
            ->orderBy('subject_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('central.superadmin.quiz.curriculum.index', [
            'chapters' => $chapters,
            'selectors' => $this->selectorData(),
        ]);
    }

    public function storeChapter(Request $request)
    {
        $data = $this->validateChapter($request);

        QuizChapter::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => null,
                'class_id' => $data['class_id'],
                'subject_id' => $data['subject_id'],
                'slug' => Str::slug($data['name']),
            ],
            [
                'name' => $data['name'],
                'sort_order' => $data['sort_order'] ?? 0,
                'status' => $data['status'] ?? 'active',
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Chapter saved.');
    }

    public function updateChapter(Request $request, QuizChapter $chapter)
    {
        $data = $this->validateChapter($request);

        $chapter->update([
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
            'status' => $data['status'] ?? $chapter->status,
        ]);

        return back()->with('success', 'Chapter updated.');
    }

    public function destroyChapter(QuizChapter $chapter)
    {
        $chapter->topics()->delete();
        $chapter->delete();

        return back()->with('success', 'Chapter and its topics deleted.');
    }

    public function storeTopic(Request $request)
    {
        $data = $this->validateTopic($request);
        $chapter = QuizChapter::withoutGlobalScope('tenant')->findOrFail($data['chapter_id']);

        QuizTopic::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => null,
                'chapter_id' => $chapter->id,
                'class_id' => $chapter->class_id,
                'subject_id' => $chapter->subject_id,
                'slug' => Str::slug($data['name']),
            ],
            [
                'name' => $data['name'],
                'sort_order' => $data['sort_order'] ?? 0,
                'status' => $data['status'] ?? 'active',
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Topic saved.');
    }

    public function updateTopic(Request $request, QuizTopic $topic)
    {
        $data = $this->validateTopic($request);
        $chapter = QuizChapter::withoutGlobalScope('tenant')->findOrFail($data['chapter_id']);

        $topic->update([
            'chapter_id' => $chapter->id,
            'class_id' => $chapter->class_id,
            'subject_id' => $chapter->subject_id,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
            'status' => $data['status'] ?? $topic->status,
        ]);

        return back()->with('success', 'Topic updated.');
    }

    public function destroyTopic(QuizTopic $topic)
    {
        $topic->delete();

        return back()->with('success', 'Topic deleted.');
    }

    private function validateChapter(Request $request): array
    {
        return $request->validate([
            'class_id' => ['required', 'integer', 'between:1,10'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ]);
    }

    private function validateTopic(Request $request): array
    {
        return $request->validate([
            'chapter_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ]);
    }

    private function selectorData(): array
    {
        $classes = app(QuizGradeService::class)->options();

        $subjects = app(QuizSubjectCatalogService::class)
            ->options()
            ->map(fn ($subject) => [
                'id' => $subject->id,
                'label' => $subject->name . ' (#' . $subject->id . ')',
            ]);

        return compact('classes', 'subjects');
    }
}
