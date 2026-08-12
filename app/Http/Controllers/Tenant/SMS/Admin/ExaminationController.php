<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\AssignClassTeacherModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\ExamModel;
use App\Models\ExamWeightage;
use App\Models\ExamHall;
use App\Models\ExamMarkDistribution;
use App\Models\ExamTerm;
use App\Models\MarksheetTemplate;
use App\Models\ExamScheduleModel;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\MarksRegisterModel;
use App\Models\Subject;
use App\Models\User;
use App\Models\HigherEd\Batch as HEBatch;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\HigherEd\ProgramLevel;
use App\Services\FirebaseService;
use App\Services\GradingService;
use App\Services\Notifications\SchoolNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ExaminationController extends Controller
{
    public function __construct(private readonly FirebaseService $firebase) {}

    public function exam_list(Request $request){
        $filters = $request->only(['name', 'note', 'date', 'academic_session_id', 'category']);
        $data['getRecord']  = ExamModel::getRecord($filters);
        $data['totalExam']  = ExamModel::where('is_delete', 0)->count();
        $data['header_title'] = 'Exam List';
        return view('tenant.sms.admin.examination.exam.list', $data);
    }
    public function exam_add(){
        $data['header_title']    = 'Add New Exam';
        $data['terms']           = Schema::hasTable('exam_terms') ? ExamTerm::where('status', true)->orderBy('sort_order')->get() : collect();
        $data['distributions']   = Schema::hasTable('exam_mark_distributions') ? ExamMarkDistribution::orderBy('sort_order')->get() : collect();
        // For the combined-exam component picker
        $data['allExams']        = ExamModel::where('is_delete', 0)->where('exam_category', '!=', 'combined')->orderBy('name')->get(['id','name','exam_category']);
        $data['gradeScales']     = Schema::hasTable('grade_scales') ? GradeScale::orderByDesc('is_default')->orderBy('name')->get() : collect();
        return view('tenant.sms.admin.examination.exam.add', $data);
    }

    public function exam_insert(Request $request){
        $request->validate([
            'name'             => ['required', 'string', 'max:120'],
            'exam_term_id'     => ['nullable', 'integer'],
            'exam_category'    => ['nullable', 'string', 'max:40'],
            'grading_system'   => ['nullable', 'string', 'max:40'],
            'scope_type'       => ['nullable', 'in:k12,higher_ed,both'],
            'start_date'       => ['nullable', 'date'],
            'end_date'         => ['nullable', 'date', 'after_or_equal:start_date'],
            'result_date'      => ['nullable', 'date'],
            'mark_distribution'=> ['nullable', 'string', 'max:255'],
            'theory_full_marks'    => ['nullable', 'integer', 'min:0', 'max:500'],
            'theory_pass_marks'    => ['nullable', 'numeric', 'min:0', 'max:500'],
            'practical_full_marks' => ['nullable', 'integer', 'min:0', 'max:500'],
            'practical_pass_marks' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'grade_scale_id'       => ['nullable', 'integer'],
            'description'      => ['nullable', 'string'],
            'note'             => ['nullable', 'string'],
            // Combined exam weightages
            'component_ids'    => ['nullable', 'array'],
            'component_ids.*'  => ['integer'],
            'weightages'       => ['nullable', 'array'],
            'weightages.*'     => ['numeric', 'min:0', 'max:100'],
        ]);

        if ($schemeError = $this->markSchemeError($request)) {
            return back()->withInput()->withErrors(['theory_pass_marks' => $schemeError])->with('error', $schemeError);
        }

        $category = $request->exam_category ?: 'terminal';

        // Combined exam: validate weightages sum to exactly 100
        if ($category === 'combined' && $request->filled('weightages')) {
            $total = array_sum(array_map('floatval', $request->weightages));
            if (abs($total - 100.0) > 0.01) {
                return back()->withInput()
                    ->withErrors(['weightages' => "Weightages must total 100% (currently {$total}%)."])
                    ->with('error', "Weightages must total 100% (currently {$total}%).");
            }
        }

        $exam = new ExamModel;
        $exam->name             = trim($request->name);
        $exam->exam_term_id     = $request->exam_term_id;
        $exam->exam_type        = $this->resolveExamType($category, $request->grading_system);
        $exam->exam_category    = $category;
        $exam->grading_system   = $request->grading_system ?: ExamModel::defaultGradingSystem();
        $exam->scope_type       = $request->scope_type ?: 'k12';
        $exam->start_date       = $request->start_date;
        $exam->end_date         = $request->end_date;
        $exam->result_date      = $request->result_date;
        $this->applyMarkScheme($exam, $request);
        $exam->description      = $request->description;
        $exam->note             = trim($request->note ?? '');
        $exam->is_publish           = $request->boolean('is_publish');
        $exam->academic_session_id  = AcademicSessionModel::getCurrent()?->id; // scope to current session
        $exam->created_by           = Auth::id();

        try {
            $exam->save();

            // Save weightages for combined exam
            if ($category === 'combined' && $request->filled('component_ids')) {
                $this->syncWeightages($exam->id, $request->component_ids, $request->weightages ?? []);
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Could not save the exam: '.$e->getMessage());
        }

        if ($exam->is_publish) {
            $this->notifyExamPublished($exam);
        }

        $msg = 'Exam "'.$exam->name.'" created'.($exam->is_publish ? ' and published.' : '.');

        return redirect('admin/examination/exam/list')->with('success', $msg);
    }

    public function exam_edit($id){
        $exam = ExamModel::getSingle($id);
        if (empty($exam)) { abort(404); }

        return view('tenant.sms.admin.examination.exam.edit', [
            'getRecord'    => $exam,
            'header_title' => 'Edit Exam',
            'terms'        => Schema::hasTable('exam_terms') ? ExamTerm::where('status', true)->orderBy('sort_order')->get() : collect(),
            'distributions'=> Schema::hasTable('exam_mark_distributions') ? ExamMarkDistribution::orderBy('sort_order')->get() : collect(),
            'allExams'     => ExamModel::where('is_delete', 0)->where('exam_category', '!=', 'combined')->where('id', '!=', $id)->orderBy('name')->get(['id','name','exam_category']),
            'existingWeightages' => ExamWeightage::where('exam_id', $id)->get()->keyBy('component_exam_id'),
            'gradeScales'  => Schema::hasTable('grade_scales') ? GradeScale::orderByDesc('is_default')->orderBy('name')->get() : collect(),
        ]);
    }

    public function exam_update($id, Request $request){
        $exam = ExamModel::getSingle($id);
        if (empty($exam)) { abort(404); }

        $request->validate([
            'name'             => ['required', 'string', 'max:120'],
            'exam_term_id'     => ['nullable', 'integer'],
            'exam_category'    => ['nullable', 'string', 'max:40'],
            'grading_system'   => ['nullable', 'string', 'max:40'],
            'scope_type'       => ['nullable', 'in:k12,higher_ed,both'],
            'start_date'       => ['nullable', 'date'],
            'end_date'         => ['nullable', 'date', 'after_or_equal:start_date'],
            'result_date'      => ['nullable', 'date'],
            'mark_distribution'=> ['nullable', 'string', 'max:255'],
            'theory_full_marks'    => ['nullable', 'integer', 'min:0', 'max:500'],
            'theory_pass_marks'    => ['nullable', 'numeric', 'min:0', 'max:500'],
            'practical_full_marks' => ['nullable', 'integer', 'min:0', 'max:500'],
            'practical_pass_marks' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'grade_scale_id'       => ['nullable', 'integer'],
            'description'      => ['nullable', 'string'],
            'note'             => ['nullable', 'string'],
            'component_ids'    => ['nullable', 'array'],
            'component_ids.*'  => ['integer'],
            'weightages'       => ['nullable', 'array'],
            'weightages.*'     => ['numeric', 'min:0', 'max:100'],
        ]);

        if ($schemeError = $this->markSchemeError($request)) {
            return back()->withInput()->withErrors(['theory_pass_marks' => $schemeError])->with('error', $schemeError);
        }

        $category = $request->exam_category ?: 'terminal';
        $wasPublished = (bool) $exam->is_publish;

        $exam->name             = trim($request->name);
        $exam->exam_term_id     = $request->exam_term_id;
        $exam->exam_type        = $this->resolveExamType($category, $request->grading_system);
        $exam->exam_category    = $category;
        $exam->grading_system   = $request->grading_system ?: ExamModel::defaultGradingSystem();
        $exam->scope_type       = $request->scope_type ?: 'k12';
        $exam->start_date       = $request->start_date;
        $exam->end_date         = $request->end_date;
        $exam->result_date      = $request->result_date;
        $this->applyMarkScheme($exam, $request);
        $exam->description      = $request->description;
        $exam->note             = trim($request->note ?? '');
        $exam->is_publish       = $request->boolean('is_publish');

        try {
            $exam->save();

            // Re-sync weightages
            ExamWeightage::where('exam_id', $id)->delete();
            if ($category === 'combined' && $request->filled('component_ids')) {
                $this->syncWeightages($id, $request->component_ids, $request->weightages ?? []);
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Could not save the exam: '.$e->getMessage());
        }

        // Notify only when it newly becomes published (avoid re-spamming on edits).
        if ($exam->is_publish && ! $wasPublished) {
            $this->notifyExamPublished($exam);
        }

        return redirect('admin/examination/exam/list')->with('success', 'Exam "'.$exam->name.'" updated.');
    }

    /**
     * Bell-notify school admins that an exam was published, so they have
     * visibility/an audit trail. (Student/parent alerts happen later, per class,
     * when exam schedules are published — those carry the class+date.)
     */
    private function notifyExamPublished(ExamModel $exam): void
    {
        try {
            $admins = User::where('user_type', 1)->where('is_delete', 0)->get();
            if ($admins->isEmpty()) {
                return;
            }

            $bits = [];
            if ($exam->examTerm?->name) { $bits[] = $exam->examTerm->name; }
            if ($exam->start_date) { $bits[] = 'starts '.\Illuminate\Support\Carbon::parse($exam->start_date)->format('d M Y'); }
            $body = $bits ? implode(' · ', $bits) : 'This exam is now published.';

            app(SchoolNotificationService::class)->alert(
                recipients: $admins,
                category:   'exam',
                title:      '📢 Exam Published: '.$exam->name,
                body:       $body,
                url:        url('admin/examination/exam/list'),
                icon:       'bi-megaphone-fill',
                tone:       'success',
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
    public function exam_delete($id){
        $exam = ExamModel::getSingle($id);
        if (empty($exam)) { abort(404); }

        // Guard: cannot delete an exam that already has marks — data would be orphaned
        $marksCount = \App\Models\MarksRegisterModel::where('exam_id', $id)->count();
        if ($marksCount > 0) {
            return redirect('admin/examination/exam/list')
                ->with('error', "Cannot delete \"{$exam->name}\" — it has {$marksCount} mark record(s). Delete all marks first.");
        }

        $exam->is_delete = 1;
        $exam->save();
        return redirect('admin/examination/exam/list')->with('success','Exam successfully deleted.');
    }

    /** Map category + grading_system → legacy exam_type for backward compat */
    private function resolveExamType(string $category, ?string $gradingSystem): string
    {
        if ($gradingSystem === 'neb_gpa') return 'neb_gpa';
        if ($gradingSystem === 'neb_marks') return 'neb_marks';
        return 'neb_marks_grade';
    }

    /**
     * Persist the exam's mark scheme (Theory/Internal full + pass) and a readable
     * label. Blank full marks → null (= system default Theory 75 / Internal 25).
     * Pass marks default to 35% (theory) / 40% (internal) of full when omitted.
     */
    /**
     * Sanity-check the exam mark scheme: a component's pass mark can never exceed
     * its full mark. Returns an error string, or null when valid. Blank full marks
     * fall back to the system default (Theory 75 / Internal 25) for the comparison.
     */
    private function markSchemeError(Request $request): ?string
    {
        $defaults = ['theory_full_marks' => 75, 'practical_full_marks' => 25];
        $pairs = [
            ['theory_full_marks', 'theory_pass_marks', 'Theory'],
            ['practical_full_marks', 'practical_pass_marks', 'Internal / Practical'],
        ];

        foreach ($pairs as [$fullKey, $passKey, $label]) {
            if (! $request->filled($passKey)) {
                continue;
            }
            $full = $request->filled($fullKey) ? (float) $request->input($fullKey) : $defaults[$fullKey];
            $pass = (float) $request->input($passKey);
            if ($pass > $full) {
                $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
                return "{$label} pass marks ({$fmt($pass)}) cannot exceed full marks ({$fmt($full)}).";
            }
        }

        return null;
    }

    private function applyMarkScheme(ExamModel $exam, Request $request): void
    {
        // Grade scale (independent column — set whenever it exists).
        if (Schema::hasColumn('exams', 'grade_scale_id')) {
            $exam->grade_scale_id = $request->filled('grade_scale_id') ? (int) $request->grade_scale_id : null;
        }

        // Guard: scheme columns work only once the mark-scheme migration has run.
        if (! Schema::hasColumn('exams', 'theory_full_marks')) {
            return;
        }

        $tFull = $request->filled('theory_full_marks') ? (int) $request->theory_full_marks : null;
        $pFull = $request->filled('practical_full_marks') ? (int) $request->practical_full_marks : null;

        $exam->theory_full_marks    = $tFull;
        $exam->practical_full_marks = $pFull;
        $exam->theory_pass_marks    = $request->filled('theory_pass_marks')
            ? (float) $request->theory_pass_marks
            : ($tFull !== null ? round($tFull * 0.35, 2) : null);
        $exam->practical_pass_marks = $request->filled('practical_pass_marks')
            ? (float) $request->practical_pass_marks
            : ($pFull !== null ? round($pFull * 0.40, 2) : null);

        // Readable label kept in mark_distribution for the exam list / back-compat.
        $exam->mark_distribution = $exam->markSchemeLabel();
    }

    /**
     * All holiday dates (AD Y-m-d) from the school calendar, expanded across any
     * multi-day holiday ranges. Used by the exam scheduler to skip holidays.
     */
    private function holidayDates(): array
    {
        if (! Schema::hasTable('calendar_events')) {
            return [];
        }

        return \App\Models\CalendarEvent::where('category', 'holiday')
            ->get(['start_date', 'end_date'])
            ->flatMap(function ($event) {
                $start = \Illuminate\Support\Carbon::parse($event->start_date)->startOfDay();
                $end   = $event->end_date ? \Illuminate\Support\Carbon::parse($event->end_date)->startOfDay() : $start->copy();
                if ($end->lt($start)) {
                    $end = $start->copy();
                }
                // Guard against a runaway range.
                if ($start->diffInDays($end) > 366) {
                    $end = $start->copy()->addDays(366);
                }

                $dates = [];
                for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                    $dates[] = $d->toDateString();
                }

                return $dates;
            })
            ->unique()
            ->values()
            ->all();
    }

    /** Bulk-insert weightage rows for a combined exam */
    private function syncWeightages(int $examId, array $componentIds, array $weightages): void
    {
        $tenantId = tenant('id');
        foreach ($componentIds as $i => $compId) {
            if (empty($compId)) continue;
            $w = (float) ($weightages[$i] ?? 0);
            if ($w <= 0) continue;
            ExamWeightage::updateOrCreate(
                ['tenant_id' => $tenantId, 'exam_id' => $examId, 'component_exam_id' => (int) $compId],
                ['weightage' => $w],
            );
        }
    }

    public function examTerm(Request $request)
    {
        return view('tenant.sms.admin.examination.exam_term', [
            'header_title' => 'Exam Term',
            'getRecord' => ExamTerm::orderBy('sort_order')->orderBy('id')->get(),
            'editRecord' => $request->filled('edit') ? ExamTerm::find($request->integer('edit')) : null,
        ]);
    }

    public function examTermStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        if ($request->filled('id')) {
            ExamTerm::findOrFail($request->integer('id'))->update($data);
        } else {
            ExamTerm::create($data + ['status' => true, 'created_by' => Auth::id()]);
        }

        return redirect()->route('admin.examination.exam-term')->with('success', 'Exam term saved successfully.');
    }

    public function examTermDelete(int $id)
    {
        ExamTerm::findOrFail($id);

        $activeExams = ExamModel::where('exam_term_id', $id)->where('is_delete', 0)->count();
        if ($activeExams > 0) {
            return redirect()->route('admin.examination.exam-term')
                ->with('error', "Cannot delete this term — {$activeExams} exam(s) are linked to it. Delete those exams first.");
        }

        ExamTerm::destroy($id);
        return redirect()->route('admin.examination.exam-term')->with('success', 'Exam term deleted.');
    }

    public function marksheetTemplate(Request $request)
    {
        // The builder is reachable from three homes and must post back to the
        // one it was opened from — V2's Setup, V1's Examination menu, or the
        // Report Card section. Getting this wrong bounces a school out of the
        // engine mid-edit.
        $routeBase = match (true) {
            $request->routeIs('admin.assessment.*')  => 'admin.assessment.templates',
            $request->routeIs('admin.examination.*') => 'admin.examination.marksheet-template',
            default                                  => 'admin.report-card.templates',
        };

        return view('tenant.sms.admin.examination.marksheet_template', [
            'header_title' => 'Report Card Builder',
            'getRecord' => MarksheetTemplate::orderByDesc('id')->get(),
            'editRecord' => $request->filled('edit') ? MarksheetTemplate::find($request->integer('edit')) : null,
            'templateSections' => $this->marksheetTemplateSections(),
            'templateVariables' => $this->marksheetVariables(),
            'defaultHeaderContent' => $this->defaultMarksheetHeader(),
            'defaultFooterContent' => $this->defaultMarksheetFooter(),
            'builtInTemplates' => $this->builtInMarksheetTemplates(),
            'routeBase' => $routeBase,
            'storeRoute' => $routeBase . '.store',
            'deleteRoute' => $routeBase . '.delete',
        ]);
    }

    public function marksheetTemplateStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'page_layout' => ['required', 'in:a4_portrait,a4_landscape'],
            'photo_style' => ['required', 'in:square,rounded,circle'],
            'photo_size' => ['required', 'integer', 'min:40', 'max:240'],
            'top_space' => ['required', 'integer', 'min:0', 'max:200'],
            'bottom_space' => ['required', 'integer', 'min:0', 'max:200'],
            'left_space' => ['required', 'integer', 'min:0', 'max:200'],
            'right_space' => ['required', 'integer', 'min:0', 'max:200'],
            'header_content' => ['nullable', 'string'],
            'footer_content' => ['nullable', 'string'],
            'enabled_sections' => ['nullable', 'array'],
            'left_signature' => ['nullable', 'image', 'max:2048'],
            'middle_signature' => ['nullable', 'image', 'max:2048'],
            'right_signature' => ['nullable', 'image', 'max:2048'],
            'logo_image' => ['nullable', 'image', 'max:2048'],
            'background_image' => ['nullable', 'image', 'max:4096'],
        ]);
        $data['enabled_sections'] = array_values($data['enabled_sections'] ?? []);
        $data['header_content'] = $data['header_content'] ?: $this->defaultMarksheetHeader();
        $data['footer_content'] = $data['footer_content'] ?: $this->defaultMarksheetFooter();

        $template = $request->filled('id')
            ? MarksheetTemplate::findOrFail($request->integer('id'))
            : new MarksheetTemplate(['status' => true, 'created_by' => Auth::id()]);

        foreach (['left_signature', 'middle_signature', 'right_signature', 'logo_image', 'background_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($template->{$field}) {
                    Storage::disk('public')->delete($template->{$field});
                }
                $data[$field] = $request->file($field)->store('marksheet-templates', 'public');
            } else {
                unset($data[$field]);
            }
        }

        $template->fill($data);
        $template->save();

        $redirectRoute = $this->marksheetRedirectRoute($request);

        if ($request->boolean('open_editor')) {
            return redirect()->route($redirectRoute, [
                'edit' => $template->id,
                'tab' => 'template-form',
            ])->with('success', 'Report card template added. You can customize it now.');
        }

        return redirect()->route($redirectRoute)->with('success', 'Report card template saved successfully.');
    }

    public function marksheetTemplateDelete(Request $request, int $id)
    {
        MarksheetTemplate::findOrFail($id)->delete();

        $redirectRoute = $this->marksheetRedirectRoute($request);

        return redirect()->route($redirectRoute)->with('success', 'Report card template deleted.');
    }

    private function marksheetRedirectRoute(Request $request): string
    {
        $route = (string) $request->input('_redirect_route', 'admin.report-card.templates');

        return in_array($route, [
            'admin.assessment.templates',
            'admin.report-card.templates',
            'admin.examination.marksheet-template',
        ], true) ? $route : 'admin.report-card.templates';
    }

    private function marksheetTemplateSections(): array
    {
        return [
            'attendance_percentage' => 'Attendance Percentage',
            'grading_scale' => 'Grading Scale',
            'position' => 'Position',
            'cumulative_average' => 'Cumulative GPA',
            'class_average' => 'Class Average',
            'subject_position' => 'Subject Position',
            'remark' => 'Remark',
            'result' => 'Result',
        ];
    }

    private function marksheetVariables(): array
    {
        return [
            'name', 'gender', 'father_name', 'mother_name', 'student_photo', 'register_no',
            'academic_session', 'roll', 'admission_date', 'class', 'section', 'category',
            'caste', 'religion', 'blood_group', 'birthday', 'email', 'mobileno',
            'present_address', 'permanent_address', 'exam_name', 'left_signature',
            'middle_signature', 'right_signature', 'print_date', 'principal_comments',
            'teacher_comments', 'logo', 'institute_name', 'institute_email',
            'institute_address', 'institute_mobile_no',
        ];
    }

    private function builtInMarksheetTemplates(): array
    {
        return [
            [
                'category' => 'NEB Table',
                'name' => 'NEB Format Template No 1',
                'description' => 'Formal NEB style report card with summary, grading scale, and signature areas.',
                'preview' => 'neb-1',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 110,
                'enabled_sections' => ['attendance_percentage', 'grading_scale', 'position', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->nebOneHeader(),
                'footer_content' => $this->nebOneFooter(),
            ],
            [
                'category' => 'NEB Table',
                'name' => 'NEB V2 Default Format',
                'description' => 'Compact NEB layout with strong student identity and result summary blocks.',
                'preview' => 'neb-v2',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'rounded',
                'photo_size' => 96,
                'enabled_sections' => ['grading_scale', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->nebTwoHeader(),
                'footer_content' => $this->nebTwoFooter(),
            ],
            [
                'category' => 'NEB Table',
                'name' => 'NEB Format Template No 3',
                'description' => 'Clean NEB grade sheet with parent detail, GPA row, notes, and grading table.',
                'preview' => 'neb-3',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 96,
                'enabled_sections' => ['grading_scale', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->nebThreeHeader(),
                'footer_content' => $this->nebThreeFooter(),
            ],
            [
                'category' => 'NEB Table',
                'name' => 'Grade Format Template No 2',
                'description' => 'Grade-sheet layout with attendance, physical status, extra activities, and signatures.',
                'preview' => 'grade-2',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 100,
                'enabled_sections' => ['attendance_percentage', 'grading_scale', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->gradeTwoHeader(),
                'footer_content' => $this->gradeTwoFooter(),
            ],
            [
                'category' => 'Secondary Default Table',
                'name' => 'Secondary Level Default Format',
                'description' => 'Secondary school report format with attendance, GPA, and class teacher remarks.',
                'preview' => 'secondary-default',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 120,
                'enabled_sections' => ['attendance_percentage', 'grading_scale', 'class_average', 'position', 'remark', 'result'],
                'header_content' => $this->defaultMarksheetHeader(),
                'footer_content' => $this->secondaryMarksheetFooter(),
            ],
            [
                'category' => 'Primary Default Table',
                'name' => 'Primary Level Default Format',
                'description' => 'Simple grade sheet for primary classes with teacher comments and attendance.',
                'preview' => 'primary-default',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'circle',
                'photo_size' => 90,
                'enabled_sections' => ['attendance_percentage', 'remark', 'result'],
                'header_content' => $this->primaryMarksheetHeader(),
                'footer_content' => $this->primaryMarksheetFooter(),
            ],
            [
                'category' => 'Grade Table',
                'name' => 'Default Grade Sheet Format',
                'description' => 'Grade-focused result card with grade point, scale, and promotion result.',
                'preview' => 'grade-default',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 100,
                'enabled_sections' => ['grading_scale', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->defaultMarksheetHeader(),
                'footer_content' => $this->defaultMarksheetFooter(),
            ],
            [
                'category' => 'Marks and Grade Table',
                'name' => 'Default Grade and Marks',
                'description' => 'Balanced marks and grade format for schools using both numeric and grade reporting.',
                'preview' => 'marks-grade',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'square',
                'photo_size' => 110,
                'enabled_sections' => ['attendance_percentage', 'grading_scale', 'position', 'cumulative_average', 'subject_position', 'remark', 'result'],
                'header_content' => $this->defaultMarksheetHeader(),
                'footer_content' => $this->secondaryMarksheetFooter(),
            ],
            [
                'category' => 'Grade Table, Attendance Table',
                'name' => 'Grade Sheet Template No 1',
                'description' => 'Attendance-aware grade sheet with compact remarks and signature footer.',
                'preview' => 'attendance-grade',
                'page_layout' => 'a4_portrait',
                'photo_style' => 'rounded',
                'photo_size' => 100,
                'enabled_sections' => ['attendance_percentage', 'grading_scale', 'cumulative_average', 'remark', 'result'],
                'header_content' => $this->primaryMarksheetHeader(),
                'footer_content' => $this->secondaryMarksheetFooter(),
            ],
        ];
    }

    private function compactMarksheetFooter(): string
    {
        return <<<'HTML'
<table class="nep-summary">
    <tr><th>Grade Point Average</th><td>{cumulative_average}</td><th>Result</th><td>{result}</td></tr>
    <tr><th>Remarks</th><td colspan="3">{principal_comments}</td></tr>
</table>

<div class="signature-row">
    <div>{left_signature}<span>Class Teacher</span></div>
    <div>{middle_signature}<span>Principal</span></div>
    <div>{right_signature}<span>School Seal</span></div>
</div>
<p class="print-date">Print Date: {print_date}</p>
HTML;
    }

    private function nebOneHeader(): string
    {
        return <<<'HTML'
<div class="report-preset report-neb-one">
    <div class="school-line">
        <img src="{logo}" alt="Logo" class="school-logo">
        <div>
            <h1>{institute_name}</h1>
            <p>{institute_address}</p>
            <p>{institute_mobile_no}</p>
            <h2>Grade Sheet</h2>
        </div>
    </div>
    <p class="preset-student-line">The following are the grade(s) obtained by: <strong>{name}</strong></p>
    <table class="student-profile">
        <tr><th>Date of Birth</th><td>{birthday}</td><th>Roll No.</th><td>{roll}</td><th>Class</th><td>{class}</td></tr>
        <tr><th>Exam</th><td colspan="5">{exam_name} - {academic_session}</td></tr>
    </table>
HTML;
    }

    private function nebOneFooter(): string
    {
        return <<<'HTML'
    <table class="nep-summary">
        <tr><th>GPA</th><td>{cumulative_average}</td><th>Attendance</th><td>{attendance_percentage}</td><th>Position</th><td>{position}</td></tr>
    </table>
    <table class="grading-scale">
        <tr><th>Grade</th><th>Range</th><th>Grade Point</th><th>Remark</th></tr>
        <tr><td>A+</td><td>90-100</td><td>4.0</td><td>Outstanding</td></tr>
        <tr><td>A</td><td>80-89</td><td>3.6</td><td>Excellent</td></tr>
        <tr><td>B+</td><td>70-79</td><td>3.2</td><td>Very Good</td></tr>
    </table>
    <div class="signature-row">
        <div>{left_signature}<span>Prepared By</span></div>
        <div>{middle_signature}<span>Class Teacher</span></div>
        <div>{right_signature}<span>Head Teacher</span></div>
    </div>
</div>
HTML;
    }

    private function nebTwoHeader(): string
    {
        return <<<'HTML'
<div class="report-preset report-neb-two">
    <div class="school-line">
        <img src="{logo}" alt="Logo" class="school-logo">
        <div>
            <h1>{institute_name}</h1>
            <p>{institute_address}</p>
            <p>{institute_mobile_no}</p>
        </div>
    </div>
    <h2>Grade Sheet</h2>
    <table class="student-profile">
        <tr><th>Name</th><td>{name}</td><th>Date of Birth</th><td>{birthday}</td></tr>
        <tr><th>Registration No.</th><td>{register_no}</td><th>Roll No.</th><td>{roll}</td></tr>
        <tr><th>Exam</th><td colspan="3">{exam_name} - {academic_session}</td></tr>
    </table>
HTML;
    }

    private function nebTwoFooter(): string
    {
        return <<<'HTML'
    <table class="nep-summary">
        <tr><th>GPA</th><td>{cumulative_average}</td><th>Result</th><td>{result}</td></tr>
    </table>
    <div class="signature-row">
        <div>{left_signature}<span>Prepared By</span></div>
        <div>{middle_signature}<span>Checked By</span></div>
        <div>{right_signature}<span>Head Teacher</span></div>
    </div>
    <p class="print-date">Note: One credit hour equals to 32 working hours.</p>
</div>
HTML;
    }

    private function nebThreeHeader(): string
    {
        return <<<'HTML'
<div class="report-preset report-neb-three">
    <div class="school-line">
        <img src="{logo}" alt="Logo" class="school-logo">
        <div>
            <h1>{institute_name}</h1>
            <p>{institute_address}</p>
        </div>
    </div>
    <h2>Grade Sheet</h2>
    <p class="exam-title">{exam_name}</p>
    <table class="student-profile">
        <tr><th>Name</th><td>{name}</td><th>Class</th><td>{class} ({section})</td></tr>
        <tr><th>Parent</th><td>{father_name}</td><th>Registration</th><td>{register_no}</td></tr>
    </table>
HTML;
    }

    private function nebThreeFooter(): string
    {
        return <<<'HTML'
    <table class="nep-summary">
        <tr><th>GPA</th><td>{cumulative_average}</td><th>Result</th><td>{result}</td></tr>
        <tr><th>Attendance</th><td>{attendance_percentage}</td><th>Position</th><td>{position}</td></tr>
    </table>
    <div class="signature-row">
        <div>{left_signature}<span>Date of Issue</span></div>
        <div>{middle_signature}<span>Class Teacher</span></div>
        <div>{right_signature}<span>Principal</span></div>
    </div>
</div>
HTML;
    }

    private function gradeTwoHeader(): string
    {
        return <<<'HTML'
<div class="report-preset report-grade-two">
    <h1>{institute_name}</h1>
    <p>{institute_address}</p>
    <h2>{exam_name}</h2>
    <table class="student-profile">
        <tr><th>Name</th><td>{name}</td><th>Roll No.</th><td>{roll}</td></tr>
        <tr><th>Class</th><td>{class}</td><th>Section</th><td>{section}</td></tr>
    </table>
HTML;
    }

    private function gradeTwoFooter(): string
    {
        return <<<'HTML'
    <table class="nep-summary">
        <tr><th>Attendance</th><td>{attendance_percentage}</td><th>GPA</th><td>{cumulative_average}</td></tr>
        <tr><th>Result</th><td>{result}</td><th>Position</th><td>{position}</td></tr>
    </table>
    <div class="signature-row">
        <div>{left_signature}<span>Issued Date</span></div>
        <div>{middle_signature}<span>Class Teacher</span></div>
        <div>{right_signature}<span>Principal</span></div>
    </div>
</div>
HTML;
    }

    private function secondaryMarksheetFooter(): string
    {
        return <<<'HTML'
<table class="nep-summary">
    <tr><th>GPA</th><td>{cumulative_average}</td><th>Position</th><td>{position}</td></tr>
    <tr><th>Attendance</th><td>{attendance_percentage}</td><th>Result</th><td>{result}</td></tr>
    <tr><th>Class Average</th><td>{class_average}</td><th>Subject Position</th><td>{subject_position}</td></tr>
    <tr><th>Remark</th><td colspan="3">{teacher_comments}</td></tr>
</table>

<table class="grading-scale">
    <tr><th>Grade</th><th>Range</th><th>Grade Point</th><th>Remark</th></tr>
    <tr><td>A+</td><td>90-100</td><td>4.0</td><td>Outstanding</td></tr>
    <tr><td>A</td><td>80-89</td><td>3.6</td><td>Excellent</td></tr>
    <tr><td>B+</td><td>70-79</td><td>3.2</td><td>Very Good</td></tr>
    <tr><td>B</td><td>60-69</td><td>2.8</td><td>Good</td></tr>
</table>

<div class="signature-row">
    <div>{left_signature}<span>Prepared By</span></div>
    <div>{middle_signature}<span>Checked By</span></div>
    <div>{right_signature}<span>Principal</span></div>
</div>
HTML;
    }

    private function primaryMarksheetHeader(): string
    {
        return <<<'HTML'
<div class="nep-header">
    <div class="school-line">
        <img src="{logo}" alt="Logo" class="school-logo">
        <div>
            <h1>{institute_name}</h1>
            <p>{institute_address}</p>
        </div>
    </div>
    <h2>Grade Sheet</h2>
    <p class="exam-title">{exam_name} - {academic_session}</p>
</div>

<table class="student-profile">
    <tr><th>Name</th><td>{name}</td><th>Class</th><td>{class} ({section})</td></tr>
    <tr><th>Roll No.</th><td>{roll}</td><th>Register No.</th><td>{register_no}</td></tr>
    <tr><th>Guardian</th><td>{father_name}</td><th>Attendance</th><td>{attendance_percentage}</td></tr>
</table>
HTML;
    }

    private function primaryMarksheetFooter(): string
    {
        return <<<'HTML'
<table class="nep-summary">
    <tr><th>Result</th><td>{result}</td><th>Attendance</th><td>{attendance_percentage}</td></tr>
    <tr><th>Teacher Comments</th><td colspan="3">{teacher_comments}</td></tr>
</table>

<div class="signature-row">
    <div>{left_signature}<span>Class Teacher</span></div>
    <div>{middle_signature}<span>Coordinator</span></div>
    <div>{right_signature}<span>Principal</span></div>
</div>
HTML;
    }

    private function defaultMarksheetHeader(): string
    {
        return <<<'HTML'
<div class="nep-header">
    <div class="school-line">
        <img src="{logo}" alt="Logo" class="school-logo">
        <div>
            <h1>{institute_name}</h1>
            <p>{institute_address} | {institute_mobile_no} | {institute_email}</p>
        </div>
    </div>
    <h2>Student Assessment Report</h2>
    <p class="exam-title">{exam_name} - {academic_session}</p>
</div>

<table class="student-profile">
    <tr>
        <th>Name</th><td>{name}</td>
        <th>Register No.</th><td>{register_no}</td>
        <td rowspan="4" class="photo-cell">{student_photo}</td>
    </tr>
    <tr>
        <th>Father Name</th><td>{father_name}</td>
        <th>Roll No.</th><td>{roll}</td>
    </tr>
    <tr>
        <th>Mother Name</th><td>{mother_name}</td>
        <th>Date of Birth</th><td>{birthday}</td>
    </tr>
    <tr>
        <th>Class</th><td>{class} ({section})</td>
        <th>Gender</th><td>{gender}</td>
    </tr>
</table>
HTML;
    }

    private function defaultMarksheetFooter(): string
    {
        return <<<'HTML'
<table class="nep-summary">
    <tr><th>GPA</th><td>{cumulative_average}</td><th>Result</th><td>{result}</td></tr>
    <tr><th>Attendance</th><td>{attendance_percentage}</td><th>Position</th><td>{position}</td></tr>
    <tr><th>Principal Comments</th><td colspan="3">{principal_comments}</td></tr>
    <tr><th>Teacher Comments</th><td colspan="3">{teacher_comments}</td></tr>
</table>

<table class="grading-scale">
    <tr><th>Grade</th><th>Range</th><th>Grade Point</th><th>Remark</th></tr>
    <tr><td>A+</td><td>90-100</td><td>4.0</td><td>Outstanding</td></tr>
    <tr><td>A</td><td>80-89</td><td>3.6</td><td>Excellent</td></tr>
    <tr><td>B+</td><td>70-79</td><td>3.2</td><td>Very Good</td></tr>
    <tr><td>B</td><td>60-69</td><td>2.8</td><td>Good</td></tr>
    <tr><td>C+</td><td>50-59</td><td>2.4</td><td>Satisfactory</td></tr>
    <tr><td>C</td><td>40-49</td><td>2.0</td><td>Acceptable</td></tr>
    <tr><td>D</td><td>35-39</td><td>1.6</td><td>Basic</td></tr>
    <tr><td>NG</td><td>Below 35 or below component pass mark</td><td>0.0</td><td>Not Graded</td></tr>
</table>

<div class="signature-row">
    <div>{left_signature}<span>Class Teacher Signature</span></div>
    <div>{middle_signature}<span>Principal Signature</span></div>
    <div>{right_signature}<span>School Stamp</span></div>
</div>
<p class="print-date">Print Date: {print_date}</p>
HTML;
    }

    public function scheduleList(Request $request)
    {
        $data['getClass'] = ClassModel::getClass();
        $data['programs'] = HEProgram::orderBy('name')->get();
        $data['heBatches'] = $request->filled('program_id') ? HEBatch::where('program_id', $request->program_id)->orderBy('name')->get() : collect();
        $data['heEnabled'] = tenant()->hasFeature('higher_education');
        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;

        // All K-12 exam schedules (recent first), narrowed by class/section filter.
        // HE schedules carry program_level_id, so exclude those here.
        $data['getRecord'] = ExamScheduleModel::query()
            ->selectRaw('MIN(exam_schedules.id) as id, MAX(exam_schedules.id) as latest_id, exam_schedules.exam_id, exam_schedules.class_id, exams.name as exam_name, COUNT(*) as subject_count')
            ->join('exams', 'exams.id', '=', 'exam_schedules.exam_id')
            ->whereNull('exam_schedules.program_level_id')
            ->when($request->filled('class_id'), fn ($q) => $q->where('exam_schedules.class_id', (int) $request->class_id))
            ->when($sectionId, fn ($q) => $q->where('exam_schedules.section_id', $sectionId))
            ->groupBy('exam_schedules.exam_id', 'exam_schedules.class_id', 'exams.name')
            ->orderByDesc('latest_id')
            ->paginate(10)
            ->withQueryString();

        // Subject rows for the exams on this page, keyed "exam-class", so each
        // routine can be shown inline.
        $data['scheduleDetails'] = collect();
        if ($data['getRecord']->count()) {
            $data['scheduleDetails'] = ExamScheduleModel::query()
                ->select('exam_schedules.exam_id', 'exam_schedules.class_id', 'exam_schedules.exam_date',
                    'exam_schedules.start_time', 'exam_schedules.end_time', 'exam_schedules.room_number',
                    'exam_schedules.theory_full_marks', 'exam_schedules.theory_pass_marks',
                    'exam_schedules.practical_full_marks', 'exam_schedules.practical_pass_marks',
                    'exam_schedules.full_mark', 'exam_schedules.passing_mark',
                    'subjects.name as subject_name')
                ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
                ->where(function ($q) use ($data) {
                    foreach ($data['getRecord'] as $row) {
                        $q->orWhere(fn ($w) => $w->where('exam_schedules.exam_id', $row->exam_id)->where('exam_schedules.class_id', $row->class_id));
                    }
                })
                ->when($sectionId, fn ($q) => $q->where('exam_schedules.section_id', $sectionId))
                ->orderBy('exam_schedules.exam_date')
                ->orderBy('exam_schedules.start_time')
                ->get()
                ->groupBy(fn ($d) => $d->exam_id.'-'.$d->class_id);
        }

        $data['header_title'] = 'Exam Schedule';
        return view('tenant.sms.admin.examination.schedule_list', $data);
    }

    /**
     * Send an "exam schedule published" bell notification to the class's students
     * and their parents, from the schedule list.
     */
    public function notifyExamSchedule(Request $request)
    {
        $data = $request->validate([
            'exam_id'    => ['required', 'integer'],
            'class_id'   => ['required', 'integer'],
            'section_id' => ['nullable', 'integer'],
        ]);

        $exam  = ExamModel::find($data['exam_id']);
        $class = ClassModel::find($data['class_id']);
        if (! $exam || ! $class) {
            return back()->with('error', 'Exam or class not found.');
        }

        $students = User::with('parents')
            ->where('user_type', 3)->where('is_delete', 0)->where('status', 1)
            ->where('class_id', $data['class_id'])
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->get();

        $sent = $this->sendScheduleAlert(
            $students,
            '🗓️ Exam Schedule Published: '.$exam->name,
            $class->name.' exam routine is now available — check your exam timetable.'
        );

        return $sent
            ? back()->with('success', "Exam schedule notification sent to {$sent} student(s) and their parents.")
            : back()->with('error', 'No active students found for this class/section.');
    }

    /** Notify a class about ALL its exam routines at once (from the schedule list). */
    public function notifyClassSchedules(Request $request)
    {
        $data = $request->validate([
            'class_id'   => ['required', 'integer'],
            'section_id' => ['nullable', 'integer'],
        ]);

        $class = ClassModel::find($data['class_id']);
        if (! $class) {
            return back()->with('error', 'Class not found.');
        }

        $exams = ExamScheduleModel::getExam((int) $data['class_id']);
        if ($exams->isEmpty()) {
            return back()->with('error', 'No exam schedules to announce for this class.');
        }

        $students = User::with('parents')
            ->where('user_type', 3)->where('is_delete', 0)->where('status', 1)
            ->where('class_id', $data['class_id'])
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->get();

        $sent = $this->sendScheduleAlert(
            $students,
            '🗓️ Exam Schedules Published — '.$class->name,
            $exams->count().' exam routine(s) now available: '.$exams->pluck('exam_name')->implode(', ').'. Check your exam timetable.'
        );

        return $sent
            ? back()->with('success', "Notified {$sent} student(s) and their parents about {$exams->count()} exam(s).")
            : back()->with('error', 'No active students found for this class/section.');
    }

    /** Notify Higher-Ed students of a level/batch about a published exam schedule. */
    public function notifyHeExamSchedule(Request $request)
    {
        $data = $request->validate([
            'exam_id'          => ['required', 'integer'],
            'program_level_id' => ['required', 'integer'],
            'batch_id'         => ['nullable', 'integer'],
        ]);

        $exam  = ExamModel::find($data['exam_id']);
        $level = \App\Models\HigherEd\ProgramLevel::find($data['program_level_id']);
        if (! $exam || ! $level) {
            return back()->with('error', 'Exam or level not found.');
        }

        $students = User::with('parents')
            ->where('user_type', 3)->where('is_delete', 0)->where('status', 1)
            ->whereHas('programEnrollments', fn ($q) => $q
                ->where('program_id', $level->program_id)
                ->when(! empty($data['batch_id']), fn ($q2) => $q2->where('batch_id', $data['batch_id'])))
            ->get();

        $sent = $this->sendScheduleAlert(
            $students,
            '🗓️ Exam Schedule Published: '.$exam->name,
            ($level->label ?? 'Programme').' exam routine is now available — check your exam timetable.'
        );

        return $sent
            ? back()->with('success', "Exam schedule notification sent to {$sent} student(s) and their parents.")
            : back()->with('error', 'No active students found for this programme/batch.');
    }

    /** Bell-notify the given students + their parents about exam schedules. Returns count of students. */
    private function sendScheduleAlert($students, string $title, string $body): int
    {
        if ($students->isEmpty()) {
            return 0;
        }

        app(SchoolNotificationService::class)->alert(
            recipients: $students->merge($students->flatMap->parents)->unique('id')->values(),
            category:   'exam',
            title:      $title,
            body:       $body,
            url:        url('/sms/student/my_exam_timetable'),
            icon:       'bi-calendar-check',
            tone:       'info',
        );

        return $students->count();
    }

    public function generatePosition(Request $request)
    {
        $positions = null;

        if ($request->filled('exam_id') && $request->filled('class_id')) {
            $positions = \DB::table('exam_positions')
                ->where('exam_positions.tenant_id', tenant('id'))
                ->where('exam_positions.exam_id', $request->exam_id)
                ->where('exam_positions.class_id', $request->class_id)
                ->when($request->filled('section_id'), fn ($q) => $q->where('exam_positions.section_id', $request->section_id))
                ->join('users', 'users.id', '=', 'exam_positions.student_id')
                ->select('exam_positions.*', 'users.name', 'users.last_name', 'users.admission_number')
                ->orderBy('exam_positions.class_rank')
                ->get();
        }

        return view('tenant.sms.admin.examination.generate_position', [
            'header_title' => 'Generate Position / Class Rank',
            'getClass'     => ClassModel::getClass(),
            'getExam'      => ExamModel::getExam(),
            'programs'     => HEProgram::orderBy('name')->get(),
            'heBatches'    => $request->filled('program_id') ? HEBatch::where('program_id', $request->program_id)->orderBy('name')->get() : collect(),
            'heEnabled'    => tenant()->hasFeature('higher_education'),
            'positions'    => $positions,
        ]);
    }

    /**
     * POST: run position/rank generation for a class exam.
     */
    public function runGeneratePosition(Request $request, \App\Services\PositionService $positionService)
    {
        $request->validate([
            'exam_id'    => ['required', 'integer'],
            'class_id'   => ['required', 'integer'],
            'section_id' => ['nullable', 'integer'],
        ]);

        $result = $positionService->generate(
            (int) $request->exam_id,
            (int) $request->class_id,
            $request->filled('section_id') ? (int) $request->section_id : null
        );

        $msg = "Ranks generated for {$result['generated']} student(s).";
        if ($result['skipped'] > 0) {
            $msg .= " {$result['skipped']} skipped.";
        }

        return redirect()->route('admin.examination.generate-position', $request->only('exam_id', 'class_id', 'section_id'))
            ->with($result['errors'] ? 'warning' : 'success', $msg);
    }

    public function ajaxSections(Request $request)
    {
        return response()->json(
            ClassSectionModel::getSectionsByClass((int) $request->get('class_id'))
                ->map(fn ($section) => ['id' => $section->id, 'name' => $section->name])
                ->values()
        );
    }

    public function ajaxSubjects(Request $request)
    {
        return response()->json(
            ClassSubjectModel::mySubject((int) $request->get('class_id'), $request->get('section_id'), true)
                ->map(fn ($subject) => ['id' => $subject->subject_id, 'name' => $subject->subject_name])
                ->values()
        );
    }

    public function examHall(Request $request)
    {
        $records = ExamHall::orderBy('hall_no')->get();

        // Classrooms (from Smart Timetable setup) can be imported as exam halls.
        $classrooms = Schema::hasTable('classrooms')
            ? \App\Models\Classroom::where('is_active', true)->orderBy('name')->get(['id', 'name', 'capacity', 'type'])
            : collect();

        // name (lowercased) => current classroom capacity — for re-sync hints.
        $classroomSeats = $classrooms->mapWithKeys(fn ($c) => [strtolower(trim($c->name)) => (int) $c->capacity])->all();

        return view('tenant.sms.admin.examination.exam_hall', [
            'header_title' => 'Exam Hall',
            'getRecord' => $records,
            'editRecord' => $request->filled('edit') ? ExamHall::find($request->integer('edit')) : null,
            'classrooms' => $classrooms,
            'existingHallNames' => $records->pluck('hall_no')->map(fn ($n) => strtolower(trim((string) $n)))->all(),
            'classroomSeats' => $classroomSeats,
        ]);
    }

    /**
     * Re-sync exam hall seat counts from their matching classroom (by name).
     * Halls renamed away from their classroom stay independent (no match = skipped).
     */
    public function examHallResync()
    {
        if (! Schema::hasTable('classrooms')) {
            return back()->with('error', 'No classrooms to sync from.');
        }

        $capacityByName = \App\Models\Classroom::where('is_active', true)
            ->get(['name', 'capacity'])
            ->mapWithKeys(fn ($c) => [strtolower(trim($c->name)) => (int) $c->capacity]);

        $synced = 0;
        foreach (ExamHall::all() as $hall) {
            $key = strtolower(trim((string) $hall->hall_no));
            if ($capacityByName->has($key) && (int) $hall->no_of_seats !== $capacityByName[$key] && $capacityByName[$key] > 0) {
                $hall->update(['no_of_seats' => $capacityByName[$key]]);
                $synced++;
            }
        }

        return redirect()->route('admin.examination.exam-hall')
            ->with($synced ? 'success' : 'error',
                $synced ? "Re-synced seats for {$synced} hall(s) from their classroom."
                        : 'All matching halls are already in sync (renamed halls are kept independent).');
    }

    /**
     * Copy selected classrooms into Exam Halls. Imported halls are independent —
     * renaming/deleting a hall here never touches the source classroom.
     */
    public function examHallImport(Request $request)
    {
        $request->validate([
            'rooms'         => ['required', 'array', 'min:1'],
            'rooms.*.name'  => ['nullable', 'string', 'max:50'],
            'rooms.*.seats' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $created = 0;
        $skipped = 0;

        foreach ($request->input('rooms', []) as $room) {
            if (empty($room['import'])) {
                continue;
            }
            $name  = trim($room['name'] ?? '');
            $seats = (int) ($room['seats'] ?? 0);
            if ($name === '' || $seats < 1) {
                continue;
            }
            if (ExamHall::whereRaw('LOWER(hall_no) = ?', [strtolower($name)])->exists()) {
                $skipped++;
                continue;
            }
            ExamHall::create(['hall_no' => $name, 'no_of_seats' => $seats, 'status' => true, 'created_by' => Auth::id()]);
            $created++;
        }

        $msg = "Imported {$created} hall(s) from classrooms.";
        if ($skipped) {
            $msg .= " Skipped {$skipped} that already exist.";
        }

        return redirect()->route('admin.examination.exam-hall')->with($created ? 'success' : 'error', $created ? $msg : 'Nothing imported — tick at least one classroom.');
    }

    public function examHallStore(Request $request)
    {
        $data = $request->validate([
            'hall_no' => ['required', 'string', 'max:50'],
            'no_of_seats' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        if ($request->filled('id')) {
            ExamHall::findOrFail($request->integer('id'))->update($data);
        } else {
            ExamHall::create($data + ['status' => true, 'created_by' => Auth::id()]);
        }

        return redirect()->route('admin.examination.exam-hall')->with('success', 'Exam hall saved successfully.');
    }

    public function examHallDelete(int $id)
    {
        ExamHall::findOrFail($id)->delete();

        return redirect()->route('admin.examination.exam-hall')->with('success', 'Exam hall deleted.');
    }

    public function markDistribution(Request $request)
    {
        return view('tenant.sms.admin.examination.mark_distribution', [
            'header_title' => 'Mark Distribution',
            'getRecord' => ExamMarkDistribution::orderBy('sort_order')->orderBy('id')->get(),
            'editRecord' => $request->filled('edit') ? ExamMarkDistribution::find($request->integer('edit')) : null,
        ]);
    }

    public function markDistributionStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'component' => ['required', 'in:theory,practical'],
            'full_marks' => ['required', 'numeric', 'min:0', 'max:999'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        if ($request->filled('id')) {
            ExamMarkDistribution::findOrFail($request->integer('id'))->update($data);
        } else {
            ExamMarkDistribution::create($data + ['status' => true, 'created_by' => Auth::id()]);
        }

        return redirect()->route('admin.examination.mark-distribution')->with('success', 'Mark distribution saved successfully.');
    }

    public function markDistributionDelete(int $id)
    {
        ExamMarkDistribution::findOrFail($id)->delete();

        return redirect()->route('admin.examination.mark-distribution')->with('success', 'Mark distribution deleted.');
    }

    // examination schedule 
    public function exam_schedule(Request $request)
    {
    $data['getClass']   = ClassModel::getClass();
    $data['getExam']    = ExamModel::getExam();
    $data['getHalls']   = Schema::hasTable('exam_halls') ? ExamHall::orderBy('hall_no')->get() : collect();
    $data['heEnabled']  = tenant()->hasFeature('higher_education');
    // Holiday dates (AD Y-m-d) so the schedule auto-skips them when spreading exams.
    $data['holidays']   = $this->holidayDates();
    // The selected exam (for type-aware behaviour — e.g. combined exams have no schedule).
    $data['selectedExam'] = $request->filled('exam_id')
        ? $data['getExam']->firstWhere('id', (int) $request->get('exam_id'))
        : null;
    // Marks columns: Theory+Practical split for NEB grading, single Full/Pass for
    // percentage / university GPA / custom grading.
    $data['splitMarks'] = ! in_array(
        $data['selectedExam']->grading_system ?? 'neb_marks_grade',
        ['percentage', 'gpa', 'custom'],
        true
    );
    // ✅ Pass sections for the selected class to the view
    $data['getSections'] = collect();
    if (!empty($request->get('class_id'))) {
        $data['getSections'] = \App\Models\ClassSectionModel::getSectionsByClass($request->get('class_id'));
    }

    $result = [];

    if (!empty($request->get('exam_id')) && !empty($request->get('class_id'))) {
        $getSubject = ClassSubjectModel::mySubject($request->get('class_id'), $request->get('section_id'), true);
        // Exam mark scheme — new schedule rows default to it (kept consistent with Marks Register).
        $scheme = $data['selectedExam']?->markScheme();

        foreach ($getSubject as $value) {
            $dataS = [];
            $subject = Subject::find($value->subject_id);
            $dataS['subject_id'] = $value->subject_id;
            $dataS['class_id'] = $value->class_id;
            $dataS['subject_name'] = $value->subject_name;
            $dataS['subject_type'] = $value->subject_type;
            $ExamSchedule = ExamScheduleModel::getRecordingSingle($request->get('exam_id'),$request->get('class_id'),$value->subject_id, $request->get('section_id'));
            if(!empty($ExamSchedule))
                {
                    $dataS['id'] = $ExamSchedule->id;
                    // Format as Y-m-d — exam_date is a cast Carbon date, and a native
                    // <input type="date"> shows blank if the value has a time component.
                    $dataS['exam_date'] = optional($ExamSchedule->exam_date)->format('Y-m-d') ?? '';
                    $dataS['start_time'] = $ExamSchedule->start_time;
                    $dataS['end_time'] = $ExamSchedule->end_time;
                    $dataS['room_number'] = $ExamSchedule->room_number;
                    $dataS['full_mark'] = $ExamSchedule->full_mark;
                    $dataS['passing_mark'] = $ExamSchedule->passing_mark;
                    $dataS['theory_full_marks'] = $ExamSchedule->theory_full_marks ?? 75;
                    $dataS['theory_pass_marks'] = $ExamSchedule->theory_pass_marks ?? round(($dataS['theory_full_marks'] ?? 75) * 0.35, 2);
                    $dataS['practical_full_marks'] = $ExamSchedule->practical_full_marks ?? 25;
                    $dataS['practical_pass_marks'] = $ExamSchedule->practical_pass_marks ?? round(($dataS['practical_full_marks'] ?? 25) * 0.40, 2);
                }
                else{
                     $dataS['id'] = null;
                    $dataS['exam_date'] = '';
                    $dataS['start_time'] = '';
                    $dataS['end_time'] = '';
                    $dataS['room_number'] = '';
                    $dataS['theory_full_marks'] = (int) ($scheme['theory_full'] ?? ($subject->theory_full_marks ?? 75));
                    $dataS['theory_pass_marks'] = (float) ($scheme['theory_pass'] ?? ($subject->theory_pass_marks ?? round($dataS['theory_full_marks'] * 0.35, 2)));
                    $dataS['practical_full_marks'] = (int) ($scheme['practical_full'] ?? ($subject->practical_full_marks ?? 25));
                    $dataS['practical_pass_marks'] = (float) ($scheme['practical_pass'] ?? ($subject->practical_pass_marks ?? round($dataS['practical_full_marks'] * 0.40, 2)));
                    $dataS['full_mark'] = $dataS['theory_full_marks'] + $dataS['practical_full_marks'];
                    $dataS['passing_mark'] = (int) ceil($dataS['theory_pass_marks'] + $dataS['practical_pass_marks']);
                }
            $result[] = $dataS;
        }
      
    }
    
    $data['getRecord'] = $result;

        $data['header_title']= 'Exam Schedule List';
        return view('tenant.sms.admin.examination.exam_schedule',$data);
    }
    
    /**
     * Save the exam schedule grid.
     *
     * FIXED (silent data loss): the old code only saved rows where EVERY field —
     * including room and end time — was filled, silently skipped the rest, then
     * DELETED the skipped subjects' existing rows and still flashed "Saved".
     * Schools without Exam Halls (empty room dropdown) lost their whole schedule.
     *
     * New semantics — what you see in the grid is what gets saved:
     *  - subject + exam date          → SAVED (time / room / marks optional)
     *  - subject with NO exam date    → treated as intentionally empty → cleared
     *  - honest flash message with real counts; error when nothing had a date
     */
    public function exam_schedule_insert(Request $request)
{
    $exam_id = $request->exam_id;
    $class_id = $request->class_id;
    $section_id = $request->section_id;

    // ── Intra-submission hall clash: only rows with room + date + both times
    // can clash. The admin can override (Save anyway) — some courses run two
    // subjects a day.
    $rows = collect($request->schedule ?? [])
        ->filter(fn ($s) => ! empty($s['subject_id']) && ! empty($s['exam_date'])
            && ! empty($s['start_time']) && ! empty($s['end_time']) && ! empty($s['room_number']))
        ->values();

    if (! $request->boolean('allow_conflicts')) {
        foreach ($rows as $iA => $a) {
            foreach ($rows as $iB => $b) {
                if ($iB <= $iA) {
                    continue;
                }
                if ($a['room_number'] === $b['room_number']
                    && $a['exam_date'] === $b['exam_date']
                    && $a['start_time'] < $b['end_time']
                    && $a['end_time'] > $b['start_time']) {
                    return back()->withInput()->with('error',
                        "Hall clash in this schedule: room \"{$a['room_number']}\" is booked for two subjects on {$a['exam_date']} at overlapping times ({$a['start_time']}–{$a['end_time']} and {$b['start_time']}–{$b['end_time']}). Change the room or time, or confirm the on-screen prompt to save anyway.");
                }
            }
        }
    }

    $saved = 0;
    $cleared = 0;

    foreach ($request->schedule ?? [] as $schedule) {
        if (empty($schedule['subject_id'])) {
            continue;
        }

        // No date = the admin left this subject out (or cleared it) → remove any
        // stale row so the grid and the saved routine always match.
        if (empty($schedule['exam_date'])) {
            $cleared += ExamScheduleModel::where('exam_id', $exam_id)
                ->where('class_id', $class_id)
                ->when($section_id, fn ($q) => $q->where('section_id', $section_id), fn ($q) => $q->whereNull('section_id'))
                ->where('subject_id', $schedule['subject_id'])
                ->delete();
            continue;
        }

        // Marks: use submitted values; fall back to sensible NEB defaults.
        // (string checks — empty(0) is true, which would block 100%-theory subjects)
        $theoryFull    = (isset($schedule['theory_full_marks']) && (string) $schedule['theory_full_marks'] !== '') ? (float) $schedule['theory_full_marks'] : 75.0;
        $practicalFull = (isset($schedule['practical_full_marks']) && (string) $schedule['practical_full_marks'] !== '') ? (float) $schedule['practical_full_marks'] : 25.0;
        $theoryPass    = (isset($schedule['theory_pass_marks']) && (string) $schedule['theory_pass_marks'] !== '') ? (float) $schedule['theory_pass_marks'] : round($theoryFull * 0.35, 2);
        $practicalPass = (isset($schedule['practical_pass_marks']) && (string) $schedule['practical_pass_marks'] !== '') ? (float) $schedule['practical_pass_marks'] : round($practicalFull * 0.40, 2);

        // Cross-class hall conflict — only when this row actually books a room+time.
        if (! empty($schedule['room_number']) && ! empty($schedule['start_time']) && ! empty($schedule['end_time'])) {
            $conflict = ExamScheduleModel::where('room_number', $schedule['room_number'])
                ->where('exam_date', $schedule['exam_date'])
                ->where('subject_id', '!=', $schedule['subject_id'])
                ->whereNotNull('start_time')->whereNotNull('end_time')
                ->where(function ($q) use ($schedule) {
                    $q->where('start_time', '<', $schedule['end_time'])
                      ->where('end_time', '>', $schedule['start_time']);
                })
                ->where(function ($q) use ($exam_id, $class_id) {
                    // Allow updating the same exam's own row
                    $q->where('exam_id', '!=', $exam_id)
                      ->orWhere('class_id', '!=', $class_id);
                })
                ->first();

            if ($conflict) {
                return back()->withInput()->with('error',
                    "Hall conflict: Room \"{$schedule['room_number']}\" is already booked on {$schedule['exam_date']} from {$conflict->start_time}–{$conflict->end_time} for another class. Change the room or time.");
            }
        }

        ExamScheduleModel::updateOrCreate(
            [
                'exam_id' => $exam_id,
                'class_id' => $class_id,
                'section_id' => $section_id ?: null,
                'subject_id' => $schedule['subject_id'],
            ],
            [
                'exam_date' => $schedule['exam_date'],
                'start_time' => $schedule['start_time'] ?: null,
                'end_time' => $schedule['end_time'] ?: null,
                'room_number' => $schedule['room_number'] ?: null,
                'theory_full_marks' => $theoryFull,
                'theory_pass_marks' => $theoryPass,
                'practical_full_marks' => $practicalFull,
                'practical_pass_marks' => $practicalPass,
                'full_mark' => (int) ($theoryFull + $practicalFull),
                'passing_mark' => (int) ceil($theoryPass + $practicalPass),
                'created_by' => Auth::user()->id,
            ]
        );
        $saved++;
    }

    if ($saved === 0) {
        return back()->withInput()->with('error',
            'Nothing was saved — no subject had an exam date. Set a date on at least one subject and save again.'
            . ($cleared ? " ({$cleared} previously scheduled subject(s) were cleared.)" : ''));
    }

    return redirect()->back()->with('success',
        "Exam schedule saved — {$saved} subject(s) scheduled" . ($cleared ? ", {$cleared} cleared" : '') . '.');
}
// sutuent side to show the time table 

    public function myExamTimetable()
    {
        $class_id = Auth::user()->class_id;
        $getExam = ExamScheduleModel::getExam($class_id);
        $result = array();
        foreach($getExam as $value)
            {
                $dataE = array();
                $resultS = array();
                $dataE['name'] = $value->exam_name;
                $getExamTimetable = ExamScheduleModel::getExamTimetable($value->exam_id,$class_id);
                foreach($getExamTimetable as $value)
                    {
                        $dataS = array();
                        $dataS['subject_name'] = $value->subject_name;
                        $dataS['exam_date'] = $value->exam_date;
                        $dataS['start_time'] = $value->start_time;
                        $dataS['end_time'] = $value->end_time;
                        $dataS['room_number'] = $value->room_number;
                        $dataS['full_mark'] = $value->full_mark;
                        $dataS['passing_mark'] = $value->passing_mark;
                        $resultS [ ]= $dataS;

                    }
                    $dataE['exam'] = $resultS;
                    $result[]=$dataE;

            }
            $data['getRecord'] = $result;
        $data['header_title']= 'My Exam Timetable';
        return view('tenant.sms.student.my_exam_timetable',$data);
    }

    // teacher side work 
    public function myExamTimetableTeacher()
{ 
    $getClass = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id);

    $result = [];

    foreach($getClass as $value)
    {
        $dataC = [];
        $dataC['class_name'] = $value->class_name;

        $getExam = ExamScheduleModel::getExam($value->class_id);

        $examArray = [];

        foreach($getExam as $exam)
        {
            $dataE = [];
            $dataE['exam_name'] = $exam->exam_name;

            $getExamTimetable = ExamScheduleModel::getExamTimetable(
                $exam->exam_id,
                $value->class_id
            );

            $subjectArray = [];

            foreach($getExamTimetable as $valueS)
            {
                $subjectArray[] = [
                    'subject_name' => $valueS->subject_name,
                    'exam_date' => $valueS->exam_date,
                    'start_time' => $valueS->start_time,
                    'end_time' => $valueS->end_time,
                    'room_number' => $valueS->room_number,
                    'full_mark' => $valueS->full_mark,
                    'passing_mark' => $valueS->passing_mark,
                ];
            }

            $dataE['subject'] = $subjectArray;
            $examArray[] = $dataE;   // ✅ push exam properly
        }

        $dataC['exams'] = $examArray;  // ✅ attach exams to class
        $result[] = $dataC;            // ✅ push class
    }

    $data['getRecord'] = $result;
    $data['header_title'] = 'My Exam Timetable';

    return view('tenant.sms.admin.examination.teacher_exam_timetable', $data);
}
// parent side 

    public function ParentMyExamTimetable($student_id)
    {
        $getStudent = User::getSingle($student_id);
        $class_id = $getStudent->class_id;
        $getExam = ExamScheduleModel::getExam($class_id);
        $result = array();
        foreach($getExam as $value)
            {
                $dataE = array();
                $resultS = array();
                $dataE['name'] = $value->exam_name;
                $getExamTimetable = ExamScheduleModel::getExamTimetable($value->exam_id,$class_id);
                foreach($getExamTimetable as $value)
                    {
                        $dataS = array();
                        $dataS['subject_name'] = $value->subject_name;
                        $dataS['exam_date'] = $value->exam_date;
                        $dataS['start_time'] = $value->start_time;
                        $dataS['end_time'] = $value->end_time;
                        $dataS['room_number'] = $value->room_number;
                        $dataS['full_mark'] = $value->full_mark;
                        $dataS['passing_mark'] = $value->passing_mark;
                        $resultS [ ]= $dataS;

                    }
                    $dataE['exam'] = $resultS;
                    $result[]=$dataE;

            }
        
        $data['getRecord'] = $result;
        $data['getStudent']= $getStudent;
        $data['header_title']= 'My Student Exam Timetable';
        return view('tenant.sms.parent.my_exam_timetable',$data);
    }

    // delete the subject examDateDelete
    public function examDateDelete($id)
        {
            ExamScheduleModel::where('id', $id)->delete();

            return redirect()->back()
                ->with('success', 'Exam Schedule Deleted Successfully');
        }

    // mark register Admin
 public function marksRegister(Request $request)
{
    $data['getClass']    = ClassModel::getClass();
    $data['getExam']     = ExamModel::getExam();
    $data['getSubject']  = collect();
    $data['getStudent']  = collect();
    $data['getMarks']    = collect();
    $data['programs']    = HEProgram::getActive();
    $data['heBatches']   = $request->filled('batch_id')
        ? HEBatch::forProgram((int) $request->batch_id)
        : collect();
    $data['heEnabled']   = tenant()->hasFeature('higher_education');

    $isHE = $request->input('he_mode') === 'higher_ed';

    if ($isHE && $request->filled('program_id') && $request->filled('exam_id')) {
        $programId = (int) $request->program_id;
        $batchId   = $request->filled('batch_id') ? (int) $request->batch_id : null;

        $data['getStudent'] = User::where('user_type', 3)
            ->where('status', 1)
            ->where('is_delete', 0)
            ->whereHas('programEnrollments', fn ($q) => $q
                ->where('program_id', $programId)
                ->where('status', 'active')
                ->when($batchId, fn ($q2) => $q2->where('batch_id', $batchId))
            )
            ->orderBy('name')
            ->get();

        $data['getMarks'] = MarksRegisterModel::getRegisterMarks(null, $request->exam_id);

    } elseif (!empty($request->get('exam_id')) && !empty($request->get('class_id'))) {

        $class_id   = $request->get('class_id');
        $exam_id    = $request->get('exam_id');
        $section_id = $request->get('section_id');

        $data['getSubject'] = ExamScheduleModel::getSubject($exam_id, $class_id, $section_id);
        $data['getStudent'] = User::getStudentClass((int) $class_id, $section_id ? (int) $section_id : null);
        $data['getMarks']   = MarksRegisterModel::getRegisterMarks($class_id, $exam_id);
    }

    // Exam mark scheme drives Theory/Internal full+pass for EVERY subject; the
    // exam's grade scale drives letter grades. Resolve via the schedule's real
    // exam_id (robust against dropdown id quirks).
    $examModel = $data['getSubject']->isNotEmpty()
        ? ExamModel::getSingle((int) $data['getSubject']->first()->exam_id)
        : null;
    $data['examScheme']        = $examModel?->markScheme();
    $data['examGradeScaleId']  = $examModel?->grade_scale_id;
    $data['examGradingSystem'] = $examModel?->grading_system;
    $data['reportTemplates']   = MarksheetTemplate::orderBy('name')->get();

    $data['header_title'] = 'Marks Register';
    return view('tenant.sms.admin.examination.marks_register', $data);
}

 public function gradeSheet(Request $request)
{
    $classId = $request->get('class_id');
    $examId = $request->get('exam_id');
    $sectionId = $request->get('section_id');

    abort_unless($classId && $examId, 404);

    $students = User::getStudentClass((int) $classId, $sectionId ? (int) $sectionId : null);
    $subjects = ExamScheduleModel::getSubject($examId, $classId, $sectionId ? (int) $sectionId : null);
    $marks    = MarksRegisterModel::getRegisterMarks($classId, $examId);
    $exam     = ExamModel::getSingle($examId);
    $grader   = app(GradingService::class)->forScale($exam?->grade_scale_id);

    // Exam mark scheme is the source of truth for Theory/Internal full+pass.
    $scheme = $exam?->markScheme();

    // Per-subject header metadata (full/pass per component) — presentational only.
    $subjectMeta = $subjects->map(fn ($s) => [
        'name'           => $s->subject_name,
        'theory_full'    => (float) ($scheme['theory_full'] ?? ($s->theory_full_marks ?? 75)),
        'practical_full' => (float) ($scheme['practical_full'] ?? ($s->practical_full_marks ?? 25)),
        'theory_pass'    => (float) ($scheme['theory_pass'] ?? ($s->theory_pass_marks ?? round(($s->theory_full_marks ?? 75) * .35, 2))),
        'practical_pass' => (float) ($scheme['practical_pass'] ?? ($s->practical_pass_marks ?? round(($s->practical_full_marks ?? 25) * .40, 2))),
    ])->values();

    // Build the graded matrix in the controller (thin-view rule) using GradingService.
    $rows = [];
    $passCount = 0; $pctSum = 0; $topGpa = 0.0; $subjectCount = $subjects->count();

    foreach ($students as $student) {
        $cells = []; $results = collect(); $enteredResults = collect();
        $obtained = 0.0; $full = 0.0; $pass = 0; $enteredCount = 0;

        foreach ($subjects as $subject) {
            // Key matches MarksRegisterModel::getRegisterMarks(): student_id_examScheduleId
            $key  = $student->id . '_' . ($subject->exam_schedule_id ?? $subject->id);
            $mark = $marks[$key] ?? null;

            $tFull = (float) ($scheme['theory_full'] ?? ($subject->theory_full_marks ?? 75));
            $pFull = (float) ($scheme['practical_full'] ?? ($subject->practical_full_marks ?? 25));
            $tPass = (float) ($scheme['theory_pass'] ?? ($subject->theory_pass_marks ?? round($tFull * .35, 2)));
            $pPass = (float) ($scheme['practical_pass'] ?? ($subject->practical_pass_marks ?? round($pFull * .40, 2)));
            $credit = (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0)) ?: ($subject->credit_hour ?? 4);

            $theory    = (float) ($mark->theory_obtained ?? ($mark->exam ?? 0));
            $practical = (float) ($mark->practical_obtained ?? ($mark->test_work ?? 0));
            $absent    = (bool) ($mark->is_absent ?? false);
            $hasMark   = $mark !== null;

            $res = $grader->gradeSubject($theory, $practical, $tFull, $pFull, (float) $credit, $absent, $tPass, $pPass, $exam->grading_system ?? null);
            $results->push($res);

            $obtained += $res['total'];
            $full     += $tFull + $pFull;
            $pass     += (int) ceil($tPass + $pPass);
            if ($hasMark || $absent) { $enteredCount++; $enteredResults->push($res); }

            $cells[] = [
                'has_mark'      => $hasMark,
                'absent'        => $absent,
                'theory'        => $theory,
                'practical'     => $practical,
                'theory_full'   => $tFull,
                'practical_full'=> $pFull,
                'theory_ok'     => $tFull <= 0 || $theory >= $tPass,
                'practical_ok'  => $pFull <= 0 || $practical >= $pPass,
                'grade'         => $res['letter_grade'],
                'passed'        => $res['passed'],
                'total'         => $res['total'],
            ];
        }

        $allEntered = $subjectCount > 0 && $enteredCount === $subjectCount;
        $gpa = $allEntered ? $grader->calculateGpa($results) : $grader->calculateGpa($enteredResults);
        $pct = $full > 0 ? (int) round($obtained * 100 / $full) : 0;

        // Row status: empty / incomplete (some subjects unmarked) / passed / not-graded.
        $status = $enteredCount === 0 ? 'empty'
            : (! $allEntered ? 'incomplete'
            : ($gpa['status'] === 'NG' ? 'ng' : 'pass'));

        if ($status === 'pass') { $passCount++; $topGpa = max($topGpa, (float) $gpa['gpa']); }
        if ($enteredCount > 0)  { $pctSum += $pct; }

        $rows[] = [
            'student'       => $student,
            'cells'         => $cells,
            'obtained'      => $obtained,
            'full'          => $full,
            'pass'          => $pass,
            'pct'           => $pct,
            'gpa'           => $gpa,
            'status'        => $status,
            'all_entered'   => $allEntered,
            'entered_count' => $enteredCount,
        ];
    }

    $graded = collect($rows)->where('entered_count', '>', 0)->count();
    $stats = [
        'students' => count($rows),
        'passed'   => $passCount,
        'failed'   => $graded - $passCount,
        'avg'      => $graded ? (int) round($pctSum / $graded) : 0,
        'top_gpa'  => $topGpa,
    ];

    return view('tenant.sms.admin.examination.grade_sheet', [
        'header_title' => 'SEE Style Grade Sheet',
        'rows'         => $rows,
        'subjectMeta'  => $subjectMeta,
        'subjectCount' => $subjectCount,
        'stats'        => $stats,
        'exam'         => $exam,
        'class'        => ClassModel::getSingle($classId),
    ]);
}

    //    submitMarksRegister
 public function submitMarksRegister(Request $request)
{
    if (empty($request->mark)) {
        return response()->json(['message' => 'No data received'], 400);
    }

    // Validate the WHOLE batch first — no partial saves, clear per-row errors.
    $errors = $this->collectMarkErrors($request->mark);
    if (! empty($errors)) {
        return response()->json([
            'message' => 'Could not save — please fix '.count($errors).' problem(s):',
            'errors'  => array_slice($errors, 0, 15),
        ], 422);
    }

    \DB::transaction(function () use ($request) {
        foreach ($request->mark as $mark) {
            $this->persistMark($mark, $request->boolean('lock_marks'));
        }
    });

    // ── Bell notification → admins ─────────────────────────────────────────
    $examName  = 'Exam'; // declare before try so pushMarksToStudents always has it
    $className = 'a class';
    try {
        $admins    = User::where('user_type', 1)->where('is_delete', 0)->get();
        $classId   = collect($request->mark)->pluck('class_id')->filter()->first();
        $examId    = collect($request->mark)->pluck('exam_id')->filter()->first();
        $className = $classId ? (\App\Models\ClassModel::find($classId)?->name ?? 'a class') : 'a class';
        $examName  = $examId  ? (\App\Models\ExamModel::find($examId)?->name ?? 'Exam')       : 'Exam';
        app(SchoolNotificationService::class)->alert(
            recipients: $admins,
            category:   'exam_result',
            title:      '📊 Marks Submitted: ' . $examName,
            body:       'Marks for ' . $className . ' entered by admin.',
            url:        route('admin.examination.marks-register', ['subdomain' => tenant('subdomain') ?? tenant('id')]),
            icon:       'bi-clipboard2-data-fill',
            tone:       'info',
        );
    } catch (\Throwable) {}

    // Push to affected students + their parents
    $this->pushMarksToStudents(
        marks:    $request->mark,
        examName: $examName ?? 'Exam',
    );

    $this->autoPublishIfPolicy($request->mark);

    return response()->json(['message' => 'NEB marks successfully validated and saved!']);
}

   // mark register Teacher
 public function marksRegisterTeacher(Request $request)
{
     
    // $teacher_id = Auth::user()->id;
    $data['getClass'] = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id);
    $data['getExam'] = ExamScheduleModel::getExamTeacher(Auth::user()->id);
    $data['getSubject'] = collect();
    $data['getStudent'] = collect();
    $data['getMarks'] = collect();
    
    if (!empty($request->get('exam_id')) && !empty($request->get('class_id'))) {

        $class_id = $request->get('class_id');
        $exam_id  = $request->get('exam_id');

        $data['getSubject'] = ExamScheduleModel::getSubject($exam_id, $class_id);
        $data['getStudent'] = User::getStudentClass($class_id);

        // fetch old marks
        $data['getMarks'] = MarksRegisterModel::getRegisterMarks($class_id, $exam_id);

    }

    // Exam mark scheme + grade scale, resolved via the schedule's real exam_id.
    $examModel = $data['getSubject']->isNotEmpty()
        ? ExamModel::getSingle((int) $data['getSubject']->first()->exam_id)
        : null;
    $data['examScheme']        = $examModel?->markScheme();
    $data['examGradeScaleId']  = $examModel?->grade_scale_id;
    $data['examGradingSystem'] = $examModel?->grading_system;
    $data['reportTemplates']   = MarksheetTemplate::orderBy('name')->get();

    $data['header_title'] = 'Marks Register';
    return view('tenant.sms.admin.examination.marks_register', $data);
}

    //    submitMarksRegister
    public function submitMarksRegisterTeacher(Request $request)
{
    if (empty($request->mark)) {
        return response()->json(['message' => 'No data received'], 400);
    }

    $teacherId = Auth::id();

    // Authorization: teacher must be assigned to every class in the batch.
    $classIds = collect($request->mark)->pluck('class_id')->filter()->unique();
    foreach ($classIds as $cid) {
        $isAssigned = \App\Models\AssignClassTeacherModel::where('teacher_id', $teacherId)
            ->where('class_id', $cid)
            ->where('is_delete', 0)
            ->where('status', 0)
            ->exists();
        if (! $isAssigned) {
            return response()->json(['message' => 'Unauthorized to submit marks for this class.'], 403);
        }
    }

    // Validate the WHOLE batch first — no partial saves, clear per-row errors.
    $errors = $this->collectMarkErrors($request->mark);
    if (! empty($errors)) {
        return response()->json([
            'message' => 'Could not save — please fix '.count($errors).' problem(s):',
            'errors'  => array_slice($errors, 0, 15),
        ], 422);
    }

    \DB::transaction(function () use ($request) {
        foreach ($request->mark as $mark) {
            $this->persistMark($mark, $request->boolean('lock_marks'));
        }
    });

    // ── Bell notification → admins (teacher submitted marks) ──────────────
    try {
        $admins      = User::where('user_type', 1)->where('is_delete', 0)->get();
        $classId     = collect($request->mark)->pluck('class_id')->filter()->first();
        $examId      = collect($request->mark)->pluck('exam_id')->filter()->first();
        $className   = $classId ? (\App\Models\ClassModel::find($classId)?->name ?? 'a class') : 'a class';
        $examName    = $examId  ? (\App\Models\ExamModel::find($examId)?->name ?? 'Exam')       : 'Exam';
        $teacherName = Auth::user()?->name ?? 'A teacher';
        app(SchoolNotificationService::class)->alert(
            recipients: $admins,
            category:   'exam_result',
            title:      '📊 Marks Submitted: ' . $examName,
            body:       $teacherName . ' submitted marks for ' . $className . '.',
            url:        route('admin.examination.marks-register', ['subdomain' => tenant('subdomain') ?? tenant('id')]),
            icon:       'bi-clipboard2-data-fill',
            tone:       'info',
        );
    } catch (\Throwable) {}

    // Push to affected students + their parents
    $this->pushMarksToStudents(
        marks:    $request->mark,
        examName: $examName ?? 'Exam',
    );

    $this->autoPublishIfPolicy($request->mark);

    return response()->json(['message' => 'NEB marks successfully validated and saved!']);
}

    // ── Marks validation + persistence ─────────────────────────────────────────

    /**
     * Validate a marks batch BEFORE saving anything. Returns human-readable
     * errors (empty = all valid). Catches non-numeric, negative, and marks that
     * exceed the component full marks — labelled per student & subject.
     */
    private function collectMarkErrors(array $marks): array
    {
        $errors = [];

        $studentNames = User::whereIn('id', collect($marks)->pluck('student_id')->filter()->unique()->values())
            ->get(['id', 'name', 'last_name'])->keyBy('id');
        $schedules = ExamScheduleModel::with('subject')
            ->whereIn('id', collect($marks)->pluck('exam_schedule_id')->filter()->unique()->values())
            ->get()->keyBy('id');

        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');

        foreach ($marks as $mark) {
            $schedule = $schedules[$mark['exam_schedule_id'] ?? null] ?? null;
            // Absent rows carry no marks; nothing to range-check.
            if (! $schedule || ! empty($mark['is_absent'])) {
                continue;
            }

            $student = $studentNames[$mark['student_id'] ?? null] ?? null;
            $who   = trim(($student->name ?? 'Student') . ' ' . ($student->last_name ?? ''));
            $subj  = $schedule->subject->name ?? 'Subject';
            $label = "{$who} — {$subj}";

            $tFull = (float) ($mark['theory_full_marks'] ?? $schedule->theory_full_marks ?? 75);
            $pFull = (float) ($mark['practical_full_marks'] ?? $schedule->practical_full_marks ?? 25);

            foreach ([['theory_obtained', 'Theory', $tFull], ['practical_obtained', 'Internal', $pFull]] as [$key, $name, $full]) {
                $raw = $mark[$key] ?? '';
                if ($raw === '' || $raw === null) {
                    continue;
                }
                if (! is_numeric($raw)) {
                    $errors[] = "{$label}: {$name} must be a number.";
                } elseif ((float) $raw < 0) {
                    $errors[] = "{$label}: {$name} cannot be negative.";
                } elseif ((float) $raw > $full) {
                    $errors[] = "{$label}: {$name} {$fmt($raw)} is above the full mark {$fmt($full)}.";
                }
            }
        }

        return $errors;
    }

    /**
     * Save/update one submitted mark row. Respects locked rows and clamps to the
     * component range (defensive — the batch is already validated upstream).
     */
    private function persistMark(array $mark, bool $lock): void
    {
        $schedule = ExamScheduleModel::getSingle($mark['exam_schedule_id'] ?? 0);
        if (! $schedule) {
            return;
        }

        $theoryFull    = (float) ($mark['theory_full_marks'] ?? $schedule->theory_full_marks ?? 75);
        $practicalFull = (float) ($mark['practical_full_marks'] ?? $schedule->practical_full_marks ?? 25);
        $theoryPass    = (float) ($mark['theory_pass_marks'] ?? $schedule->theory_pass_marks ?? round($theoryFull * 0.35, 2));
        $practicalPass = (float) ($mark['practical_pass_marks'] ?? $schedule->practical_pass_marks ?? round($practicalFull * 0.40, 2));
        $isAbsent      = ! empty($mark['is_absent']);
        $theory        = $isAbsent ? 0 : (float) ($mark['theory_obtained'] ?? $mark['exam'] ?? 0);
        $practical     = $isAbsent ? 0 : (float) ($mark['practical_obtained'] ?? 0);

        // Defensive clamp to [0, full] — batch is pre-validated, this is belt-and-braces.
        $theory    = max(0, min($theory, $theoryFull));
        $practical = max(0, min($practical, $practicalFull));

        $save = MarksRegisterModel::where('student_id', $mark['student_id'])
            ->where('exam_schedule_id', $mark['exam_schedule_id'])
            ->first();

        if (! $save) {
            $save = new MarksRegisterModel;
            $save->student_id       = $mark['student_id'];
            $save->exam_schedule_id = $mark['exam_schedule_id'];
            $save->exam_id          = $mark['exam_id'];
        }

        // Never overwrite a locked row.
        if ($save->is_locked) {
            return;
        }

        $save->class_id           = $mark['class_id'];
        $save->class_work         = 0;
        $save->home_work          = 0;
        $save->test_work          = $practical;
        $save->exam               = $theory;
        $save->theory_obtained    = $theory;
        $save->practical_obtained = $practical;
        $save->is_absent          = $isAbsent;
        $save->full_mark          = (int) ($theoryFull + $practicalFull);
        $save->passing_mark       = (int) ceil($theoryPass + $practicalPass);
        $save->created_by         = Auth::id();
        if ($lock) {
            $save->is_locked = true;
            $save->locked_by = Auth::id();
            $save->locked_at = now();
        }

        $save->save();
    }

    /**
     * Academic setting: when result_publish_policy = 'auto', submitting marks
     * publishes the exam(s) so students/parents see results immediately.
     * Default ('admin_only') leaves publishing to the admin.
     */
    private function autoPublishIfPolicy(array $marks): void
    {
        if (\App\Models\SiteSetting::get('result_publish_policy') !== 'auto') {
            return;
        }
        $examIds = collect($marks)->pluck('exam_id')->filter()->unique()->values();
        if ($examIds->isNotEmpty()) {
            ExamModel::whereIn('id', $examIds)->update(['is_publish' => 1]);
        }
    }

    // ── Push helpers ──────────────────────────────────────────────────────────

    /**
     * Multicast an FCM push to every student in the submitted marks array
     * and to each of their registered parents.
     * Non-fatal — exceptions are swallowed and logged at debug level.
     */
    private function pushMarksToStudents(array $marks, string $examName): void
    {
        if (! $this->firebase->isConfigured()) {
            return;
        }

        try {
            $studentIds = collect($marks)->pluck('student_id')->filter()->unique()->values()->all();
            if (empty($studentIds)) {
                return;
            }

            // Students' tokens
            $studentTokens = User::whereIn('id', $studentIds)
                ->where('is_delete', 0)
                ->whereNotNull('fcm_token')
                ->where('fcm_token', '!=', '')
                ->pluck('fcm_token')
                ->all();

            // Parents' tokens via pivot
            $parentTokens = User::join('student_parent', 'student_parent.parent_id', '=', 'users.id')
                ->whereIn('student_parent.student_id', $studentIds)
                ->where('users.is_delete', 0)
                ->whereNotNull('users.fcm_token')
                ->where('users.fcm_token', '!=', '')
                ->pluck('users.fcm_token')
                ->all();

            $tokens = array_values(array_unique(array_filter(array_merge($studentTokens, $parentTokens))));
            if (empty($tokens)) {
                return;
            }

            foreach (array_chunk($tokens, 500) as $chunk) {
                $this->firebase->sendMulticast(
                    tokens: $chunk,
                    title:  '📊 Marks Published: ' . $examName,
                    body:   'Your exam marks have been submitted. Tap to view your results.',
                    data:   ['type' => 'exam_result', 'deep_link' => 'shikshara://exams'],
                );
            }
        } catch (\Throwable $e) {
            Log::debug('[ExamMarks] FCM push failed (non-fatal)', ['error' => $e->getMessage()]);
        }
    }

// Student Exam Result
    public function MyExamResult()
        {
            $result = array();
            $getExam = MarksRegisterModel::getExam(Auth::user()->id);
            
            foreach($getExam as $value)
            {
                $dataE = array();
                $dataE['exam_name'] = $value->exam_name;
                
                $getExamSubject = MarksRegisterModel::getExamSubject($value->exam_id, $value->student_id);
                // dd($getExamSubject);
                $dataSubject = array();
                $totalFullMarks = 0;
                $totalObtainedMarks = 0;
                $isFailed = false; // To check overall result

                foreach($getExamSubject as $exam)
                {
                    $subjectTotal = (int)$exam['class_work'] + (int)$exam['home_work'] + (int)$exam['test_work'] + (int)$exam['exam'];
                    
                    $dataS = array();
                    $dataS['subject_name']  = $exam['subject_name'];
                    $dataS['class_work']    = $exam['class_work'];
                    $dataS['home_work']     = $exam['home_work'];
                    $dataS['test_work']     = $exam['test_work'];
                    $dataS['exam']          = $exam['exam'];
                    $dataS['total_score']   = $subjectTotal;
                    $dataS['full_mark']     = $exam['full_mark'];
                    $dataS['passing_mark']  = $exam['passing_mark'];
                    
                    // Check if student failed this specific subject
                    if($subjectTotal < $exam['passing_mark']) {
                        $isFailed = true;
                    }

                    $totalFullMarks += (int)$exam['full_mark'];
                    $totalObtainedMarks += $subjectTotal;

                    $dataSubject[] = $dataS;
                }

                $dataE['subject'] = $dataSubject;
                $dataE['total_full_marks'] = $totalFullMarks;
                $dataE['total_obtained_marks'] = $totalObtainedMarks;
                
                // Calculate Percentage
                $dataE['percentage'] = ($totalFullMarks > 0) ? ($totalObtainedMarks / $totalFullMarks) * 100 : 0;
                
                // Final Result Logic
                $dataE['final_result'] = ($isFailed) ? 'Fail' : 'Pass';

                $result[] = $dataE;
            }

            $data['getRecord'] = $result;
            $data['header_title'] = 'My Exam Result';
            return view('tenant.sms.student.my_exam_result', $data);
        }

        // Parent Side to show result 
    public function ParentExamResult($student_id)
        {
            $data['getStudent'] = User::getSingle($student_id);
            $result = array();
            $getExam = MarksRegisterModel::getExam($student_id);
            
            foreach($getExam as $value)
            {
                $dataE = array();
                $dataE['exam_name'] = $value->exam_name;
                
                $getExamSubject = MarksRegisterModel::getExamSubject($value->exam_id, $value->student_id);
                // dd($getExamSubject);
                $dataSubject = array();
                $totalFullMarks = 0;
                $totalObtainedMarks = 0;
                $isFailed = false; // To check overall result

                foreach($getExamSubject as $exam)
                {
                    $subjectTotal = (int)$exam['class_work'] + (int)$exam['home_work'] + (int)$exam['test_work'] + (int)$exam['exam'];
                    
                    $dataS = array();
                    $dataS['subject_name']  = $exam['subject_name'];
                    $dataS['class_work']    = $exam['class_work'];
                    $dataS['home_work']     = $exam['home_work'];
                    $dataS['test_work']     = $exam['test_work'];
                    $dataS['exam']          = $exam['exam'];
                    $dataS['total_score']   = $subjectTotal;
                    $dataS['full_mark']     = $exam['full_mark'];
                    $dataS['passing_mark']  = $exam['passing_mark'];
                    
                    // Check if student failed this specific subject
                    if($subjectTotal < $exam['passing_mark']) {
                        $isFailed = true;
                    }

                    $totalFullMarks += (int)$exam['full_mark'];
                    $totalObtainedMarks += $subjectTotal;

                    $dataSubject[] = $dataS;
                }

                $dataE['subject'] = $dataSubject;
                $dataE['total_full_marks'] = $totalFullMarks;
                $dataE['total_obtained_marks'] = $totalObtainedMarks;
                
                // Calculate Percentage
                $dataE['percentage'] = ($totalFullMarks > 0) ? ($totalObtainedMarks / $totalFullMarks) * 100 : 0;
                
                // Final Result Logic
                $dataE['final_result'] = ($isFailed) ? 'Fail' : 'Pass';

                $result[] = $dataE;
            }

            $data['getRecord'] = $result;
            $data['header_title'] = 'My Exam Result';
            return view('tenant.sms.parent.my_exam_result', $data);
        }

        // Marks Grade
        // list
        public function marks_grade_list(Request $request)
        {
            $scales = GradeScale::orderByDesc('is_default')->orderBy('name')->get();
            if ($scales->isEmpty()) {
                // First visit — create a default scale so the page always has one.
                $scales = collect([GradeScale::ensureDefault()]);
            }

            $current = $request->filled('scale_id') ? $scales->firstWhere('id', (int) $request->scale_id) : null;
            $current = $current ?: $scales->firstWhere('is_default', true) ?: $scales->first();

            $data['scales']       = $scales;
            $data['currentScale'] = $current;
            $data['getRecord']    = MarksGradeModel::getRecord($current?->id);
            $data['header_title'] = 'Marks Grade';
            return view('tenant.sms.admin.examination.marks_grade.list', $data);
        }
        // add marks
        public function marks_grade_add(Request $request)
        {
            $data['currentScale'] = $request->filled('scale_id')
                ? GradeScale::find((int) $request->scale_id)
                : GradeScale::defaultScale();
            $data['header_title'] = ' Add New Marks Grade';
            return view('tenant.sms.admin.examination.marks_grade.add', $data);
        }
        // insert marks to database
        public function marks_grade_insert(Request $request)
        {
            $data = $request->validate([
                'grade_scale_id' => ['nullable', 'integer'],
                'name' => ['required', 'string', 'max:20'],
                'grade_point' => ['required', 'numeric', 'min:0', 'max:4'],
                'percent_from' => ['required', 'numeric', 'min:0', 'max:100'],
                'percent_to' => ['required', 'numeric', 'min:0', 'max:100', 'gte:percent_from'],
                'remarks' => ['nullable', 'string', 'max:120'],
            ]);

            $scaleId = $this->resolveScaleId($request->input('grade_scale_id'));
            $data['grade_scale_id'] = $scaleId;

            MarksGradeModel::create($data + ['created_by' => Auth::id()]);
            return redirect($this->scaleListUrl($scaleId))->with('success','New Grade Successfully Created');
         }
        //  edit marks
        public function marks_grade_edit($id)
        {
            $data['getRecord'] = MarksGradeModel::getSingle($id);

            $data['header_title'] = ' Edit  Marks Grade';
            return view('tenant.sms.admin.examination.marks_grade.edit', $data);
        }
        // update
        public function marks_grade_update($id, Request $request){

        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'grade_point' => ['required', 'numeric', 'min:0', 'max:4'],
            'percent_from' => ['required', 'numeric', 'min:0', 'max:100'],
            'percent_to' => ['required', 'numeric', 'min:0', 'max:100', 'gte:percent_from'],
            'remarks' => ['nullable', 'string', 'max:120'],
        ]);

        $grade = MarksGradeModel::getSingle($id);
        $grade->update($data);
            return redirect($this->scaleListUrl($grade->grade_scale_id))->with('success','Marks Grade Successfully updated');

    }
    public function marks_grade_delete($id){
        $mark =  MarksGradeModel::getSingle($id);
        $scaleId = $mark->grade_scale_id;
        $mark->delete();
        return redirect($this->scaleListUrl($scaleId))->with('success','Marks Grade Successfully deleted');
    }

    // ── Grade scale (set) management ───────────────────────────────────────────

    public function grade_scale_store(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:100']]);
        $scale = GradeScale::create([
            'name'       => trim($request->name),
            'is_default' => GradeScale::count() === 0,   // first scale becomes default
            'created_by' => Auth::id(),
        ]);
        return redirect($this->scaleListUrl($scale->id))->with('success', 'Grade scale "'.$scale->name.'" created.');
    }

    public function grade_scale_default($id)
    {
        $scale = GradeScale::findOrFail($id);
        $scale->makeDefault();
        return redirect($this->scaleListUrl($scale->id))->with('success', '"'.$scale->name.'" is now the default grade scale.');
    }

    public function grade_scale_delete($id)
    {
        $scale = GradeScale::findOrFail($id);
        if ($scale->is_default) {
            return redirect($this->scaleListUrl($scale->id))
                ->with('error', 'Cannot delete the default scale — set another scale as default first.');
        }
        // Exams on this scale fall back to the tenant default; remove this scale's bands.
        ExamModel::where('grade_scale_id', $scale->id)->update(['grade_scale_id' => null]);
        MarksGradeModel::where('grade_scale_id', $scale->id)->delete();
        $name = $scale->name;
        $scale->delete();
        return redirect($this->scaleListUrl())->with('success', 'Grade scale "'.$name.'" deleted.');
    }

    /** Resolve a usable scale id — the given one if valid, else the tenant default. */
    private function resolveScaleId($scaleId): int
    {
        if ($scaleId && ($scale = GradeScale::find((int) $scaleId))) {
            return $scale->id;
        }
        return GradeScale::ensureDefault()->id;
    }

    /** Marks-grade list URL, optionally pinned to a scale tab. */
    private function scaleListUrl(?int $scaleId = null): string
    {
        return url('admin/examination/marks_grade/list').($scaleId ? '?scale_id='.$scaleId : '');
    }

    /**
     * One-click import of the standard NEB letter-grade scale used across Nepal.
     * Idempotent by grade name — existing bands are kept, only missing ones added.
     * Schools can then edit / delete / extend freely.
     */
    public function marks_grade_import_neb(Request $request)
    {
        // Standard NEB 7-band letter grading. Below 35% is "Not Graded" (NG),
        // handled automatically by GradingService — never seed an NG band at 0,
        // or the fail threshold (lowest band) would drop to 0.
        $bands = [
            ['name' => 'A+', 'grade_point' => 4.0, 'percent_from' => 90,  'percent_to' => 100,   'remarks' => 'Outstanding'],
            ['name' => 'A',  'grade_point' => 3.6, 'percent_from' => 80,  'percent_to' => 89.99, 'remarks' => 'Excellent'],
            ['name' => 'B+', 'grade_point' => 3.2, 'percent_from' => 70,  'percent_to' => 79.99, 'remarks' => 'Very Good'],
            ['name' => 'B',  'grade_point' => 2.8, 'percent_from' => 60,  'percent_to' => 69.99, 'remarks' => 'Good'],
            ['name' => 'C+', 'grade_point' => 2.4, 'percent_from' => 50,  'percent_to' => 59.99, 'remarks' => 'Satisfactory'],
            ['name' => 'C',  'grade_point' => 2.0, 'percent_from' => 40,  'percent_to' => 49.99, 'remarks' => 'Acceptable'],
            ['name' => 'D',  'grade_point' => 1.6, 'percent_from' => 35,  'percent_to' => 39.99, 'remarks' => 'Basic'],
        ];

        $scaleId = $this->resolveScaleId($request->input('scale_id'));
        $existing = MarksGradeModel::where('grade_scale_id', $scaleId)
            ->pluck('name')->map(fn ($n) => strtoupper(trim((string) $n)))->all();

        $created = 0;
        foreach ($bands as $band) {
            if (in_array(strtoupper($band['name']), $existing, true)) {
                continue;
            }
            MarksGradeModel::create($band + ['grade_scale_id' => $scaleId, 'created_by' => Auth::id()]);
            $created++;
        }

        return redirect($this->scaleListUrl($scaleId))->with(
            $created ? 'success' : 'warning',
            $created
                ? "Imported {$created} NEB grade band(s). You can now edit, delete, or add your own."
                : 'All NEB grade bands already exist in this scale — nothing to import.'
        );
    }

    /** GET: HE exam schedule form — select exam + program level + batch → shows subjects */
    public function heExamSchedule(Request $request)
    {
        $heEnabled = tenant()->hasFeature('higher_education');
        if (!$heEnabled) abort(403);

        $data['heEnabled'] = $heEnabled;
        $data['programs']  = HEProgram::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $data['getHalls']  = \Illuminate\Support\Facades\Schema::hasTable('exam_halls') ? \App\Models\ExamHall::orderBy('hall_no')->get() : collect();

        $data['getExam'] = ExamModel::where('is_delete', 0)
            ->where('exam_category', '!=', 'combined')
            ->where(fn ($q) => $q->where('scope_type', 'higher_ed')->orWhere('scope_type', 'both'))
            ->orderBy('name')
            ->get();

        $data['levels'] = $request->filled('program_id')
            ? ProgramLevel::where('program_id', $request->program_id)->where('status', 1)->orderBy('level_number')->get()
            : collect();

        $data['batches'] = $request->filled('program_id')
            ? HEBatch::where('program_id', $request->program_id)->orderByDesc('start_year')->get()
            : collect();

        $result = [];

        if ($request->filled('exam_id') && $request->filled('level_id')) {
            $levelId = (int) $request->level_id;
            $examId  = (int) $request->exam_id;
            $batchId = $request->filled('batch_id') ? (int) $request->batch_id : null;

            $subjects = Subject::where('program_level_id', $levelId)
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get();

            foreach ($subjects as $subject) {
                $schedule = ExamScheduleModel::where('exam_id', $examId)
                    ->where('program_level_id', $levelId)
                    ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
                    ->where('subject_id', $subject->id)
                    ->first();

                $result[] = [
                    'subject_id'           => $subject->id,
                    'subject_name'         => $subject->name,
                    'subject_type'         => $subject->subject_type ?? 'core',
                    'credit_hour'          => $subject->credit_hour ?? 3,
                    'id'                   => $schedule?->id,
                    'exam_date'            => $schedule?->exam_date ?? '',
                    'start_time'           => $schedule?->start_time ?? '',
                    'end_time'             => $schedule?->end_time ?? '',
                    'room_number'          => $schedule?->room_number ?? '',
                    'theory_full_marks'    => $schedule?->theory_full_marks ?? ($subject->theory_full_marks ?? 60),
                    'theory_pass_marks'    => $schedule?->theory_pass_marks ?? ($subject->theory_pass_marks ?? 24),
                    'practical_full_marks' => $schedule?->practical_full_marks ?? ($subject->practical_full_marks ?? 40),
                    'practical_pass_marks' => $schedule?->practical_pass_marks ?? ($subject->practical_pass_marks ?? 16),
                    'full_mark'            => $schedule?->full_mark ?? (($subject->theory_full_marks ?? 60) + ($subject->practical_full_marks ?? 40)),
                ];
            }
        }

        $data['getRecord']    = $result;
        $data['header_title'] = 'HE Exam Schedule';
        return view('tenant.sms.admin.examination.he_exam_schedule', $data);
    }

    /** POST: save HE exam schedule */
    public function heExamScheduleInsert(Request $request)
    {
        $heEnabled = tenant()->hasFeature('higher_education');
        if (!$heEnabled) abort(403);

        $examId    = (int) $request->exam_id;
        $levelId   = (int) $request->level_id;
        $batchId   = $request->filled('batch_id') ? (int) $request->batch_id : null;
        $submitted = [];

        if (!empty($request->schedule)) {
            foreach ($request->schedule as $row) {
                if (empty($row['subject_id']) || empty($row['exam_date'])) continue;

                $theoryPass    = (float) ($row['theory_pass_marks']    ?? round((float) ($row['theory_full_marks'] ?? 60) * 0.40, 2));
                $practicalPass = (float) ($row['practical_pass_marks'] ?? round((float) ($row['practical_full_marks'] ?? 40) * 0.40, 2));
                $submitted[]   = (int) $row['subject_id'];

                ExamScheduleModel::updateOrCreate(
                    [
                        'exam_id'          => $examId,
                        'program_level_id' => $levelId,
                        'batch_id'         => $batchId,
                        'subject_id'       => (int) $row['subject_id'],
                    ],
                    [
                        'class_id'             => null,
                        'section_id'           => null,
                        'exam_date'            => $row['exam_date'],
                        'start_time'           => $row['start_time'] ?? null,
                        'end_time'             => $row['end_time'] ?? null,
                        'room_number'          => $row['room_number'] ?? '',
                        'theory_full_marks'    => (float) ($row['theory_full_marks'] ?? 60),
                        'theory_pass_marks'    => $theoryPass,
                        'practical_full_marks' => (float) ($row['practical_full_marks'] ?? 40),
                        'practical_pass_marks' => $practicalPass,
                        'full_mark'            => (int) ($row['theory_full_marks'] ?? 60) + (int) ($row['practical_full_marks'] ?? 40),
                        'passing_mark'         => (int) ceil($theoryPass + $practicalPass),
                        'created_by'           => Auth::id(),
                    ]
                );
            }
        }

        // Clean up deselected subjects
        ExamScheduleModel::where('exam_id', $examId)
            ->where('program_level_id', $levelId)
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
            ->when(!empty($submitted), fn ($q) => $q->whereNotIn('subject_id', $submitted))
            ->delete();

        return redirect()->back()->with('success', 'HE Exam Schedule saved successfully.');
    }

}
