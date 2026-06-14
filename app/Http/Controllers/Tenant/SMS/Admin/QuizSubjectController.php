<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz\SchoolQuizSubject;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;

/**
 * School admin chooses which OPTIONAL / LOCAL quiz subjects their school
 * teaches, per grade. Core (compulsory) subjects are always available and are
 * shown read-only. The student quiz only offers subjects enabled here.
 */
class QuizSubjectController extends Controller
{
    private const GRADES = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

    public function index(QuizSubjectCatalogService $catalog)
    {
        $grades = [];
        foreach (self::GRADES as $g) {
            $available = $catalog->availableByCategory($g);
            // skip grades that have no opt-in subjects in the bank yet
            if (empty($available['optional']) && empty($available['local']) && empty($available['core'])) {
                continue;
            }
            $grades[$g] = [
                'core'     => $available['core'],
                'optional' => $available['optional'],
                'local'    => $available['local'],
                'enabled'  => $catalog->enabledSubjectIds($g)->all(),
            ];
        }

        return view('tenant.sms.admin.quiz.subjects', ['grades' => $grades]);
    }

    public function update(Request $request, QuizSubjectCatalogService $catalog)
    {
        $data = $request->validate([
            'enabled'              => ['array'],
            'enabled.*'            => ['array'],
            'enabled.*.*'          => ['integer'],
        ]);

        $tenantId = tenant('id');

        foreach (self::GRADES as $grade) {
            $available = $catalog->availableByCategory($grade);
            // only optional/local subjects are toggleable
            $toggleable = collect(array_merge($available['optional'], $available['local']))
                ->pluck('id')->map(fn ($i) => (int) $i);

            if ($toggleable->isEmpty()) {
                continue;
            }

            $chosen = collect($data['enabled'][$grade] ?? [])
                ->map(fn ($i) => (int) $i)
                ->filter(fn ($i) => $toggleable->contains($i))
                ->unique();

            // Remove deselected, add newly selected (scoped to this tenant + grade)
            SchoolQuizSubject::where('grade', $grade)
                ->whereIn('subject_id', $toggleable->all())
                ->whereNotIn('subject_id', $chosen->all())
                ->delete();

            foreach ($chosen as $subjectId) {
                SchoolQuizSubject::firstOrCreate([
                    'tenant_id'  => $tenantId,
                    'grade'      => $grade,
                    'subject_id' => $subjectId,
                ]);
            }
        }

        return back()->with('success', 'Quiz subjects updated for your school.');
    }
}
