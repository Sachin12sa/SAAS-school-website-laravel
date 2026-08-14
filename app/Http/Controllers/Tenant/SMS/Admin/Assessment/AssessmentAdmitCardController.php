<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\AdmitCardTemplate;
use App\Models\Assessment\Assessment;
use App\Services\Assessment\AdmitCardService;
use App\Services\Assessment\AuditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Admit cards for a V2 assessment (audit gap G11).
 *
 * The card itself is the school's existing design from the V1 builder, and the
 * V1 print view renders it unchanged — only the routine behind it now comes
 * from V2 exam sessions.
 *
 * Gated on `export` rather than `update`: printing admit cards is an office
 * task, not a change to the assessment, and the person doing it in exam week
 * is often not the person who configured the exam.
 */
class AssessmentAdmitCardController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private AdmitCardService $cards,
        private AuditService $audit,
    ) {}

    public function print(Request $request, Assessment $assessment)
    {
        $this->authorize('export', $assessment);

        $templates = AdmitCardTemplate::where('status', true)
            ->orderByDesc('is_default')->orderBy('name')->get();

        if ($templates->isEmpty()) {
            return redirect()->route('admin.assessment.show', $assessment->id)
                ->with('error', 'No admit card design yet — build one in Report Cards → Admit Card first.');
        }

        $template = $request->filled('template')
            ? $templates->firstWhere('id', $request->integer('template'))
            : $templates->first();

        abort_if($template === null, 404);

        $payload = $this->cards->build(
            $assessment,
            $request->integer('class') ?: null,
            $request->integer('section') ?: null,
        );

        // An admit card without a routine tells a student to turn up on no
        // particular day. Refuse rather than print an empty card.
        if ($payload['sessions'] === 0) {
            return redirect()->route('admin.assessment.schedule', $assessment->id)
                ->with('error', 'Build the exam routine first — an admit card has to say when each paper is.');
        }

        if ($payload['students']->isEmpty()) {
            return redirect()->route('admin.assessment.show', $assessment->id)
                ->with('error', 'No students to print for. Check the assessment\'s classes.');
        }

        $this->audit->record(
            action: 'report_issue',
            assessment: $assessment,
            actor: $request->user(),
            after: [
                'template' => $template->name,
                'cards'    => $payload['students']->count(),
            ],
            entityType: 'admit_card',
        );

        // The V1 print view, unchanged: the service shapes the routine to the
        // contract it already reads.
        return view('tenant.sms.admin.examination.admit_card.print', [
            'exam'     => $payload['exam'],
            'class'    => $payload['class'],
            'template' => $template,
            'students' => $payload['students'],
            'schedule' => $payload['schedule'],
        ]);
    }
}
