<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * AdmissionMultiClassController
 *
 * Displays students filtered by class and section.
 * Rule 3: Thin controller — validate, model call, return view.
 */
class AdmissionMultiClassController extends Controller
{
    public function index(Request $request)
    {
        $classes  = ClassModel::getClass();
        $students = collect();
        $sections = collect();

        if ($request->filled('class_id')) {
            $sections = ClassSectionModel::where('class_id', $request->class_id)
                ->where('is_delete', 0)
                ->get();

            $query = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->where('class_id', $request->class_id);

            if ($request->filled('section_id')) {
                $query->where('section_id', $request->section_id);
            }

            $students = $query->get();
        }

        return view('tenant.sms.admin.admission.multi_class', compact('classes', 'students', 'sections'));
    }
}
