<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Grading System Builder — one screen to define complete grading systems:
 * name + description, GPA calculation methodology, and the full interval
 * table (from-% / to-% / grade / grade point / remarks) saved atomically.
 *
 * Backed by the existing grade_scales (system) + marks_grades (intervals)
 * tables, so every exam/CAS consumer keeps working unchanged.
 */
class GradingSystemController extends Controller
{
    /** NEB standard intervals — the "Use NEB Grading" prefill. */
    public const NEB_INTERVALS = [
        ['from' => 90, 'to' => 100, 'grade' => 'A+', 'gp' => 4.0, 'remarks' => 'Outstanding'],
        ['from' => 80, 'to' => 90,  'grade' => 'A',  'gp' => 3.6, 'remarks' => 'Excellent'],
        ['from' => 70, 'to' => 80,  'grade' => 'B+', 'gp' => 3.2, 'remarks' => 'Very Good'],
        ['from' => 60, 'to' => 70,  'grade' => 'B',  'gp' => 2.8, 'remarks' => 'Good'],
        ['from' => 50, 'to' => 60,  'grade' => 'C+', 'gp' => 2.4, 'remarks' => 'Satisfactory'],
        ['from' => 40, 'to' => 50,  'grade' => 'C',  'gp' => 2.0, 'remarks' => 'Acceptable'],
        ['from' => 35, 'to' => 40,  'grade' => 'D',  'gp' => 1.6, 'remarks' => 'Basic'],
    ];

    public function index()
    {
        $systems = GradeScale::withCount('bands')
            ->with(['bands' => fn ($q) => $q->orderByDesc('percent_from')])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return view('tenant.sms.admin.examination.grading_system', [
            'header_title'  => 'Grading System',
            'systems'       => $systems,
            'methodologies' => GradeScale::METHODOLOGIES,
            'nebIntervals'  => self::NEB_INTERVALS,
        ]);
    }

    /** Create or update a whole grading system (info + intervals) atomically. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'id'                    => ['nullable', 'integer'],
            'name'                  => ['required', 'string', 'max:100'],
            'description'           => ['nullable', 'string', 'max:255'],
            'methodology'           => ['required', 'in:' . implode(',', array_keys(GradeScale::METHODOLOGIES))],
            'is_default'            => ['nullable', 'boolean'],
            'intervals'             => ['required', 'array', 'min:1'],
            'intervals.*.from'      => ['required', 'numeric', 'min:0', 'max:100'],
            'intervals.*.to'        => ['required', 'numeric', 'min:0', 'max:100'],
            'intervals.*.grade'     => ['required', 'string', 'max:10'],
            'intervals.*.gp'        => ['required', 'numeric', 'min:0', 'max:10'],
            'intervals.*.remarks'   => ['nullable', 'string', 'max:100'],
        ]);

        // Interval sanity: from < to, no overlaps.
        $intervals = collect($data['intervals'])
            ->map(fn ($i) => ['from' => (float) $i['from'], 'to' => (float) $i['to'], 'grade' => trim($i['grade']), 'gp' => (float) $i['gp'], 'remarks' => trim((string) ($i['remarks'] ?? ''))])
            ->sortByDesc('from')->values();

        foreach ($intervals as $i) {
            if ($i['from'] >= $i['to']) {
                return back()->withInput()->with('error', "Interval \"{$i['grade']}\": FROM ({$i['from']}%) must be below TO ({$i['to']}%).");
            }
        }
        for ($k = 0; $k < $intervals->count() - 1; $k++) {
            $upper = $intervals[$k]; $lower = $intervals[$k + 1];
            if ($lower['to'] > $upper['from']) {
                return back()->withInput()->with('error', "Intervals \"{$upper['grade']}\" and \"{$lower['grade']}\" overlap — adjust the percentage ranges.");
            }
        }

        $makeDefault = $request->boolean('is_default');

        DB::transaction(function () use ($data, $intervals, $makeDefault) {
            $system = ! empty($data['id']) ? GradeScale::findOrFail($data['id']) : new GradeScale();
            $system->fill([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'methodology' => $data['methodology'],
            ]);
            if (! $system->exists) {
                $system->created_by = Auth::id();
            }
            $system->save();

            if ($makeDefault) {
                $system->makeDefault();
            }

            // Replace the interval table wholesale — the builder is the source of truth.
            $system->bands()->delete();
            foreach ($intervals as $i) {
                $system->bands()->create([
                    'name'         => $i['grade'],
                    'grade_point'  => $i['gp'],
                    'percent_from' => $i['from'],
                    'percent_to'   => $i['to'],
                    'remarks'      => $i['remarks'] ?: $i['grade'],
                    'created_by'   => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.examination.grading-system')
            ->with('success', "Grading system \"{$data['name']}\" saved with {$intervals->count()} interval(s).");
    }

    public function setDefault(int $id)
    {
        GradeScale::findOrFail($id)->makeDefault();

        return back()->with('success', 'Default grading system updated.');
    }

    public function destroy(int $id)
    {
        $system = GradeScale::findOrFail($id);

        if (GradeScale::count() <= 1) {
            return back()->with('error', 'At least one grading system must exist.');
        }
        if (\App\Models\ExamModel::where('grade_scale_id', $id)->where('is_delete', 0)->exists()) {
            return back()->with('error', "\"{$system->name}\" is used by existing exams — reassign those exams first.");
        }

        DB::transaction(function () use ($system) {
            $system->bands()->delete();
            $wasDefault = $system->is_default;
            $system->delete();
            if ($wasDefault) {
                GradeScale::ensureDefault();
            }
        });

        return back()->with('success', 'Grading system deleted.');
    }
}
