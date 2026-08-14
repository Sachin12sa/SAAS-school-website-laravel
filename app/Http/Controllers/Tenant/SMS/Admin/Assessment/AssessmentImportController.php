<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentSubject;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\EntryException;
use App\Services\Assessment\ImportException;
use App\Services\Assessment\MarksImportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Bulk marks import: upload → preview → commit.
 *
 * Three separate requests on purpose. The rule is that nothing is written
 * before a preview has been seen, and the surest way to honour it is for the
 * parsing endpoint to have no write path at all.
 *
 * Authorised per subject, exactly like typing the marks by hand — an import is
 * not a side door around who may enter what.
 */
class AssessmentImportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private MarksImportService $imports,
        private AuditService $audit,
    ) {}

    /** Step 1 — the upload form. */
    public function create(Request $request, Assessment $assessment)
    {
        $subject = $this->subject($request, $assessment);
        // Seeing the screen is the read-only question — a locked assessment
        // should say so on the page, not answer with 403 and no explanation.
        $this->authorize('isAssignedToSubject', $subject);

        return $this->screen($assessment, $subject, null);
    }

    /** Step 2 — parse and validate. Writes nothing. */
    public function preview(Request $request, Assessment $assessment)
    {
        $subject = $this->subject($request, $assessment);
        // Checking a file writes nothing, so it takes the read gate. The write
        // gate is on commit(), where the writing actually happens.
        $this->authorize('isAssignedToSubject', $subject);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['file' => 'CSV file']);

        try {
            $preview = $this->imports->preview($assessment, $subject, $request->file('file'));
        } catch (ImportException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->screen($assessment, $subject, $preview);
    }

    /** Step 3 — commit what was previewed. */
    public function commit(Request $request, Assessment $assessment)
    {
        $subject = $this->subject($request, $assessment);
        $this->authorize('enterMarksForSubject', $subject);

        $data = $request->validate(['token' => ['required', 'string']]);

        try {
            $out = $this->imports->commit($assessment, $data['token'], $request->user());
        } catch (ImportException $e) {
            return back()->with('error', $e->getMessage());
        } catch (EntryException $e) {
            // The entry guards refused something the preview accepted, so the
            // assessment changed underneath. The transaction rolled back.
            return back()->with('error', 'Nothing was imported: '.$e->getMessage());
        }

        $this->audit->record(
            action: 'marks_imported',
            assessment: $assessment,
            actor: $request->user(),
            after: [
                'subject_id' => $subject->id,
                'entries'    => $out['saved'],
                'students'   => $out['students'],
            ],
            reason: 'Marks imported from a file',
        );

        return redirect()
            ->route('admin.assessment.entry', ['assessment' => $assessment->id, 'subject' => $subject->id])
            ->with('success', $out['saved'].' marks imported for '.$out['students'].' students.');
    }

    /** A starting file, pre-filled with this assessment's students. */
    public function template(Request $request, Assessment $assessment)
    {
        $subject = $this->subject($request, $assessment);
        $this->authorize('isAssignedToSubject', $subject);

        $name = Str::slug($assessment->name.'-'.($subject->subject?->name ?? 'subject')).'-marks.csv';

        return response($this->imports->templateFor($assessment, $subject), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    private function screen(Assessment $assessment, AssessmentSubject $subject, ?array $preview)
    {
        return view('tenant.sms.admin.assessment.import', [
            'header_title' => 'Import Marks — '.$assessment->name,
            'assessment'   => $assessment,
            'subject'      => $subject,
            'subjects'     => $assessment->subjects()->with('subject:id,name')->get(),
            'columns'      => $this->imports->columnsFor($subject),
            'preview'      => $preview,
            'locked'       => $assessment->isLockedForEntry(),
        ]);
    }

    private function subject(Request $request, Assessment $assessment): AssessmentSubject
    {
        $subject = $request->filled('subject')
            ? $assessment->subjects()->with(['components', 'subject:id,name'])->find($request->integer('subject'))
            : $assessment->subjects()->with(['components', 'subject:id,name'])->first();

        abort_if($subject === null, 404, 'Add a subject to this assessment before importing marks.');

        return $subject;
    }
}
