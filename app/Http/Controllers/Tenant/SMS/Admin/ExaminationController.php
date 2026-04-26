<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AssignClassTeacherModel;
use App\Models\ClassModel;
use App\Models\ClassSubjectModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\MarksGradeModel;
use App\Models\MarksRegisterModel;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class ExaminationController extends Controller
{
     public function exam_list(){
        $data['getRecord'] = ExamModel::getRecord();
         $data['totalExam'] = ExamModel::count();
        $data['header_title']= 'Exam List';
        return view('admin.examination.exam.list',$data);
    }
     public function exam_add(){
        $data['header_title']= 'Add New Exam';
        return view('admin.examination.exam.add',$data);
    }
     public function exam_insert(Request $request){
        $exam = new ExamModel;
        $exam->name = trim($request -> name);
        $exam->note = trim($request -> note);
        $exam->created_by = Auth::user()->id;
        $exam->save();
            return redirect('admin/examination/exam/list')->with('success','Exam Successfully Created');
        }

    public function exam_edit($id){
        $data['getRecord'] = ExamModel::getSingle($id);
        if(!empty($data['getRecord']))
            {
                $data['header_title']= 'Edit  Exam';
        return view('admin.examination.exam.edit',$data);
            }else{
                abort(404);
            }


    }    
    public function exam_update($id, Request $request){
       
      $user = ExamModel::getSingle($id);
        $user->name = trim($request -> name);
        $user->note = trim($request -> note);
        
        $user->save();
            return redirect('admin/examination/exam/list')->with('success','Exam Successfully updated');
        
    }
    public function exam_delete($id){
        $user = ExamModel::getSingle($id);
        $user->is_delete = 1;
        $user->save();
        return redirect('admin/examination/exam/list')->with('success','Exam Successfully deleted');
    }

    // examination schedule 
    public function exam_schedule(Request $request)
    {
    $data['getClass']   = ClassModel::getClass();
    $data['getExam']    = ExamModel::getExam();
    // ✅ Pass sections for the selected class to the view
    $data['getSections'] = collect();
    if (!empty($request->get('class_id'))) {
        $data['getSections'] = \App\Models\ClassSectionModel::getSectionsByClass($request->get('class_id'));
    }

    $result = [];

    if (!empty($request->get('exam_id')) && !empty($request->get('class_id'))) {
        $getSubject = ClassSubjectModel::mySubject($request->get('class_id'),$request->get('section_id'));
        
        foreach ($getSubject as $value) {
            $dataS = [];
            if (!empty($ExamSchedule)) {
                $dataS['id'] = $ExamSchedule->id;  // ✅ Correct ID for delete
            } else {
                $dataS['id'] = null;
            }
                        $dataS['subject_id'] = $value->subject_id;
            $dataS['class_id'] = $value->class_id;
            $dataS['subject_name'] = $value->subject_name;
            $dataS['subject_type'] = $value->subject_type;
            $ExamSchedule = ExamScheduleModel::getRecordingSingle($request->get('exam_id'),$request->get('class_id'),$value->subject_id);
            if(!empty($ExamSchedule))
                {
                    $dataS['id'] = $ExamSchedule->id; 
                    $dataS['exam_date'] = $ExamSchedule->exam_date;
                    $dataS['start_time'] = $ExamSchedule->start_time;
                    $dataS['end_time'] = $ExamSchedule->end_time;
                    $dataS['room_number'] = $ExamSchedule->room_number;
                    $dataS['full_mark'] = $ExamSchedule->full_mark;
                    $dataS['passing_mark'] = $ExamSchedule->passing_mark;
                }
                else{
                     $dataS['id'] = null;
                    $dataS['exam_date'] = '';
                    $dataS['start_time'] = '';
                    $dataS['end_time'] = '';
                    $dataS['room_number'] = '';
                    $dataS['full_mark'] = '';
                    $dataS['passing_mark'] = '';
                }
            $result[] = $dataS;
        }
      
    }
    
    $data['getRecord'] = $result;

        $data['header_title']= 'Exam Schedule List';
        return view('admin.examination.exam_schedule',$data);
    }
    
    public function exam_schedule_insert(Request $request)
{
    $exam_id = $request->exam_id;
    $class_id = $request->class_id;
    $submittedSubjects = []; 

    if (!empty($request->schedule)) {
        foreach ($request->schedule as $schedule) {
            if (!empty($schedule['subject_id']) &&
                !empty($schedule['exam_date']) &&
                !empty($schedule['start_time']) &&
                !empty($schedule['end_time']) &&
                !empty($schedule['room_number']) &&
                !empty($schedule['full_mark']) &&
                !empty($schedule['passing_mark'])) {

                // Track which subjects were actually submitted
                $submittedSubjects[] = $schedule['subject_id'];

                ExamScheduleModel::updateOrCreate(
                    [
                        'exam_id' => $exam_id,
                        'class_id' => $class_id,
                        'subject_id' => $schedule['subject_id'],
                    ],
                    [
                        'exam_date' => $schedule['exam_date'],
                        'start_time' => $schedule['start_time'],
                        'end_time' => $schedule['end_time'],
                        'room_number' => $schedule['room_number'],
                        'full_mark' => $schedule['full_mark'],
                        'passing_mark' => $schedule['passing_mark'],
                        'created_by' => Auth::user()->id,
                    ]
                );
            }
        }
    }

    // --- CLEANUP LOGIC ---
    // Delete subjects that were NOT in the submitted list for this specific exam and class
    if (!empty($submittedSubjects)) {
        ExamScheduleModel::where('exam_id', $exam_id)
            ->where('class_id', $class_id)
            ->whereNotIn('subject_id', $submittedSubjects)
            ->delete();
    } else {
        // If the entire schedule was cleared, delete all subjects for this exam/class
        ExamScheduleModel::where('exam_id', $exam_id)
            ->where('class_id', $class_id)
            ->delete();
    }

    return redirect()->back()->with('success', 'Exam Schedule Successfully Saved');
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
        return view('student.my_exam_timetable',$data);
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

    return view('teacher.my_exam_timetable', $data);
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
        return view('parent.my_exam_timetable',$data);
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
    $data['getClass'] = ClassModel::getClass();
    $data['getExam'] = ExamModel::getExam();
    $data['getSubject'] = collect();
    $data['getStudent'] = collect();
    $data['getMarks'] = collect();

    if (!empty($request->get('exam_id')) && !empty($request->get('class_id'))) {

        $class_id   = $request->get('class_id');
        $exam_id    = $request->get('exam_id');
        $section_id = $request->get('section_id'); // ✅ section filter

        $data['getSubject'] = ExamScheduleModel::getSubject($exam_id, $class_id);

        // ✅ Filter students by section if provided, otherwise load whole class
        if (!empty($section_id)) {
            $data['getStudent'] = User::getStudentBySection($section_id);
        } else {
            $data['getStudent'] = User::getStudentClass($class_id);
        }

        // fetch old marks
        $data['getMarks'] = MarksRegisterModel::getRegisterMarks($class_id, $exam_id);
    }

    $data['header_title'] = 'Marks Register';
    return view('admin.examination.marks_register', $data);
}

    //    submitMarksRegister
 public function submitMarksRegister(Request $request)
{
    if (empty($request->mark)) {
        return response()->json(['message' => 'No data received'], 400);
    }

    foreach ($request->mark as $mark) {

        // 1. Get exam schedule (instead of subject)
        $getExamSchedule = ExamScheduleModel::getSingle($mark['exam_schedule_id']);
        if (!$getExamSchedule) {
            continue;
        }

        // 2. Full / Passing marks
        $full_mark = (int) ($mark['full_mark'] ?? $getExamSchedule->full_mark);
        $passing_mark = (int) ($mark['passing_mark'] ?? $getExamSchedule->passing_mark);

        // 3. Calculate marks
        $class_work = (int) ($mark['class_work'] ?? 0);
        $home_work  = (int) ($mark['home_work'] ?? 0);
        $test_work  = (int) ($mark['test_work'] ?? 0);
        $exam       = (int) ($mark['exam'] ?? 0);

        $total_marks = $class_work + $home_work + $test_work + $exam;

        // 4. Validation
        if ($total_marks > $full_mark) {
            return response()->json([
                'message' => "Total marks ($total_marks) exceed the limit ($full_mark) for one or more students."
            ], 422);
        }

        // 5. Save / Update (ADMIN – same as teacher style)
        $save = MarksRegisterModel::where('student_id', $mark['student_id'])
                    ->where('exam_schedule_id', $mark['exam_schedule_id'])
                    ->first();

        if (!$save) {
            $save = new MarksRegisterModel;
            $save->student_id = $mark['student_id'];
            $save->exam_schedule_id = $mark['exam_schedule_id'];
            $save->exam_id = $mark['exam_id'];
        }

        $save->class_id      = $mark['class_id'];
        $save->class_work    = $class_work;
        $save->home_work     = $home_work;
        $save->test_work     = $test_work;
        $save->exam          = $exam;
        $save->full_mark     = $full_mark;
        $save->passing_mark  = $passing_mark;
        $save->created_by    = Auth::user()->id; // admin

        $save->save();
    }

    return response()->json(['message' => 'Marks successfully validated and saved!']);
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

    $data['header_title'] = 'Marks Register';
    return view('teacher.marks_register', $data);
}

    //    submitMarksRegister
    public function submitMarksRegisterTeacher(Request $request)
{
    if (empty($request->mark)) {
        return response()->json(['message' => 'No data received'], 400);
    }

    foreach ($request->mark as $mark) {

        // 1. Get exam schedule (instead of subject)
        $getExamSchedule = ExamScheduleModel::getSingle($mark['exam_schedule_id']);
        if (!$getExamSchedule) {
            continue;
        }

        // 2. Full / Passing marks
        $full_mark = (int) ($mark['full_mark'] ?? $getExamSchedule->full_mark);
        $passing_mark = (int) ($mark['passing_mark'] ?? $getExamSchedule->passing_mark);

        // 3. Calculate marks
        $class_work = (int) ($mark['class_work'] ?? 0);
        $home_work  = (int) ($mark['home_work'] ?? 0);
        $test_work  = (int) ($mark['test_work'] ?? 0);
        $exam       = (int) ($mark['exam'] ?? 0);

        $total_marks = $class_work + $home_work + $test_work + $exam;

        // 4. Validation
        if ($total_marks > $full_mark) {
            return response()->json([
                'message' => "Total marks ($total_marks) exceed the limit ($full_mark) for one or more students."
            ], 422);
        }

        // 5. Save / Update (teacher style)
        $save = MarksRegisterModel::where('student_id', $mark['student_id'])
                    ->where('exam_schedule_id', $mark['exam_schedule_id'])
                    ->first();

        if (!$save) {
            $save = new MarksRegisterModel;
            $save->student_id = $mark['student_id'];
            $save->exam_schedule_id = $mark['exam_schedule_id'];
            $save->exam_id = $mark['exam_id'];
        }

        $save->class_id      = $mark['class_id'];
        $save->class_work    = $class_work;
        $save->home_work     = $home_work;
        $save->test_work     = $test_work;
        $save->exam          = $exam;
        $save->full_mark     = $full_mark;
        $save->passing_mark  = $passing_mark;
        $save->created_by    = Auth::user()->id;

        $save->save();
    }

    return response()->json(['message' => 'Marks successfully validated and saved!']);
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
            return view('student.my_exam_result', $data);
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
            return view('parent.my_exam_result', $data);
        }

        // Marks Grade
        // list
        public function marks_grade_list()
        {
            $data['getRecord'] = MarksGradeModel::getRecord();
            $data['header_title'] = 'Marks Grade';
            return view('admin.examination.marks_grade.list', $data);
        }
        // add marks
        public function marks_grade_add()
        {
            $data['header_title'] = ' Add New Marks Grade';
            return view('admin.examination.marks_grade.add', $data);
        }
        // insert marks to database
        public function marks_grade_insert(Request $request)
        {
            $mark = new MarksGradeModel;
            $mark->name = trim($request->name);
            $mark->percent_from = trim($request->percent_from);
            $mark->percent_to = trim($request->percent_to);
            $mark->created_by = Auth::user()->id;
            $mark->save();
            return redirect('admin/examination/marks_grade/list')->with('success','New Grade Successfully Created');
         } 
        //  edit marks 
        public function marks_grade_edit($id)
        {
            $data['getRecord'] = MarksGradeModel::getSingle($id);

            $data['header_title'] = ' Edit  Marks Grade';
            return view('admin.examination.marks_grade.edit', $data);
        }
        // update 
        public function marks_grade_update($id, Request $request){
       
        $mark = MarksGradeModel::getSingle($id);
        $mark->name = trim($request -> name);
        $mark->percent_from = trim($request -> percent_from);
        $mark->percent_to = trim($request -> percent_to);
        
        $mark->save();
            return redirect('admin/examination/marks_grade/list')->with('success','Marks Grade Successfully updated');
        
    }
    public function marks_grade_delete($id){
        $mark =  MarksGradeModel::getSingle($id);
        $mark->delete();
        return redirect('admin/examination/marks_grade/list')->with('success','Marks Grade Successfully deleted');
    }

    

}