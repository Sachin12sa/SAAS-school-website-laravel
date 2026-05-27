<?php
declare(strict_types=1);

use App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController;
use App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController;
use App\Http\Controllers\Tenant\SMS\Admin\FeeController;
use App\Http\Controllers\Tenant\SMS\Admin\HealthController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendFaqController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendFeatureController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendGalleryCategoryController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendGalleryController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendMenuController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendNewsController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendPageController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendPageSectionController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendServiceController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendSettingController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendSliderController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendHeroController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendHomepageBlockController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendTestimonialController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendDashboardController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendEventController;
use App\Http\Controllers\Tenant\SMS\Admin\AiWebsiteContentController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\SMS\AcademicSessionController;
use App\Http\Controllers\Tenant\SMS\AccountController;
use App\Http\Controllers\Tenant\SMS\Admin\AcademicTaskController;
use App\Http\Controllers\Tenant\SMS\Admin\AdminController;
use App\Http\Controllers\Tenant\SMS\Admin\AdminDashboardController;
use App\Http\Controllers\Tenant\SMS\Admin\AttendanceController;
use App\Http\Controllers\Tenant\SMS\Admin\AssignSubjectController;
use App\Http\Controllers\Tenant\SMS\Admin\CalendarController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassSectionController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassTimeTableController;
use App\Http\Controllers\Tenant\SMS\Admin\SubjectController;
use App\Http\Controllers\Tenant\SMS\Admin\AdmissionCategoryController;
use App\Http\Controllers\Tenant\SMS\Admin\AdmissionImportController;
use App\Http\Controllers\Tenant\SMS\Admin\OnlineAdmissionController;
use App\Http\Controllers\Tenant\SMS\Admin\AdmissionMultiClassController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\FacultyController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\ProgramController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\ProgramSubjectController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\BatchController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\ProgramEnrollmentController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\LevelEnrollmentController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\GpaReportController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\HESectionController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\HEAdhocLectureController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\HETimetableController;
use App\Http\Controllers\Tenant\SMS\Admin\HigherEd\HESubjectController;
use App\Http\Controllers\Tenant\SMS\Admin\EmployeeController;
use App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController;
use App\Http\Controllers\Tenant\SMS\Admin\SmartTimetableController;
use App\Http\Controllers\Tenant\SMS\Admin\StaffContractController;
use App\Http\Controllers\Tenant\SMS\Admin\StaffLoanController;
use App\Http\Controllers\Tenant\SMS\Admin\PayrollRunController;
use App\Http\Controllers\Tenant\SMS\Admin\PayrollAdjustmentController;
use App\Http\Controllers\Tenant\SMS\Admin\PayrollTaxConfigController;
use App\Http\Controllers\Tenant\SMS\Admin\PayrollAttendanceLockController;
use App\Http\Controllers\Tenant\SMS\Admin\ExaminationController;
use App\Http\Controllers\Tenant\SMS\Admin\FinanceWorkspaceController;
use App\Http\Controllers\Tenant\SMS\Admin\FinanceApprovalController;
use App\Http\Controllers\Tenant\SMS\Admin\FinanceReportController;
use App\Http\Controllers\Tenant\SMS\Admin\ReportsCenterController;
use App\Http\Controllers\Tenant\SMS\Admin\BuilderStudioController;
use App\Http\Controllers\Tenant\SMS\Admin\FormBuilderController;
use App\Http\Controllers\Tenant\SMS\Admin\TimetablePatternBuilderController;
use App\Http\Controllers\Tenant\SMS\Admin\WorkflowBuilderController;
use App\Http\Controllers\Tenant\SMS\Admin\ActionCenterController;
use App\Http\Controllers\Tenant\SMS\Admin\GlobalSearchController;
use App\Http\Controllers\Tenant\SMS\Admin\OperationalReportController;
use App\Http\Controllers\Tenant\SMS\Admin\ImpersonationEntryController;
use App\Http\Controllers\Tenant\SMS\Admin\ChatController;
use App\Http\Controllers\Tenant\SMS\Admin\CommunicateController;
use App\Http\Controllers\Tenant\SMS\Admin\CertificateTemplateController;
use App\Http\Controllers\Tenant\SMS\Admin\IdCardController;
use App\Http\Controllers\Tenant\SMS\Admin\HostelDashboardController;
use App\Http\Controllers\Tenant\SMS\Admin\TransportController;
use App\Http\Controllers\Tenant\SMS\Admin\InventoryController;
use App\Http\Controllers\Tenant\SMS\Admin\LibraryController;
use App\Http\Controllers\Tenant\SMS\Admin\LiveClass\LiveClassController;
use App\Http\Controllers\Tenant\SMS\Admin\LiveClass\LiveClassSettingController;
use App\Http\Controllers\Tenant\SMS\Admin\LiveClass\ZoomWebhookController;
use App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController;
use App\Http\Controllers\Tenant\SMS\Admin\NotificationCenterController;
use App\Http\Controllers\Tenant\SMS\Admin\OfficeAccountingController;
use App\Http\Controllers\Tenant\SMS\Admin\ParentController;
use App\Http\Controllers\Tenant\SMS\Admin\ReceptionController;
use App\Http\Controllers\Tenant\SMS\Admin\StaffPayslipController;
use App\Http\Controllers\Tenant\SMS\Admin\StaffPayrollController;
use App\Http\Controllers\Tenant\SMS\Admin\StudentPromotionController;
use App\Http\Controllers\Tenant\SMS\Admin\AiNoticeController;
use App\Http\Controllers\Tenant\SMS\Admin\AiSmsController;
use App\Http\Controllers\Tenant\SMS\Admin\AiHomeworkController;
use App\Http\Controllers\Tenant\SMS\Admin\AiReportRemarkController;
use App\Http\Controllers\Tenant\SMS\Admin\AiInsightController;
use App\Http\Controllers\Tenant\SMS\Admin\AiSettingController;
use App\Http\Controllers\Tenant\SMS\Admin\SchoolSettingController;
use App\Http\Controllers\Tenant\SMS\Admin\UserLoginLogController;
use App\Http\Controllers\Tenant\SMS\Admin\StudentController;
use App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController;
use App\Http\Controllers\Tenant\SMS\Admin\PushSubscriptionController;
use App\Http\Controllers\Tenant\SMS\Admin\TeacherController;
use App\Models\HomeworkModel;
use App\Models\HomeworkSubmitModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;





// ── Impersonation entry point — no auth middleware, token is the security ─────
// Super admin arrives here from the central domain via a one-time cache token.
// Must be OUTSIDE the auth group so the unauthenticated redirect doesn't fire.
Route::get('admin/impersonate-entry',
    [\App\Http\Controllers\Tenant\SMS\Admin\ImpersonationEntryController::class, 'enter'])
    ->name('admin.impersonate-entry');

Route::post('admin/live-classes/zoom/webhook', [ZoomWebhookController::class, 'handle'])
    ->name('admin.live-classes.zoom.webhook')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ]);

