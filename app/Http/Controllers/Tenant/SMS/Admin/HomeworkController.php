<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssignClassTeacherModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\HomeworkModel;
use App\Models\HomeworkSubmitModel;
use App\Models\Subject;
use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HomeworkController extends Controller
{
    public function __construct(private readonly FirebaseService $firebase) {}

    public function homeworkReport(Request $request)
    {
        $data['getRecord'] = HomeworkSubmitModel::getHomeworkReport([
            'student_name'        => $request->student_name,
            'class_id'            => $request->class_id,
            'subject_name'        => $request->subject_name,
            'from_homework_date'  => $request->from_homework_date,
            'from_submission_date'=> $request->from_submission_date,
        ]);
        $data['getClass']     = ClassModel::get();
        $data['header_title'] = 'Home Work Report';
        return view('tenant.sms.admin.homework.report', $data);
    }
    public function homework(Request $request)
    {
        $heEnabled = tenant()->hasFeature('higher_education');
        $data['getRecord'] = HomeworkModel::getRecord([
            'he_mode'         => $request->he_mode,
            'class_name'      => $request->class_name,
            'program_name'    => $request->program_name,
            'batch_name'      => $request->batch_name,
            'subject_name'    => $request->subject_name,
            'homework_date'   => $request->homework_date,
            'submission_date' => $request->submission_date,
        ]);
        $data['heEnabled']    = $heEnabled;
        $data['hePrograms']   = $heEnabled ? HEProgram::getActive() : collect();
        $data['header_title'] = 'Home Work';
        return view('tenant.sms.admin.homework.list', $data);
    }
    public function add() {
        $heEnabled = tenant()->hasFeature('higher_education');
        $data['getClass']     = ClassModel::getClass();
        $data['programs']     = $heEnabled ? HEProgram::getActive() : collect();
        $data['header_title'] = 'Add New Home Work';
        return view('tenant.sms.admin.homework.add', $data);
    }

 public function ajax_get_subject(Request $request)
{
    $class_id = trim($request->class_id);
    $section_id = trim($request->section_id ?? '');

    // Determine section IDs array
    $section_ids = [];
    if ($section_id && $section_id !== '0' && $section_id !== 'all') {
        $section_ids = [$section_id]; // single section
    } else {
        // Get all sections of the class
        $section_ids = ClassSectionModel::where('class_id', $class_id)
                        ->pluck('id')
                        ->toArray();
    }

    // Get subjects that exist in ALL of the selected sections
    $getSubject = ClassSubjectModel::select(
                    'class_subjects.subject_id',
                    'subjects.name as subject_name'
                )
                ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
                ->where('class_subjects.class_id', $class_id)
                ->whereIn('class_subjects.section_id', $section_ids)
                ->where('class_subjects.is_delete', 0)
                ->where('class_subjects.status', 0)
                ->groupBy('class_subjects.subject_id', 'subjects.name')
                ->havingRaw('COUNT(DISTINCT class_subjects.section_id) = ?', [count($section_ids)])
                ->get();

    $html = '<option value="">— Select Subject —</option>';
    foreach ($getSubject as $value) {
        $html .= '<option value="' . $value->subject_id . '">'
               . htmlspecialchars($value->subject_name) . '</option>';
    }

    return response()->json(['subject_html' => $html]);
}

  public function insert(Request $request)
{
    $isHE = $request->input('he_mode') === 'higher_ed';
    $request->validate([
        'class_id'        => $isHE ? 'nullable|integer' : 'required|integer',
        'subject_id'      => 'required|integer',
        'homework_date'   => 'required|date',
        'submission_date' => 'required|date',
        'message'         => 'required',
        // Audit Q4 FIX: MIME validation — was only checking extension, not actual content type
        // Restricts to safe document/image types — blocks PHP, shell scripts, executables
        'document_file'   => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip',
    ]);

    // Handle file upload once
    $filename = null;
    if ($request->hasFile('document_file')) {
        $file = $request->file('document_file');
        // Audit Q5 FIX: use Laravel Storage disk instead of public/upload/homework/
        // Files in public/ are directly web-served; Storage::disk('public') uses proper paths
        $filename = $file->store('tenant/' . tenant('id') . '/homework', 'public');
    }

    if ($isHE) {
        // Higher Education: one record for program+batch+level
        $this->saveHomework($request, null, $filename, true);
    } else {
        $sectionIds   = json_decode($request->section_ids ?? '[]', true);
        $isAllSection = empty($sectionIds) || in_array('all', $sectionIds);

        if ($isAllSection) {
            $this->saveHomework($request, null, $filename);
        } else {
            foreach ($sectionIds as $secId) {
                $this->saveHomework($request, (int)$secId, $filename);
            }
        }
    }

    // Push to students (+ parents) in the assigned class/section(s)
    if (! $isHE && $request->input('class_id')) {
        $subjectName = Subject::find($request->subject_id)?->name ?? 'Subject';
        if ($isAllSection) {
            $this->pushHomeworkNotification(
                classId:     (int) $request->class_id,
                sectionId:   null,
                subjectName: $subjectName,
                subDate:     $request->submission_date,
            );
        } else {
            foreach ($sectionIds as $secId) {
                $this->pushHomeworkNotification(
                    classId:     (int) $request->class_id,
                    sectionId:   (int) $secId,
                    subjectName: $subjectName,
                    subDate:     $request->submission_date,
                );
            }
        }
    }

    return redirect('admin/homework/homework')
        ->with('success', 'Homework successfully assigned');
}

private function saveHomework(Request $request, $sectionId, $filename, bool $isHE = false)
{
    $homework                  = new HomeworkModel;
    $homework->subject_id      = $request->subject_id;
    $homework->homework_date   = $request->homework_date;
    $homework->submission_date = $request->submission_date;
    $homework->description     = trim($request->message);
    $homework->created_by      = Auth::user()->id;
    $homework->document_file   = $filename;

    if ($isHE) {
        $homework->he_program_id = $request->program_id ?: null;
        $homework->he_batch_id   = $request->batch_id ?: null;
        $homework->he_level_id   = $request->level_id ?: null;
    } else {
        $homework->class_id   = $request->class_id;
        $homework->section_id = $sectionId;
    }

    $homework->save();
}

   public function edit($id)
{
    $getRecord = HomeworkModel::getSingle($id);
    if (empty($getRecord)) abort(404);

    $data['getRecord']  = $getRecord;
    $data['getClass']   = ClassModel::getClass();
    $data['getSections'] = ClassSectionModel::getSectionsByClass($getRecord->class_id);
    $data['getSubject'] = ClassSubjectModel::mySubject($getRecord->class_id);
    $data['header_title'] = 'Edit Homework';

    return view('tenant.sms.admin.homework.edit', $data);
}

public function update(Request $request, $id) 
    {
        $homework = HomeworkModel::getSingle($id);
        $homework->class_id = trim($request->class_id);
        $homework->subject_id = trim($request->subject_id);
        $homework->homework_date = trim($request->homework_date);
        $homework->submission_date = trim($request->submission_date);
        $homework->description = trim($request->message);

        if (!empty($request->file('document_file'))) {
            // Audit Q5 FIX: delete old file using Storage and store new using Storage
            if (!empty($homework->document_file)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($homework->document_file);
            }
            // Audit Q4 FIX: validate MIME type before storing
            $request->validate(['document_file' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip']);
            $homework->document_file = $request->file('document_file')
                ->store('tenant/' . tenant('id') . '/homework', 'public');
        }

        $homework->save();
        return redirect('admin/homework/homework')->with('success', "Homework successfully updated");
    }
    public function delete($id)
        {
            $homework = HomeworkModel::getSingle($id);

            if (!empty($homework)) {
                // Audit Q5 FIX: use Storage::delete instead of unlink()
                if (!empty($homework->document_file)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($homework->document_file);
                }
                $homework->is_delete = 1;
                $homework->save();

                return redirect()->back()->with('success', "Homework successfully deleted");
            } else {
                abort(404);
            }
        }
        public function submitted(Request $request, $homework_id)
        {
            $homework = HomeworkModel::getSingle($homework_id);
            if(!empty($homework))
                {
                    $data['homework_id'] = $homework_id;
                    $data['getRecord'] = HomeworkSubmitModel::getRecord($homework_id, [
                        'student_name'    => $request->student_name,
                        'submission_date' => $request->submission_date,
                    ]);
                    $data['header_title']= 'Submitted Work';
                    return view('tenant.sms.admin.homework.submitted',$data);
                }
                else{

                }
        }

        // teacher side 
 
        
     public function HomeworkTeacher(Request $request) {
        $class_ids = array();
        $getClass = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id); 
        foreach($getClass as $class) {
            $class_ids[] = $class->class_id;
        }
        // Pass class IDs to the Model to filter results
        $data['getRecord'] = HomeworkModel::getRecordTeacher($class_ids, [
                'class_name' => $request->class_name,
                'subject_name' => $request->subject_name,
                'homework_date' => $request->homework_date,
                'submission_date' => $request->submission_date,
            ]);
        $data['getClass'] = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id);
        
        $data['header_title'] = 'Homework';
        return view('tenant.sms.admin.homework.list', $data);
    }
      public function getSections(Request $request)
{
    $sections = ClassSectionModel::getSectionsByClass($request->class_id);
    $html     = '<option value="">— Select Section —</option>';
    foreach ($sections as $sec) {
        $html .= '<option value="' . $sec->id . '">Section ' . $sec->name . '</option>';
    }
    return response()->json([
        'section_html' => $html,
        'sections'     => $sections,   // ← add this so JS knows if empty
    ]);
}
    public function addTeacher() {
        $data['getClass'] = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id);
        $data['header_title'] = 'Add New Home Work';
        return view('tenant.sms.admin.homework.add', $data);
    }
     public function insertTeacher(Request $request) 
        {
        $homework = new HomeworkModel;
        $homework->class_id = trim($request->class_id);
        $homework->subject_id = trim($request->subject_id);
        $homework->homework_date = trim($request->homework_date);
        $homework->submission_date = trim($request->submission_date);
        $homework->description = trim($request->message);
        $homework->created_by = Auth::user()->id;

        if (!empty($request->file('document_file'))) {
            // Audit Q4+Q5 FIX: MIME validation + use Storage disk
            $request->validate(['document_file' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip']);
            $homework->document_file = $request->file('document_file')
                ->store('tenant/' . tenant('id') . '/homework', 'public');
        }

        $homework->save();

        // Push to students + parents for this class
        $subjectName = Subject::find($request->subject_id)?->name ?? 'Subject';
        $this->pushHomeworkNotification(
            classId:     (int) $request->class_id,
            sectionId:   null,
            subjectName: $subjectName,
            subDate:     $request->submission_date,
        );

        return redirect('teacher/homework/homework')->with('success', "Homework successfully created");
    }
    public function editTeacher($id) 
        {
        $getRecord = HomeworkModel::getSingle($id);
        if (!empty($getRecord)) {
            $data['getRecord'] = $getRecord;
            $data['getClass'] = ClassModel::getClass();
            $data['getSections'] = ClassSectionModel::getSectionsByClass($getRecord->class_id);
            $data['getSubject'] = ClassSubjectModel::mySubject($getRecord->class_id);
            
            $data['header_title'] = 'Edit Home Work';
            return view('tenant.sms.admin.homework.edit', $data);
        } else {
            abort(404);
        }
    }

    public function updateTeacher(Request $request, $id) 
    {
        $homework = HomeworkModel::getSingle($id);
        $homework->class_id = trim($request->class_id);
        $homework->subject_id = trim($request->subject_id);
        $homework->homework_date = trim($request->homework_date);
        $homework->submission_date = trim($request->submission_date);
        $homework->description = trim($request->message);

        if (!empty($request->file('document_file'))) {
            // Audit Q4+Q5 FIX: MIME validation + Storage disk
            $request->validate(['document_file' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip']);
            if (!empty($homework->document_file)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($homework->document_file);
            }
            $homework->document_file = $request->file('document_file')
                ->store('tenant/' . tenant('id') . '/homework', 'public');
        }

        $homework->save();
        return redirect('teacher/homework/homework')->with('success', "Homework successfully updated");
    }
        public function deleteTeacher($id)
        {
            $homework = HomeworkModel::getSingle($id);

            if (!empty($homework)) {
                // Audit Q5 FIX
                if (!empty($homework->document_file)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($homework->document_file);
                }
                $homework->is_delete = 1;
                $homework->save();

                return redirect()->back()->with('success', "Homework successfully deleted");
            } else {
                abort(404);
            }
        }
    public function homeworkReportTeacher(Request $request)
    {
        $class_ids = [];
        $getClass  = AssignClassTeacherModel::getMyClassSubjectGroup(Auth::user()->id);
        foreach ($getClass as $class) {
            $class_ids[] = $class->class_id;
        }
        $data['getClass']     = $getClass;
        $data['getRecord']    = HomeworkSubmitModel::getHomeworkReportTeacher($class_ids, [
            'created_by_name' => $request->created_by_name,
            'submission_date' => $request->submission_date,
        ]);
        $data['header_title'] = 'Home Work Report';
        return view('tenant.sms.admin.homework.submitted', $data);
    }
    // Student side
    public function homeworkStudent(Request $request)
    {
        $data['getRecord'] = HomeworkModel::getRecordStudent(Auth::user()->class_id, Auth::user()->id, [
            'subject_name'    => $request->subject_name,
            'homework_date'   => $request->homework_date,
            'submission_date' => $request->submission_date,
        ]);
        $data['header_title'] = 'My Home Work';
        return view('tenant.sms.student.homework.list', $data);
    }
        public function submitHomework($homework_id)
    {
       $data['getRecord'] = HomeworkModel::getSingle($homework_id);
        $data['header_title']= 'Submit Home Work';
        return view('tenant.sms.student.homework.submit',$data);
    }
 public function submitHomeworkInsert(Request $request, $homework_id) 
        {
            // 1. Fetch the original homework details first
            $getHomework = HomeworkModel::getSingle($homework_id);
            
            // Check if homework exists to avoid errors
            if (empty($getHomework)) {
                abort(404);
            }

            $homework = new HomeworkSubmitModel;
            $homework->homework_id = $homework_id;
            $homework->student_id = Auth::user()->id;
            $homework->description = trim($request->message);

            if (!empty($request->file('document_file'))) {
                // Security Check: Validate MIME types to prevent RCE
                $request->validate([
                    'document_file' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip'
                ]);

                $file = $request->file('document_file');
                $ext = $file->getClientOriginalExtension();
                
                // 2. Use the data from the original homework record for the filename
                // This prevents the "null" error because $getHomework already contains these names
                $className = $getHomework->class_name; 
                $subjectName = $getHomework->subject_name;
                
                $filename = Str::slug($subjectName).'-'.Str::slug($className).'-'.date('d-m-Y').'-'.Str::random(5).'.'.$ext;
                
                // 3. Move file to a specific 'submission' folder (Optional but recommended)
                $file->move('upload/homework/', $filename);
                $homework->document_file = $filename;
            }

            $homework->save();
            return redirect('student/my_homework')->with('success', "Homework successfully Submitted");
        }

        public function submittedHomeworkStudent(Request $request)
        {
            $data['getRecord'] = HomeworkSubmitModel::getRecordStudent(Auth::user()->id, [
                'subject_name'        => $request->subject_name,
                'from_homework_date'  => $request->from_homework_date,
                'from_submission_date'=> $request->from_submission_date,
            ]);
            $data['header_title'] = 'My Submitted Home Work';
            return view('tenant.sms.student.homework.submitted_list', $data);
        }

      
        public function editHomework($homework_id)
    {
        $data['getHomework'] = HomeworkModel::getSingle($homework_id);
        // Fetch the student's current submission to show previous description/file
        $data['getSubmission'] = HomeworkSubmitModel::where('homework_id', $homework_id)
                                                    ->where('student_id', Auth::user()->id)
                                                    ->first();
        
        $data['header_title'] = 'Edit Submitted Home Work';
        return view('tenant.sms.student.homework.edit_submit', $data);
    }
public function submit_homework_insert(Request $request, $homework_id)
    {
        $getHomework = HomeworkModel::getSingle($homework_id);
        if (empty($getHomework)) {
            abort(404);
        }

        // 1. Deadline Check: Security guard to prevent post-deadline hacking
        $deadline = Carbon::parse($getHomework->submission_date)->endOfDay();
        if (Carbon::now()->gt($deadline)) {
            return redirect()->back()->with('error', "The deadline has passed. You can no longer modify this submission.");
        }

        // 2. Find existing submission (Update) or create new one (Insert)
        $homework = HomeworkSubmitModel::where('homework_id', $homework_id)
                                        ->where('student_id', Auth::user()->id)
                                        ->first();
        
        if (empty($homework)) {
            $homework = new HomeworkSubmitModel;
            $homework->homework_id = $homework_id;
            $homework->student_id = Auth::user()->id;
        }

        $homework->description = trim($request->message);

        // 3. File Handling
        if (!empty($request->file('document_file'))) {
            // Security Check: Validate MIME types to prevent RCE
            $request->validate([
                'document_file' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip'
            ]);

            // Cleanup: Delete old file if it exists to save server space
            if (!empty($homework->document_file) && file_exists('upload/homework/'.$homework->document_file)) {
                unlink('upload/homework/'.$homework->document_file);
            }

            $file = $request->file('document_file');
            $ext = $file->getClientOriginalExtension();
            
            // Generate a clean, descriptive filename
            $fileName = Str::slug(Auth::user()->name) . '-' . Str::slug($getHomework->subject_name) . '-' . Str::random(5) . '.' . $ext;
            $file->move('upload/homework/', $fileName);
            $homework->document_file = $fileName;
        }

        $homework->save();

        return redirect('student/my_submitted_homework')->with('success', "Homework successfully saved.");
    }

    // Parent Side
    public function homeworkParent(Request $request, $student_id)
    {
        $getStudent = User::getSingle($student_id);

        $data['getRecord'] = HomeworkModel::getRecordStudent($getStudent->class_id, $getStudent->id, [
            'subject_name'    => $request->subject_name,
            'homework_date'   => $request->homework_date,
            'submission_date' => $request->submission_date,
        ]);

        $data['getStudent']   = $getStudent;
        $data['header_title'] = 'Student Homework: ' . $getStudent->name;

        return view('tenant.sms.parent.homework.list', $data);
    }
    public function submittedHomeworkParent(Request $request, $student_id)
    {
        $getStudent = User::getSingle($student_id);
        $data['getRecord'] = HomeworkSubmitModel::getRecordStudent($getStudent->id, [
            'subject_name'        => $request->subject_name,
            'from_homework_date'  => $request->from_homework_date,
            'from_submission_date'=> $request->from_submission_date,
        ]);
        $data['header_title'] = 'Home Work';
        $data['getStudent']   = $getStudent;
        return view('tenant.sms.parent.homework.submitted_list', $data);
    }

    // ── Push helpers ──────────────────────────────────────────────────────────

    /**
     * Multicast FCM push to students in a class/section and their parents.
     * sectionId = null means all sections.
     */
    private function pushHomeworkNotification(
        int    $classId,
        ?int   $sectionId,
        string $subjectName,
        string $subDate,
    ): void {
        if (! $this->firebase->isConfigured()) {
            return;
        }

        try {
            $studentIds = User::where('user_type', 3)
                ->where('class_id', $classId)
                ->where('is_delete', 0)
                ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
                ->pluck('id')
                ->all();

            if (empty($studentIds)) {
                return;
            }

            // Students' tokens
            $studentTokens = User::whereIn('id', $studentIds)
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

            $dueFmt = \Illuminate\Support\Carbon::parse($subDate)->format('d M Y');

            foreach (array_chunk($tokens, 500) as $chunk) {
                $this->firebase->sendMulticast(
                    tokens: $chunk,
                    title:  '📚 New Homework: ' . $subjectName,
                    body:   'New homework assigned for ' . $subjectName . '. Due: ' . $dueFmt,
                    data:   ['type' => 'homework', 'deep_link' => 'shikshara://homework'],
                );
            }
        } catch (\Throwable $e) {
            Log::debug('[Homework] FCM push failed (non-fatal)', ['error' => $e->getMessage()]);
        }
    }
}
