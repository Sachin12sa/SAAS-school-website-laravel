<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsPageSection;
use App\Models\ClassModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\MarksRegisterModel;
use App\Models\PageHero;
use App\Models\CertificateTemplate;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\WebsiteTemplate;
use Illuminate\Http\Request;

class StudentPortalController extends Controller
{
    // ── Admit Card ────────────────────────────────────────────────────────────

    public function admitCard(Request $request)
    {
        $this->abortIfDisabled('show_admit_card');
        $sections = CmsPageSection::forPage(tenant('id'), 'admit-card');
        $hero = PageHero::forPage('admit-card');
        $classes  = ClassModel::where('tenant_id', tenant('id'))->where('status', 1)->where('is_delete', 0)->orderBy('name')->get();
        $student  = null;
        $schedule = collect();
        $exam     = null;

        if ($request->filled('roll_number') && $request->filled('class_id')) {
            $student = User::where('user_type', 3)
                ->where('tenant_id', tenant('id'))
                ->where(function ($q) use ($request) {
                    $q->where('roll_number', $request->roll_number)
                      ->orWhere('admission_number', $request->roll_number);
                })
                ->where('class_id', $request->class_id)
                ->where('is_delete', 0)
                ->with(['myClass', 'mySection'])
                ->first();

            if ($student && $request->filled('exam_id')) {
                $exam = ExamModel::find($request->exam_id);
                $schedule = ExamScheduleModel::select(
                        'exam_schedules.*',
                        'subjects.name as subject_name'
                    )
                    ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
                    ->where('exam_schedules.exam_id', $request->exam_id)
                    ->where('exam_schedules.class_id', $student->class_id)
                    ->orderBy('exam_schedules.exam_date')
                    ->get();
            }
        }

        $exams = $student
            ? ExamScheduleModel::getExam($student->class_id)
            : collect();

        return view(WebsiteTemplate::view('student-portal.admit-card'), compact(
            'sections', 'hero', 'classes', 'student', 'schedule', 'exam', 'exams'
        ));
    }

    // ── Exam Results ─────────────────────────────────────────────────────────

    public function examResults(Request $request)
    {
        $this->abortIfDisabled('show_exam_results');
        $sections = CmsPageSection::forPage(tenant('id'), 'exam-results');
        $hero = PageHero::forPage('exam-results');
        $classes  = ClassModel::where('tenant_id', tenant('id'))->where('status', 1)->where('is_delete', 0)->orderBy('name')->get();
        $student  = null;
        $results  = collect();
        $subjects = collect();
        $exam     = null;

        if ($request->filled('roll_number') && $request->filled('class_id')) {
            $student = User::where('user_type', 3)
                ->where('tenant_id', tenant('id'))
                ->where(function ($q) use ($request) {
                    $q->where('roll_number', $request->roll_number)
                      ->orWhere('admission_number', $request->roll_number);
                })
                ->where('class_id', $request->class_id)
                ->where('is_delete', 0)
                ->with(['myClass', 'mySection'])
                ->first();

            // Respect the per-student result visibility toggle from the admin list.
            if ($student && (int) ($student->result_status ?? 1) === 0) {
                $student = null;
            }

            if ($student) {
                $results = MarksRegisterModel::getExam($student->id);

                if ($request->filled('exam_id')) {
                    $exam     = ExamModel::find($request->exam_id);
                    $subjects = MarksRegisterModel::getExamSubject($request->exam_id, $student->id);
                }
            }
        }

        return view(WebsiteTemplate::view('student-portal.exam-results'), compact(
            'sections', 'hero', 'classes', 'student', 'results', 'subjects', 'exam'
        ));
    }

    // ── Certificates ─────────────────────────────────────────────────────────

    public function certificates(Request $request)
    {
        $this->abortIfDisabled('show_certificates');
        $sections   = CmsPageSection::forPage(tenant('id'), 'certificates');
        $hero       = PageHero::forPage('certificates');
        $templates  = CertificateTemplate::getActive('student');
        $student    = null;

        if ($request->filled('roll_number') || $request->filled('admission_number')) {
            $query = User::where('user_type', 3)
                ->where('tenant_id', tenant('id'))
                ->where('is_delete', 0)
                ->with(['myClass', 'mySection']);

            if ($request->filled('roll_number')) {
                $query->where('roll_number', $request->roll_number);
            }
            if ($request->filled('admission_number')) {
                $query->where('admission_number', $request->admission_number);
            }

            $student = $query->first();
        }

        return view(WebsiteTemplate::view('student-portal.certificates'), compact(
            'sections', 'hero', 'templates', 'student'
        ));
    }

    private function abortIfDisabled(string $settingKey): void
    {
        abort_if(SiteSetting::get($settingKey, 'enabled') === 'disabled', 404);
    }
}
