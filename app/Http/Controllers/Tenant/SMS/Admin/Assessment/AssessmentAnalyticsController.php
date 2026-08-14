<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AnalyticsService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * The three ledgers — Detail, Result Analysis, Comparative — on V2 results.
 *
 * Thin: AnalyticsService owns every number. These actions authorise, fetch and
 * hand the array to a view.
 *
 * Detail and Analysis take a class, because subjects belong to a class. Without
 * one, a six-class exam renders every class's papers as columns with each row
 * filling only its own, and ranks children of different classes in a single
 * list. The rest of the school reads its reports one class at a time; so do
 * these.
 */
class AssessmentAnalyticsController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AnalyticsService $analytics) {}

    public function detail(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $classId = $this->classId($request, $assessment);

        return view('tenant.sms.admin.assessment.ledger', [
            'header_title' => 'Detail Ledger — '.$assessment->name,
            'assessment'   => $assessment,
            'classes'      => $this->classesFor($assessment),
            'classId'      => $classId,
        ] + $this->analytics->detail($assessment, $classId));
    }

    public function analysis(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $classId = $this->classId($request, $assessment);

        return view('tenant.sms.admin.assessment.analysis', [
            'header_title' => 'Result Analysis — '.$assessment->name,
            'assessment'   => $assessment,
            'classes'      => $this->classesFor($assessment),
            'classId'      => $classId,
            'analysis'     => $this->analytics->analysis($assessment, $classId),
        ]);
    }

    /**
     * The detail ledger as a spreadsheet.
     *
     * Every list in this school exports and the ledgers did not, so the one
     * report an exam officer is most often asked to hand over — every student
     * against every paper — could only be printed.
     *
     * Exports the CLASS ON SCREEN, not the whole exam: a ledger narrowed to
     * Class 10 that silently hands back six classes is the kind of surprise
     * that gets pasted into a report before anybody notices.
     */
    public function export(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        $classId = $this->classId($request, $assessment);
        $data    = $this->analytics->detail($assessment, $classId);

        $filename = \Illuminate\Support\Str::slug($assessment->name.'-ledger').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            $head = ['Rank', 'Roll', 'Admission', 'Student'];
            foreach ($data['subjects'] as $subject) {
                $head[] = $subject->subject->name ?? ('Subject #'.$subject->subject_id);
            }
            array_push($head, 'Total', 'Full marks', 'Percentage', 'Grade', 'GPA', 'Result');
            fputcsv($out, $head);

            foreach ($data['rows'] as $row) {
                $overall = $row['overall'];
                $line = [
                    $overall->rank ?? '',
                    $row['student']->roll_number ?? '',
                    $row['student']->admission_number ?? '',
                    trim(($row['student']->name ?? '').' '.($row['student']->last_name ?? '')),
                ];

                foreach ($data['subjects'] as $subject) {
                    $result = $row['subjects'][$subject->id] ?? null;

                    // Absent is not zero, and "not sat" is not "scored nothing".
                    // The word goes in the cell rather than a number that would
                    // be averaged by whoever opens this next.
                    $line[] = match (true) {
                        $result === null                   => '',
                        $result->status === 'absent'       => 'ABSENT',
                        $result->status === 'exempt'       => 'EXEMPT',
                        $result->status === 'incomplete'   => '',
                        default                            => $result->obtained,
                    };
                }

                array_push($line,
                    $overall->total_obtained,
                    $overall->total_full_marks,
                    $overall->percentage,
                    $overall->grade ?? '',
                    $overall->gpa ?? '',
                    // Null is a real state — no pass rule was configured — and
                    // must not print as FAIL.
                    $overall->is_pass === null ? '' : ($overall->is_pass ? 'PASS' : 'FAIL'),
                );

                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function comparative(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $ids = array_map('intval', (array) $request->input('ids', []));

        return view('tenant.sms.admin.assessment.comparative', [
            'header_title' => 'Comparative Ledger',
            // Anything calculated onwards can meaningfully be compared.
            'available'    => Assessment::active()
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->orderByDesc('id')->get(['id', 'name', 'status']),
            'selected'     => $ids,
        ] + ($ids !== [] ? $this->analytics->comparative($ids) : ['assessments' => collect(), 'rows' => collect()]));
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * The chosen class, defaulting to the exam's first.
     *
     * Defaulting rather than showing everything: a ledger of one class is
     * always readable, and a ledger of six never is.
     */
    private function classId(Request $request, Assessment $assessment): ?int
    {
        $classes = $this->classesFor($assessment);

        if ($classes->count() <= 1) {
            // A single-class exam needs no filter, and forcing one would make
            // the commonest case ask a question with one answer.
            return null;
        }

        $chosen = $request->integer('class') ?: null;

        return $chosen && $classes->contains('id', $chosen)
            ? $chosen
            : (int) $classes->first()->id;
    }

    private function classesFor(Assessment $assessment)
    {
        return $assessment->scopes()->with('classRoom')->get()
            ->pluck('classRoom')->filter()->unique('id')->values();
    }
}
