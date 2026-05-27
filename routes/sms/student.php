<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\SMS\Student\StudentDashboardController;
use App\Http\Controllers\Tenant\SMS\AccountController;

Route::get('dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
Route::get('my_subject', [StudentDashboardController::class, 'subjects'])->name('subjects');
Route::get('my_timetable', [StudentDashboardController::class, 'timetable'])->name('timetable');
Route::get('my_exam_timetable', [StudentDashboardController::class, 'examTimetable'])->name('exam-timetable');
Route::get('my_exam_result', [StudentDashboardController::class, 'examResult'])->name('exam-result');
Route::get('my_attendance', [StudentDashboardController::class, 'attendance'])->name('attendance');
Route::get('my_notice_board', [StudentDashboardController::class, 'notices'])->name('notices');
Route::get('my_calender', [StudentDashboardController::class, 'calendar'])->name('calendar');
Route::get('library/my_books', [StudentDashboardController::class, 'books'])->name('library.books');
Route::get('library/my_fines', [StudentDashboardController::class, 'libraryFines'])->name('library.fines');
Route::get('my_fees', [StudentDashboardController::class, 'fees'])->name('fees');
Route::get('my_transport', [StudentDashboardController::class, 'transport'])->name('transport');
Route::get('my_hostel', [StudentDashboardController::class, 'hostel'])->name('hostel');
Route::get('my_health', [StudentDashboardController::class, 'health'])->name('health');
Route::get('account', [AccountController::class, 'edit'])->name('account');
Route::post('account', [AccountController::class, 'update'])->name('account.update');
Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');

// //  Student
// Route::group(['middleware' => 'student'], function () {
//     Route::get('/student/dashboard', [StudentDashboardController::class, 'index']);
//     // my_subject
//     Route::get('student/my_subject', [SubjectController::class, 'mySubject']);
//     // my_timetable
//     Route::get('student/my_timetable', [ClassTimeTableController::class, 'myTimetable']);
//     // my_exam_timetable
//     Route::get('student/my_exam_timetable', [ExaminationController::class, 'myExamTimetable']);
//     // change_password
//     Route::get('student/profile/change_password', [UserController::class, 'change_password']);
//     Route::post('student/profile/change_password', [UserController::class, 'update_change_password']);
//     // My Calender
//     Route::get('student/my_calender', [CalenderController::class, 'MyCalender']);
//     // Exam Result my_exam_result
//     Route::get('student/my_exam_result', [ExaminationController::class, 'MyExamResult']);
//     // my_attendance
//     Route::get('student/my_attendance', [AttendanceController::class, 'studentMyAttendance']);
//     Route::get('student/my_attendance_report', [AttendanceController::class, 'attendanceReportStudent']);
//     // library
//     Route::get('student/library/my_books', [LibraryController::class, 'myBooks']);
//     Route::get('student/library/my_fines', [LibraryController::class, 'myFines']);
//     // My Notice Board
//     Route::get('student/my_notice_board', [CommunicateController::class, 'myNoticeBoardStudent']);
//     // My Home Work
//     Route::get('student/my_homework', [HomeworkController::class, 'homeworkStudent']);
//     Route::get('student/my_homework/submit_homework/{id}', [HomeworkController::class, 'submitHomework']);
//     Route::post('student/my_homework/submit_homework/{id}', [HomeworkController::class, 'submitHomeworkInsert']);
//     Route::get('student/my_submitted_homework', [HomeworkController::class, 'submittedHomeworkStudent']);
//     Route::get('student/homework/edit_submit/{id}', [HomeworkController::class, 'editHomework']); // New
//     Route::post('student/homework/edit_submit/{id}', [HomeworkController::class, 'submit_homework_insert']);
//     // Fees
//     Route::get('student/my_fees', [StudentFeeController::class, 'myFees']);
//     // My Account
//     Route::get('student/account', [UserController::class, 'MyAccount']);
//     Route::post('student/account', [UserController::class, 'update']);

//     // Chat
//     Route::get('student/chat', [ChatController::class, 'chat']);
//     Route::post('student/chat/submit', [ChatController::class, 'submitChat']);
//     Route::post('student/chat/search_user', [ChatController::class, 'getChatSearchUser']);
//     Route::post('student/chat/get_messages', [ChatController::class, 'getChatMessages']);
//     Route::post('student/chat/search_all_users', [ChatController::class, 'searchAllUsers']);

// });
