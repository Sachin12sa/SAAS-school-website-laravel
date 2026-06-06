<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\SMS\Parent\ParentDashboardController;
use App\Http\Controllers\Tenant\SMS\AccountController;

Route::get('dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
Route::get('my_student', [ParentDashboardController::class, 'childrenList'])->name('children');
Route::get('my_notice_board', [ParentDashboardController::class, 'notices'])->name('notices');
Route::get('my_student/subject/{student}', [ParentDashboardController::class, 'subjects'])->name('children.subjects');
Route::get('my_student/subject/class_timetable/{student}/{class}/{subject}', [ParentDashboardController::class, 'subjectTimetable'])->name('children.subject-timetable');
Route::get('my_student/exam_timetable/{student}', [ParentDashboardController::class, 'examTimetable'])->name('children.exam-timetable');
Route::get('my_student/my_exam_result/{student}', [ParentDashboardController::class, 'examResult'])->name('children.exam-result');
Route::get('my_student/my_attendance/{student}', [ParentDashboardController::class, 'attendance'])->name('children.attendance');
Route::get('my_student/calendar/{student}', [ParentDashboardController::class, 'calendar'])->name('children.calendar');
Route::get('my_student/fees/{student}', [ParentDashboardController::class, 'fees'])->name('children.fees');
Route::get('my_student/transport/{student}', [ParentDashboardController::class, 'transport'])->name('children.transport');
Route::get('my_student/hostel/{student}', [ParentDashboardController::class, 'hostel'])->name('children.hostel');
Route::get('my_student/health/{student}',    [ParentDashboardController::class, 'health'])   ->name('children.health');
// Fix P8: homework view for parent (was commented-out legacy code — now properly wired)
Route::get('my_student/homework/{student}',  [ParentDashboardController::class, 'homework']) ->name('children.homework');
Route::get('account', [AccountController::class, 'edit'])->name('account');
Route::post('account', [AccountController::class, 'update'])->name('account.update');
Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');

// //  parent
// Route::group(['middleware' => 'parent'], function () {
//     Route::get('/parent/dashboard', [ParentDashboardController::class, 'index']);
//     // my_student
//     Route::get('parent/my_student', [ParentController::class, 'myStudentParent']);
//     // view student subject
//     Route::get('parent/my_student/subject/{student_id}', [SubjectController::class, 'ParentStudentSubject']);
//     // time table parent/my_class_subject/class_timetable/
//     Route::get('parent/my_student/subject/class_timetable/{class_id}/{subject_id}/{student_id}', [ClassTimeTableController::class, 'myTimetableParent']);
//     // student exam timetable
//     Route::get('parent/my_student/exam_timetable/{student_id}', [ExaminationController::class, 'ParentMyExamTimetable']);
//     // stuedent calendar
//     Route::get('parent/my_student/calendar/{student_id}', [CalenderController::class, 'MyParentCalendar']);
//     // Exam Result
//     Route::get('parent/my_student/my_exam_result/{student_id}', [ExaminationController::class, 'ParentExamResult']);
//     // my_attendance
//     Route::get('parent/my_student/my_attendance/{student_id}', [AttendanceController::class, 'parentMyAttendance']);
//     // My Notice Board
//     Route::get('parent/my_notice_board', [CommunicateController::class, 'myNoticeBoardParent']);
//     // home work submitted_homework
//     Route::get('parent/my_student/homework/{student_id}', [HomeworkController::class, 'homeworkParent']);
//     Route::get('parent/my_student/submitted_homework/{student_id}', [HomeworkController::class, 'submittedHomeworkParent']);
//     // Parents
//     Route::get('parent/my_student/fees/{student_id}', [StudentFeeController::class, 'parentFees']);

//     // change_password
//     Route::get('parent/profile/change_password', [UserController::class, 'change_password']);
//     Route::post('parent/profile/change_password', [UserController::class, 'update_change_password']);
//     // My Account
//     Route::get('parent/account', [UserController::class, 'MyAccount']);
//     Route::post('parent/account', [UserController::class, 'update']);

//     // Chat
//     Route::get('parent/chat', [ChatController::class, 'chat']);
//     Route::post('parent/chat/submit', [ChatController::class, 'submitChat']);
//     Route::post('parent/chat/search_user', [ChatController::class, 'getChatSearchUser']);
//     Route::post('parent/chat/get_messages', [ChatController::class, 'getChatMessages']);
//     Route::post('parent/chat/search_all_users', [ChatController::class, 'searchAllUsers']);

// });
