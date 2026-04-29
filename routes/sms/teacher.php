<?php
use App\Http\Controllers\Tenant\SMS\Teacher\TeacherDashboardController;
use App\Http\Controllers\Tenant\SMS\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
Route::get('account', [AccountController::class, 'edit'])->name('account');
Route::post('account', [AccountController::class, 'update'])->name('account.update');
Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');

// // Middleware already applied: ['auth', 'check_feature:sms', 'user_type:2']

// // Teacher Section
// Route::group(['middleware' => 'teacher'], function () {
//     Route::get('/teacher/dashboard', [TeacherDashboardController::class, 'index']);
//     // my_class_subject
//     Route::get('teacher/my_class_subject', [AssignClassTeacherController::class, 'MyClassSubject']);
//     // my_student
//     Route::get('teacher/my_student', [StudentController::class, 'MyStudent']);
//     // my_timetable
//     Route::get('teacher/my_class_subject/class_timetable/{class_id}/{section_id}/{subject_id}', [ClassTimeTableController::class, 'myTimetableTeacher']);
//     // my_exam_timetable
//     Route::get('teacher/my_exam_timetable', [ExaminationController::class, 'myExamTimetableTeacher']);
//     // My Calender
//     Route::get('teacher/my_calender', [CalenderController::class, 'MyTeacherCalendar']);
//     //     libray
//     Route::get('teacher/library/my_books', [LibraryController::class, 'myBooks']);
//     Route::get('teacher/library/my_fines', [LibraryController::class, 'myFines']);
//     // marks_register
//     Route::get('teacher/marks_register', [ExaminationController::class, 'marksRegisterTeacher']);
//     Route::post('teacher/submit_marks_register', [ExaminationController::class, 'submitMarksRegisterTeacher']);
//     // student attendance
//     Route::get('teacher/attendance/student_attendance', [AttendanceController::class, 'studentAttendanceTeacher']);
//     Route::post('teacher/attendance/student_attendance_save', [AttendanceController::class, 'studentAttendanceSaveTeacher']);
//     // Attendance Report
//     Route::get('teacher/attendance/attendance_report', [AttendanceController::class, 'attendanceReportTeacher']);
//     // My Notice Board
//     Route::get('teacher/my_notice_board', [CommunicateController::class, 'myNoticeBoardTeacher']);
//     // Home Work
//     Route::get('teacher/homework/homework', [HomeworkController::class, 'homeworkTeacher']);
//     Route::get('teacher/homework/homework/add', [HomeworkController::class, 'addTeacher']);
//     Route::post('teacher/homework/ajax_get_subject', [HomeworkController::class, 'ajax_get_subject']);
//     Route::post('teacher/homework/get_sections', [ClassTimeTableController::class, 'getSections']);
//     Route::post('teacher/homework/homework/add', [HomeworkController::class, 'insertTeacher']);
//     Route::get('teacher/homework/homework/edit/{id}', [HomeworkController::class, 'editTeacher']);
//     Route::post('teacher/homework/get_sections', [HomeworkController::class, 'getSections']);
//     Route::post('teacher/homework/homework/edit/{id}', [HomeworkController::class, 'updateTeacher']);
//     Route::get('teacher/homework/homework/delete/{id}', [HomeworkController::class, 'deleteTeacher']);
//     Route::get('teacher/homework/homework_report', [HomeworkController::class, 'homeworkReportTeacher']);
//     // change_password Teacher
//     Route::get('teacher/profile/change_password', [UserController::class, 'change_password']);
//     Route::post('teacher/profile/change_password', [UserController::class, 'update_change_password']);
//     // My Account
//     Route::get('teacher/account', [UserController::class, 'MyAccount']);
//     Route::post('teacher/account', [UserController::class, 'update']);
//     // Chat
//     Route::get('teacher/chat', [ChatController::class, 'chat']);
//     Route::post('teacher/chat/submit', [ChatController::class, 'submitChat']);
//     Route::post('teacher/chat/search_user', [ChatController::class, 'getChatSearchUser']);
//     Route::post('teacher/chat/get_messages', [ChatController::class, 'getChatMessages']);
//     Route::post('teacher/chat/search_all_users', [ChatController::class, 'searchAllUsers']);

    

// });
