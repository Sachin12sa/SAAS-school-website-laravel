<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ExamModel;
use App\Services\ExamLedgerService;
use Illuminate\Http\Request;

/**
 * Exam Ledgers — the result command center:
 *  - Detail Ledger : full class result sheet (printable board copy)
 *  - Result Analysis: pass %, grade distribution, subject stats, Top-10, failure list
 *  - Comparative   : same class across multiple exams (progress / decline)
 */
class ExamLedgerController extends Controller
{
    public function __construct(private readonly ExamLedgerService $ledger) {}

    public function detail(Request $request)
    {
        [$examId, $classId, $sectionId] = self::filters($request);

        $matrix = ($examId && $classId)
            ? $this->ledger->classMatrix($examId, $classId, $sectionId)
            : null;

        return view('tenant.sms.admin.examination.ledger.detail', [
            'header_title' => 'Detail Ledger',
            'getClass'     => ClassModel::getClass(),
            'getExam'      => ExamModel::getExam(),
            'examId'       => $examId,
            'classId'      => $classId,
            'sectionId'    => $sectionId,
            'matrix'       => $matrix,
        ]);
    }

    public function analysis(Request $request)
    {
        [$examId, $classId, $sectionId] = self::filters($request);

        $matrix = ($examId && $classId)
            ? $this->ledger->classMatrix($examId, $classId, $sectionId)
            : null;

        // Top-10: ranked, best first. Failure list: rows with failed subjects or absent.
        $top = $matrix
            ? collect($matrix['rows'])->filter(fn ($r) => $r['rank'] !== null)->sortBy('rank')->take(10)->values()
            : collect();
        $failures = $matrix
            ? collect($matrix['rows'])->filter(fn ($r) => $r['entered'] > 0 && (! empty($r['failed_subjects']) || $r['is_absent']))->values()
            : collect();

        return view('tenant.sms.admin.examination.ledger.analysis', [
            'header_title' => 'Result Analysis',
            'getClass'     => ClassModel::getClass(),
            'getExam'      => ExamModel::getExam(),
            'examId'       => $examId,
            'classId'      => $classId,
            'sectionId'    => $sectionId,
            'matrix'       => $matrix,
            'top'          => $top,
            'failures'     => $failures,
        ]);
    }

    public function comparative(Request $request)
    {
        $classId   = (int) $request->get('class_id');
        $sectionId = $request->filled('section_id') ? (int) $request->get('section_id') : null;
        $examIds   = collect((array) $request->get('exam_ids', []))
            ->map(fn ($v) => (int) $v)->filter()->unique()->take(4)->values();

        $result = ($classId && $examIds->count() >= 2)
            ? $this->ledger->comparative($examIds->all(), $classId, $sectionId)
            : null;

        return view('tenant.sms.admin.examination.ledger.comparative', [
            'header_title' => 'Comparative Ledger',
            'getClass'     => ClassModel::getClass(),
            'getExam'      => ExamModel::getExam(),
            'classId'      => $classId,
            'sectionId'    => $sectionId,
            'examIds'      => $examIds,
            'result'       => $result,
        ]);
    }

    private static function filters(Request $request): array
    {
        return [
            (int) $request->get('exam_id'),
            (int) $request->get('class_id'),
            $request->filled('section_id') ? (int) $request->get('section_id') : null,
        ];
    }
}
