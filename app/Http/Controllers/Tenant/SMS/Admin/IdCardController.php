<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Models\IdCardTemplate;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\Designation;
use App\Models\User;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\Batch;
use App\Helpers\NepaliCalendar;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IdCardController extends Controller
{
    // ─── TEMPLATE LIST ────────────────────────────────────────────

    public function list()
    {
        return view('tenant.sms.admin.id_card.list', [
            'getRecord'    => IdCardTemplate::getAll(),
            'header_title' => 'ID Card Templates',
        ]);
    }

    // ─── ADD TEMPLATE ─────────────────────────────────────────────

    public function add()
    {
        return view('tenant.sms.admin.id_card.add', [
            'header_title'   => 'Add ID Card Template',
            'schoolName'     => \App\Models\SiteSetting::get('institute_name', tenant('name') ?? 'Your School'),
            'schoolAddress'  => \App\Models\SiteSetting::get('institute_address', ''),
            'availableFields'=> IdCardTemplate::availableFields('student'),
            'staffFields'    => IdCardTemplate::availableFields('staff'),
            'defaultFields'  => IdCardTemplate::defaultFields('student'),
        ]);
    }

    public function insert(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:100',
            'applicable_user'  => ['required', Rule::in(array_keys(IdCardTemplate::applicableUsers()))],
            'layout_width'     => 'required|numeric|min:10',
            'layout_height'    => 'required|numeric|min:10',
            'photo_style'      => 'required|in:circle,square,rounded',
            'photo_size'       => 'required|integer|min:20|max:300',
            'top_space'        => 'required|integer|min:0',
            'bottom_space'     => 'required|integer|min:0',
            'left_space'       => 'required|integer|min:0',
            'right_space'      => 'required|integer|min:0',
            'accent_color'     => 'nullable|string|max:20',
            'text_color'       => 'nullable|string|max:20',
            'signature_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'display_fields'   => 'nullable|array',
            'display_fields.*' => 'nullable|string',
            'qr_enabled'       => 'nullable|boolean',
            'qr_data_field'    => 'nullable|string|max:40',
            'barcode_enabled'  => 'nullable|boolean',
            'barcode_format'   => 'nullable|in:CODE128,EAN13,ITF14',
        ]);

        $tpl = new IdCardTemplate($request->only([
            'name', 'applicable_user', 'layout_width', 'layout_height',
            'photo_style', 'photo_size', 'top_space', 'bottom_space',
            'left_space', 'right_space', 'extra_content',
            'qr_data_field', 'barcode_format',
        ]));
        $tpl->name            = trim($request->name);
        $tpl->accent_color    = $request->accent_color ?: '#1a56a0';
        $tpl->text_color      = $request->text_color   ?: '#ffffff';
        $tpl->display_fields  = $request->input('display_fields', IdCardTemplate::defaultFields($request->applicable_user));
        $tpl->qr_enabled      = $request->boolean('qr_enabled', true);
        $tpl->barcode_enabled = $request->boolean('barcode_enabled', false);

        foreach (['signature_image', 'logo_image', 'background_image'] as $field) {
            if ($request->hasFile($field)) {
                $file     = $request->file($field);
                $fileName = Str::slug($request->name) . '-' . $field . '-' . now()->timestamp . '.' . $file->getClientOriginalExtension();
                $tpl->$field = $file->storeAs('id_card', $fileName, 'public');
            }
        }

        $tpl->save();
        return redirect('admin/certificate/list#id-cards')->with('success', 'Template created successfully.');
    }

    // ─── EDIT TEMPLATE ────────────────────────────────────────────

    public function edit($id)
    {
        $tpl = IdCardTemplate::getSingle($id);
        if (!$tpl) abort(404);

        return view('tenant.sms.admin.id_card.edit', [
            'getRecord'      => $tpl,
            'header_title'   => 'Edit ID Card Template',
            'schoolName'     => \App\Models\SiteSetting::get('institute_name', tenant('name') ?? 'Your School'),
            'schoolAddress'  => \App\Models\SiteSetting::get('institute_address', ''),
            'availableFields'=> IdCardTemplate::availableFields($tpl->applicable_user ?? 'student'),
            'staffFields'    => IdCardTemplate::availableFields('staff'),
            'defaultFields'  => $tpl->display_fields ?? IdCardTemplate::defaultFields($tpl->applicable_user ?? 'student'),
        ]);
    }

    public function update($id, Request $request)
    {
        $tpl = IdCardTemplate::getSingle($id);
        if (!$tpl) abort(404);

        $request->validate([
            'name'             => 'required|string|max:100',
            'applicable_user'  => ['required', Rule::in(array_keys(IdCardTemplate::applicableUsers()))],
            'layout_width'     => 'required|numeric|min:10',
            'layout_height'    => 'required|numeric|min:10',
            'photo_style'      => 'required|in:circle,square,rounded',
            'photo_size'       => 'required|integer|min:20|max:300',
            'top_space'        => 'required|integer|min:0',
            'bottom_space'     => 'required|integer|min:0',
            'left_space'       => 'required|integer|min:0',
            'right_space'      => 'required|integer|min:0',
            'accent_color'     => 'nullable|string|max:20',
            'text_color'       => 'nullable|string|max:20',
            'signature_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'display_fields'   => 'nullable|array',
            'qr_enabled'       => 'nullable|boolean',
            'qr_data_field'    => 'nullable|string|max:40',
            'barcode_enabled'  => 'nullable|boolean',
            'barcode_format'   => 'nullable|in:CODE128,EAN13,ITF14',
        ]);

        $tpl->name            = trim($request->name);
        $tpl->applicable_user = $request->applicable_user;
        $tpl->layout_width    = $request->layout_width;
        $tpl->layout_height   = $request->layout_height;
        $tpl->photo_style     = $request->photo_style;
        $tpl->photo_size      = $request->photo_size;
        $tpl->top_space       = $request->top_space;
        $tpl->bottom_space    = $request->bottom_space;
        $tpl->left_space      = $request->left_space;
        $tpl->right_space     = $request->right_space;
        $tpl->accent_color    = $request->accent_color  ?? $tpl->accent_color;
        $tpl->text_color      = $request->text_color    ?? $tpl->text_color;
        $tpl->extra_content   = $request->extra_content ?? '';
        $tpl->display_fields  = $request->input('display_fields', $tpl->display_fields ?? IdCardTemplate::defaultFields($request->applicable_user));
        $tpl->qr_enabled      = $request->boolean('qr_enabled', true);
        $tpl->qr_data_field   = $request->qr_data_field ?? 'admission_number';
        $tpl->barcode_enabled = $request->boolean('barcode_enabled', false);
        $tpl->barcode_format  = $request->barcode_format ?? 'CODE128';

        foreach (['signature_image', 'logo_image', 'background_image'] as $field) {
            if ($request->hasFile($field)) {
                if (!empty($tpl->$field)) {
                    Storage::disk('public')->delete($tpl->$field);
                }
                $file     = $request->file($field);
                $fileName = Str::slug($request->name) . '-' . $field . '-' . now()->timestamp . '.' . $file->getClientOriginalExtension();
                $tpl->$field = $file->storeAs('id_card', $fileName, 'public');
            }
        }

        $tpl->save();
        return redirect('admin/certificate/list#id-cards')->with('success', 'Template updated successfully.');
    }

    public function delete($id)
    {
        $tpl = IdCardTemplate::getSingle($id);
        if ($tpl) { $tpl->is_delete = 1; $tpl->save(); }
        return redirect('admin/certificate/list#id-cards')->with('success', 'Template deleted.');
    }

    // ─── STUDENT ID CARD GENERATE ─────────────────────────────────

    public function studentGenerate(Request $request)
    {
        $getClass    = ClassModel::getClass();
        $getSection  = [];
        $getStudents = collect();
        $templates   = IdCardTemplate::getForUser('student');
        $programs    = Program::getActive();
        $heBatches   = $request->filled('batch_id')
            ? Batch::forProgram((int) $request->program_id)
            : collect();

        if ($request->filled('class_id')) {
            $getSection = ClassSectionModel::getSectionsByClass($request->class_id);
        }

        if ($request->input('he_mode') === 'higher_ed' && $request->filled('program_id') && $request->filled('template_id')) {
            // ── Higher Education branch ──────────────────────────────
            $request->validate([
                'program_id'  => 'required|integer',
                'batch_id'    => 'nullable|integer',
                'template_id' => 'required|exists:id_card_templates,id',
            ]);

            $query = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0)
                ->whereHas('programEnrollments', function ($q) use ($request) {
                    $q->where('program_id', $request->program_id)->where('status', 'active');
                    if ($request->filled('batch_id')) {
                        $q->where('batch_id', $request->batch_id);
                    }
                });

            $getStudents = $query->orderBy('name')->get();
        } elseif ($request->filled('class_id') && $request->filled('template_id')) {
            // ── K-12 branch ──────────────────────────────────────────
            $request->validate([
                'class_id'    => 'required|exists:classes,id',
                'section_id'  => 'nullable',
                'template_id' => 'required|exists:id_card_templates,id',
            ]);

            $query = User::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
                ->join('classes', 'classes.id', '=', 'users.class_id')
                ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
                ->where('users.user_type', 3)
                ->where('users.is_delete', 0)
                ->where('users.status', 1)
                ->where('users.class_id', $request->class_id);

            if ($request->filled('section_id') && $request->section_id !== 'all') {
                $query->where('users.section_id', $request->section_id);
            }

            $getStudents = $query->orderBy('users.roll_number')->get();
        }

        $heEnabled = tenant()->hasFeature('higher_education');

        // School Settings → require_profile_photo: flag cards that would print
        // blank because the student has no photo uploaded.
        $missingPhotoCount = (\App\Models\SiteSetting::get('require_profile_photo', 'false') === 'true')
            ? $getStudents->filter(fn ($s) => empty($s->profile_pic))->count()
            : 0;

        return view('tenant.sms.admin.id_card.student_generate', compact(
            'getClass', 'getSection', 'getStudents', 'templates', 'programs', 'heBatches', 'heEnabled', 'missingPhotoCount'
        ) + ['header_title' => 'Generate Student ID Cards']);
    }

    // ─── STAFF ID CARD GENERATE ───────────────────────────────────

    public function staffGenerate(Request $request)
    {
        $staff     = collect();
        $designations = Designation::orderBy('name')->get();
        $templates = IdCardTemplate::getForStaff();

        if ($request->filled('designation_id') && $request->filled('template_id')) {
            $request->validate([
                'designation_id' => 'required|exists:designations,id',
                'template_id' => 'required|exists:id_card_templates,id',
            ]);

            $staff = User::with('designation')
                ->where('designation_id', $request->designation_id)
                ->where('is_delete', 0)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        }

        return view('tenant.sms.admin.id_card.staff_generate', compact('staff', 'templates', 'designations') + [
            'header_title' => 'Generate Staff ID Cards',
        ]);
    }

    // ─── PRINT — renders a printable page of ID cards ─────────────

    public function print(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:id_card_templates,id',
            'user_ids'    => 'required|array|min:1',
            'print_date'  => 'nullable|date',
            'expiry_date' => 'nullable|date',
        ]);

        $template = IdCardTemplate::findOrFail($request->template_id);

        $users = User::select('users.*', 'classes.name as class_name', 'class_sections.name as section_name')
            ->leftJoin('classes',        'classes.id',        '=', 'users.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'users.section_id')
            ->whereIn('users.id', $request->user_ids)
            ->get();

        $printDate  = $request->print_date  ?? now()->toDateString();
        $expiryDate = $request->expiry_date ?? now()->addYear()->toDateString();

        // Convert dates to BS
        $printDateBs  = NepaliCalendar::format($printDate,  'd M Y');
        $expiryDateBs = NepaliCalendar::format($expiryDate, 'd M Y');

        $schoolName    = \App\Models\SiteSetting::get('institute_name', tenant('name') ?? 'School');
        $schoolAddress = \App\Models\SiteSetting::get('institute_address', '');
        $schoolPhone   = \App\Models\SiteSetting::get('institute_phone', '');

        return view('tenant.sms.admin.id_card.print', compact(
            'template', 'users', 'printDate', 'expiryDate', 'printDateBs', 'expiryDateBs',
            'schoolName', 'schoolAddress', 'schoolPhone'
        ));
    }
}
