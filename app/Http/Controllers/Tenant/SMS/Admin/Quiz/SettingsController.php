<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Quiz\QuizAccessSetting;
use App\Models\Quiz\QuizTemplate;
use App\Services\Quiz\QuizAccessService;
use App\Services\Quiz\QuizGradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * School-admin Quiz Settings: control which grades/classes can use the quiz
 * (Grade 1-10 product) and review the active quiz templates. Thin controller —
 * resolution logic lives in QuizAccessService.
 */
class SettingsController extends Controller
{
    public function index(QuizAccessService $access, QuizGradeService $grades)
    {
        $gradeMap = $access->gradeMap();
        $classOverrides = $access->classOverrides();

        $classes = ClassModel::where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function ($class) use ($grades, $classOverrides) {
                $class->quiz_grade = $grades->normalizeClassId((int) $class->id);
                $class->override = $classOverrides[$class->id] ?? null; // null = follow grade default
                return $class;
            });

        // Effective template per (mode, size): the school's own override if present, else
        // the global system default. Flag overrides so the UI can show "customised".
        $templates = QuizTemplate::withoutGlobalScope('tenant')
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', tenant('id')))
            ->orderBy('mode')
            ->orderBy('question_count')
            ->get()
            ->groupBy(fn ($t) => $t->mode . '|' . $t->question_count)
            ->map(function ($group) {
                $override = $group->firstWhere('tenant_id', tenant('id'));
                $effective = $override ?? $group->first();
                $effective->is_override = (bool) $override;
                return $effective;
            })
            ->values();

        return view('tenant.sms.admin.quiz.settings', compact('gradeMap', 'classes', 'templates'));
    }

    public function saveTemplate(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:practice,school_competition,global_championship'],
            'question_count' => ['required', 'integer', 'between:5,100'],
            'attempt_limit' => ['required', 'integer', 'between:1,20'],
            'attempt_window' => ['required', 'in:event,day,week,month'],
            'time_per_question' => ['nullable', 'integer', 'between:10,600'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Copy name + difficulty rules from the current effective template (override or global).
        $existing = QuizTemplate::withoutGlobalScope('tenant')
            ->where('mode', $data['mode'])->where('question_count', $data['question_count'])
            ->where(fn ($q) => $q->where('tenant_id', tenant('id'))->orWhereNull('tenant_id'))
            ->orderByRaw('CASE WHEN tenant_id IS NULL THEN 1 ELSE 0 END')
            ->first();

        $perQuestion = $data['time_per_question'] ?? 60;

        QuizTemplate::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => tenant('id'), 'mode' => $data['mode'], 'question_count' => $data['question_count']],
            [
                'name' => $existing->name ?? (ucwords(str_replace('_', ' ', $data['mode'])) . ' — ' . $data['question_count'] . ' questions'),
                'difficulty_rules_json' => $existing->difficulty_rules_json ?? [],
                'attempt_limit' => $data['attempt_limit'],
                'attempt_window' => $data['attempt_window'],
                'time_per_question' => $perQuestion,
                'time_limit_seconds' => $perQuestion * (int) $data['question_count'],
                'leaderboard_enabled' => $existing->leaderboard_enabled ?? ($data['mode'] !== 'practice'),
                'leaderboard_scope' => $existing->leaderboard_scope ?? null,
                'anti_cheat_enabled' => $existing->anti_cheat_enabled ?? ($data['mode'] !== 'practice'),
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]
        );

        return back()->with('success', 'Quiz template saved for your school.');
    }

    public function resetTemplate(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'string'],
            'question_count' => ['required', 'integer'],
        ]);

        QuizTemplate::withoutGlobalScope('tenant')
            ->where('tenant_id', tenant('id'))
            ->where('mode', $data['mode'])
            ->where('question_count', $data['question_count'])
            ->delete();

        return back()->with('success', 'Template reset to the system default.');
    }

    public function updateAccess(Request $request)
    {
        $data = $request->validate([
            'grades' => ['array'],
            'grades.*' => ['in:1,2,3,4,5,6,7,8,9,10'],
            'class_overrides' => ['array'],
            'class_overrides.*' => ['in:on,off,default'],
        ]);

        $enabledGrades = collect($data['grades'] ?? [])->map(fn ($g) => (int) $g)->all();

        DB::transaction(function () use ($enabledGrades, $data) {
            // Grade defaults: a row per grade with its on/off state.
            for ($grade = QuizGradeService::MIN_GRADE; $grade <= QuizGradeService::MAX_GRADE; $grade++) {
                QuizAccessSetting::updateOrCreate(
                    ['scope' => QuizAccessSetting::SCOPE_GRADE, 'scope_id' => $grade],
                    ['is_enabled' => in_array($grade, $enabledGrades, true)],
                );
            }

            // Class overrides: 'on'/'off' store a row, 'default' removes any override.
            foreach (($data['class_overrides'] ?? []) as $classId => $state) {
                $classId = (int) $classId;
                if ($state === 'default') {
                    QuizAccessSetting::where('scope', QuizAccessSetting::SCOPE_CLASS)->where('scope_id', $classId)->delete();
                    continue;
                }

                QuizAccessSetting::updateOrCreate(
                    ['scope' => QuizAccessSetting::SCOPE_CLASS, 'scope_id' => $classId],
                    ['is_enabled' => $state === 'on'],
                );
            }
        });

        return back()->with('success', 'Quiz access settings saved.');
    }
}