Route::prefix('admin')->name('admin.')->middleware(['auth', 'tenant_auth', 'admin_access'])->group(function () {
// ── Dashboard ──────────────────────────────────────────────────────────────────
Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
Route::get('/reports', [ReportsCenterController::class, 'index'])->name('reports.index');
Route::get('/reports/export', [ReportsCenterController::class, 'export'])->name('reports.export');
Route::post('/reports/views', [ReportsCenterController::class, 'storeView'])->name('reports.views.store');
Route::delete('/reports/views/{savedReportView}', [ReportsCenterController::class, 'destroyView'])->name('reports.views.destroy');
Route::get('/builders', [BuilderStudioController::class, 'index'])->name('builders.index');
Route::get('/form-builder', [FormBuilderController::class, 'index'])->name('form-builder.index');
Route::post('/form-builder', [FormBuilderController::class, 'store'])->name('form-builder.store');
Route::get('/form-builder/{form}/edit', [FormBuilderController::class, 'edit'])->name('form-builder.edit');
Route::put('/form-builder/{form}', [FormBuilderController::class, 'update'])->name('form-builder.update');
Route::delete('/form-builder/{form}', [FormBuilderController::class, 'destroy'])->name('form-builder.destroy');
Route::get('/form-builder/{form}/preview', [FormBuilderController::class, 'preview'])->name('form-builder.preview');
Route::post('/form-builder/{form}/submit', [FormBuilderController::class, 'submit'])->name('form-builder.submit');
Route::get('/form-builder/{form}/submissions', [FormBuilderController::class, 'submissions'])->name('form-builder.submissions');
Route::get('/timetable-patterns', [TimetablePatternBuilderController::class, 'index'])->name('timetable-patterns.index');
Route::post('/timetable-patterns', [TimetablePatternBuilderController::class, 'store'])->name('timetable-patterns.store');
Route::put('/timetable-patterns/{pattern}', [TimetablePatternBuilderController::class, 'update'])->name('timetable-patterns.update');
Route::delete('/timetable-patterns/{pattern}', [TimetablePatternBuilderController::class, 'destroy'])->name('timetable-patterns.destroy');
Route::get('/workflows', [WorkflowBuilderController::class, 'index'])->name('workflows.index');
Route::post('/workflows', [WorkflowBuilderController::class, 'store'])->name('workflows.store');
Route::put('/workflows/{workflow}', [WorkflowBuilderController::class, 'update'])->name('workflows.update');
Route::delete('/workflows/{workflow}', [WorkflowBuilderController::class, 'destroy'])->name('workflows.destroy');
Route::get('/actions', [ActionCenterController::class, 'index'])->name('actions.index');
Route::get('/global-search', [GlobalSearchController::class, 'index'])->name('global-search');
Route::get('/reports/student-records', [OperationalReportController::class, 'studentRecords'])->name('reports.student-records');
Route::get('/reports/student-records/export', [OperationalReportController::class, 'exportStudentRecords'])->name('reports.student-records.export');
Route::get('/reports/inventory-stock', [OperationalReportController::class, 'inventoryStock'])->middleware('check_feature:inventory')->name('reports.inventory-stock');
Route::get('/reports/hostel-occupancy', [OperationalReportController::class, 'hostelOccupancy'])->middleware('check_feature:hostel')->name('reports.hostel-occupancy');
Route::get('/reports/transport-finance', [OperationalReportController::class, 'transportFinance'])->middleware('check_feature:transport')->name('reports.transport-finance');

// ── School Settings (SMS-level) ────────────────────────────────────────────────
Route::get ('settings',        [SchoolSettingController::class, 'index']) ->name('settings');
Route::post('settings',        [SchoolSettingController::class, 'update'])->name('settings.update');

// ── AI Settings ────────────────────────────────────────────────────────────────
Route::get ('settings/ai',     [AiSettingController::class, 'edit'])  ->name('settings.ai');
Route::post('settings/ai',     [AiSettingController::class, 'update'])->name('settings.ai.update');

// ── User Login Logs ────────────────────────────────────────────────────────────
Route::get   ('user-login-logs',        [UserLoginLogController::class, 'index'])->name('user-login-logs.index');
Route::delete('user-login-logs/clear',  [UserLoginLogController::class, 'clear'])->name('user-login-logs.clear');
Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
Route::get('calendar/events', [CalendarController::class, 'feed'])->name('calendar.events');
Route::get('calendar/bs-dates', [CalendarController::class, 'bsDates'])->name('calendar.bs-dates');
Route::post('calendar/events/conflicts', [CalendarController::class, 'conflicts'])->name('calendar.conflicts');
Route::post('calendar/events', [CalendarController::class, 'store'])->name('calendar.store');
Route::get('calendar/events/{calendarEvent}/attachment', [CalendarController::class, 'attachment'])->name('calendar.attachment');
Route::put('calendar/events/{calendarEvent}', [CalendarController::class, 'update'])->name('calendar.update');
Route::delete('calendar/events/{calendarEvent}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

// ── Live Class Rooms ─────────────────────────────────────────────────────────
Route::middleware('check_feature:live_class')->group(function () {
    Route::get('live-classes/sections', [LiveClassController::class, 'sections'])->name('live-classes.sections');
    Route::get('live-classes/settings', [LiveClassSettingController::class, 'edit'])->name('live-classes.settings.edit');
    Route::post('live-classes/settings', [LiveClassSettingController::class, 'update'])->name('live-classes.settings.update');
    Route::resource('live-classes', LiveClassController::class)->only(['index', 'create', 'store', 'destroy']);
});
Route::get('account', [AccountController::class, 'edit'])->name('account');
Route::post('account', [AccountController::class, 'update'])->name('account.update');
Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');
Route::redirect('profile/my_account', '/admin/account');

// ── Support Access Requests (school admin → invite super admin) ───────────────
Route::get   ('support-access',          [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'index']) ->name('support-access.index');
Route::post  ('support-access',          [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'store']) ->name('support-access.store');
Route::delete('support-access/{impersonationRequest}/cancel',
                                         [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'cancel'])->name('support-access.cancel');

// ══ SMS Core — gated: feature:sms ════════════════════════════════════════════
Route::middleware('check_feature:sms')->group(function () {

// ── Admins ─────────────────────────────────────────────────────────────────────
Route::get('admins/export', [AdminController::class, 'export'])->name('admins.export');
Route::resource('admins', AdminController::class)->except(['show']);

// ── Teachers ───────────────────────────────────────────────────────────────────
Route::get('teachers/export', [TeacherController::class, 'export'])->name('teachers.export');
Route::resource('teachers', TeacherController::class)->except(['show']);

// ── Students ───────────────────────────────────────────────────────────────────
Route::get('students/export',        [StudentController::class, 'export'])       ->name('students.export');
Route::get('students/roll-number',   [StudentController::class, 'getRollNumber'])->name('students.roll-number');
Route::get('students/sections',      [StudentController::class, 'getSections'])  ->name('students.sections');
Route::get('students/search-parent',  [StudentController::class, 'searchParent'])  ->name('students.search-parent');
Route::get('students/search-sibling', [StudentController::class, 'searchSibling']) ->name('students.search-sibling');
Route::get('students/login-deactivate', [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'students'])->name('students.login-deactivate');
Route::get('students/services', [StudentController::class, 'servicesPage'])->name('students.services');
Route::post('students/services', [StudentController::class, 'saveServices'])->name('students.services.save');
Route::resource('students', StudentController::class)->except(['show']);
Route::get('students/{id}/identity/qr', [StudentController::class, 'identityQr'])->whereNumber('id')->name('students.identity.qr');
Route::get('students/{id}/identity/barcode', [StudentController::class, 'identityBarcode'])->whereNumber('id')->name('students.identity.barcode');
Route::get('students/{student}',      [StudentController::class, 'show'])->whereNumber('student')->name('students.show');

// ── Login Access Toggle (AJAX) ─────────────────────────────────────────────────
Route::post('login/toggle',      [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'toggle'])     ->name('login.toggle');
Route::post('login/toggle-bulk', [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'toggleBulk'])->name('login.toggle.bulk');

// ── Employee sub-pages ─────────────────────────────────────────────────────────
Route::get('employees/login-deactivate', [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'employees'])->name('employees.login-deactivate');
Route::get('employees/department',       [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'department'])->name('employees.department');
Route::post('employees/department',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'storeDepartment'])->name('employees.department.store');
Route::put('employees/department/{id}',  [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'updateDepartment'])->name('employees.department.update');
Route::delete('employees/department/{id}',[\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'destroyDepartment'])->name('employees.department.destroy');
Route::get('employees/designation',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'designation'])->name('employees.designation');
Route::post('employees/designation',     [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'storeDesignation'])->name('employees.designation.store');
Route::put('employees/designation/{id}', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'updateDesignation'])->name('employees.designation.update');
Route::delete('employees/designation/{id}',[\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'destroyDesignation'])->name('employees.designation.destroy');

// ── Employee Permissions — assign permissions to Designations (MUST be before employees/{id}) ─
Route::get('employees/permissions',          [\App\Http\Controllers\Tenant\SMS\Admin\EmployeePermissionController::class, 'index']) ->name('employees.permissions');
Route::get('employees/permissions/{id}/edit',[\App\Http\Controllers\Tenant\SMS\Admin\EmployeePermissionController::class, 'edit'])  ->name('employees.permissions.edit');
Route::put('employees/permissions/{id}',     [\App\Http\Controllers\Tenant\SMS\Admin\EmployeePermissionController::class, 'update'])->name('employees.permissions.update');

// ── Assign Class Teacher ───────────────────────────────────────────────────────
Route::get ('assign_class_teacher/list',                  [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'index'])      ->name('assign_class_teacher.index');
Route::get ('assign_class_teacher/add',                   [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'add'])         ->name('assign_class_teacher.add');
Route::post('assign_class_teacher/add',                   [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'store'])       ->name('assign_class_teacher.store');
Route::get ('assign_class_teacher/edit/{id}',             [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'edit'])        ->name('assign_class_teacher.edit');
Route::post('assign_class_teacher/edit/{id}',             [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'update'])      ->name('assign_class_teacher.update');
Route::get ('assign_class_teacher/edit_single/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'editSingle'])  ->name('assign_class_teacher.edit_single');
Route::get ('assign_class_teacher/delete/{id}',           [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'delete'])      ->name('assign_class_teacher.delete');
Route::post('assign_class_teacher/get_sections',          [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'getSections']) ->name('assign_class_teacher.get_sections');

}); // end check_feature:sms (core people)

// ── Library — Books & Issues (admin + librarian) ───────────────────────────────
Route::middleware('check_feature:library')->group(function () {
    Route::middleware('user_type:6,librarian')->group(function () {
        Route::get ('library/book/list',          [LibraryController::class, 'bookList'])   ->name('library.book.list');
        Route::get ('library/book/add',           [LibraryController::class, 'bookAdd'])    ->name('library.book.add');
        Route::get ('library/return_policy',      [LibraryController::class, 'returnPolicy'])->name('library.return_policy');
        Route::post('library/book/add',           [LibraryController::class, 'bookInsert']) ->name('library.book.insert');
        Route::get ('library/book/edit/{id}',     [LibraryController::class, 'bookEdit'])   ->name('library.book.edit');
        Route::post('library/book/edit/{id}',     [LibraryController::class, 'bookUpdate']) ->name('library.book.update');
        Route::get ('library/book/delete/{id}',   [LibraryController::class, 'bookDelete']) ->name('library.book.delete');

        Route::get ('library',                        [LibraryController::class, 'dashboard'])      ->name('library.dashboard');
        Route::get ('library/member/history',         [LibraryController::class, 'memberHistory'])  ->name('library.member.history');

        Route::get ('library/issue/list',             [LibraryController::class, 'issueList'])      ->name('library.issue.list');
        Route::get ('library/issue/add',              [LibraryController::class, 'issueAdd'])       ->name('library.issue.add');
        Route::post('library/issue/add',              [LibraryController::class, 'issueInsert'])    ->name('library.issue.insert');
        Route::get ('library/issue/edit/{id}',        [LibraryController::class, 'issueEdit'])      ->name('library.issue.edit');
        Route::post('library/issue/edit/{id}',        [LibraryController::class, 'issueUpdate'])    ->name('library.issue.update');
        Route::get ('library/issue/return/{id}',      [LibraryController::class, 'returnForm'])     ->name('library.issue.return.form');
        Route::post('library/issue/return/{id}',      [LibraryController::class, 'returnBook'])     ->name('library.issue.return');
        Route::get ('library/issue/renew/{id}',       [LibraryController::class, 'renewForm'])      ->name('library.issue.renew.form');
        Route::post('library/issue/renew/{id}',       [LibraryController::class, 'renewIssue'])     ->name('library.issue.renew');
        Route::get ('library/issue/delete/{id}',      [LibraryController::class, 'issueDelete'])    ->name('library.issue.delete');
    });

    // ── Library — Fines (admin + librarian + accountant) ──────────────────────────
    Route::middleware('user_type:5,6,accountant,librarian')->group(function () {
        Route::get ('library/fine/list',              [LibraryController::class, 'fineList'])           ->name('library.fine.list');
        Route::get ('library/fine/collect/{id}',      [LibraryController::class, 'fineCollect'])        ->name('library.fine.collect');
        Route::post('library/fine/collect/{id}',      [LibraryController::class, 'fineCollectSubmit'])  ->name('library.fine.collect.submit');
        Route::post('library/fine/waive/{id}',        [LibraryController::class, 'fineWaive'])          ->name('library.fine.waive');
        Route::get ('library/fine/report',            [LibraryController::class, 'fineReport'])         ->name('library.fine.report');
    });
});

// ── Chat (gated: feature:chat) ────────────────────────────────────────────────
Route::middleware('check_feature:chat')->group(function () {
    Route::get ('chat',                    [ChatController::class, 'chat'])                ->name('chat.index');
    Route::post('chat/submit',             [ChatController::class, 'submitChat'])          ->name('chat.submit');
    Route::post('chat/get_messages',       [ChatController::class, 'getChatMessages'])     ->name('chat.messages');
    Route::post('chat/new_messages',       [ChatController::class, 'getNewMessages'])      ->name('chat.new_messages');
    Route::post('chat/delete_message',     [ChatController::class, 'deleteMessage'])       ->name('chat.delete');
    Route::post('chat/search_user',        [ChatController::class, 'getChatSearchUser'])   ->name('chat.search_user');
    Route::post('chat/search_all_users',   [ChatController::class, 'searchAllUsers'])      ->name('chat.search_all');
    Route::get ('chat/global-unread',      [ChatController::class, 'globalUnread'])        ->name('chat.global_unread');
});

// ── AI Notice Generator ───────────────────────────────────────────────────────
Route::middleware(['check_feature:ai_notices', 'ai.consent'])->group(function () {
    Route::get ('communicate/notice_board/ai-generate',                 [AiNoticeController::class, 'create'])   ->name('communicate.notice_board.ai.create');
    Route::post('communicate/notice_board/ai-generate',                 [AiNoticeController::class, 'generate']) ->name('communicate.notice_board.ai.generate');
    Route::post('communicate/notice_board/ai-generate/{draft}/approve', [AiNoticeController::class, 'approve'])  ->name('communicate.notice_board.ai.approve');
    Route::post('communicate/notice_board/ai-generate/{draft}/reject',  [AiNoticeController::class, 'reject'])   ->name('communicate.notice_board.ai.reject');
});

// ── AI SMS Generator ──────────────────────────────────────────────────────────
Route::middleware(['check_feature:ai_sms', 'ai.consent'])->group(function () {
    Route::get ('communicate/sms/ai-generate',                 [AiSmsController::class, 'create'])   ->name('communicate.sms.ai.create');
    Route::post('communicate/sms/ai-generate',                 [AiSmsController::class, 'generate']) ->name('communicate.sms.ai.generate');
    Route::post('communicate/sms/ai-generate/{draft}/approve', [AiSmsController::class, 'approve'])  ->name('communicate.sms.ai.approve');
    Route::post('communicate/sms/ai-generate/{draft}/reject',  [AiSmsController::class, 'reject'])   ->name('communicate.sms.ai.reject');
});

// ── AI Homework Generator ─────────────────────────────────────────────────────
Route::middleware(['check_feature:ai_homework', 'ai.consent'])->group(function () {
    Route::get ('homework/ai-generate',                 [AiHomeworkController::class, 'create'])   ->name('homework.ai.create');
    Route::post('homework/ai-generate',                 [AiHomeworkController::class, 'generate']) ->name('homework.ai.generate');
    Route::post('homework/ai-generate/{draft}/approve', [AiHomeworkController::class, 'approve'])  ->name('homework.ai.approve');
    Route::post('homework/ai-generate/{draft}/reject',  [AiHomeworkController::class, 'reject'])   ->name('homework.ai.reject');
});

// ── AI Report Remarks Generator ───────────────────────────────────────────────
Route::middleware(['check_feature:ai_report_remarks', 'ai.consent'])->group(function () {
    Route::get ('report-remarks/ai-generate',                 [AiReportRemarkController::class, 'create'])   ->name('report_remarks.ai.create');
    Route::post('report-remarks/ai-generate',                 [AiReportRemarkController::class, 'generate']) ->name('report_remarks.ai.generate');
    Route::post('report-remarks/ai-generate/{draft}/approve', [AiReportRemarkController::class, 'approve'])  ->name('report_remarks.ai.approve');
    Route::post('report-remarks/ai-generate/{draft}/reject',  [AiReportRemarkController::class, 'reject'])   ->name('report_remarks.ai.reject');
});

// ── Communication — notices and email ────────────────────────────────────────
Route::middleware('check_feature:communication')->group(function () {
    Route::get ('communicate/notice_board',             [CommunicateController::class, 'noticeBoard'])       ->name('communicate.notice_board');
    Route::get ('communicate/notice_board/add',         [CommunicateController::class, 'addNoticeBoard'])    ->name('communicate.notice_board.add');
    Route::post('communicate/notice_board/add',         [CommunicateController::class, 'insertNoticeBoard']) ->name('communicate.notice_board.insert');
    Route::get ('communicate/notice_board/edit/{id}',   [CommunicateController::class, 'editNoticeBoard'])   ->name('communicate.notice_board.edit');
    Route::post('communicate/notice_board/edit/{id}',   [CommunicateController::class, 'updateNoticeBoard']) ->name('communicate.notice_board.update');
    Route::get ('communicate/notice_board/delete/{id}', [CommunicateController::class, 'deleteNoticeBoard']) ->name('communicate.notice_board.delete');
    Route::get ('communicate/send_email',               [CommunicateController::class, 'sendEmail'])         ->name('communicate.send_email');
    Route::post('communicate/send_email',               [CommunicateController::class, 'sendEmailUser'])     ->name('communicate.send_email.send');
    Route::post('communicate/bulk-email',               [CommunicateController::class, 'bulkEmail'])         ->name('communicate.bulk_email');
    Route::get ('communicate/send-sms',                 [CommunicateController::class, 'sendSmsPage'])       ->name('communicate.send_sms');
    Route::post('communicate/bulk-sms',                 [CommunicateController::class, 'bulkSms'])           ->name('communicate.bulk_sms');
    Route::get ('communicate/search_user',              [CommunicateController::class, 'searchEmail'])       ->name('communicate.search_user');
});

// ── Web Push subscription endpoints ──────────────────────────────────────────
Route::middleware(['auth'])->prefix('push')->name('push.')->group(function () {
    Route::get ('vapid-key',    [PushSubscriptionController::class, 'vapidKey'])   ->name('vapid_key');
    Route::post('subscribe',    [PushSubscriptionController::class, 'subscribe'])  ->name('subscribe');
    Route::post('unsubscribe',  [PushSubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
});

Route::get ('notifications',           [NotificationCenterController::class, 'index'])       ->name('notifications.index');
Route::get ('notifications/global',    [NotificationCenterController::class, 'global'])      ->name('notifications.global');
Route::post('notifications/mark-read', [NotificationCenterController::class, 'markAllRead']) ->name('notifications.mark_read');
Route::get ('notifications/{id}/read', [NotificationCenterController::class, 'read'])        ->name('notifications.read');
Route::patch('notifications/preferences', [NotificationCenterController::class, 'updatePreferences'])
    ->name('notifications.preferences.update');

// ── Reception ────────────────────────────────────────────────────────────────
Route::prefix('reception')->name('reception.')->middleware(['check_feature:reception', 'can_access:reception'])->group(function () {
    Route::get('/', [ReceptionController::class, 'dashboard'])->name('dashboard');

    Route::get('enquiries', [ReceptionController::class, 'enquiries'])->name('enquiries');
    Route::post('enquiries', [ReceptionController::class, 'storeEnquiry'])->name('enquiries.store');
    Route::put('enquiries/{enquiry}', [ReceptionController::class, 'updateEnquiry'])->name('enquiries.update');
    Route::delete('enquiries/{enquiry}', [ReceptionController::class, 'destroyEnquiry'])->name('enquiries.destroy');

    Route::get('postal', [ReceptionController::class, 'postal'])->name('postal');
    Route::post('postal', [ReceptionController::class, 'storePostal'])->name('postal.store');
    Route::put('postal/{postal}', [ReceptionController::class, 'updatePostal'])->name('postal.update');
    Route::delete('postal/{postal}', [ReceptionController::class, 'destroyPostal'])->name('postal.destroy');

    Route::get('calls', [ReceptionController::class, 'calls'])->name('calls');
    Route::post('calls', [ReceptionController::class, 'storeCall'])->name('calls.store');
    Route::put('calls/{call}', [ReceptionController::class, 'updateCall'])->name('calls.update');
    Route::delete('calls/{call}', [ReceptionController::class, 'destroyCall'])->name('calls.destroy');

    Route::get('visitors', [ReceptionController::class, 'visitors'])->name('visitors');
    Route::post('visitors', [ReceptionController::class, 'storeVisitor'])->name('visitors.store');
    Route::put('visitors/{visitor}', [ReceptionController::class, 'updateVisitor'])->name('visitors.update');
    Route::delete('visitors/{visitor}', [ReceptionController::class, 'destroyVisitor'])->name('visitors.destroy');

    Route::get('complaints', [ReceptionController::class, 'complaints'])->name('complaints');
    Route::post('complaints', [ReceptionController::class, 'storeComplaint'])->name('complaints.store');
    Route::put('complaints/{complaint}', [ReceptionController::class, 'updateComplaint'])->name('complaints.update');
    Route::delete('complaints/{complaint}', [ReceptionController::class, 'destroyComplaint'])->name('complaints.destroy');

    Route::get('config', [ReceptionController::class, 'config'])->name('config');
    Route::post('config', [ReceptionController::class, 'storeConfig'])->name('config.store');
    Route::put('config/{reference}', [ReceptionController::class, 'updateConfig'])->name('config.update');
    Route::delete('config/{reference}', [ReceptionController::class, 'destroyConfig'])->name('config.destroy');

});

// ── Operations — Certificates & ID Cards ─────────────────────────────────────
Route::middleware('check_feature:certificate')->group(function () {
    Route::get ('certificate/list',              [CertificateTemplateController::class, 'list'])             ->name('certificate.list');
    Route::get ('certificate/add',               [CertificateTemplateController::class, 'add'])              ->name('certificate.add');
    Route::post('certificate/add',               [CertificateTemplateController::class, 'insert'])           ->name('certificate.insert');
    Route::get ('certificate/edit/{id}',         [CertificateTemplateController::class, 'edit'])             ->name('certificate.edit');
    Route::post('certificate/edit/{id}',         [CertificateTemplateController::class, 'update'])           ->name('certificate.update');
    Route::get ('certificate/delete/{id}',       [CertificateTemplateController::class, 'delete'])           ->name('certificate.delete');
    Route::match(['get', 'post'], 'certificate/student-generate',  [CertificateTemplateController::class, 'studentGenerate'])  ->name('certificate.student-generate');
    Route::post('certificate/student-print',     [CertificateTemplateController::class, 'studentPrint'])     ->name('certificate.student-print');
    Route::match(['get', 'post'], 'certificate/employee-generate', [CertificateTemplateController::class, 'employeeGenerate']) ->name('certificate.employee-generate');
    Route::post('certificate/employee-print',    [CertificateTemplateController::class, 'employeePrint'])    ->name('certificate.employee-print');
});

Route::middleware('check_feature:id_cards')->group(function () {
    Route::get ('id_card/list',                  [IdCardController::class, 'list'])            ->name('id-card.list');
    Route::get ('id_card/add',                   [IdCardController::class, 'add'])             ->name('id-card.add');
    Route::post('id_card/add',                   [IdCardController::class, 'insert'])          ->name('id-card.insert');
    Route::get ('id_card/edit/{id}',             [IdCardController::class, 'edit'])            ->name('id-card.edit');
    Route::post('id_card/edit/{id}',             [IdCardController::class, 'update'])          ->name('id-card.update');
    Route::get ('id_card/delete/{id}',           [IdCardController::class, 'delete'])          ->name('id-card.delete');
    Route::get ('id_card/student_generate',      [IdCardController::class, 'studentGenerate']) ->name('id-card.student-generate');
    Route::get ('id_card/staff_generate',        [IdCardController::class, 'staffGenerate'])   ->name('id-card.staff-generate');
    Route::post('id_card/print',                 [IdCardController::class, 'print'])           ->name('id-card.print');
});

Route::prefix('report-card')->name('report-card.')->middleware('check_feature:examination')->group(function () {
    Route::get ('templates',             [ExaminationController::class, 'marksheetTemplate'])       ->name('templates');
    Route::post('templates',             [ExaminationController::class, 'marksheetTemplateStore'])  ->name('templates.store');
    Route::get ('templates/delete/{id}', [ExaminationController::class, 'marksheetTemplateDelete'])->name('templates.delete');
});

// ── Employee CRUD ──────────────────────────────────────────────────────────────
Route::get   ('employees',           [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'index'])  ->name('employees.index');
Route::get   ('employees/export',    [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'export']) ->name('employees.export');
Route::get   ('employees/create',    [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'create']) ->name('employees.create');
Route::patch ('employees/{id}/personal-permissions', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'updatePersonalPermissions'])->name('employees.personal-permissions.update');
Route::get   ('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'show'])   ->name('employees.show');
Route::post  ('employees',           [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'store'])  ->name('employees.store');
Route::get   ('employees/{id}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'edit'])   ->name('employees.edit');
Route::put   ('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'update']) ->name('employees.update');
Route::delete('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'destroy'])->name('employees.destroy');

// ── Attendance ────────────────────────────────────────────────────────────────
Route::middleware('check_feature:attendance')->group(function () {
    Route::get ('attendance/student_attendance',               [AttendanceController::class, 'studentAttendance'])->name('attendance.student');
    Route::post('attendance/student_attendance_save',          [AttendanceController::class, 'saveStudentAttendance'])->name('attendance.student.save');
    Route::get ('attendance/attendance_report',                [AttendanceController::class, 'studentReport'])->name('attendance.student.report');
    Route::get ('attendance/attendance_report/export',         [AttendanceController::class, 'exportStudentReport'])->name('attendance.student.export');
    Route::get ('attendance/teacher_attendance',               [AttendanceController::class, 'employeeAttendance'])->name('attendance.employee');
    Route::post('attendance/teacher_attendance/save',          [AttendanceController::class, 'saveEmployeeAttendance'])->name('attendance.employee.save');
    Route::get ('attendance/teacher_attendance_report',        [AttendanceController::class, 'employeeReport'])->name('attendance.employee.report');
    Route::get ('attendance/teacher_attendance_report/export', [AttendanceController::class, 'exportEmployeeReport'])->name('attendance.employee.export');

    // ── New advanced attendance features ─────────────────────────────────
    Route::get ('attendance/dashboard',                        [AttendanceController::class, 'dashboard'])->name('attendance.dashboard');
    Route::get ('attendance/calendar-data',                    [AttendanceController::class, 'calendarData'])->name('attendance.calendar-data');
    Route::get ('attendance/at-risk',                          [AttendanceController::class, 'atRiskAlert'])->name('attendance.at-risk');
    Route::get ('attendance/student-portal',                   [AttendanceController::class, 'studentPortal'])->name('attendance.student-portal');

    // HE subject-wise attendance
    Route::get ('attendance/he-subject',                       [AttendanceController::class, 'heSubjectAttendance'])->name('attendance.he-subject');
    Route::post('attendance/he-subject/save',                  [AttendanceController::class, 'saveHeSubjectAttendance'])->name('attendance.he-subject.save');
    Route::get ('attendance/he-subject/summary',               [AttendanceController::class, 'heStudentSubjectSummary'])->name('attendance.he-subject.summary');

    // ── AI Attendance Insight (Pro/Max) ───────────────────────────────────
    Route::middleware(['check_feature:ai_attendance_insight', 'ai.consent'])->group(function () {
        Route::get ('attendance/ai-insight',          fn () => app(AiInsightController::class)->show('attendance'))    ->name('attendance.ai-insight');
        Route::post('attendance/ai-insight/generate', fn () => app(AiInsightController::class)->generate('attendance'))->name('attendance.ai-insight.generate');
        Route::post('attendance/ai-insight/discard',  fn () => app(AiInsightController::class)->discard('attendance')) ->name('attendance.ai-insight.discard');
    });
});

// ── Examination ─────────────────────────────────────────────────────────────
Route::prefix('examination')->name('examination.')->middleware('check_feature:examination')->group(function () {
    Route::get('exam/list', [ExaminationController::class, 'exam_list'])->name('exam.list');
    Route::get('exam/add', [ExaminationController::class, 'exam_add'])->name('exam.add');
    Route::post('exam/add', [ExaminationController::class, 'exam_insert'])->name('exam.insert');
    Route::get('exam/edit/{id}', [ExaminationController::class, 'exam_edit'])->name('exam.edit');
    Route::post('exam/edit/{id}', [ExaminationController::class, 'exam_update'])->name('exam.update');
    Route::get('exam/delete/{id}', [ExaminationController::class, 'exam_delete'])->name('exam.delete');

    Route::get('exam_term', [ExaminationController::class, 'examTerm'])->name('exam-term');
    Route::post('exam_term', [ExaminationController::class, 'examTermStore'])->name('exam-term.store');
    Route::get('exam_term/delete/{id}', [ExaminationController::class, 'examTermDelete'])->name('exam-term.delete');

    Route::get('exam_hall', [ExaminationController::class, 'examHall'])->name('exam-hall');
    Route::post('exam_hall', [ExaminationController::class, 'examHallStore'])->name('exam-hall.store');
    Route::get('exam_hall/delete/{id}', [ExaminationController::class, 'examHallDelete'])->name('exam-hall.delete');

    Route::get('mark_distribution', [ExaminationController::class, 'markDistribution'])->name('mark-distribution');
    Route::post('mark_distribution', [ExaminationController::class, 'markDistributionStore'])->name('mark-distribution.store');
    Route::get('mark_distribution/delete/{id}', [ExaminationController::class, 'markDistributionDelete'])->name('mark-distribution.delete');

    Route::get('marksheet_template', [ExaminationController::class, 'marksheetTemplate'])->name('marksheet-template');
    Route::post('marksheet_template', [ExaminationController::class, 'marksheetTemplateStore'])->name('marksheet-template.store');
    Route::get('marksheet_template/delete/{id}', [ExaminationController::class, 'marksheetTemplateDelete'])->name('marksheet-template.delete');

    Route::get('ajax/sections', [ExaminationController::class, 'ajaxSections'])->name('ajax.sections');
    Route::get('ajax/subjects', [ExaminationController::class, 'ajaxSubjects'])->name('ajax.subjects');

    Route::get('schedule_list', [ExaminationController::class, 'scheduleList'])->name('schedule.list');
    Route::get('exam_schedule', [ExaminationController::class, 'exam_schedule'])->name('schedule');
    Route::post('exam_schedule_insert', [ExaminationController::class, 'exam_schedule_insert'])->name('schedule.insert');
    Route::get('exam_schedule/delete/{id}', [ExaminationController::class, 'examDateDelete'])->name('schedule.delete');
    Route::get('he_exam_schedule', [ExaminationController::class, 'heExamSchedule'])->name('he-schedule');
    Route::post('he_exam_schedule_insert', [ExaminationController::class, 'heExamScheduleInsert'])->name('he-schedule.insert');

    Route::get('marks_register', [ExaminationController::class, 'marksRegister'])->name('marks-register');
    Route::post('submit_marks_register', [ExaminationController::class, 'submitMarksRegister'])->name('marks-register.submit');
    Route::get('generate_position', [ExaminationController::class, 'generatePosition'])->name('generate-position');
    Route::get('grade_sheet', [ExaminationController::class, 'gradeSheet'])->name('grade-sheet');

    Route::get('marks_grade/list', [ExaminationController::class, 'marks_grade_list'])->name('marks-grade.list');
    Route::get('marks_grade/add', [ExaminationController::class, 'marks_grade_add'])->name('marks-grade.add');
    Route::post('marks_grade/add', [ExaminationController::class, 'marks_grade_insert'])->name('marks-grade.insert');
    Route::get('marks_grade/edit/{id}', [ExaminationController::class, 'marks_grade_edit'])->name('marks-grade.edit');
    Route::post('marks_grade/edit/{id}', [ExaminationController::class, 'marks_grade_update'])->name('marks-grade.update');
    Route::get('marks_grade/delete/{id}', [ExaminationController::class, 'marks_grade_delete'])->name('marks-grade.delete');

    // ── AI Exam Insight (Pro/Max) ─────────────────────────────────────────
    Route::middleware(['check_feature:ai_exam_insight', 'ai.consent'])->group(function () {
        Route::get ('ai-insight',          fn () => app(AiInsightController::class)->show('exam'))    ->name('ai-insight');
        Route::post('ai-insight/generate', fn () => app(AiInsightController::class)->generate('exam'))->name('ai-insight.generate');
        Route::post('ai-insight/discard',  fn () => app(AiInsightController::class)->discard('exam')) ->name('ai-insight.discard');
    });
});

// ── Staff Payroll & Advanced Finance Reports ────────────────────────────────
Route::middleware('check_feature:human_resource')->group(function () {
    Route::get('payroll/templates', [StaffPayrollController::class, 'templates'])->name('payroll.templates');
    Route::post('payroll/templates', [StaffPayrollController::class, 'storeTemplate'])->name('payroll.templates.store');
    Route::put('payroll/templates/{template}', [StaffPayrollController::class, 'updateTemplate'])->name('payroll.templates.update');
    Route::delete('payroll/templates/{template}', [StaffPayrollController::class, 'destroyTemplate'])->name('payroll.templates.destroy');
    Route::get('payroll/assignments', [StaffPayrollController::class, 'assignments'])->name('payroll.assignments');
    Route::post('payroll/assignments', [StaffPayrollController::class, 'storeAssignments'])->name('payroll.assignments.store');
    Route::get('payroll/payments', [StaffPayrollController::class, 'payments'])->name('payroll.payments');
    Route::post('payroll/payments/{employee}', [StaffPayrollController::class, 'generatePayment'])->name('payroll.payments.generate');
    Route::get('payroll/advances', [StaffPayrollController::class, 'advances'])->name('payroll.advances');
    Route::post('payroll/advances', [StaffPayrollController::class, 'storeAdvance'])->name('payroll.advances.store');
    Route::patch('payroll/advances/{advance}/status', [StaffPayrollController::class, 'updateAdvanceStatus'])
        ->middleware('can_access:finance_workspace')
        ->name('payroll.advances.status');
    Route::get('payroll/leave-categories', [StaffPayrollController::class, 'leaveCategories'])->name('payroll.leave-categories');
    Route::post('payroll/leave-categories', [StaffPayrollController::class, 'storeLeaveCategory'])->name('payroll.leave-categories.store');
    Route::get('payroll/leaves', [StaffPayrollController::class, 'leaveApplications'])->name('payroll.leaves');
    Route::post('payroll/leaves', [StaffPayrollController::class, 'storeLeaveApplication'])->name('payroll.leaves.store');
    Route::patch('payroll/leaves/{leave}/status', [StaffPayrollController::class, 'updateLeaveStatus'])->name('payroll.leaves.status');
    Route::get('payroll/awards', [StaffPayrollController::class, 'awards'])->name('payroll.awards');
    Route::post('payroll/awards', [StaffPayrollController::class, 'storeAward'])->name('payroll.awards.store');
    Route::patch('staff-payslips/{staffPayslip}/mark-paid', [StaffPayslipController::class, 'markPaid'])->name('staff-payslips.mark-paid');
    Route::get('staff-payslips/create', [StaffPayslipController::class, 'create'])->name('staff-payslips.create');
    Route::resource('staff-payslips', StaffPayslipController::class)->except(['create'])->names('staff-payslips');
    Route::get('finance-report', [FinanceReportController::class, 'index'])->name('finance-report.index');

    // ── Payroll Runs (generate + approve + ledger) ─────────────────────────
    Route::get   ('payroll/runs',                     [PayrollRunController::class, 'index'])        ->name('payroll.runs.index');
    Route::post  ('payroll/runs/generate',            [PayrollRunController::class, 'generate'])     ->name('payroll.runs.generate');
    Route::get   ('payroll/runs/{period}',            [PayrollRunController::class, 'show'])         ->name('payroll.runs.show');
    Route::post  ('payroll/runs/{period}/approve',    [PayrollRunController::class, 'approve'])      ->name('payroll.runs.approve');
    Route::post  ('payroll/runs/{period}/post-ledger',[PayrollRunController::class, 'postToLedger']) ->name('payroll.runs.post-ledger');

    // ── Payroll Adjustments ────────────────────────────────────────────────
    Route::get   ('payroll/adjustments',                          [PayrollAdjustmentController::class, 'index'])        ->name('payroll.adjustments.index');
    Route::post  ('payroll/adjustments',                          [PayrollAdjustmentController::class, 'store'])        ->name('payroll.adjustments.store');
    Route::patch ('payroll/adjustments/{payrollAdjustment}/status',[PayrollAdjustmentController::class, 'updateStatus'])
        ->middleware('can_access:finance_workspace')
        ->name('payroll.adjustments.status');
    Route::post  ('payroll/adjustments/sync-attendance',          [PayrollAdjustmentController::class, 'syncAttendance'])->name('payroll.adjustments.sync-attendance');
    Route::post  ('payroll/adjustments/sync-timetable',           [PayrollAdjustmentController::class, 'syncTimetable']) ->name('payroll.adjustments.sync-timetable');

    // ── Payroll Tax Config ────────────────────────────────────────────────
    Route::get   ('payroll/tax-config',               [PayrollTaxConfigController::class, 'index'])  ->name('payroll.tax-config.index');
    Route::post  ('payroll/tax-config',               [PayrollTaxConfigController::class, 'store'])  ->name('payroll.tax-config.store');
    Route::put   ('payroll/tax-config/{payrollTaxConfig}', [PayrollTaxConfigController::class, 'update'])->name('payroll.tax-config.update');

    // ── Payroll Attendance Locks ──────────────────────────────────────────
    Route::get   ('payroll/attendance-locks',          [PayrollAttendanceLockController::class, 'index'])   ->name('payroll.attendance-locks.index');
    Route::post  ('payroll/attendance-locks',          [PayrollAttendanceLockController::class, 'store'])   ->name('payroll.attendance-locks.store');
    Route::delete('payroll/attendance-locks/{payrollAttendanceLock}', [PayrollAttendanceLockController::class, 'destroy'])->name('payroll.attendance-locks.destroy');

    // ── Staff Loans ───────────────────────────────────────────────────────
    Route::get   ('staff/loans',              [StaffLoanController::class, 'index'])   ->name('staff.loans.index');
    Route::post  ('staff/loans',              [StaffLoanController::class, 'store'])   ->name('staff.loans.store');
    Route::get   ('staff/loans/{staffLoan}',  [StaffLoanController::class, 'show'])    ->name('staff.loans.show');
    Route::patch ('staff/loans/{staffLoan}',  [StaffLoanController::class, 'update'])  ->name('staff.loans.update');
    Route::delete('staff/loans/{staffLoan}',  [StaffLoanController::class, 'destroy']) ->name('staff.loans.destroy');

    // ── Staff Contracts ───────────────────────────────────────────────────
    Route::get   ('staff/contracts',                  [StaffContractController::class, 'index'])          ->name('staff.contracts.index');
    Route::post  ('staff/contracts',                  [StaffContractController::class, 'storeContract'])   ->name('staff.contracts.store');
    Route::put   ('staff/contracts/{contract}',       [StaffContractController::class, 'updateContract'])  ->name('staff.contracts.update');
    Route::post  ('staff/contracts/availability/{staff}', [StaffContractController::class, 'saveAvailability'])->name('staff.contracts.availability');
    Route::post  ('staff/contracts/duty',             [StaffContractController::class, 'storeDuty'])       ->name('staff.contracts.duty');
});

// ── Smart Timetable ────────────────────────────────────────────────────────
Route::middleware('check_feature:smart_timetable')->prefix('smart-timetable')->name('smart-timetable.')->group(function () {
    Route::get   ('setup',                              [SmartTimetableController::class, 'setup'])                ->name('setup');
    Route::post  ('classrooms',                         [SmartTimetableController::class, 'storeClassroom'])       ->name('classrooms.store');
    Route::put   ('classrooms/{classroom}',             [SmartTimetableController::class, 'updateClassroom'])      ->name('classrooms.update');
    Route::delete('classrooms/{classroom}',             [SmartTimetableController::class, 'destroyClassroom'])     ->name('classrooms.destroy');
    Route::post  ('operating-days',                     [SmartTimetableController::class, 'saveOperatingDays'])    ->name('operating-days.save');
    Route::post  ('time-slots',                         [SmartTimetableController::class, 'storeTimeSlot'])        ->name('time-slots.store');
    Route::put   ('time-slots/{timeSlot}',              [SmartTimetableController::class, 'updateTimeSlot'])       ->name('time-slots.update');
    Route::delete('time-slots/{timeSlot}',              [SmartTimetableController::class, 'destroyTimeSlot'])      ->name('time-slots.destroy');
    Route::get   ('substitutions',                      [SmartTimetableController::class, 'substitutions'])        ->name('substitutions');
    Route::get   ('substitutions/free-teachers',        [SmartTimetableController::class, 'freeTeachers'])         ->name('substitutions.free-teachers');
    Route::post  ('substitutions',                      [SmartTimetableController::class, 'storeSubstitution'])    ->name('substitutions.store');
    Route::get   ('exchanges',                          [SmartTimetableController::class, 'exchanges'])            ->name('exchanges');
    Route::post  ('exchanges',                          [SmartTimetableController::class, 'storeExchange'])        ->name('exchanges.store');
    Route::get   ('workload',                           [SmartTimetableController::class, 'workload'])             ->name('workload');
    Route::post  ('workload/adjustments',               [SmartTimetableController::class, 'storeWorkloadAdjustment'])->name('workload.adjustments.store');
});

// ── Homework & Assignments ─────────────────────────────────────────────────
Route::middleware('check_feature:homework')->group(function () {
    Route::get('tasks/ajax/sections', [AcademicTaskController::class, 'sectionsByClass'])->name('tasks.ajax.sections');
    Route::get('tasks/ajax/subjects', [AcademicTaskController::class, 'subjectsByClassSection'])->name('tasks.ajax.subjects');

    Route::get('homework/homework', fn () => app(AcademicTaskController::class)->index(request(), 'homework'))->name('homework.index');
    Route::get('homework/homework/add', fn () => app(AcademicTaskController::class)->create('homework'))->name('homework.create');
    Route::post('homework/homework/add', fn () => app(AcademicTaskController::class)->store(request(), 'homework'))->name('homework.store');
    Route::get('homework/homework/edit/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->edit('homework', $task))->name('homework.edit');
    Route::post('homework/homework/edit/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->update($request, 'homework', $task))->name('homework.update');
    Route::match(['get', 'post'], 'homework/homework/delete/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->destroy('homework', $task))->name('homework.destroy');
    Route::get('homework/homework/submitted/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->submissions($request, 'homework', $task))->name('homework.submissions');
    Route::get('homework/homework_report', fn (Request $request) => app(AcademicTaskController::class)->submissions($request, 'homework'))->name('homework.report');
    Route::post('homework/homework/submissions/{submission}/evaluate', fn (Request $request, HomeworkSubmitModel $submission) => app(AcademicTaskController::class)->evaluate($request, 'homework', $submission))->name('homework.evaluate');

    Route::get('assignments', fn (Request $request) => app(AcademicTaskController::class)->index($request, 'assignment'))->name('assignments.index');
    Route::get('assignments/create', fn () => app(AcademicTaskController::class)->create('assignment'))->name('assignments.create');
    Route::post('assignments', fn (Request $request) => app(AcademicTaskController::class)->store($request, 'assignment'))->name('assignments.store');
    Route::get('assignments/{task}/edit', fn (HomeworkModel $task) => app(AcademicTaskController::class)->edit('assignment', $task))->name('assignments.edit');
    Route::put('assignments/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->update($request, 'assignment', $task))->name('assignments.update');
    Route::delete('assignments/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->destroy('assignment', $task))->name('assignments.destroy');
    Route::get('assignments/{task}/submissions', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->submissions($request, 'assignment', $task))->name('assignments.submissions');
    Route::get('assignments-report', fn (Request $request) => app(AcademicTaskController::class)->submissions($request, 'assignment'))->name('assignments.report');
    Route::post('assignments/submissions/{submission}/evaluate', fn (Request $request, HomeworkSubmitModel $submission) => app(AcademicTaskController::class)->evaluate($request, 'assignment', $submission))->name('assignments.evaluate');
});

// ── Finance Workspace ────────────────────────────────────────────────────────
Route::group([], function () {
    Route::get('finance', [FinanceWorkspaceController::class, 'dashboard'])->name('finance.dashboard');
    Route::get('finance/approvals', [FinanceApprovalController::class, 'index'])
        ->middleware('can_access:finance_workspace')
        ->name('finance.approvals.index');
    Route::post('finance/approvals/{financeApprovalRequest}/approve', [FinanceApprovalController::class, 'approve'])
        ->middleware('can_access:finance_workspace')
        ->name('finance.approvals.approve');
    Route::post('finance/approvals/{financeApprovalRequest}/reject', [FinanceApprovalController::class, 'reject'])
        ->middleware('can_access:finance_workspace')
        ->name('finance.approvals.reject');
});

// ── Office Accounting ────────────────────────────────────────────────────────
Route::middleware(['check_feature:office_accounting', 'can_access:office_accounting,finance_workspace'])->group(function () {
    Route::get('office-accounting/dashboard', [OfficeAccountingController::class, 'dashboard'])->name('office-accounting.dashboard');
    Route::get('office-accounting/advanced-report', [FinanceReportController::class, 'index'])->name('office-accounting.advanced-report');
    Route::get('office-accounting/accounts', [OfficeAccountingController::class, 'accounts'])->name('office-accounting.accounts');
    Route::post('office-accounting/accounts', [OfficeAccountingController::class, 'storeAccount'])->name('office-accounting.accounts.store');
    Route::put('office-accounting/accounts/{account}', [OfficeAccountingController::class, 'updateAccount'])->name('office-accounting.accounts.update');
    Route::delete('office-accounting/accounts/{account}', [OfficeAccountingController::class, 'destroyAccount'])->name('office-accounting.accounts.destroy');
    Route::get('office-accounting/deposits', [OfficeAccountingController::class, 'deposits'])->name('office-accounting.deposits');
    Route::get('office-accounting/expenses', [OfficeAccountingController::class, 'expenses'])->name('office-accounting.expenses');
    Route::post('office-accounting/transactions/{type}', [OfficeAccountingController::class, 'storeTransaction'])->name('office-accounting.transactions.store');
    Route::get('office-accounting/transactions', [OfficeAccountingController::class, 'transactions'])->name('office-accounting.transactions');
    Route::get('office-accounting/voucher-heads', [OfficeAccountingController::class, 'voucherHeads'])->name('office-accounting.voucher-heads');
    Route::post('office-accounting/voucher-heads', [OfficeAccountingController::class, 'storeVoucherHead'])->name('office-accounting.voucher-heads.store');
    Route::put('office-accounting/voucher-heads/{head}', [OfficeAccountingController::class, 'updateVoucherHead'])->name('office-accounting.voucher-heads.update');
    Route::delete('office-accounting/voucher-heads/{head}', [OfficeAccountingController::class, 'destroyVoucherHead'])->name('office-accounting.voucher-heads.destroy');
});

// ── Health Management ────────────────────────────────────────────────────────
Route::middleware('check_feature:health')->group(function () {
    Route::get('health', [HealthController::class, 'dashboard'])->name('health.dashboard');
    Route::get('health/clinic', [HealthController::class, 'clinic'])->name('health.clinic');
    Route::post('health/clinic', [HealthController::class, 'storeClinicVisit'])->name('health.clinic.store');
    Route::put('health/clinic/{visit}', [HealthController::class, 'updateClinicVisit'])->name('health.clinic.update');
    Route::post('health/clinic/{visit}/discharge', [HealthController::class, 'dischargeVisit'])->name('health.clinic.discharge');
    Route::get('health/students', [HealthController::class, 'studentRecords'])->name('health.students');
    Route::get('health/students/{studentId}/edit', [HealthController::class, 'editStudentRecord'])->name('health.students.edit');
    Route::post('health/students/{studentId}', [HealthController::class, 'saveStudentRecord'])->name('health.students.save');
    Route::get('health/staff', [HealthController::class, 'staffRecords'])->name('health.staff');
    Route::get('health/staff/{staffId}/edit', [HealthController::class, 'editStaffRecord'])->name('health.staff.edit');
    Route::post('health/staff/{staffId}', [HealthController::class, 'saveStaffRecord'])->name('health.staff.save');
    Route::get('health/vaccinations', [HealthController::class, 'vaccinations'])->name('health.vaccinations');
    Route::post('health/vaccinations', [HealthController::class, 'storeVaccination'])->name('health.vaccinations.store');
    Route::post('health/vaccinations/{record}/given', [HealthController::class, 'markVaccineGiven'])->name('health.vaccinations.given');
    Route::post('health/vaccinations/{record}/skip', [HealthController::class, 'skipVaccine'])->name('health.vaccinations.skip');
});

// ── Inventory ────────────────────────────────────────────────────────────────
Route::middleware('check_feature:inventory')->group(function () {
    Route::get('inventory', [InventoryController::class, 'dashboard'])->name('inventory.dashboard');
    Route::get('inventory/category', [InventoryController::class, 'categories'])->name('inventory.categories');
    Route::post('inventory/category', [InventoryController::class, 'storeCategory'])->name('inventory.categories.store');
    Route::delete('inventory/category/{category}', [InventoryController::class, 'destroyCategory'])->name('inventory.categories.destroy');
    Route::get('inventory/unit', [InventoryController::class, 'units'])->name('inventory.units');
    Route::post('inventory/unit', [InventoryController::class, 'storeUnit'])->name('inventory.units.store');
    Route::delete('inventory/unit/{unit}', [InventoryController::class, 'destroyUnit'])->name('inventory.units.destroy');
    Route::get('inventory/store', [InventoryController::class, 'stores'])->name('inventory.stores');
    Route::post('inventory/store', [InventoryController::class, 'storeStore'])->name('inventory.stores.store');
    Route::delete('inventory/store/{store}', [InventoryController::class, 'destroyStore'])->name('inventory.stores.destroy');
    Route::get('inventory/supplier', [InventoryController::class, 'suppliers'])->name('inventory.suppliers');
    Route::post('inventory/supplier', [InventoryController::class, 'storeSupplier'])->name('inventory.suppliers.store');
    Route::delete('inventory/supplier/{supplier}', [InventoryController::class, 'destroySupplier'])->name('inventory.suppliers.destroy');
    Route::get('inventory/product', [InventoryController::class, 'products'])->name('inventory.products');
    Route::post('inventory/product', [InventoryController::class, 'storeProduct'])->name('inventory.products.store');
    Route::delete('inventory/product/{product}', [InventoryController::class, 'destroyProduct'])->name('inventory.products.destroy');
    Route::get('inventory/purchase', [InventoryController::class, 'purchases'])->name('inventory.purchases');
    Route::post('inventory/purchase/request', [InventoryController::class, 'storePurchaseRequest'])->name('inventory.purchases.requests.store');
    Route::post('inventory/purchase/request/{purchaseRequest}/receive', [InventoryController::class, 'receivePurchase'])->name('inventory.purchases.receive');
    Route::get('inventory/sales', [InventoryController::class, 'sales'])->name('inventory.sales');
    Route::post('inventory/sales', [InventoryController::class, 'storeSale'])->name('inventory.sales.store');
    Route::get('inventory/issue', [InventoryController::class, 'issues'])->name('inventory.issues');
    Route::post('inventory/issue', [InventoryController::class, 'storeIssue'])->name('inventory.issues.store');
    Route::get('inventory/ajax/users-by-designation', [InventoryController::class, 'usersByDesignation'])->name('inventory.users-by-designation');
    Route::get('inventory/ajax/products-by-category', [InventoryController::class, 'productsByCategory'])->name('inventory.products-by-category');
});

// ── Admission Category ─────────────────────────────────────────────────────────

Route::get   ('admission/online',         [OnlineAdmissionController::class, 'index']) ->name('admission.online');
Route::put   ('admission/online/{admission}', [OnlineAdmissionController::class, 'update'])->name('admission.online.update');
Route::get   ('admission/category',       [AdmissionCategoryController::class, 'index'])  ->name('admission.category');
Route::post  ('admission/category',       [AdmissionCategoryController::class, 'store'])  ->name('admission.category.store');
Route::put   ('admission/category/{id}',  [AdmissionCategoryController::class, 'update']) ->name('admission.category.update');
Route::delete('admission/category/{id}',  [AdmissionCategoryController::class, 'destroy'])->name('admission.category.destroy');

// ── Multi Class (student list by class+section) ────────────────────────────────
Route::middleware('check_feature:multi_class')->group(function () {
    Route::get('admission/multi-class', [AdmissionMultiClassController::class, 'index'])->name('admission.multi-class');
});

// ── Multiple Import ────────────────────────────────────────────────────────────
Route::get ('admission/import',         [AdmissionImportController::class, 'index'])    ->name('admission.import');
Route::post('admission/import',         [AdmissionImportController::class, 'store'])    ->name('admission.import.store');
Route::get ('admission/import/template', [AdmissionImportController::class, 'downloadTemplate'])->name('admission.import.template');
Route::get ('admission/import/sections', [AdmissionImportController::class, 'getSectionsForMapping'])->name('admission.import.sections');
Route::get ('admission/import/{id}', [AdmissionImportController::class, 'show'])->name('admission.import.show');
Route::get ('admission/import/{id}/mapping', [AdmissionImportController::class, 'mapping'])->name('admission.import.mapping');
Route::post('admission/import/{id}/mapping', [AdmissionImportController::class, 'applyMapping'])->name('admission.import.apply-mapping');
Route::post('admission/import/{id}/rollback', [AdmissionImportController::class, 'rollback'])->name('admission.import.rollback');
Route::post('admission/import/{id}/cancel', [AdmissionImportController::class, 'cancel'])->name('admission.import.cancel');

// ══════════════════════════════════════════════════════════════════════════════
// FEE MANAGEMENT  (gated: feature:fee_management)
// ══════════════════════════════════════════════════════════════════════════════
Route::middleware('check_feature:fee_management')->group(function () {

    // ── Fee Types ──────────────────────────────────────────────────────────────
    Route::get   ('fee_type/list',       [\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'index'])  ->name('fee_type.list');
    Route::get   ('fee_type/add',        [\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'create']) ->name('fee_type.add');
    Route::post  ('fee_type/add',        [\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'store'])  ->name('fee_type.store');
    Route::get   ('fee_type/edit/{id}',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'edit'])   ->name('fee_type.edit');
    Route::post  ('fee_type/edit/{id}',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'update']) ->name('fee_type.update');
    Route::get   ('fee_type/delete/{id}',[\App\Http\Controllers\Tenant\SMS\Admin\FeeTypeController::class, 'destroy'])->name('fee_type.delete');

    // ── Fee Groups ─────────────────────────────────────────────────────────────
    Route::get   ('fee_group/list',          [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'index'])        ->name('fee_group.list');
    Route::get   ('fee_group/add',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'create'])       ->name('fee_group.add');
    Route::post  ('fee_group/add',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'store'])        ->name('fee_group.store');
    Route::get   ('fee_group/edit/{id}',     [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'edit'])         ->name('fee_group.edit');
    Route::post  ('fee_group/update/{id}',   [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'update'])       ->name('fee_group.update');
    Route::get   ('fee_group/delete/{id}',   [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'destroy'])      ->name('fee_group.delete');
    Route::get   ('fee_group/allocate',         [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'allocateForm']) ->name('fee_group.allocate');
    Route::post  ('fee_group/allocate',         [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'allocateStore'])->name('fee_group.allocate.store');
    Route::get   ('fee_group/items/{id}',       [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'groupItems'])   ->name('fee_group.items');
    Route::get   ('fee_group/he-students',      [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'heStudents'])    ->name('fee_group.he-students');
    Route::get   ('fee_group/he-batches',       [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'heBatches'])     ->name('fee_group.he-batches');
    Route::get   ('fee_group/he-levels',        [\App\Http\Controllers\Tenant\SMS\Admin\FeeGroupController::class, 'heLevels'])      ->name('fee_group.he-levels');

    // ── Student Fees ───────────────────────────────────────────────────────────
    Route::get   ('fee/list',                [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'index'])         ->name('fee.list');
    Route::get   ('fee/add',                 [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'create'])        ->name('fee.add');
    Route::post  ('fee/add',                 [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'store'])         ->name('fee.store');
    Route::get   ('fee/edit/{id}',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'edit'])          ->name('fee.edit');
    Route::post  ('fee/edit/{id}',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'update'])        ->name('fee.update');
    Route::get   ('fee/delete/{id}',         [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'destroy'])       ->name('fee.delete');
    Route::get   ('fee/collect/{studentId}', [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'collectForm'])   ->name('fee.collect');
    Route::post  ('fee/bulk-collect/{studentId}', [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'bulkCollect'])
        ->middleware('can_access:fee_collection,finance_workspace')
        ->name('fee.bulk-collect');
    Route::get   ('fee/student/{studentId}',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'studentLedger'])  ->name('fee.student');
    Route::get   ('fee/receipt/{studentId}',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'collectForm'])   ->name('fee.receipt');
    Route::get   ('fee/invoice/{studentId}',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'invoice'])       ->name('fee.invoice');
    Route::get   ('fee/report',               [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'report'])        ->name('fee.report');
    Route::get   ('fee/report-invoice',       [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'reportInvoice']) ->name('fee.report-invoice');

    // ── AJAX helpers ──────────────────────────────────────────────────────────
    Route::get('fee/ajax/students',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'studentsByClass'])  ->name('fee.ajax.students');
    Route::get('fee/ajax/sections',           [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'sectionsByClass'])  ->name('fee.ajax.sections');
    Route::get('fee/ajax/student/{id}/fees',  [\App\Http\Controllers\Tenant\SMS\Admin\FeeController::class, 'studentFeesJson'])  ->name('fee.ajax.student-fees');

    // ── AI Fee Insight (Pro/Max) ──────────────────────────────────────────────
    Route::middleware(['check_feature:ai_fee_insight', 'ai.consent'])->group(function () {
        Route::get ('fee/ai-insight',          fn () => app(AiInsightController::class)->show('fee'))    ->name('fee.ai-insight');
        Route::post('fee/ai-insight/generate', fn () => app(AiInsightController::class)->generate('fee'))->name('fee.ai-insight.generate');
        Route::post('fee/ai-insight/discard',  fn () => app(AiInsightController::class)->discard('fee')) ->name('fee.ai-insight.discard');
    });
});

// ── Parents ────────────────────────────────────────────────────────────────────
Route::get('parents/login-deactivate', [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'parents'])->name('parents.login-deactivate');
// ── Parents — store-ajax is also called from add-student modal (keep in sms gate)
Route::post('parents/ajax', [ParentController::class, 'storeAjax'])->name('parents.store-ajax');

// ══ SMS Core (part 2) — gated: feature:sms ═══════════════════════════════════
Route::middleware('check_feature:sms')->group(function () {

Route::get('parents/export',                           [ParentController::class, 'export'])       ->name('parents.export');
Route::get('parents/{id}/my-students',                 [ParentController::class, 'myStudents'])   ->name('parents.my-students');
Route::post('parents/{parent_id}/assign/{student_id}', [ParentController::class, 'assignStudent'])->name('parents.assign-student');
Route::delete('parents/remove-student/{student_id}',   [ParentController::class, 'removeStudent'])->name('parents.remove-student');
Route::resource('parents', ParentController::class)->except(['show']);

// ── Classes ────────────────────────────────────────────────────────────────────
Route::resource('classes', ClassController::class)
    ->names('sms.classes')
    ->except(['show']);

// ── Class Sections ─────────────────────────────────────────────────────────────
Route::resource('sections', ClassSectionController::class)
    ->names('sms.sections')
    ->except(['show']);

// ── Subjects ──────────────────────────────────────────────────────────────────
Route::get('subjects/export', [SubjectController::class, 'export'])->name('sms.subjects.export');
Route::resource('subjects', SubjectController::class)
    ->names('sms.subjects')
    ->except(['show']);

// ── Assign Subjects ───────────────────────────────────────────────────────────
Route::get('assign_subjects/he/levels', [AssignSubjectController::class, 'heLevels'])->name('assign-subjects.he-levels');
Route::get('assign_subjects/he', [AssignSubjectController::class, 'heManage'])->name('assign-subjects.he-manage');
Route::post('assign_subjects/he', [AssignSubjectController::class, 'heSave'])->name('assign-subjects.he-save');
Route::get('assign_subjects/sections', [AssignSubjectController::class, 'sections'])->name('assign-subjects.sections');
Route::resource('assign_subjects', AssignSubjectController::class)
    ->names('assign-subjects')
    ->except(['show']);
Route::redirect('assign_subject/list', '/admin/assign_subjects');
Route::redirect('assign_subject/add', '/admin/assign_subjects/create');
Route::get('assign_subject/edit/{id}', fn ($id) => redirect()->route('admin.assign-subjects.edit', $id));
Route::get('assign_subject/edit_single/{id}', fn ($id) => redirect()->route('admin.assign-subjects.edit', $id));
Route::get('assign_subject/delete/{id}', [AssignSubjectController::class, 'destroy']);

// ── Class and Teacher Timetable ───────────────────────────────────────────────
Route::get('class_timetables/teacher', [ClassTimeTableController::class, 'teacherSchedule'])->name('class-timetables.teacher');
Route::get('class_timetables', [ClassTimeTableController::class, 'list'])->name('class-timetables.index');
Route::post('class_timetables', [ClassTimeTableController::class, 'insert_update'])->name('class-timetables.store');
Route::post('class_timetables/get_sections', [ClassTimeTableController::class, 'getSections'])->name('class-timetables.sections');
Route::post('class_timetables/get_slot', [ClassTimeTableController::class, 'getSlot'])->name('class-timetables.slot');
Route::post('class_timetables/get_subject', [ClassTimeTableController::class, 'get_subject'])->name('class-timetables.subjects');
Route::get('class_timetable/list', [ClassTimeTableController::class, 'list']);
Route::post('class_timetable/list', [ClassTimeTableController::class, 'insert_update']);
Route::post('class_timetable/get_sections', [ClassTimeTableController::class, 'getSections']);
Route::post('class_timetable/get_slot', [ClassTimeTableController::class, 'getSlot']);
Route::post('class_timetable/get_subject', [ClassTimeTableController::class, 'get_subject']);

// ── Academic Sessions ──────────────────────────────────────────────────────────
Route::get ('academic',                       [AcademicSessionController::class, 'hub'])        ->name('sms.academic.index');
Route::get ('academic-sessions',              [AcademicSessionController::class, 'index'])      ->name('sms.academic-sessions.index');
Route::get ('academic-sessions/create',       [AcademicSessionController::class, 'create'])     ->name('sms.academic-sessions.create');
Route::post('academic-sessions',              [AcademicSessionController::class, 'store'])      ->name('sms.academic-sessions.store');
Route::get ('academic-sessions/{id}/edit',    [AcademicSessionController::class, 'edit'])       ->name('sms.academic-sessions.edit');
Route::put ('academic-sessions/{id}',         [AcademicSessionController::class, 'update'])     ->name('sms.academic-sessions.update');
Route::delete('academic-sessions/{id}',       [AcademicSessionController::class, 'destroy'])    ->name('sms.academic-sessions.destroy');
Route::post('academic-sessions/{id}/current', [AcademicSessionController::class, 'setAsCurrent'])->name('sms.academic-sessions.set-current');

// ── Academic Upgrade / Student Promotion ───────────────────────────────────────
Route::get ('academic/setup',       [StudentPromotionController::class, 'setup'])       ->name('academic.setup');
Route::post('academic/save_rules',  [StudentPromotionController::class, 'saveRules'])   ->name('academic.save-rules');
Route::post('academic/delete_rule', [StudentPromotionController::class, 'deleteRule'])  ->name('academic.delete-rule');
Route::get ('academic/class-rule',  [StudentPromotionController::class, 'getClassRule'])->name('academic.class-rule');
Route::get ('academic/preview',     [StudentPromotionController::class, 'preview'])     ->name('academic.preview');
Route::post('academic/run',         [StudentPromotionController::class, 'run'])         ->name('academic.run');
Route::get ('academic/review',      [StudentPromotionController::class, 'review'])      ->name('academic.review');
Route::post('academic/confirm',     [StudentPromotionController::class, 'confirm'])     ->name('academic.confirm');
Route::post('academic/rollback',    [StudentPromotionController::class, 'rollback'])    ->name('academic.rollback');

}); // end check_feature:sms (classes, subjects, timetable, academic)

// ── Higher Education Module ───────────────────────────────────────────────────
Route::prefix('higher-ed')->name('higher-ed.')->middleware('check_feature:higher_education')->group(function () {

    // HE Subjects (standalone — accessible from nav)
    Route::get    ('subjects',                   [HESubjectController::class, 'index'])           ->name('subjects.index');
    Route::post   ('subjects',                   [HESubjectController::class, 'store'])           ->name('subjects.store');
    Route::post   ('subjects/assign-library',    [HESubjectController::class, 'assignFromLibrary'])->name('subjects.assign-library');
    Route::put    ('subjects/{subject}',         [HESubjectController::class, 'update'])          ->name('subjects.update');
    Route::delete ('subjects/{subject}',         [HESubjectController::class, 'destroy'])         ->name('subjects.destroy');
    Route::get    ('subjects/levels',            [HESubjectController::class, 'getLevels'])        ->name('subjects.levels');
    Route::get    ('subjects/by-level',          [HESubjectController::class, 'byLevel'])          ->name('subjects.by-level');

    // Faculties
    Route::resource('faculties', FacultyController::class)->except(['show']);

    // Programs
    Route::resource('programs', ProgramController::class);
    Route::get    ('programs/{program}/subjects', [ProgramSubjectController::class, 'index'])->name('programs.subjects.index');
    Route::post   ('programs/{program}/subjects', [ProgramSubjectController::class, 'store'])->name('programs.subjects.store');
    Route::delete ('programs/{program}/subjects/{subject}', [ProgramSubjectController::class, 'destroy'])->name('programs.subjects.destroy');
    Route::post   ('programs/{program}/levels',            [ProgramController::class, 'storeLevel'])      ->name('programs.levels.store');
    Route::delete ('programs/{program}/levels/{level}',   [ProgramController::class, 'destroyLevel'])    ->name('programs.levels.destroy');
    Route::post   ('programs/{program}/levels/regenerate', [ProgramController::class, 'regenerateLevels'])->name('programs.levels.regenerate');

    // Batches
    Route::resource('batches', BatchController::class)->except(['show']);

    // Student enrollments in programs
    Route::resource('enrollments', ProgramEnrollmentController::class)->except(['destroy']);
    Route::get('enrollments/{enrollment}/levels', [LevelEnrollmentController::class, 'index'])->name('enrollments.levels.index');
    Route::post('enrollments/{enrollment}/levels', [LevelEnrollmentController::class, 'store'])->name('enrollments.levels.store');
    Route::patch('enrollments/{enrollment}/levels/{level}', [LevelEnrollmentController::class, 'update'])->name('enrollments.levels.update');

    // Ajax helpers
    Route::get('api/batches-for-program/{program}', [ProgramEnrollmentController::class, 'getBatches'])->name('api.batches');
    Route::get('api/sections', [HESectionController::class, 'apiSections'])->name('api.sections');
    Route::get('api/sections-for-batch', [HESectionController::class, 'apiSectionsForBatch'])->name('api.sections-for-batch');
    Route::get('api/levels-for-program/{program}', [ProgramController::class, 'getLevels'])->name('api.levels');

    // HE Sections
    Route::get    ('sections',              [HESectionController::class, 'index'])        ->name('sections.index');
    Route::post   ('sections',              [HESectionController::class, 'store'])        ->name('sections.store');
    Route::put    ('sections/{section}',    [HESectionController::class, 'update'])       ->name('sections.update');
    Route::delete ('sections/{section}',   [HESectionController::class, 'destroy'])      ->name('sections.destroy');
    Route::post   ('sections/assign-student', [HESectionController::class, 'assignStudent'])->name('sections.assign-student');

    // HE Timetable (regular + combined classes)
    Route::get    ('timetable',                          [HETimetableController::class, 'index'])          ->name('timetable.index');
    Route::post   ('timetable',                          [HETimetableController::class, 'store'])          ->name('timetable.store');
    Route::delete ('timetable/{entry}',                  [HETimetableController::class, 'destroy'])        ->name('timetable.destroy');
    Route::get    ('timetable/view',                     [HETimetableController::class, 'view'])           ->name('timetable.view');
    Route::get    ('timetable/teacher-schedule',         [HETimetableController::class, 'teacherSchedule'])->name('timetable.teacher-schedule');

    // HE Ad-hoc / One-off Lectures
    Route::get    ('adhoc-lectures',                     [HEAdhocLectureController::class, 'index'])       ->name('adhoc.index');
    Route::post   ('adhoc-lectures',                     [HEAdhocLectureController::class, 'store'])       ->name('adhoc.store');
    Route::post   ('adhoc-lectures/{adhocLecture}/conducted', [HEAdhocLectureController::class, 'markConducted'])->name('adhoc.conducted');
    Route::post   ('adhoc-lectures/{adhocLecture}/cancel',   [HEAdhocLectureController::class, 'cancel'])  ->name('adhoc.cancel');
    Route::delete ('adhoc-lectures/{adhocLecture}',      [HEAdhocLectureController::class, 'destroy'])     ->name('adhoc.destroy');

    // HE Workload & Payroll
    Route::get    ('workload',                           [HEAdhocLectureController::class, 'workload'])    ->name('workload.index');
    Route::post   ('workload/push-payroll',              [HEAdhocLectureController::class, 'pushToPayroll'])->name('workload.push-payroll');

    // GPA Reports
    Route::get('reports/gpa', [GpaReportController::class, 'index'])->name('reports.gpa');
    Route::get('reports/transcript/{enrollment}', [GpaReportController::class, 'transcript'])->name('reports.transcript');

}); // end higher-ed (under sms)

// ── Hostel ────────────────────────────────────────────────────────────────────
Route::middleware('check_feature:hostel')->prefix('hostel')->name('hostel.')->group(function () {
    Route::get  ('/',                               [HostelDashboardController::class, 'index'])           ->name('dashboard');
    Route::get  ('/hostels',                        [HostelDashboardController::class, 'hostelsList'])     ->name('hostels');
    Route::post ('/hostels',                        [HostelDashboardController::class, 'storeHostel'])     ->name('hostels.store');
    Route::get  ('/rooms',                          [HostelDashboardController::class, 'roomsPage'])       ->name('rooms');
    Route::post ('/rooms',                          [HostelDashboardController::class, 'storeRoom'])       ->name('rooms.store');
    Route::get  ('/allotments',                     [HostelDashboardController::class, 'allotmentsPage'])  ->name('allotments');
    Route::post ('/allotments',                     [HostelDashboardController::class, 'allotRoom'])       ->name('allot');
    Route::post ('/allotments/{id}/vacate',         [HostelDashboardController::class, 'vacateRoom'])      ->name('vacate');
    Route::get  ('/attendance',                     [HostelDashboardController::class, 'attendancePage'])  ->name('attendance-page');
    Route::post ('/attendance',                     [HostelDashboardController::class, 'markAttendance'])  ->name('attendance.store');
    Route::get  ('/gate-passes',                    [HostelDashboardController::class, 'gatePassesPage'])  ->name('gate-passes-page');
    Route::post ('/gate-passes',                    [HostelDashboardController::class, 'storeGatePass'])   ->name('gate-passes.store');
    Route::post ('/gate-passes/{id}/return',        [HostelDashboardController::class, 'returnGatePass'])  ->name('gate-passes.return');
    Route::get  ('/violations',                     [HostelDashboardController::class, 'violationsPage'])  ->name('violations-page');
    Route::post ('/violations',                     [HostelDashboardController::class, 'storeViolation'])  ->name('violations.store');
    Route::post ('/violations/{violation}/collect', [HostelDashboardController::class, 'collectViolationFine'])
        ->middleware('can_access:finance_workspace')
        ->name('violations.collect');
    Route::post ('/violations/{violation}/waive',   [HostelDashboardController::class, 'requestViolationFineWaiver'])
        ->name('violations.waive');
    Route::get  ('/rules',                          [HostelDashboardController::class, 'rulesPage'])       ->name('rules-page');
    Route::post ('/rules',                          [HostelDashboardController::class, 'storeRule'])       ->name('rules.store');
    Route::get  ('/maintenance',                    [HostelDashboardController::class, 'maintenancePage']) ->name('maintenance');
    Route::post ('/maintenance',                    [HostelDashboardController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::post ('/maintenance/{maintenance}/complete', [HostelDashboardController::class, 'completeMaintenance'])->name('maintenance.complete');
    Route::get  ('/finance',                        [HostelDashboardController::class, 'financePage'])     ->name('finance');
    Route::post ('/finance/collect/{id}',           [HostelDashboardController::class, 'collectHostelFee'])
        ->middleware('can_access:finance_workspace')
        ->name('finance.collect');
    Route::post ('/finance/generate',               [HostelDashboardController::class, 'generateInvoices'])->name('finance.generate');
});

// ── Transport ─────────────────────────────────────────────────────────────────
Route::middleware('check_feature:transport')->prefix('transport')->name('transport.')->group(function () {
    Route::get  ('/',                               [TransportController::class, 'dashboard'])        ->name('dashboard');
    Route::get  ('/buses',                          [TransportController::class, 'buses'])            ->name('buses');
    Route::post ('/bus',                            [TransportController::class, 'storeBus'])         ->name('bus.store');
    Route::put  ('/bus/{bus}',                      [TransportController::class, 'updateBus'])        ->name('bus.update');
    Route::delete('/bus/{bus}',                     [TransportController::class, 'destroyBus'])       ->name('bus.destroy');
    Route::get  ('/routes',                         [TransportController::class, 'busRoutes'])        ->name('routes');
    Route::post ('/routes',                         [TransportController::class, 'storeBusRoute'])    ->name('routes.store');
    Route::put  ('/routes/{route}',                 [TransportController::class, 'updateBusRoute'])   ->name('routes.update');
    Route::delete('/routes/{route}',                [TransportController::class, 'destroyBusRoute'])  ->name('routes.destroy');
    Route::post ('/routes/{route}/stops',           [TransportController::class, 'storeBusStop'])     ->name('stops.store');
    Route::delete('/stops/{stop}',                  [TransportController::class, 'destroyBusStop'])   ->name('stops.destroy');
    Route::get  ('/allotments',                     [TransportController::class, 'allotments'])       ->name('allotments');
    Route::post ('/allotment',                      [TransportController::class, 'storeAllotment'])   ->name('allotment.store');
    Route::delete('/allotment/{allotment}',         [TransportController::class, 'destroyAllotment'])->name('allotment.destroy');
    Route::get  ('/attendance',                     [TransportController::class, 'attendance'])       ->name('attendance');
    Route::post ('/attendance',                     [TransportController::class, 'storeAttendance'])  ->name('attendance.store');
    Route::get  ('/finance',                        [TransportController::class, 'finance'])                ->name('finance');
    Route::post ('/finance/{id}/collect',           [TransportController::class, 'collectTransportFee'])
        ->middleware('can_access:finance_workspace')
        ->name('finance.collect');
    Route::post ('/finance/generate',               [TransportController::class, 'generateTransportInvoices'])->name('finance.generate');
    Route::get  ('/maintenance',                    [TransportController::class, 'maintenance'])             ->name('maintenance');
    Route::post ('/maintenance',                         [TransportController::class, 'storeMaintenance'])      ->name('maintenance.store');
    Route::get  ('/maintenance/approvals',              [TransportController::class, 'maintenanceApprovals'])
        ->middleware('can_access:finance_workspace')
        ->name('maintenance.approvals');
    Route::post ('/maintenance/{maintenance}/approve',  [TransportController::class, 'approveMaintenance'])
        ->middleware('can_access:finance_workspace')
        ->name('maintenance.approve');
    Route::post ('/maintenance/{maintenance}/reject',   [TransportController::class, 'rejectMaintenance'])
        ->middleware('can_access:finance_workspace')
        ->name('maintenance.reject');
    Route::delete('/maintenance/{maintenance}',         [TransportController::class, 'destroyMaintenance'])    ->name('maintenance.destroy');
    Route::get  ('/pass/{allotment}',               [TransportController::class, 'busPass'])                 ->name('pass');
    Route::get  ('/attendance/report',              [TransportController::class, 'attendanceReport'])        ->name('attendance.report');
});

// ── Frontend CMS ──────────────────────────────────────────────────────────────
Route::prefix('frontend')->name('frontend.')->middleware('check_feature:website')->group(function () {

    Route::get('/', [FrontendDashboardController::class, 'index'])->name('dashboard');

    // Template 1 Homepage Blocks
    Route::get ('homepage-blocks',         [FrontendHomepageBlockController::class, 'index'])       ->name('homepage-blocks.index');
    Route::post('homepage-blocks',         [FrontendHomepageBlockController::class, 'store'])       ->name('homepage-blocks.store');
    Route::put ('homepage-blocks/{block}', [FrontendHomepageBlockController::class, 'update'])      ->name('homepage-blocks.update');
    Route::delete('homepage-blocks/{block}', [FrontendHomepageBlockController::class, 'destroy'])     ->name('homepage-blocks.destroy');
    Route::post('homepage-blocks/reorder', [FrontendHomepageBlockController::class, 'reorder'])     ->name('homepage-blocks.reorder');
    Route::post('homepage-blocks/seed',    [FrontendHomepageBlockController::class, 'seedDefaults'])->name('homepage-blocks.seed');

    // Setting
    Route::get ('setting',        [FrontendSettingController::class, 'index']) ->name('setting.index');
    Route::post('setting',        [FrontendSettingController::class, 'update'])->name('setting.update');

    // Menu
    Route::get   ('menus',                 [FrontendMenuController::class, 'index'])        ->name('menus.index');
    Route::post  ('menus',                 [FrontendMenuController::class, 'store'])        ->name('menus.store');
    Route::put   ('menus/{menu}',          [FrontendMenuController::class, 'update'])       ->name('menus.update');
    Route::delete('menus/{menu}',          [FrontendMenuController::class, 'destroy'])      ->name('menus.destroy');
    Route::patch ('menus/{menu}/toggle',   [FrontendMenuController::class, 'togglePublish'])->name('menus.toggle-publish');

    // Page Builder
    Route::get   ('page-section/{page?}',                    [FrontendPageSectionController::class, 'index'])  ->name('page-section.index')->where('page', '[a-z0-9\-]+');
    Route::post  ('page-section/{page}/sections',             [FrontendPageSectionController::class, 'store'])  ->name('page-section.sections.store')->where('page', '[a-z0-9\-]+');
    Route::get   ('page-section/{page}/sections/{block}/edit',[FrontendPageSectionController::class, 'edit'])   ->name('page-section.sections.edit')->where('page', '[a-z0-9\-]+');
    Route::put   ('page-section/{page}/sections/{block}',     [FrontendPageSectionController::class, 'update']) ->name('page-section.sections.update')->where('page', '[a-z0-9\-]+');
    Route::delete('page-section/{page}/sections/{block}',     [FrontendPageSectionController::class, 'destroy'])->name('page-section.sections.destroy')->where('page', '[a-z0-9\-]+');

    // Manage Page
    Route::get   ('manage-page',          [FrontendPageController::class, 'index'])  ->name('manage-page.index');
    Route::post  ('manage-page',          [FrontendPageController::class, 'store'])  ->name('manage-page.store');
    Route::get   ('manage-page/{page}/edit',    [FrontendPageController::class, 'edit'])   ->name('manage-page.edit');
    Route::put   ('manage-page/{page}',   [FrontendPageController::class, 'update']) ->name('manage-page.update');
    Route::delete('manage-page/{page}',   [FrontendPageController::class, 'destroy'])->name('manage-page.destroy');

    // Slider
    Route::get   ('sliders',                    [FrontendSliderController::class, 'index'])  ->name('sliders.index');
    Route::post  ('sliders',                    [FrontendSliderController::class, 'store'])  ->name('sliders.store');
    Route::get   ('sliders/{slider}/edit',      [FrontendSliderController::class, 'edit'])   ->name('sliders.edit');
    Route::put   ('sliders/{slider}',           [FrontendSliderController::class, 'update']) ->name('sliders.update');
    Route::delete('sliders/{slider}',           [FrontendSliderController::class, 'destroy'])->name('sliders.destroy');

    // Features
    Route::get   ('features',                   [FrontendFeatureController::class, 'index'])  ->name('features.index');
    Route::post  ('features',                   [FrontendFeatureController::class, 'store'])  ->name('features.store');
    Route::put   ('features/{feature}',         [FrontendFeatureController::class, 'update']) ->name('features.update');
    Route::delete('features/{feature}',         [FrontendFeatureController::class, 'destroy'])->name('features.destroy');

    // Testimonials
    Route::get   ('testimonials',               [FrontendTestimonialController::class, 'index'])  ->name('testimonials.index');
    Route::post  ('testimonials',               [FrontendTestimonialController::class, 'store'])  ->name('testimonials.store');
    Route::put   ('testimonials/{testimonial}', [FrontendTestimonialController::class, 'update']) ->name('testimonials.update');
    Route::delete('testimonials/{testimonial}', [FrontendTestimonialController::class, 'destroy'])->name('testimonials.destroy');

    // Services
    Route::get   ('services',                   [FrontendServiceController::class, 'index'])  ->name('services.index');
    Route::post  ('services',                   [FrontendServiceController::class, 'store'])  ->name('services.store');
    Route::put   ('services/{service}',         [FrontendServiceController::class, 'update']) ->name('services.update');
    Route::delete('services/{service}',         [FrontendServiceController::class, 'destroy'])->name('services.destroy');

    // FAQs
    Route::get   ('faqs',                       [FrontendFaqController::class, 'index'])  ->name('faqs.index');
    Route::post  ('faqs',                       [FrontendFaqController::class, 'store'])  ->name('faqs.store');
    Route::put   ('faqs/{faq}',                 [FrontendFaqController::class, 'update']) ->name('faqs.update');
    Route::delete('faqs/{faq}',                 [FrontendFaqController::class, 'destroy'])->name('faqs.destroy');

    // Gallery Categories
    Route::get   ('gallery-categories',                         [FrontendGalleryCategoryController::class, 'index'])  ->name('gallery-categories.index');
    Route::post  ('gallery-categories',                         [FrontendGalleryCategoryController::class, 'store'])  ->name('gallery-categories.store');
    Route::put   ('gallery-categories/{galleryCategory}',       [FrontendGalleryCategoryController::class, 'update']) ->name('gallery-categories.update');
    Route::delete('gallery-categories/{galleryCategory}',       [FrontendGalleryCategoryController::class, 'destroy'])->name('gallery-categories.destroy');

    // Galleries
    Route::get   ('galleries',                  [FrontendGalleryController::class, 'index'])        ->name('galleries.index');
    Route::post  ('galleries',                  [FrontendGalleryController::class, 'store'])        ->name('galleries.store');
    Route::get   ('galleries/{gallery}/edit',   [FrontendGalleryController::class, 'edit'])         ->name('galleries.edit');
    Route::put   ('galleries/{gallery}',        [FrontendGalleryController::class, 'update'])       ->name('galleries.update');
    Route::patch ('galleries/{gallery}/toggle',        [FrontendGalleryController::class, 'toggleWebsite'])->name('galleries.toggle-website');
    Route::post  ('galleries/{gallery}/upload-images', [FrontendGalleryController::class, 'uploadImages']) ->name('galleries.upload-images');
    Route::delete('galleries/{gallery}/images/{image}',[FrontendGalleryController::class, 'deleteImage'])  ->name('galleries.images.destroy');
    Route::delete('galleries/{gallery}',               [FrontendGalleryController::class, 'destroy'])      ->name('galleries.destroy');

    // Page Heroes
    Route::get   ('heroes',                    [FrontendHeroController::class, 'index'])       ->name('heroes.index');
    Route::get   ('heroes/{hero}/edit',        [FrontendHeroController::class, 'edit'])        ->name('heroes.edit');
    Route::put   ('heroes/{hero}',             [FrontendHeroController::class, 'update'])      ->name('heroes.update');
    Route::delete('heroes/{hero}/image',       [FrontendHeroController::class, 'removeImage']) ->name('heroes.remove-image');

    // ── AI Website Content Generator (Pro/Max plan feature) ─────────────────
    Route::middleware(['check_feature:ai_website_content', 'ai.consent'])->group(function () {
        Route::get ('ai/website-content',                        [AiWebsiteContentController::class, 'create']) ->name('ai.website-content.create');
        Route::post('ai/website-content',                        [AiWebsiteContentController::class, 'generate'])->name('ai.website-content.generate');
        Route::post('ai/website-content/{draft}/publish',        [AiWebsiteContentController::class, 'publish']) ->name('ai.website-content.publish');
        Route::post('ai/website-content/{draft}/reject',         [AiWebsiteContentController::class, 'reject'])  ->name('ai.website-content.reject');
    });

    // News
    Route::get   ('news',                       [FrontendNewsController::class, 'index'])        ->name('news.index');
    Route::post  ('news',                       [FrontendNewsController::class, 'store'])        ->name('news.store');
    Route::get   ('news/{news}/edit',           [FrontendNewsController::class, 'edit'])         ->name('news.edit');
    Route::put   ('news/{news}',                [FrontendNewsController::class, 'update'])       ->name('news.update');
    Route::patch ('news/{news}/toggle',         [FrontendNewsController::class, 'toggleWebsite'])->name('news.toggle-website');
    Route::delete('news/{news}',                [FrontendNewsController::class, 'destroy'])      ->name('news.destroy');

    // Events
    Route::get   ('events',                       [FrontendEventController::class, 'index'])        ->name('events.index');
    Route::post  ('events',                       [FrontendEventController::class, 'store'])        ->name('events.store');
    Route::get   ('events/{event}/edit',          [FrontendEventController::class, 'edit'])         ->name('events.edit');
    Route::put   ('events/{event}',               [FrontendEventController::class, 'update'])       ->name('events.update');
    Route::patch ('events/{event}/toggle',        [FrontendEventController::class, 'toggleWebsite'])->name('events.toggle-website');
    Route::delete('events/{event}',               [FrontendEventController::class, 'destroy'])      ->name('events.destroy');

});

// ── AI Copilot Suite (Max plan) ────────────────────────────────────────────────

// AI Risk Analysis
Route::middleware(['check_feature:ai_risk_analysis', 'ai.consent'])->group(function () {
    Route::get ('ai/risk-analysis',          fn () => app(AiInsightController::class)->show('risk'))     ->name('ai.risk-analysis');
    Route::post('ai/risk-analysis/generate', fn () => app(AiInsightController::class)->generate('risk')) ->name('ai.risk-analysis.generate');
    Route::post('ai/risk-analysis/discard',  fn () => app(AiInsightController::class)->discard('risk'))  ->name('ai.risk-analysis.discard');
});

// AI Copilot (chat)
Route::middleware(['check_feature:ai_copilot', 'ai.consent'])->group(function () {
    Route::get ('ai/copilot',         [\App\Http\Controllers\Tenant\SMS\Admin\AiCopilotController::class, 'index']) ->name('ai.copilot');
    Route::post('ai/copilot/ask',     [\App\Http\Controllers\Tenant\SMS\Admin\AiCopilotController::class, 'ask'])   ->name('ai.copilot.ask');
    Route::post('ai/copilot/clear',   [\App\Http\Controllers\Tenant\SMS\Admin\AiCopilotController::class, 'clear']) ->name('ai.copilot.clear');
    Route::get ('ai/copilot/usage',   [\App\Http\Controllers\Tenant\SMS\Admin\AiCopilotController::class, 'usage']) ->name('ai.copilot.usage');
});

// AI Knowledge Base
Route::middleware(['check_feature:ai_knowledge_base', 'ai.consent'])->group(function () {
    Route::get   ('ai/knowledge-base',              [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'index'])   ->name('ai.knowledge-base');
    Route::post  ('ai/knowledge-base',              [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'store'])   ->name('ai.knowledge-base.store');
    Route::get   ('ai/knowledge-base/{entry}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'edit'])    ->name('ai.knowledge-base.edit');
    Route::put   ('ai/knowledge-base/{entry}',      [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'update'])  ->name('ai.knowledge-base.update');
    Route::delete('ai/knowledge-base/{entry}',      [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'destroy']) ->name('ai.knowledge-base.destroy');
    Route::post  ('ai/knowledge-base/ask',          [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'ask'])     ->name('ai.knowledge-base.ask');
});

// ── Smart Triggers (Pro/Max — smart_triggers feature) ─────────────────────────
// IMPORTANT: Inbox routes MUST be registered BEFORE {trigger} parameterised routes
// to prevent "inbox" being resolved as a trigger ID.
Route::middleware('check_feature:smart_triggers')->group(function () {
    // Inbox routes (specific paths first)
    Route::get   ('smart-triggers/inbox',                 [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'index'])    ->name('smart-triggers.inbox.index');
    Route::post  ('smart-triggers/inbox/bulk-send',       [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'bulkSend']) ->name('smart-triggers.inbox.bulk-send');
    Route::get   ('smart-triggers/inbox/{draft}/edit',    [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'edit'])     ->name('smart-triggers.inbox.edit');
    Route::patch ('smart-triggers/inbox/{draft}',         [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'update'])   ->name('smart-triggers.inbox.update');
    Route::patch ('smart-triggers/inbox/{draft}/send',    [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'send'])     ->name('smart-triggers.inbox.send');
    Route::patch ('smart-triggers/inbox/{draft}/dismiss', [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerInboxController::class, 'dismiss'])  ->name('smart-triggers.inbox.dismiss');

    // Rule CRUD (parameterised — after inbox routes)
    Route::get   ('smart-triggers',                [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'index'])   ->name('smart-triggers.index');
    Route::get   ('smart-triggers/create',         [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'create'])  ->name('smart-triggers.create');
    Route::post  ('smart-triggers',                [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'store'])   ->name('smart-triggers.store');
    Route::get   ('smart-triggers/{trigger}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'edit'])    ->name('smart-triggers.edit');
    Route::put   ('smart-triggers/{trigger}',      [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'update'])  ->name('smart-triggers.update');
    Route::delete('smart-triggers/{trigger}',      [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'destroy']) ->name('smart-triggers.destroy');
    Route::patch ('smart-triggers/{trigger}/toggle',[\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'toggle']) ->name('smart-triggers.toggle');
});

// ── Logout ─────────────────────────────────────────────────────────────────────
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

});

// ══════════════════════════════════════════════════════════════════════════════
// SHIKSHARA BOT  — accessible by ALL authenticated users (admin, teacher, student, parent)
// No feature gate · Always Standard/Groq · Rate-limited per role in ShiksharaController
// ══════════════════════════════════════════════════════════════════════════════
Route::middleware(['auth', 'tenant_auth'])->group(function () {
    Route::post(
        'ai/shikshara/ask',
        [\App\Http\Controllers\Tenant\SMS\ShiksharaController::class, 'ask']
    )->name('shikshara.ask');
});

// ══════════════════════════════════════════════════════════════════════════════
// SMS PORTALS  (/sms/...)
// Non-admin roles: employee, student, parent
// ══════════════════════════════════════════════════════════════════════════════
Route::prefix('sms')->name('sms.')->middleware(['auth', 'tenant_auth', 'check_feature:sms'])->group(function () {

    // Legacy teacher portal (employee access)
    Route::prefix('teacher')->name('teacher.')->middleware('user_type:2')->group(
        fn () => require base_path('routes/sms/teacher.php')
    );

    // Student portal
    Route::prefix('student')->name('student.')->middleware('user_type:3')->group(
        fn () => require base_path('routes/sms/student.php')
    );

    // Parent portal
    Route::prefix('parent')->name('parent.')->middleware('user_type:4')->group(
        fn () => require base_path('routes/sms/parent.php')
    );

    // Unified Employee portal
    Route::prefix('employee')->name('employee.')->middleware('user_type:2,5,6')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('leaves', [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeLeaveController::class, 'index'])
            ->name('leaves');
        Route::post('leaves', [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeLeaveController::class, 'store'])
            ->name('leaves.store');
        Route::get('account', [AccountController::class, 'edit'])->name('account');
        Route::post('account', [AccountController::class, 'update'])->name('account.update');
        Route::get('profile/change_password', [AccountController::class, 'password'])->name('password');
        Route::post('profile/change_password', [AccountController::class, 'updatePassword'])->name('password.update');

        // ── AI Leave Application Draft ──────────────────────────────────────
        Route::middleware(['check_feature:ai_leave_application', 'ai.consent'])->group(function () {
            Route::get ('leaves/ai-draft',                 [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'create'])   ->name('leaves.ai.create');
            Route::post('leaves/ai-draft',                 [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'generate']) ->name('leaves.ai.generate');
            Route::post('leaves/ai-draft/{draft}/approve', [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'approve'])  ->name('leaves.ai.approve');
            Route::post('leaves/ai-draft/{draft}/reject',  [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'reject'])   ->name('leaves.ai.reject');
        });
    });
});

Route::middleware(['auth', 'tenant_auth', 'check_feature:sms', 'check_feature:homework'])->group(function () {
    Route::middleware('user_type:3')->group(function () {
        Route::get('student/my_homework', fn (Request $request) => app(AcademicTaskController::class)->studentIndex($request, 'homework'))->name('student.homework.index');
        Route::get('student/my_homework/submit_homework/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmitForm('homework', $task))->name('student.homework.submit');
        Route::post('student/my_homework/submit_homework/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmit($request, 'homework', $task))->name('student.homework.submit.store');
        Route::get('student/my_submitted_homework', fn (Request $request) => app(AcademicTaskController::class)->studentSubmitted($request, 'homework'))->name('student.homework.submitted');
        Route::get('student/homework/edit_submit/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmitForm('homework', $task))->name('student.homework.edit-submit');
        Route::post('student/homework/edit_submit/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmit($request, 'homework', $task))->name('student.homework.edit-submit.store');

        Route::get('student/my_assignments', fn (Request $request) => app(AcademicTaskController::class)->studentIndex($request, 'assignment'))->name('student.assignments.index');
        Route::get('student/my_assignments/submit/{task}', fn (HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmitForm('assignment', $task))->name('student.assignments.submit');
        Route::post('student/my_assignments/submit/{task}', fn (Request $request, HomeworkModel $task) => app(AcademicTaskController::class)->studentSubmit($request, 'assignment', $task))->name('student.assignments.submit.store');
        Route::get('student/my_submitted_assignments', fn (Request $request) => app(AcademicTaskController::class)->studentSubmitted($request, 'assignment'))->name('student.assignments.submitted');
    });

    Route::middleware('user_type:4')->group(function () {
        Route::get('parent/my_student', fn () => view('tenant.sms.parent.my_student', [
            'getRecord' => User::getMyStudent(Auth::id()),
            'header_title' => 'My Children',
        ]))->name('parent.children');
        Route::get('parent/my_student/homework/{student}', fn (Request $request, User $student) => app(AcademicTaskController::class)->parentIndex($request, 'homework', $student))->name('parent.homework.index');
        Route::get('parent/my_student/submitted_homework/{student}', fn (Request $request, User $student) => app(AcademicTaskController::class)->parentSubmitted($request, 'homework', $student))->name('parent.homework.submitted');
        Route::get('parent/my_student/assignments/{student}', fn (Request $request, User $student) => app(AcademicTaskController::class)->parentIndex($request, 'assignment', $student))->name('parent.assignments.index');
        Route::get('parent/my_student/submitted_assignments/{student}', fn (Request $request, User $student) => app(AcademicTaskController::class)->parentSubmitted($request, 'assignment', $student))->name('parent.assignments.submitted');
    });
});

Route::middleware(['auth', 'tenant_auth', 'check_feature:sms'])->group(function () {
    Route::redirect('student/dashboard', '/sms/student/dashboard');
    Route::redirect('student/my_subject', '/sms/student/my_subject');
    Route::redirect('student/my_timetable', '/sms/student/my_timetable');
    Route::redirect('student/my_exam_timetable', '/sms/student/my_exam_timetable');
    Route::redirect('student/my_exam_result', '/sms/student/my_exam_result');
    Route::redirect('student/my_attendance', '/sms/student/my_attendance');
    Route::redirect('student/my_notice_board', '/sms/student/my_notice_board');
    Route::redirect('student/my_fees', '/sms/student/my_fees');
    Route::redirect('student/my_calender', '/sms/student/my_calender');
    Route::redirect('student/library/my_books', '/sms/student/library/my_books');
    Route::redirect('student/library/my_fines', '/sms/student/library/my_fines');
    Route::redirect('student/account', '/sms/student/account');
    Route::redirect('student/profile/change_password', '/sms/student/profile/change_password');
    Route::redirect('parent/dashboard', '/sms/parent/dashboard');
    Route::redirect('parent/account', '/sms/parent/account');
    Route::redirect('parent/profile/change_password', '/sms/parent/profile/change_password');
    Route::redirect('employee/dashboard', '/sms/employee/dashboard');
    Route::redirect('employee/account', '/sms/employee/account');
    Route::redirect('employee/profile/change_password', '/sms/employee/profile/change_password');
    Route::redirect('employee/change_password', '/sms/employee/profile/change_password');
    Route::redirect('teacher/dashboard', '/sms/employee/dashboard');
    Route::redirect('teacher/account', '/sms/employee/account');
    Route::redirect('teacher/profile/change_password', '/sms/employee/profile/change_password');
    Route::redirect('accountant/dashboard', '/sms/employee/dashboard');
    Route::redirect('accountant/account', '/sms/employee/account');
    Route::redirect('accountant/profile/change_password', '/sms/employee/profile/change_password');
    Route::redirect('librarian/dashboard', '/sms/employee/dashboard');
    Route::redirect('librarian/account', '/sms/employee/account');
    Route::redirect('librarian/profile/change_password', '/sms/employee/profile/change_password');
});

require base_path('routes/sms/website.php');
