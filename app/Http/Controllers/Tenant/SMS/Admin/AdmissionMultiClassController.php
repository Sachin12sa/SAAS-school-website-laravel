<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\StudentCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * AdmissionMultiClassController
 *
 * Lists students filtered by class + section, then lets an admin SELECT
 * students and mass-edit shared fields (class/section, session, category,
 * status, result) in one action.
 *
 * Rule 3: thin controller — validate, model call, return.
 */
class AdmissionMultiClassController extends Controller
{
    public function index(Request $request)
    {
        $classes    = ClassModel::getClass();
        $sessions   = AcademicSessionModel::getAll();
        $categories = StudentCategory::orderBy('name')->get();
        $heEnabled  = tenant()->hasFeature('higher_education');
        $programs   = $heEnabled ? \App\Models\HigherEd\Program::getActive() : collect();
        $students   = collect();
        $sections   = collect();

        if ($heEnabled && $request->filled('program_id')) {
            // Higher-Ed branch: students enrolled in the chosen program (+ batch).
            $students = User::with('parents')
                ->where('user_type', 3)
                ->where('is_delete', 0)
                ->whereExists(fn ($sub) => $sub->selectRaw('1')->from('program_enrollments')
                    ->whereColumn('program_enrollments.student_id', 'users.id')
                    ->where('program_enrollments.program_id', $request->program_id)
                    ->when($request->filled('batch_id'), fn ($q) => $q->where('program_enrollments.batch_id', $request->batch_id)))
                ->orderBy('name')
                ->get();
        } elseif ($request->filled('class_id')) {
            $sections = ClassSectionModel::where('class_id', $request->class_id)
                ->where('is_delete', 0)
                ->get();

            $query = User::with('parents')
                ->where('user_type', 3)
                ->where('is_delete', 0)
                ->where('class_id', $request->class_id);

            if ($request->filled('section_id')) {
                $query->where('section_id', $request->section_id);
            }

            $students = $query->orderBy('name')->get();
        }

        return view('tenant.sms.admin.admission.multi_class', compact(
            'classes', 'students', 'sections', 'sessions', 'categories', 'heEnabled', 'programs'
        ));
    }

    /**
     * Apply the chosen field changes to every selected student.
     * Only fields whose "apply_*" flag is on are written — everything
     * else is left untouched, so unselected fields are never blanked.
     */
    public function massUpdate(Request $request)
    {
        $tenantId = tenant('id');

        $validated = $request->validate([
            'ids'            => ['required', 'array', 'min:1'],
            'ids.*'          => ['integer'],
            'apply_class'    => ['nullable', 'boolean'],
            'class_id'       => ['nullable', 'required_if:apply_class,1', 'integer', Rule::exists('classes', 'id')->where('tenant_id', $tenantId)],
            'section_id'     => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', $tenantId)],
            'apply_session'  => ['nullable', 'boolean'],
            'session_id'     => ['nullable', 'required_if:apply_session,1', 'integer', Rule::exists('academic_sessions', 'id')->where('tenant_id', $tenantId)],
            'apply_category' => ['nullable', 'boolean'],
            'category_id'    => ['nullable', 'required_if:apply_category,1', 'integer', Rule::exists('student_categories', 'id')->where('tenant_id', $tenantId)],
            'apply_status'   => ['nullable', 'boolean'],
            'status'         => ['nullable', 'required_if:apply_status,1', 'in:0,1'],
            'apply_result'   => ['nullable', 'boolean'],
            'result_status'  => ['nullable', 'required_if:apply_result,1', 'in:0,1'],
        ]);

        $updates = [];

        if ($request->boolean('apply_class')) {
            $updates['class_id']   = (int) $validated['class_id'];
            // Section is optional — blank clears it (the old section belongs to the old class).
            $updates['section_id'] = $request->filled('section_id') ? (int) $validated['section_id'] : null;
        }
        if ($request->boolean('apply_session')) {
            $updates['session_id'] = (int) $validated['session_id'];
        }
        if ($request->boolean('apply_category')) {
            $updates['category_id'] = (int) $validated['category_id'];
        }
        if ($request->boolean('apply_status')) {
            $updates['status'] = (int) $validated['status'];
        }
        if ($request->boolean('apply_result')) {
            $updates['result_status'] = (int) $validated['result_status'];
        }

        if (empty($updates)) {
            return back()->with('error', 'Pick at least one field to change.');
        }

        // If a section was chosen, it must belong to the chosen class.
        if (isset($updates['class_id']) && ! is_null($updates['section_id'])) {
            $sectionOk = ClassSectionModel::where('id', $updates['section_id'])
                ->where('class_id', $updates['class_id'])
                ->where('is_delete', 0)
                ->exists();

            if (! $sectionOk) {
                return back()->with('error', 'The selected section does not belong to the selected class.');
            }
        }

        $updated = User::where('tenant_id', $tenantId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->whereIn('id', $validated['ids'])
            ->update($updates);

        $fields = count($updates);

        return back()->with('success', "Mass edit applied — {$updated} student(s) updated across {$fields} field(s).");
    }
}
