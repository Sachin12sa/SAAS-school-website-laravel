<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Cas;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\User;
use App\Services\Cas\CasResultService;
use Illuminate\Http\Request;

/**
 * CAS → Exam bridge (OPTIONAL integration).
 *
 * Converts each student's CAS subject % into the exam's Internal/Practical
 * component, scaled to that component's full marks. Returns a prefill map for
 * the Marks Register grid — nothing is written until the teacher saves, so
 * marks_registers stays the single source of truth and the teacher can adjust.
 */
class CasExamBridgeController extends Controller
{
    public function __construct(private readonly CasResultService $results) {}

    /**
     * POST {exam_id, class_id, section_id?}
     * → { marks: { "<studentId>_<scheduleId>": <internal>, ... }, subjects: n, students: n }
     */
    public function prefill(Request $request)
    {
        $request->validate([
            'exam_id'  => ['required', 'integer'],
            'class_id' => ['required', 'integer'],
        ]);

        $session = AcademicSessionModel::getCurrent();
        if (! $session) {
            return response()->json(['message' => 'No active academic session.'], 422);
        }

        $examId    = (int) $request->exam_id;
        $classId   = (int) $request->class_id;
        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;

        $exam      = ExamModel::getSingle($examId);
        $schedules = ExamScheduleModel::getSubject($examId, $classId, $sectionId);
        $students  = User::getStudentClass($classId, $sectionId);

        if (! $exam || $schedules->isEmpty() || $students->isEmpty()) {
            return response()->json(['message' => 'Nothing to prefill for this exam/class.'], 422);
        }

        $scheme     = $exam->markScheme();
        $studentIds = $students->pluck('id');

        $marks = [];
        $subjectsWithCas = 0;

        foreach ($schedules as $schedule) {
            // Internal full marks: exam scheme wins, then schedule, then default 25.
            $internalFull = (float) ($scheme['practical_full'] ?? ($schedule->practical_full_marks ?? 25));
            if ($internalFull <= 0) {
                continue; // theory-only subject — no internal component to fill
            }

            $percents = $this->results->subjectPercents($classId, (int) $schedule->subject_id, $session->id, $studentIds);
            if (empty($percents)) {
                continue; // no CAS ratings for this subject
            }
            $subjectsWithCas++;

            foreach ($percents as $studentId => $pct) {
                $marks[$studentId . '_' . ($schedule->exam_schedule_id ?? $schedule->id)] =
                    round($pct / 100 * $internalFull, 1);
            }
        }

        if (empty($marks)) {
            return response()->json([
                'message' => 'No CAS ratings found for this class\'s subjects yet — rate students in CAS Assessment first.',
            ], 422);
        }

        return response()->json([
            'marks'    => $marks,
            'subjects' => $subjectsWithCas,
            'students' => $studentIds->count(),
        ]);
    }
}
