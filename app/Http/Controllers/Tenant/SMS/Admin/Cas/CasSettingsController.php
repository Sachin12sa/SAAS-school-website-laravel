<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Cas;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\GradeScale;
use App\Services\Cas\CasSettings;
use Illuminate\Http\Request;

/**
 * CAS Settings — the school decides how its continuous assessment works:
 * which classes use it, the rating scale (levels + labels), the remedial
 * threshold, and the grading system used for % → grade mapping.
 */
class CasSettingsController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.cas.settings', [
            'header_title'  => 'CAS Settings',
            'allClasses'    => ClassModel::getClass(),
            'classIds'      => CasSettings::classIds(),
            'levels'        => CasSettings::levels(),
            'threshold'     => CasSettings::supportThreshold(),
            'gradeScaleId'  => CasSettings::gradeScaleId(),
            'gradeScales'   => GradeScale::orderByDesc('is_default')->orderBy('name')->get(),
            'defaultLevels' => CasSettings::DEFAULT_LEVELS,
            // Which rule set each class runs. CDC is required for the grades it
            // covers; a school is free to run its own scheme elsewhere, and
            // both must work in the same year.
            'modes'         => CasSettings::modes(),
            'modeOptions'   => CasSettings::MODES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_ids'         => ['nullable', 'array'],
            'class_ids.*'       => ['integer'],
            'levels'            => ['required', 'array', 'min:2', 'max:10'],
            'levels.*.value'    => ['required', 'integer', 'min:1', 'max:10'],
            'levels.*.en'       => ['required', 'string', 'max:60'],
            'levels.*.np'       => ['nullable', 'string', 'max:60'],
            'support_threshold' => ['required', 'integer', 'min:1', 'max:9'],
            'grade_scale_id'    => ['nullable', 'integer'],
            'modes'             => ['nullable', 'array'],
            'modes.*'           => ['nullable', 'string', 'in:cdc,custom'],
        ]);

        $levels = collect($data['levels'])->unique('value')->sortBy('value')->values();

        if ($levels->count() < 2) {
            return back()->withInput()->with('error', 'Define at least two distinct rating levels.');
        }
        if ((int) $data['support_threshold'] >= (int) $levels->max('value')) {
            return back()->withInput()->with('error', 'The remedial threshold must be below the highest level — otherwise every student would need remedial support.');
        }

        CasSettings::save(
            $data['class_ids'] ?? [],
            $levels->all(),
            $data['grade_scale_id'] ?? null,
            (int) $data['support_threshold'],
        );

        CasSettings::saveModes($data['modes'] ?? []);

        return back()->with('success', 'CAS settings saved — the rating grid, formulas, and reports now follow this configuration.');
    }
}
