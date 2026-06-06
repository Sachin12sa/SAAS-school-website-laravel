<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Models\CertificateTemplate;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\Designation;
use App\Models\User;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\Batch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CertificateTemplateController extends Controller
{
    // ── TEMPLATE LIST ──────────────────────────────────────────────────────

    public function list()
    {
        $data['getRecord']      = CertificateTemplate::getRecord();
        $data['idCardTemplates']= \App\Models\IdCardTemplate::getAll();   // FIX: was never passed — ID card tab always empty
        $data['header_title']   = 'Document Builder';
        return view('tenant.sms.admin.certificate.list', $data);
    }

    // ── ADD FORM ───────────────────────────────────────────────────────────

    public function add()
    {
        $data['header_title'] = 'Add Certificate Template';
        return view('tenant.sms.admin.certificate.add', $data);
    }

    // ── INSERT ─────────────────────────────────────────────────────────────

    public function insert(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:200',
            'applicable_user' => 'required|in:student,employee',
            'page_layout'     => ['required', Rule::in(array_keys(CertificateTemplate::pageLayouts()))],
            'photo_style'     => 'required|in:square,circle,none',
            'photo_size'      => 'nullable|integer|min:0|max:500',
            'top_space'       => 'nullable|integer|min:0|max:1000',
            'bottom_space'    => 'nullable|integer|min:0|max:1000',
            'right_space'     => 'nullable|integer|min:0|max:1000',
            'left_space'      => 'nullable|integer|min:0|max:1000',
            'signature_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'background_image'=> 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'template_style'   => 'nullable|in:classic,modern,formal',
            'accent_color'     => 'nullable|string|max:20',
            'text_color'       => 'nullable|string|max:20',
            'font_family'      => 'nullable|in:serif,sans,display',
            'border_style'     => 'nullable|in:double,simple,ornate,none',
            'background_opacity' => 'nullable|integer|min:0|max:70',
            'content'         => 'required|string',
        ]);

        $data = $request->only([
            'name', 'applicable_user', 'page_layout', 'photo_style', 'photo_size',
            'top_space', 'bottom_space', 'right_space', 'left_space', 'content',
            'template_style', 'accent_color', 'text_color', 'font_family',
            'border_style', 'background_opacity',
        ]);
        $data['template_style'] = $data['template_style'] ?? 'classic';
        $data['accent_color'] = $data['accent_color'] ?? '#0f9f8f';
        $data['text_color'] = $data['text_color'] ?? '#172033';
        $data['font_family'] = $data['font_family'] ?? 'serif';
        $data['border_style'] = $data['border_style'] ?? 'double';
        $data['background_opacity'] = $data['background_opacity'] ?? 18;
        $data['created_by'] = Auth::id();
        $data['status']     = 1;

        // Handle file uploads
        foreach (['signature_image', 'logo_image', 'background_image'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('certificates', 'public');
            }
        }

        CertificateTemplate::create($data);

        return redirect('admin/certificate/list')->with('success', 'Certificate template created successfully.');
    }

    // ── EDIT FORM ──────────────────────────────────────────────────────────

    public function edit($id)
    {
        $data['getRecord']    = CertificateTemplate::getSingle($id);
        if (empty($data['getRecord'])) abort(404);
        $data['header_title'] = 'Edit Certificate Template';
        return view('tenant.sms.admin.certificate.edit', $data);
    }

    // ── UPDATE ─────────────────────────────────────────────────────────────

    public function update($id, Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:200',
            'applicable_user' => 'required|in:student,employee',
            'page_layout'     => ['required', Rule::in(array_keys(CertificateTemplate::pageLayouts()))],
            'photo_style'     => 'required|in:square,circle,none',
            'photo_size'      => 'nullable|integer|min:0|max:500',
            'top_space'       => 'nullable|integer|min:0|max:1000',
            'bottom_space'    => 'nullable|integer|min:0|max:1000',
            'right_space'     => 'nullable|integer|min:0|max:1000',
            'left_space'      => 'nullable|integer|min:0|max:1000',
            'signature_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'background_image'=> 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'template_style'   => 'nullable|in:classic,modern,formal',
            'accent_color'     => 'nullable|string|max:20',
            'text_color'       => 'nullable|string|max:20',
            'font_family'      => 'nullable|in:serif,sans,display',
            'border_style'     => 'nullable|in:double,simple,ornate,none',
            'background_opacity' => 'nullable|integer|min:0|max:70',
            'content'         => 'required|string',
        ]);

        $record = CertificateTemplate::findOrFail($id);

        $data = $request->only([
            'name', 'applicable_user', 'page_layout', 'photo_style', 'photo_size',
            'top_space', 'bottom_space', 'right_space', 'left_space', 'content',
            'template_style', 'accent_color', 'text_color', 'font_family',
            'border_style', 'background_opacity',
        ]);
        $data['template_style'] = $data['template_style'] ?? 'classic';
        $data['accent_color'] = $data['accent_color'] ?? '#0f9f8f';
        $data['text_color'] = $data['text_color'] ?? '#172033';
        $data['font_family'] = $data['font_family'] ?? 'serif';
        $data['border_style'] = $data['border_style'] ?? 'double';
        $data['background_opacity'] = $data['background_opacity'] ?? 18;

        foreach (['signature_image', 'logo_image', 'background_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($record->$field) {
                    Storage::disk('public')->delete($record->$field);
                }
                $data[$field] = $request->file($field)->store('certificates', 'public');
            }
        }

        $record->update($data);

        return redirect('admin/certificate/list')->with('success', 'Certificate template updated successfully.');
    }

    // ── DELETE (soft) ──────────────────────────────────────────────────────

    public function delete($id)
    {
        $record = CertificateTemplate::findOrFail($id);
        $record->is_delete = 1;
        $record->save();
        return redirect('admin/certificate/list')->with('success', 'Certificate template deleted.');
    }

    // ══════════════════════════════════════════════════════════════════════
    // STUDENT CERTIFICATE GENERATE
    // ══════════════════════════════════════════════════════════════════════

    public function studentGenerate(Request $request)
    {
        $data['getClasses']   = ClassModel::getClass();
        $data['getSections']  = ClassSectionModel::getRecord();
        $data['getTemplates'] = CertificateTemplate::getActive('student');
        $data['getStudents']  = collect();
        $data['header_title'] = 'Student Certificate Generate';
        $data['programs']     = Program::getActive();
        $data['heBatches']    = $request->filled('batch_id')
            ? Batch::forProgram((int) $request->program_id)
            : collect();
        $data['heEnabled']    = tenant()->hasFeature('higher_education');

        if ($request->isMethod('post')) {
            if ($request->input('he_mode') === 'higher_ed' && $request->filled('program_id')) {
                // ── Higher Education branch ──────────────────────────
                $request->validate([
                    'program_id'  => 'required|integer',
                    'batch_id'    => 'nullable|integer',
                    'template_id' => 'required|exists:certificate_templates,id',
                ]);

                $query = User::where('user_type', 3)->where('is_delete', 0)->where('status', 1)
                    ->whereHas('programEnrollments', function ($q) use ($request) {
                        $q->where('program_id', $request->program_id)->where('status', 'active');
                        if ($request->filled('batch_id')) {
                            $q->where('batch_id', $request->batch_id);
                        }
                    });

                $data['getStudents']      = $query->orderBy('name')->get();
                $data['selectedTemplate'] = $request->template_id;
                $data['printDate']        = $request->print_date ?? now()->toDateString();
            } else {
                // ── K-12 branch ──────────────────────────────────────
                $request->validate([
                    'class_id'    => 'required|exists:classes,id',
                    'template_id' => 'required|exists:certificate_templates,id',
                ]);

                $query = User::select(
                        'users.id', 'users.name', 'users.last_name', 'users.admission_number',
                        'users.roll_number', 'users.gender', 'users.mobile_number',
                        'users.religion', 'users.section_id',
                        'classes.name as class_name',
                        'class_sections.name as section_name'
                    )
                    ->join('classes', 'classes.id', '=', 'users.class_id')
                    ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
                    ->where('users.user_type', 3)
                    ->where('users.is_delete', 0)
                    ->where('users.status', 1)
                    ->where('users.class_id', $request->class_id);

                if ($request->section_id) {
                    $query->where('users.section_id', $request->section_id);
                }

                $data['getStudents']      = $query->orderBy('users.roll_number')->get();
                $data['selectedClass']    = $request->class_id;
                $data['selectedSection']  = $request->section_id;
                $data['selectedTemplate'] = $request->template_id;
                $data['printDate']        = $request->print_date ?? now()->toDateString();
            }
        }

        return view('tenant.sms.admin.certificate.student_generate', $data);
    }

    // ── Print student certificates ─────────────────────────────────────────

    public function studentPrint(Request $request)
    {
        $request->validate([
            'student_ids'  => 'required|array|min:1',
            'template_id'  => 'required|exists:certificate_templates,id',
            'print_date'   => 'required|date',
        ]);

        $template = CertificateTemplate::findOrFail($request->template_id);
        $students = User::select(
                'users.*',
                'classes.name as class_name',
                'class_sections.name as section_name',
                'parents.name as father_name',
                'parents.last_name as father_last_name',
            )
            ->join('classes', 'classes.id', '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->leftJoin('users as parents', 'parents.id', '=', 'users.parent_id')
            ->whereIn('users.id', $request->student_ids)
            ->get();

        return view('tenant.sms.admin.certificate.student_print', compact('template', 'students', 'request'));
    }

    // ══════════════════════════════════════════════════════════════════════
    // EMPLOYEE CERTIFICATE GENERATE
    // ══════════════════════════════════════════════════════════════════════

    public function employeeGenerate(Request $request)
    {
        $data['getTemplates'] = CertificateTemplate::getActive('employee');
        $data['getEmployees'] = collect();
        $data['designations'] = Designation::orderBy('name')->get();
        $data['header_title'] = 'Employee Certificate Generate';

        if ($request->isMethod('post')) {
            $request->validate([
                'designation_id' => 'required|exists:designations,id',
                'template_id' => 'required|exists:certificate_templates,id',
            ]);

            $data['getEmployees'] = User::select(
                    'users.id', 'users.name', 'users.last_name',
                    'users.user_type', 'users.mobile_number', 'users.email',
                    'users.designation_id', 'designations.name as designation_name'
                )
                ->leftJoin('designations', 'designations.id', '=', 'users.designation_id')
                ->where('users.designation_id', $request->designation_id)
                ->where('users.is_delete', 0)
                ->where('users.status', 1)
                ->orderBy('users.name')
                ->get();

            $data['selectedDesignation'] = $request->designation_id;
            $data['selectedTemplate'] = $request->template_id;
            $data['printDate']        = $request->print_date ?? now()->toDateString();
        }

        return view('tenant.sms.admin.certificate.employee_generate', $data);
    }

    // ── Print employee certificates ────────────────────────────────────────

    public function employeePrint(Request $request)
    {
        $request->validate([
            'employee_ids' => 'required|array|min:1',
            'template_id'  => 'required|exists:certificate_templates,id',
            'print_date'   => 'required|date',
        ]);

        $template  = CertificateTemplate::findOrFail($request->template_id);
        $employees = User::select('users.*')
            ->whereIn('users.id', $request->employee_ids)
            ->get();

        return view('tenant.sms.admin.certificate.employee_print', compact('template', 'employees', 'request'));
    }
}
