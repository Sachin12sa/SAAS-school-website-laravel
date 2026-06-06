<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizMasterSet;
use App\Models\User;
use App\Services\Quiz\MasterSetService;
use App\Services\Quiz\QuestionSelectionService;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizRuleService;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompetitionController extends Controller
{
    public function index()
    {
        $competitions = QuizMasterSet::withoutGlobalScope('tenant')
            ->where('mode', QuizRuleService::MODE_GLOBAL)
            ->latest('id')
            ->paginate(20);

        return view('central.superadmin.quiz.competitions.index', compact('competitions'));
    }

    public function create()
    {
        return view('central.superadmin.quiz.competitions.create', [
            'classes' => app(QuizGradeService::class)->options(),
            'subjects' => app(QuizSubjectCatalogService::class)->options(),
        ]);
    }

    public function show(QuizMasterSet $competition)
    {
        $competition->load('template', 'questions');

        return view('central.superadmin.quiz.competitions.show', compact('competition'));
    }

    public function edit(QuizMasterSet $competition)
    {
        return view('central.superadmin.quiz.competitions.edit', compact('competition'));
    }

    public function store(Request $request, QuizRuleService $rules, QuestionSelectionService $selector, MasterSetService $masterSets)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'class_id' => ['required', 'integer', 'between:1,10'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        $template = $rules->template(QuizRuleService::MODE_GLOBAL);
        $systemStudent = new User([
            'id' => 0,
            'class_id' => $data['class_id'],
            'tenant_id' => null,
        ]);

        $questions = $selector->selectForRules($systemStudent, (int) $data['class_id'], (int) $data['subject_id'], $template->difficulty_rules_json);

        $masterSets->create($template, $questions, [
            'tenant_id' => null,
            'title' => $data['title'],
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'scope' => 'global',
            'scope_id' => 'all',
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'status' => $data['status'],
        ], Auth::user());

        return redirect()->route('superadmin.quiz.competitions.index')->with('success', 'Global championship created.');
    }

    public function update(Request $request, QuizMasterSet $competition)
    {
        $data = $this->validateEditableCompetition($request);

        $competition->update($data);

        return redirect()->route('superadmin.quiz.competitions.show', $competition)
            ->with('success', 'Championship updated.');
    }

    public function updateStatus(Request $request, QuizMasterSet $competition)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
        ]);

        $competition->update(['status' => $data['status']]);

        return back()->with('success', 'Competition status updated.');
    }

    private function validateEditableCompetition(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
        ]);
    }

}
