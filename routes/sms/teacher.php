<?php
use App\Http\Controllers\Tenant\SMS\Teacher\TeacherDashboardController;
use App\Http\Controllers\Tenant\SMS\AccountController;
use App\Http\Controllers\Tenant\SMS\Admin\AttendanceController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassTimeTableController;
use App\Http\Controllers\Tenant\SMS\Admin\CommunicateController;
use App\Http\Controllers\Tenant\SMS\Admin\ExaminationController;
use App\Http\Controllers\Tenant\SMS\Admin\StudentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
Route::get('account', [AccountController::class, 'edit'])->name('account');
Route::post('account', [AccountController::class, 'update'])->name('account.update');
Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');

Route::get('my_student', [StudentController::class, 'index'])->name('students');
Route::get('my_class_subject', fn () => redirect()->route('admin.class-timetables.teacher', ['teacher_id' => Auth::id()]))
    ->name('class-subjects');
Route::get('my_class_subject/class_timetable/{class_id}/{section_id}/{subject_id}', [ClassTimeTableController::class, 'myTimetableTeacher'])
    ->name('class-subjects.timetable');
Route::get('my_exam_timetable', [ExaminationController::class, 'myExamTimetableTeacher'])->name('exam-timetable');
Route::get('my_calender', fn () => redirect()->route('admin.class-timetables.teacher', ['teacher_id' => Auth::id()]))
    ->name('calendar');
Route::get('marks_register', [ExaminationController::class, 'marksRegisterTeacher'])->name('marks-register');
Route::post('submit_marks_register', [ExaminationController::class, 'submitMarksRegisterTeacher'])->name('marks-register.submit');
Route::get('attendance/student_attendance', [AttendanceController::class, 'studentAttendance'])->name('attendance.student');
Route::post('attendance/student_attendance_save', [AttendanceController::class, 'saveStudentAttendance'])->name('attendance.student.save');
Route::get('attendance/attendance_report', [AttendanceController::class, 'studentReport'])->name('attendance.report');
Route::get('my_notice_board', [CommunicateController::class, 'myNoticeBoardTeacher'])->name('notices');
Route::prefix('quiz')->name('quiz.')->middleware('tenant_addon:quiz_competition')->group(function () {
    Route::get('analytics', [\App\Http\Controllers\Tenant\SMS\Teacher\Quiz\AnalyticsController::class, 'index'])->name('analytics.index');
});
