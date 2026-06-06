<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizTemplate;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReadinessController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'tenant_id' => ['nullable', 'string', 'max:64'],
            'class_id' => ['nullable', 'integer', 'between:1,10'],
            'subject_id' => ['nullable', 'integer', 'min:1'],
            'mode' => ['nullable', 'in:practice,school_competition,global_championship'],
        ]);

        $templates = QuizTemplate::withoutGlobalScope('tenant')
            ->where('is_active', true)
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', (string) $request->string('mode')))
            ->orderBy('mode')
            ->orderBy('question_count')
            ->get();

        $pairs = app(QuizSubjectCatalogService::class)->decorateRows($this->pairQuery($request)
            ->select('qq.class_id', 'qq.subject_id')
            ->selectRaw('CONCAT("Grade ", qq.class_id) as class_name')
            ->selectRaw('COUNT(*) as total_questions')
            ->selectRaw("SUM(CASE WHEN qq.status = 'published' THEN 1 ELSE 0 END) as published_questions")
            ->selectRaw("SUM(CASE WHEN qq.status IN ('draft', 'review') THEN 1 ELSE 0 END) as pending_questions")
            ->groupBy('qq.class_id', 'qq.subject_id')
            ->orderBy('qq.class_id')
            ->orderBy('qq.subject_id')
            ->limit(100)
            ->get());

        $coverage = $pairs->map(function ($pair) use ($request, $templates) {
            $difficultyCounts = $this->difficultyCounts($request, (int) $pair->class_id, (int) $pair->subject_id);
            $checks = $templates->map(function (QuizTemplate $template) use ($difficultyCounts) {
                $rules = collect($template->difficulty_rules_json ?? []);
                $shortages = $rules->map(function (array $rule) use ($difficultyCounts) {
                    $available = collect(range((int) $rule['min'], (int) $rule['max']))
                        ->sum(fn ($difficulty) => (int) ($difficultyCounts[$difficulty] ?? 0));
                    $needed = (int) ($rule['count'] ?? 0);

                    return [
                        'range' => $rule['min'] . '-' . $rule['max'],
                        'needed' => $needed,
                        'available' => $available,
                        'missing' => max(0, $needed - $available),
                    ];
                })->values();

                return [
                    'name' => $template->name,
                    'mode' => $template->mode,
                    'question_count' => $template->question_count,
                    'ready' => $shortages->every(fn ($row) => $row['missing'] === 0),
                    'shortages' => $shortages,
                ];
            })->values();

            $pair->difficulty_counts = $difficultyCounts;
            $pair->checks = $checks;
            $pair->ready_templates = $checks->where('ready', true)->count();
            $pair->blocked_templates = $checks->where('ready', false)->count();

            return $pair;
        });

        $summary = [
            'pairs' => $coverage->count(),
            'ready_pairs' => $coverage->filter(fn ($row) => $row->blocked_templates === 0 && $row->ready_templates > 0)->count(),
            'blocked_pairs' => $coverage->filter(fn ($row) => $row->blocked_templates > 0)->count(),
            'templates' => $templates->count(),
            'published_questions' => (clone $this->questionBase($request))->where('status', 'published')->count(),
            'pending_questions' => (clone $this->questionBase($request))->whereIn('status', ['draft', 'review'])->count(),
        ];

        return view('central.superadmin.quiz.readiness.index', compact('coverage', 'summary', 'templates'));
    }

    private function pairQuery(Request $request)
    {
        return $this->applyQuestionFilters(DB::table('quiz_questions as qq'), $request, 'qq');
    }

    private function questionBase(Request $request)
    {
        return $this->applyQuestionFilters(DB::table('quiz_questions'), $request, 'quiz_questions');
    }

    private function applyQuestionFilters($query, Request $request, string $alias)
    {
        return $query
            ->when($request->filled('tenant_id'), function ($q) use ($request, $alias) {
                $q->where(function ($inner) use ($request, $alias) {
                    $inner->whereNull("{$alias}.tenant_id")
                        ->orWhere("{$alias}.tenant_id", (string) $request->string('tenant_id'));
                });
            }, fn ($q) => $q->whereNull("{$alias}.tenant_id"))
            ->when($request->filled('class_id'), fn ($q) => $q->where("{$alias}.class_id", $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where("{$alias}.subject_id", $request->integer('subject_id')))
            ->whereIn("{$alias}.visibility", ['global', 'school_private']);
    }

    private function difficultyCounts(Request $request, int $classId, int $subjectId): array
    {
        return $this->questionBase($request)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('status', 'published')
            ->select('difficulty_score')
            ->selectRaw('COUNT(*) as questions')
            ->groupBy('difficulty_score')
            ->pluck('questions', 'difficulty_score')
            ->mapWithKeys(fn ($count, $difficulty) => [(int) $difficulty => (int) $count])
            ->all();
    }
}
