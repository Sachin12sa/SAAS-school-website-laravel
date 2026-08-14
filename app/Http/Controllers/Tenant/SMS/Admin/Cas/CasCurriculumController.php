<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Cas;

use App\Http\Controllers\Controller;
use App\Models\Cas\CurriculumUnit;
use App\Models\Cas\LearningOutcome;
use App\Models\ClassModel;
use App\Models\Subject;
use App\Services\Cas\CdcCurriculumPack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * CAS Curriculum Builder — admin manages units (विषयक्षेत्र/एकाइ) and
 * learning-outcome indicators per class + subject. Thin controller: CRUD
 * validation + delegation only.
 */
class CasCurriculumController extends Controller
{
    /** Builder screen: pick class + subject → units with inline outcomes. */
    public function index(Request $request)
    {
        $classId   = (int) $request->get('class_id');
        $subjectId = (int) $request->get('subject_id');

        $units = ($classId && $subjectId)
            ? CurriculumUnit::where('class_id', $classId)
                ->where('subject_id', $subjectId)
                ->orderBy('sort_order')->orderBy('id')
                ->with('outcomes')
                ->get()
            : collect();

        return view('tenant.sms.admin.cas.curriculum', [
            // Drives whether the weight column is worth showing at all.
            'casMode' => \App\Services\Cas\CasSettings::modeFor($classId ?: null),
            'header_title' => 'CAS Curriculum',
            'getClass'     => \App\Services\Cas\CasSettings::filterClasses(ClassModel::getClass()),
            'subjects'     => Subject::where('is_delete', 0)->where('status', 0)->orderBy('name')->get(['id', 'name', 'weekly_periods']),
            'units'        => $units,
            'classId'      => $classId,
            'subjectId'    => $subjectId,
            'cdcClasses'   => CdcCurriculumPack::availableClasses(),
        ]);
    }

    // ── Units ────────────────────────────────────────────────────────────────

    public function unitStore(Request $request)
    {
        $data = $request->validate([
            'id'             => ['nullable', 'integer'],
            'class_id'       => ['required', 'integer'],
            'subject_id'     => ['required', 'integer'],
            'title'          => ['required', 'string', 'max:255'],
            'content_domain' => ['nullable', 'string', 'max:255'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
            // Only meaningful for a class running the school's own scheme; CDC
            // weights every indicator equally and ignores this entirely.
            'weight'         => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $unit = ! empty($data['id']) ? CurriculumUnit::findOrFail($data['id']) : new CurriculumUnit();
        $unit->fill([
            'class_id'       => $data['class_id'],
            'subject_id'     => $data['subject_id'],
            'title'          => trim($data['title']),
            'content_domain' => $data['content_domain'] ?? null,
            'weight'         => ($data['weight'] ?? '') === '' ? null : (float) $data['weight'],
            'sort_order'     => $data['sort_order'] ?? ($unit->sort_order ?: CurriculumUnit::where('class_id', $data['class_id'])->where('subject_id', $data['subject_id'])->count() + 1),
        ]);
        if (! $unit->exists) {
            $unit->source     = 'school';
            $unit->created_by = Auth::id();
        }
        $unit->save();

        return back()->with('success', 'Unit "' . $unit->title . '" saved.');
    }

    public function unitDelete(int $id)
    {
        $unit = CurriculumUnit::findOrFail($id);

        // Refuse to destroy assessed data — deactivate instead.
        $hasRatings = \App\Models\Cas\CasAssessment::whereIn(
            'learning_outcome_id', $unit->outcomes()->pluck('id')
        )->exists();

        if ($hasRatings) {
            $unit->update(['is_active' => false]);
            return back()->with('success', 'Unit has recorded assessments — deactivated instead of deleted.');
        }

        $unit->outcomes()->delete();
        $unit->delete();

        return back()->with('success', 'Unit deleted.');
    }

    // ── Outcomes ─────────────────────────────────────────────────────────────

    /** Add one or many indicators (textarea = one per line) to a unit. */
    public function outcomeStore(Request $request)
    {
        $data = $request->validate([
            'id'                 => ['nullable', 'integer'],
            'curriculum_unit_id' => ['required', 'integer'],
            'content_area'       => ['nullable', 'string', 'max:255'],
            'description'        => ['required', 'string', 'max:2000'],
        ]);

        $unit = CurriculumUnit::findOrFail($data['curriculum_unit_id']);

        if (! empty($data['id'])) {
            LearningOutcome::findOrFail($data['id'])->update([
                'content_area' => $data['content_area'] ?? null,
                'description'  => trim($data['description']),
            ]);

            return back()->with('success', 'Indicator updated.');
        }

        // Bulk add: one indicator per line.
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['description']))));
        $order = (int) $unit->outcomes()->max('sort_order');

        foreach ($lines as $line) {
            $unit->outcomes()->create([
                'content_area' => $data['content_area'] ?? null,
                'description'  => $line,
                'sort_order'   => ++$order,
            ]);
        }

        return back()->with('success', count($lines) . ' indicator(s) added to "' . $unit->title . '".');
    }

    public function outcomeDelete(int $id)
    {
        $outcome = LearningOutcome::findOrFail($id);

        if ($outcome->assessments()->exists()) {
            $outcome->update(['is_active' => false]);
            return back()->with('success', 'Indicator has recorded ratings — deactivated instead of deleted.');
        }

        $outcome->delete();

        return back()->with('success', 'Indicator deleted.');
    }

    // ── CDC seed pack ────────────────────────────────────────────────────────

    /** Load the CDC 2083 curriculum pack for a class into the tenant. */
    public function loadCdcPack(Request $request, CdcCurriculumPack $pack)
    {
        $request->validate(['class_id' => ['required', 'integer']]);

        $result = $pack->load((int) $request->class_id, Auth::id());

        return back()->with(
            $result['units'] > 0 ? 'success' : 'error',
            $result['units'] > 0
                ? "CDC pack loaded: {$result['units']} units, {$result['outcomes']} indicators across {$result['subjects']} subject(s). Existing units were left untouched."
                : ($result['message'] ?? 'No CDC pack content matched this class — map your class/subject names first.')
        );
    }
}
