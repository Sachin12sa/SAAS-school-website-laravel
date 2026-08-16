<?php
declare(strict_types=1);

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
use App\Http\Controllers\Tenant\SMS\Admin\AiInsightsHubController;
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

// ── PUBLIC tenant routes (no auth) — kept OUTSIDE the admin auth group ────────
// These were previously declared inside the authenticated admin group below,
// which made them unreachable: the Khalti server-to-server webhook got a 401
// and fees were never marked paid. The 'admin.' name prefix is preserved
// because controllers reference these by name (e.g. KhaltiService uses
// route('admin.fee.gateway.khalti.return'); FormBuilder uses
// 'admin.form-builder.public.submit'). CSRF for the webhook is excluded via
// the '*/fee/gateway/khalti/webhook' pattern in bootstrap/app.php.
Route::name('admin.')->group(function () {
    // Public Form Builder: preview + submit accessible by anyone (students/parents/guests)
    Route::get ('forms/{form}/view',   [\App\Http\Controllers\Tenant\SMS\Admin\FormBuilderController::class, 'publicPreview'])->name('form-builder.public.preview');
    Route::post('forms/{form}/submit', [\App\Http\Controllers\Tenant\SMS\Admin\FormBuilderController::class, 'submit'])->name('form-builder.public.submit');

    // Payment Gateway Webhooks — called by Khalti/eSewa servers (no login, no CSRF)
    Route::post('fee/gateway/khalti/webhook', [\App\Http\Controllers\Tenant\SMS\Fee\KhaltiFeeWebhookController::class, 'webhook'])->name('fee.gateway.khalti.webhook');
    Route::get ('fee/gateway/khalti/return',  [\App\Http\Controllers\Tenant\SMS\Fee\KhaltiFeeWebhookController::class, 'returnUrl'])->name('fee.gateway.khalti.return');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'tenant_auth', 'admin_access'])->group(function () {
// ── Custom Domain (school self-service request) — part of the Website add-on ────
Route::middleware('check_feature:website')->group(function () {
    Route::get('custom-domain', [\App\Http\Controllers\Tenant\SMS\Admin\CustomDomainController::class, 'index'])->name('custom-domain.index');
    Route::post('custom-domain', [\App\Http\Controllers\Tenant\SMS\Admin\CustomDomainController::class, 'store'])->name('custom-domain.store');
    Route::delete('custom-domain/{domain}', [\App\Http\Controllers\Tenant\SMS\Admin\CustomDomainController::class, 'destroy'])->name('custom-domain.destroy');
});
// ── Dashboard ──────────────────────────────────────────────────────────────────
// 'onboarding.check' bounces a school admin into the setup wizard until the
// school has a current session + classes (or the admin skips). Dashboard only —
// every other admin page stays reachable so the wizard never traps anyone.
Route::get('/dashboard', [AdminDashboardController::class, 'index'])
    ->middleware('onboarding.check')->name('dashboard');
// Birthday wishes — send an in-app + push notification to one person or all of today's
Route::post('/dashboard/birthday-wish', [AdminDashboardController::class, 'wishBirthday'])->name('dashboard.birthday-wish');

// ── First-login setup wizard (school admin only — see ADMIN_ONLY_PATHS) ───────
Route::get ('/onboarding',          [\App\Http\Controllers\Tenant\SMS\Admin\OnboardingController::class, 'show'])        ->name('onboarding.show');
Route::post('/onboarding/session',  [\App\Http\Controllers\Tenant\SMS\Admin\OnboardingController::class, 'storeSession'])->name('onboarding.session');
Route::post('/onboarding/classes',  [\App\Http\Controllers\Tenant\SMS\Admin\OnboardingController::class, 'storeClasses'])->name('onboarding.classes');
Route::post('/onboarding/fees',     [\App\Http\Controllers\Tenant\SMS\Admin\OnboardingController::class, 'storeFees'])   ->name('onboarding.fees');
Route::post('/onboarding/skip',     [\App\Http\Controllers\Tenant\SMS\Admin\OnboardingController::class, 'skip'])        ->name('onboarding.skip');
Route::get('/reports', [ReportsCenterController::class, 'index'])->name('reports.index');
Route::get('/reports/export', [ReportsCenterController::class, 'export'])->name('reports.export')->middleware('audit:export,reports');
Route::post('/reports/views', [ReportsCenterController::class, 'storeView'])->name('reports.views.store');
Route::delete('/reports/views/{savedReportView}', [ReportsCenterController::class, 'destroyView'])->name('reports.views.destroy');
Route::get('/builders', [BuilderStudioController::class, 'index'])->name('builders.index');
Route::get('/form-builder', [FormBuilderController::class, 'index'])->name('form-builder.index');
Route::post('/form-builder', [FormBuilderController::class, 'store'])->name('form-builder.store');
Route::get('/form-builder/{form}/edit', [FormBuilderController::class, 'edit'])->name('form-builder.edit');
Route::put('/form-builder/{form}', [FormBuilderController::class, 'update'])->name('form-builder.update');
Route::delete('/form-builder/{form}', [FormBuilderController::class, 'destroy'])->name('form-builder.destroy');
// preview + submit stay inside admin group for admin-access (admin viewing own form)
// BUT we also register PUBLIC versions outside the admin group below
Route::get('/form-builder/{form}/preview', [FormBuilderController::class, 'preview'])->name('form-builder.preview');
Route::post('/form-builder/{form}/submit', [FormBuilderController::class, 'submit'])->name('form-builder.submit');
Route::get('/form-builder/{form}/submissions', [FormBuilderController::class, 'submissions'])->name('form-builder.submissions');
// Timetable Patterns merged into the canonical Smart Timetable (time slots) — one
// builder, one source of truth. The old URL redirects so any stale link still lands
// on the real time-slot setup.
Route::get('/timetable-patterns', fn () => redirect()->route('admin.smart-timetable.setup'))->name('timetable-patterns.index');
Route::get('/workflows', [WorkflowBuilderController::class, 'index'])->name('workflows.index');
Route::post('/workflows', [WorkflowBuilderController::class, 'store'])->name('workflows.store');
Route::put('/workflows/{workflow}', [WorkflowBuilderController::class, 'update'])->name('workflows.update');
Route::delete('/workflows/{workflow}', [WorkflowBuilderController::class, 'destroy'])->name('workflows.destroy');
Route::get('/actions', [ActionCenterController::class, 'index'])->name('actions.index');
Route::get('/global-search', [GlobalSearchController::class, 'index'])->name('global-search');
Route::get('/reports/student-records', [OperationalReportController::class, 'studentRecords'])->name('reports.student-records');
Route::get('/reports/student-records/export', [OperationalReportController::class, 'exportStudentRecords'])->name('reports.student-records.export')->middleware('audit:export,students');
Route::get('/reports/inventory-stock', [OperationalReportController::class, 'inventoryStock'])->middleware('check_feature:inventory')->name('reports.inventory-stock');
Route::get('/reports/hostel-occupancy', [OperationalReportController::class, 'hostelOccupancy'])->middleware('check_feature:hostel')->name('reports.hostel-occupancy');
Route::get('/reports/transport-finance', [OperationalReportController::class, 'transportFinance'])->middleware('check_feature:transport')->name('reports.transport-finance');

Route::prefix('quiz')->name('quiz.')->middleware('tenant_addon:quiz_competition')->group(function () {
    Route::get('settings', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\SettingsController::class, 'index'])->name('settings.index');
    Route::post('settings/access', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\SettingsController::class, 'updateAccess'])->name('settings.access');
    Route::post('settings/templates', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\SettingsController::class, 'saveTemplate'])->name('settings.template.save');
    Route::post('settings/templates/reset', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\SettingsController::class, 'resetTemplate'])->name('settings.template.reset');
    Route::get('subjects', [\App\Http\Controllers\Tenant\SMS\Admin\QuizSubjectController::class, 'index'])->name('subjects.index');
    Route::post('subjects', [\App\Http\Controllers\Tenant\SMS\Admin\QuizSubjectController::class, 'update'])->name('subjects.update');
    Route::get('competitions', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'index'])->name('competitions.index');
    Route::get('competitions/create', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'create'])->name('competitions.create');
    Route::post('competitions', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'store'])->name('competitions.store');
    Route::get('competitions/{competition}', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'show'])->name('competitions.show');
    Route::get('competitions/{competition}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'edit'])->name('competitions.edit');
    Route::put('competitions/{competition}', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'update'])->name('competitions.update');
    Route::patch('competitions/{competition}/status', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\CompetitionController::class, 'updateStatus'])->name('competitions.status');
    Route::get('leaderboards', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\LeaderboardController::class, 'index'])->name('leaderboards.index');
    Route::get('attempts', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\LeaderboardController::class, 'attempts'])->name('attempts.index');
    Route::get('anti-cheat', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\AntiCheatController::class, 'index'])->name('anti-cheat.index');
    Route::patch('anti-cheat/{attempt}/review', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\AntiCheatController::class, 'review'])->name('anti-cheat.review');
    Route::get('analytics', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('readiness', [\App\Http\Controllers\Tenant\SMS\Admin\Quiz\ReadinessController::class, 'index'])->name('readiness.index');
});

// ── School Settings (SMS-level) ────────────────────────────────────────────────
Route::get ('settings',        [SchoolSettingController::class, 'index']) ->name('settings');
Route::post('settings',        [SchoolSettingController::class, 'update'])->name('settings.update');

// ── AI Settings ────────────────────────────────────────────────────────────────
Route::get ('settings/ai',             [AiSettingController::class, 'edit'])       ->name('settings.ai');
Route::post('settings/ai',             [AiSettingController::class, 'update'])     ->name('settings.ai.update');
Route::post('settings/ai/briefing/now',[AiSettingController::class, 'sendBriefingNow'])->name('settings.ai.briefing.now');

// ── User Login Logs ────────────────────────────────────────────────────────────
Route::get   ('user-login-logs',        [UserLoginLogController::class, 'index'])->name('user-login-logs.index');
Route::delete('user-login-logs/clear',  [UserLoginLogController::class, 'clear'])->name('user-login-logs.clear');
// Download / Activity Audit Log
Route::get   ('activity-logs',          [\App\Http\Controllers\Tenant\SMS\Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
Route::delete('activity-logs/clear',    [\App\Http\Controllers\Tenant\SMS\Admin\ActivityLogController::class, 'clear'])->name('activity-logs.clear');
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

// NOTE: the public form-builder routes and the Khalti webhook/return routes
// that used to live here were moved ABOVE the admin auth group (search for
// "PUBLIC tenant routes") — inside this authenticated group they returned 401
// to Khalti's server and fees never got marked paid.

// ── Khalti payment initiation (requires auth) ──
Route::prefix('admin')->name('admin.')->middleware(['auth','tenant_auth','admin_access'])->group(function () {
    Route::post('fee/gateway/khalti/initiate', [\App\Http\Controllers\Tenant\SMS\Fee\KhaltiFeeWebhookController::class, 'initiate'])->name('fee.gateway.khalti.initiate');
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
Route::get('teachers/export', [TeacherController::class, 'export'])->name('teachers.export')->middleware('audit:export,employees');
Route::resource('teachers', TeacherController::class)->except(['show']);

// ── Students ───────────────────────────────────────────────────────────────────
Route::match(['get','post'], 'students/export', [StudentController::class, 'export'])->name('students.export')->middleware('audit:export,students');
Route::get('students/roll-number',   [StudentController::class, 'getRollNumber'])->name('students.roll-number');
Route::get('students/sections',      [StudentController::class, 'getSections'])  ->name('students.sections');
Route::get('students/search-parent',  [StudentController::class, 'searchParent'])  ->name('students.search-parent');
Route::get('students/search-sibling', [StudentController::class, 'searchSibling']) ->name('students.search-sibling');
Route::get('students/login-deactivate', [\App\Http\Controllers\Tenant\SMS\Admin\LoginDeactivateController::class, 'students'])->name('students.login-deactivate');
Route::get('students/services', [StudentController::class, 'servicesPage'])->name('students.services');
Route::post('students/services', [StudentController::class, 'saveServices'])->name('students.services.save');

// People-directory bulk remarks (students + staff)
Route::post('people/remarks', [\App\Http\Controllers\Tenant\SMS\Admin\PeopleRemarkController::class, 'store'])->name('people.remarks.store');
Route::delete('people/remarks/{remark}', [\App\Http\Controllers\Tenant\SMS\Admin\PeopleRemarkController::class, 'destroy'])->name('people.remarks.destroy');
Route::resource('students', StudentController::class)->except(['show']);
Route::get('students/{id}/identity/qr', [StudentController::class, 'identityQr'])->whereNumber('id')->name('students.identity.qr');
Route::get('students/{id}/identity/barcode', [StudentController::class, 'identityBarcode'])->whereNumber('id')->name('students.identity.barcode');
Route::post('students/{id}/reset-password', [StudentController::class, 'resetPassword'])->whereNumber('id')->middleware('can_access:student_reset_password')->name('students.reset-password');
Route::post('students/{id}/toggle-status', [StudentController::class, 'toggleStatus'])->whereNumber('id')->middleware('can_access:student_add_update')->name('students.toggle-status');
Route::post('students/{id}/toggle-result', [StudentController::class, 'toggleResult'])->whereNumber('id')->middleware('can_access:student_add_update')->name('students.toggle-result');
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
Route::post('employees/designation/restore-defaults', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeSettingController::class, 'restoreDefaultDesignations'])->name('employees.designation.restore-defaults');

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
Route::delete('assign_class_teacher/{id}',                [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'delete'])      ->name('assign_class_teacher.delete');
Route::post('assign_class_teacher/get_sections',          [\App\Http\Controllers\Tenant\SMS\Admin\ClassTeacherController::class, 'getSections']) ->name('assign_class_teacher.get_sections');

}); // end check_feature:sms (core people)

// ── Library — Books & Issues (admin + librarian) ───────────────────────────────
Route::middleware('check_feature:library')->group(function () {
    Route::middleware('user_type:6,librarian')->group(function () {
        Route::get ('library/book/list',          [LibraryController::class, 'bookList'])   ->name('library.book.list');
        Route::get ('library/book/add',           [LibraryController::class, 'bookAdd'])    ->name('library.book.add');
        Route::get ('library/return_policy',        [LibraryController::class, 'returnPolicy'])->name('library.return_policy');
        Route::get ('library/settings',             [LibraryController::class, 'settings'])->name('library.settings');
        Route::post('library/settings',             [LibraryController::class, 'saveSettings'])->name('library.settings.save');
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

Route::get ('notifications',              [NotificationCenterController::class, 'index'])             ->name('notifications.index');
Route::get ('notifications/global',       [NotificationCenterController::class, 'global'])            ->name('notifications.global');
Route::post('notifications/mark-read',    [NotificationCenterController::class, 'markAllRead'])       ->name('notifications.mark_read');
Route::get ('notifications/{id}/read',    [NotificationCenterController::class, 'read'])              ->name('notifications.read');
Route::patch('notifications/preferences', [NotificationCenterController::class, 'updatePreferences']) ->name('notifications.preferences.update');

// ── Reception ────────────────────────────────────────────────────────────────
Route::prefix('reception')->name('reception.')->middleware(['check_feature:reception', 'can_access:reception'])->group(function () {
    Route::get('/', [ReceptionController::class, 'dashboard'])->name('dashboard');

    Route::get('enquiries', [ReceptionController::class, 'enquiries'])->name('enquiries');
    Route::post('enquiries', [ReceptionController::class, 'storeEnquiry'])->name('enquiries.store');
    Route::put('enquiries/{enquiry}', [ReceptionController::class, 'updateEnquiry'])->name('enquiries.update');
    Route::delete('enquiries/{enquiry}', [ReceptionController::class, 'destroyEnquiry'])->name('enquiries.destroy');
    Route::post('enquiries/{enquiry}/convert', [ReceptionController::class, 'convertEnquiry'])->name('enquiries.convert');

    Route::get('postal', [ReceptionController::class, 'postal'])->name('postal');
    Route::post('postal', [ReceptionController::class, 'storePostal'])->name('postal.store');
    Route::put('postal/{postal}', [ReceptionController::class, 'updatePostal'])->name('postal.update');
    Route::delete('postal/{postal}', [ReceptionController::class, 'destroyPostal'])->name('postal.destroy');

    Route::get('calls', [ReceptionController::class, 'calls'])->name('calls');
    Route::post('calls', [ReceptionController::class, 'storeCall'])->name('calls.store');
    Route::put('calls/{call}', [ReceptionController::class, 'updateCall'])->name('calls.update');
    Route::delete('calls/{call}', [ReceptionController::class, 'destroyCall'])->name('calls.destroy');
    Route::post('calls/{call}/follow-up-done', [ReceptionController::class, 'markFollowUpDone'])->name('calls.follow-up-done');

    Route::get('visitors', [ReceptionController::class, 'visitors'])->name('visitors');
    Route::post('visitors', [ReceptionController::class, 'storeVisitor'])->name('visitors.store');
    Route::put('visitors/{visitor}', [ReceptionController::class, 'updateVisitor'])->name('visitors.update');
    Route::delete('visitors/{visitor}', [ReceptionController::class, 'destroyVisitor'])->name('visitors.destroy');
    Route::post('visitors/{visitor}/checkout', [ReceptionController::class, 'checkoutVisitor'])->name('visitors.checkout');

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

// ── Course Plan & Lesson Plan Engine ─────────────────────────────────────────
Route::prefix('academic')->name('academic.')->middleware(['auth', 'tenant_auth', 'admin_access', 'check_feature:course_planning'])->group(function () {
    // Course Plans
    Route::get   ('course-plans',                              [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'index'])->name('course-plans.index');
    Route::get   ('course-plans/create',                       [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'create'])->name('course-plans.create');
    Route::post  ('course-plans',                              [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'store'])->name('course-plans.store');
    Route::get   ('course-plans/coordinator',                  [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'coordinatorDashboard'])->name('course-plans.coordinator');
    Route::get   ('course-plans/{coursePlan}',                 [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'show'])->name('course-plans.show');
    Route::post  ('course-plans/{coursePlan}/units',           [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'storeUnit'])->name('course-plans.units.store');
    Route::delete('course-plans/{coursePlan}/units/{unit}',    [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'destroyUnit'])->name('course-plans.units.destroy');
    Route::post  ('course-plans/{coursePlan}/submit',          [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'submitForReview'])->name('course-plans.submit');
    Route::post  ('course-plans/{coursePlan}/review',          [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'review'])->name('course-plans.review');
    Route::post  ('course-plans/{coursePlan}/reorder-units',   [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'reorderUnits'])->name('course-plans.reorder');
    Route::post  ('course-plans/{coursePlan}/clone',           [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'clonePlan'])->name('course-plans.clone');
    Route::get   ('course-plans/{coursePlan}/print',           [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'printPlan'])->name('course-plans.print');
    Route::post  ('course-plans/{coursePlan}/template-toggle',  [\App\Http\Controllers\Tenant\SMS\Admin\Academic\CoursePlanController::class, 'toggleTemplate'])->name('course-plans.template-toggle');

    // Lesson Plans
    Route::get   ('lesson-plans',                              [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'index'])->name('lesson-plans.index');
    Route::get   ('lesson-plans/create/{unit}',                [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'create'])->name('lesson-plans.create');
    Route::post  ('lesson-plans/{unit}',                       [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'store'])->name('lesson-plans.store');
    Route::get   ('lesson-plans/{lessonPlan}',                 [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'show'])->name('lesson-plans.show');
    Route::post  ('lesson-plans/{lessonPlan}/submit',          [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'submitForReview'])->name('lesson-plans.submit');
    Route::post  ('lesson-plans/{lessonPlan}/review',          [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'review'])->name('lesson-plans.review');
    Route::post  ('lesson-plans/{lessonPlan}/log-execution',   [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'logExecution'])->name('lesson-plans.log');
    Route::post  ('lesson-plans/cascade-shift',                [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'cascadeShift'])->name('lesson-plans.cascade');
    Route::get   ('lesson-plans/{lessonPlan}/print',           [\App\Http\Controllers\Tenant\SMS\Admin\Academic\LessonPlanController::class, 'print'])->name('lesson-plans.print');
});

Route::prefix('report-card')->name('report-card.')->middleware('check_feature:examination')->group(function () {
    Route::get ('templates',             [ExaminationController::class, 'marksheetTemplate'])       ->name('templates');
    Route::post('templates',             [ExaminationController::class, 'marksheetTemplateStore'])  ->name('templates.store');
    Route::get ('templates/delete/{id}', [ExaminationController::class, 'marksheetTemplateDelete'])->name('templates.delete');

    // ── Admit Card Builder + Generator ────────────────────────────────────────
    Route::get   ('admit-card',                [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'index'])->name('admit-card.index');
    Route::get   ('admit-card/use/{key}',      [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'useBuiltIn'])->name('admit-card.use');
    Route::post  ('admit-card',                [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'store'])->name('admit-card.store');
    Route::delete('admit-card/{id}',           [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'destroy'])->name('admit-card.destroy');
    Route::get   ('admit-card/generate',       [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'generate'])->name('admit-card.generate');
    Route::get   ('admit-card/print',          [\App\Http\Controllers\Tenant\SMS\Admin\AdmitCardController::class, 'render'])->name('admit-card.print');
    // THE MISSING PRINT PIPELINE — now implemented
    Route::get ('print',  [\App\Http\Controllers\Tenant\SMS\Admin\ReportCardPrintController::class, 'selectForm'])->name('print');
    Route::post('print',  [\App\Http\Controllers\Tenant\SMS\Admin\ReportCardPrintController::class, 'generate'])->name('print.generate');
    Route::get ('print/student', [\App\Http\Controllers\Tenant\SMS\Admin\ReportCardPrintController::class, 'printStudent'])->name('print.student');
});

// ── Employee CRUD ──────────────────────────────────────────────────────────────
Route::get   ('employees',           [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'index'])  ->name('employees.index');
Route::match(['get', 'post'], 'employees/export',    [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'export']) ->name('employees.export')->middleware('audit:export,employees');
Route::get   ('employees/create',    [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'create']) ->name('employees.create');
Route::patch ('employees/{id}/personal-permissions', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'updatePersonalPermissions'])->name('employees.personal-permissions.update');
Route::get   ('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'show'])   ->whereNumber('id')->name('employees.show');
Route::get   ('employees/{id}/identity/qr',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'identityQr'])     ->whereNumber('id')->name('employees.identity.qr');
Route::get   ('employees/{id}/identity/barcode', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'identityBarcode'])->whereNumber('id')->name('employees.identity.barcode');
Route::post  ('employees/{id}/reset-password',   [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'resetPassword'])  ->whereNumber('id')->middleware('can_access:create_user')->name('employees.reset-password');
Route::post  ('employees',           [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'store'])  ->name('employees.store');
Route::get   ('employees/{id}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'edit'])   ->name('employees.edit');
Route::put   ('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'update']) ->name('employees.update');
Route::delete('employees/{id}',      [\App\Http\Controllers\Tenant\SMS\Admin\EmployeeController::class, 'destroy'])->name('employees.destroy');

// ── Attendance ────────────────────────────────────────────────────────────────
Route::middleware('check_feature:attendance')->group(function () {
    Route::get ('attendance/student_attendance',               [AttendanceController::class, 'studentAttendance'])->name('attendance.student');
    Route::post('attendance/student_attendance_save',          [AttendanceController::class, 'saveStudentAttendance'])->name('attendance.student.save');
    Route::post('attendance/student_attendance_save_bulk',     [AttendanceController::class, 'saveBulkStudentAttendance'])->name('attendance.student.save-bulk');
    Route::get ('attendance/attendance_report',                [AttendanceController::class, 'studentReport'])->name('attendance.student.report');
    Route::get ('attendance/attendance_report/export',         [AttendanceController::class, 'exportStudentReport'])->name('attendance.student.export')->middleware('audit:export,attendance');
    Route::get ('attendance/teacher_attendance',               [AttendanceController::class, 'employeeAttendance'])->name('attendance.employee');
    Route::post('attendance/teacher_attendance/save',          [AttendanceController::class, 'saveEmployeeAttendance'])->name('attendance.employee.save');
    Route::get ('attendance/teacher_attendance_report',        [AttendanceController::class, 'employeeReport'])->name('attendance.employee.report');
    Route::get ('attendance/teacher_attendance_report/export', [AttendanceController::class, 'exportEmployeeReport'])->name('attendance.employee.export')->middleware('audit:export,attendance');

    // ── New advanced attendance features ─────────────────────────────────
    Route::get ('attendance/dashboard',                        [AttendanceController::class, 'dashboard'])->name('attendance.dashboard');
    Route::get ('attendance/calendar-data',                    [AttendanceController::class, 'calendarData'])->name('attendance.calendar-data');
    Route::get ('attendance/at-risk',                          [AttendanceController::class, 'atRiskAlert'])->name('attendance.at-risk');
    Route::get ('attendance/student-portal',                   [AttendanceController::class, 'studentPortal'])->name('attendance.student-portal');

    // HE subject-wise attendance — show the friendly upgrade card (not a raw 404)
    // when the school's plan doesn't include the Higher Education module.
    Route::get ('attendance/he-subject',                       [AttendanceController::class, 'heSubjectAttendance'])->middleware('check_feature:higher_education')->name('attendance.he-subject');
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
    Route::post('exam_hall/import', [ExaminationController::class, 'examHallImport'])->name('exam-hall.import');
    Route::post('exam_hall/resync', [ExaminationController::class, 'examHallResync'])->name('exam-hall.resync');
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
    Route::post('exam_schedule/notify', [ExaminationController::class, 'notifyExamSchedule'])->name('schedule.notify');
    Route::post('exam_schedule/notify-all', [ExaminationController::class, 'notifyClassSchedules'])->name('schedule.notify-all');
    Route::post('exam_schedule/notify-he', [ExaminationController::class, 'notifyHeExamSchedule'])->name('schedule.notify-he');
    Route::get('exam_schedule/delete/{id}', [ExaminationController::class, 'examDateDelete'])->name('schedule.delete');
    Route::get('he_exam_schedule', [ExaminationController::class, 'heExamSchedule'])->name('he-schedule');
    Route::post('he_exam_schedule_insert', [ExaminationController::class, 'heExamScheduleInsert'])->name('he-schedule.insert');

    Route::get('marks_register', [ExaminationController::class, 'marksRegister'])->name('marks-register');
    Route::post('submit_marks_register', [ExaminationController::class, 'submitMarksRegister'])->name('marks-register.submit');
    Route::get ('generate_position',     [ExaminationController::class, 'generatePosition'])->name('generate-position');
    Route::post('generate_position/run', [ExaminationController::class, 'runGeneratePosition'])->name('generate-position.run');
    Route::get('grade_sheet', [ExaminationController::class, 'gradeSheet'])->name('grade-sheet');

    // ── Exam Ledgers: detail sheet, result analysis (top-10 + failures), comparative ──
    Route::get('ledger',             [\App\Http\Controllers\Tenant\SMS\Admin\ExamLedgerController::class, 'detail'])->name('ledger');
    Route::get('ledger/analysis',    [\App\Http\Controllers\Tenant\SMS\Admin\ExamLedgerController::class, 'analysis'])->name('ledger.analysis');
    Route::get('ledger/comparative', [\App\Http\Controllers\Tenant\SMS\Admin\ExamLedgerController::class, 'comparative'])->name('ledger.comparative');

    // ── Grading System Builder — MOVED to the V2 Setup section ──────────────
    // V2's Setup screen used to link at these V1 URLs, which meant the new
    // engine could not be configured without a V1 screen. The builder now lives
    // under admin/assessment/setup/grading-system; these redirect so bookmarks
    // and the legacy sidebar keep working.
    Route::redirect('grading-system', '/admin/assessment/setup/grading-system')->name('grading-system');

    Route::get('marks_grade/list', [ExaminationController::class, 'marks_grade_list'])->name('marks-grade.list');
    Route::post('marks_grade/import-neb', [ExaminationController::class, 'marks_grade_import_neb'])->name('marks-grade.import-neb');
    Route::post('grade_scale/store', [ExaminationController::class, 'grade_scale_store'])->name('grade-scale.store');
    Route::get('grade_scale/{id}/default', [ExaminationController::class, 'grade_scale_default'])->name('grade-scale.default');
    Route::get('grade_scale/{id}/delete', [ExaminationController::class, 'grade_scale_delete'])->name('grade-scale.delete');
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

// ── CAS — Continuous Assessment System (निरन्तर मूल्याङ्कन, CDC मार्गदर्शन २०८३) ──
/*
|--------------------------------------------------------------------------
| Assessment Engine V2
|--------------------------------------------------------------------------
| One configurable engine for every assessment type (examination, CAS,
| evaluation, practical, project, entrance, semester...). Governance actions
| are POST-only and authorised per action by AssessmentPolicy; the section
| itself is gated in EnforceAdminRoutePermissions under 'admin/assessment*'.
*/
Route::prefix('assessment')->name('assessment.')->middleware('check_feature:examination')->group(function () {
    $c = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentController::class;
    $g = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentGovernanceController::class;

    // Setup — school-wide result policy (rule objects). Admin-gated inside
    // the controller via manage-assessment-configuration.
    $su = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentSetupController::class;
    Route::get   ('setup',                      [$su, 'index'])      ->name('setup');

    // Registered BEFORE setup/{type}: that wildcard matches 'grading-system'
    // and would 404 it as an unknown rule type. Specific before generic.
    $gs = \App\Http\Controllers\Tenant\SMS\Admin\GradingSystemController::class;
    // The Report Card Builder — school-wide output policy, so it belongs in
    // Setup. Registered ABOVE setup/{type} for the same reason as the grading
    // builder: that wildcard would match "report-templates" and 404 it.
    $rt = \App\Http\Controllers\Tenant\SMS\Admin\ExaminationController::class;
    Route::get   ('setup/report-templates',             [$rt, 'marksheetTemplate'])      ->name('templates');
    Route::post  ('setup/report-templates',             [$rt, 'marksheetTemplateStore']) ->name('templates.store');
    Route::get   ('setup/report-templates/{id}/delete', [$rt, 'marksheetTemplateDelete'])->whereNumber('id')->name('templates.delete');

    Route::get   ('setup/grading-system',                  [$gs, 'index'])     ->name('grading');
    Route::post  ('setup/grading-system',                  [$gs, 'store'])     ->name('grading.store');
    Route::get   ('setup/grading-system/{id}/default',     [$gs, 'setDefault'])->whereNumber('id')->name('grading.default');
    Route::post  ('setup/grading-system/{id}/new-version', [$gs, 'newVersion'])->whereNumber('id')->name('grading.new-version');
    Route::post  ('setup/grading-system/{id}/activate',    [$gs, 'activate'])  ->whereNumber('id')->name('grading.activate');
    Route::get   ('setup/grading-system/{id}/delete',      [$gs, 'destroy'])   ->whereNumber('id')->name('grading.delete');
    Route::post  ('setup/{type}',               [$su, 'store'])      ->name('setup.store');
    Route::delete('setup/{type}/{id}',          [$su, 'destroy'])    ->whereNumber('id')->name('setup.destroy');
    Route::post  ('setup/{type}/{id}/default',  [$su, 'makeDefault'])->whereNumber('id')->name('setup.default');
    Route::post  ('setup-preset',               [$su, 'applyPreset'])->name('setup.preset');
    Route::post  ('setup-terms',                [$su, 'storeTerm'])  ->name('setup.terms.store');
    Route::delete('setup-terms/{id}',           [$su, 'destroyTerm'])->whereNumber('id')->name('setup.terms.destroy');

    // Halls and mark distributions live in Setup now, so the engine no longer
    // needs a V1 screen to be configurable.
    Route::post  ('setup-halls',                [$su, 'storeHall'])         ->name('setup.halls.store');
    Route::delete('setup-halls/{id}',           [$su, 'destroyHall'])       ->whereNumber('id')->name('setup.halls.destroy');
    Route::post  ('setup-distributions',        [$su, 'storeDistribution']) ->name('setup.distributions.store');
    Route::delete('setup-distributions/{id}',   [$su, 'destroyDistribution'])->whereNumber('id')->name('setup.distributions.destroy');

    // Dashboard first: it is the landing screen for an exam coordinator.
    // Safe above {assessment} because that param is constrained to digits.
    Route::get('dashboard', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentDashboardController::class, 'index'])->name('dashboard');

    // The four workspace hubs. These are the destinations for four of the seven
    // sidebar items — without them Marks, Results, Reports and Analytics would
    // be labels with nowhere to point. Each only lists; the actions they link to
    // are authorised at their destination.
    $w = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentWorkspaceController::class;
    Route::get('marks',     [$w, 'marks'])    ->name('marks');
    Route::get('results',   [$w, 'results'])  ->name('results');
    Route::get('reports',   [$w, 'reports'])  ->name('reports');
    Route::get('analytics', [$w, 'analytics'])->name('analytics');
    // Scheduling had no home in the navigation — it was reachable only from
    // inside one assessment, so nobody could answer "what is on this week?".
    Route::get('schedule',  [$w, 'schedule']) ->name('schedule.hub');

    Route::get   ('/',                    [$c, 'index'])  ->name('index');
    Route::get   ('create',               [$c, 'create']) ->name('create');
    // Every list in the school exports; no V2 screen did until now.
    Route::match(['get','post'], 'export', [$c, 'export'])->name('export')->middleware('audit:export,assessments');
    Route::post  ('/',                    [$c, 'store'])  ->name('store');
    Route::get   ('{assessment}',         [$c, 'show'])   ->whereNumber('assessment')->name('show');
    // Editing an assessment's own details. There was no way to fix a typo in a
    // name short of deleting the exam and its marks with it.
    Route::get   ('{assessment}/edit',    [$c, 'edit'])   ->whereNumber('assessment')->name('edit');
    Route::put   ('{assessment}',         [$c, 'update']) ->whereNumber('assessment')->name('update');
    Route::delete('{assessment}',         [$c, 'destroy'])->whereNumber('assessment')->name('destroy');

    // Result processing — every one of these is a state change, so POST only.
    Route::post('{assessment}/calculate', [$g, 'calculate'])          ->whereNumber('assessment')->name('calculate');
    Route::post('{assessment}/verify',    [$g, 'verify'])             ->whereNumber('assessment')->name('verify');
    Route::post('{assessment}/return',    [$g, 'returnForCorrection'])->whereNumber('assessment')->name('return');
    Route::post('{assessment}/approve',   [$g, 'approve'])            ->whereNumber('assessment')->name('approve');
    Route::post('{assessment}/publish',   [$g, 'publish'])            ->whereNumber('assessment')->name('publish');
    Route::post('{assessment}/withhold',  [$g, 'withhold'])           ->whereNumber('assessment')->name('withhold');
    Route::post('{assessment}/correct',   [$g, 'correct'])            ->whereNumber('assessment')->name('correct');
    // Cancel keeps the assessment and its audit trail; delete (draft-only)
    // removes it. Both exist because "it did not happen" and "it was created by
    // mistake" are different facts a school needs to record.
    Route::post('{assessment}/cancel',    [$g, 'cancel'])             ->whereNumber('assessment')->name('cancel');
    // Filing away is not cancelling: an archived exam counted and is over, a
    // cancelled one did not count at all.
    Route::post('{assessment}/archive',   [$g, 'archive'])            ->whereNumber('assessment')->name('archive');
    Route::post('{assessment}/restore',   [$g, 'restore'])            ->whereNumber('assessment')->name('restore');
    // Close / reopen mark entry — V1's lock, independent of the result
    // lifecycle so entry can be closed while an assessment is still Draft.
    Route::post('{assessment}/lock-entry',   [$g, 'lockEntry'])  ->whereNumber('assessment')->name('lock-entry');
    Route::post('{assessment}/unlock-entry', [$g, 'unlockEntry'])->whereNumber('assessment')->name('unlock-entry');
    Route::get ('{assessment}/preview-impact', [$g, 'previewImpact']) ->whereNumber('assessment')->name('preview-impact');

    // Subject allocation + marks entry.
    $s = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentSubjectController::class;
    $e = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentEntryController::class;

    // Which classes an assessment covers — editable after creation, because an
    // assessment created without one has no students and can never produce a
    // result. Same `update` gate as the rest of setup.
    $sc2 = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScopeController::class;
    Route::post  ('{assessment}/scopes',          [$sc2, 'store'])  ->whereNumber('assessment')->name('scopes.store');
    Route::delete('{assessment}/scopes/{scope}',  [$sc2, 'destroy'])->whereNumber(['assessment','scope'])->name('scopes.destroy');

    Route::post  ('{assessment}/subjects',                       [$s, 'store'])         ->whereNumber('assessment')->name('subjects.store');
    // The school already records which subjects each class studies; this reads
    // class_subjects rather than making an exam officer retype eighty rows.
    Route::post  ('{assessment}/subjects/sync', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScheduleController::class, 'syncSubjects'])
        ->whereNumber('assessment')->name('subjects.sync');
    // Take the list from the classes again, from scratch — for an exam built
    // before subjects were keyed by class, or whose class lists were corrected.
    Route::post  ('{assessment}/subjects/rebuild', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScheduleController::class, 'rebuildSubjects'])
        ->whereNumber('assessment')->name('subjects.rebuild');
    // Add a missing paper to the CLASS from the routine screen. Writes to
    // class_subjects, so the timetable and the next exam agree with this one.
    // Apply one of the school's own mark schemes to a class's papers.
    Route::post  ('{assessment}/subjects/apply-scheme', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScheduleController::class, 'applyScheme'])
        ->whereNumber('assessment')->name('subjects.apply-scheme');
    Route::post  ('{assessment}/subjects/add-to-class', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScheduleController::class, 'addClassSubject'])
        ->whereNumber('assessment')->name('subjects.add-to-class');
    Route::delete('{assessment}/subjects/{subject}',             [$s, 'destroy'])       ->whereNumber(['assessment','subject'])->name('subjects.destroy');
    Route::post  ('{assessment}/subjects/{subject}/components',  [$s, 'storeComponent'])->whereNumber(['assessment','subject'])->name('subjects.components.store');

    Route::get ('{assessment}/entry', [$e, 'index'])->whereNumber('assessment')->name('entry');
    Route::post('{assessment}/entry', [$e, 'store'])->whereNumber('assessment')->name('entry.store');
    // V1's marks register: every subject on one grid. Same EntryService, same
    // per-subject authorization — only the layout is wider.
    Route::post('{assessment}/entry/all', [$e, 'storeAll'])->whereNumber('assessment')->name('entry.store-all');

    // Bulk marks import — three steps, because nothing may be written before a
    // preview has been seen. `preview` deliberately has no write path at all.
    // Correction requests: a teacher asks, an authority decides. The queue is
    // a standalone screen because "what is waiting on me?" is a question you
    // ask without having an assessment in mind.
    // The types a school offers, in its own words.
    $at = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentTypeController::class;
    Route::get   ('setup/types',        [$at, 'index'])  ->name('types');
    Route::post  ('setup/types',        [$at, 'store'])  ->name('types.store');
    Route::put   ('setup/types/{type}', [$at, 'update']) ->whereNumber('type')->name('types.update');
    Route::delete('setup/types/{type}', [$at, 'destroy'])->whereNumber('type')->name('types.destroy');

    $cr = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentCorrectionController::class;
    Route::get ('corrections',                     [$cr, 'index'])  ->name('corrections');
    Route::post('{assessment}/corrections',        [$cr, 'store'])  ->whereNumber('assessment')->name('corrections.store');
    Route::post('corrections/{correction}/approve',[$cr, 'approve'])->whereNumber('correction')->name('corrections.approve');
    Route::post('corrections/{correction}/reject', [$cr, 'reject']) ->whereNumber('correction')->name('corrections.reject');

    $mi = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentImportController::class;
    Route::get ('{assessment}/import',          [$mi, 'create'])  ->whereNumber('assessment')->name('import');
    Route::get ('{assessment}/import/template', [$mi, 'template'])->whereNumber('assessment')->name('import.template');
    Route::post('{assessment}/import/preview',  [$mi, 'preview']) ->whereNumber('assessment')->name('import.preview');
    Route::post('{assessment}/import/commit',   [$mi, 'commit'])  ->whereNumber('assessment')->name('import.commit');

    // Marksheets — rendered from a frozen ResultVersion, never recomputed.
    $r = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentReportController::class;
    Route::get('{assessment}/marksheet',   [$r, 'marksheet'])->whereNumber('assessment')->name('marksheet');
    // The branded document a school actually issues, from a design it already
    // made. Reads the frozen ResultVersion, like every other V2 report.
    Route::get('{assessment}/report-card', [$r, 'reportCard'])->whereNumber('assessment')->name('report-card');
    // Admit cards — the school's existing design, the V2 routine behind it.
    Route::get('{assessment}/admit-card',  [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentAdmitCardController::class, 'print'])
        ->whereNumber('assessment')->name('admit-card');

    // Supplementary / improvement sittings + the transcript.
    $rt = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentRetakeController::class;
    Route::get ('transcript/{student}',        [$rt, 'transcript'])->whereNumber('student')->name('transcript');
    Route::get ('{assessment}/retake',         [$rt, 'index'])     ->whereNumber('assessment')->name('retake');
    Route::post('{assessment}/retake',         [$rt, 'store'])     ->whereNumber('assessment')->name('retake.store');
    Route::post('{assessment}/retake/reconcile',[$rt, 'reconcile'])->whereNumber('assessment')->name('retake.reconcile');

    // Combined assessments — base exam, sources, method, contributions.
    $so = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentSourceController::class;
    Route::get   ('{assessment}/sources',           [$so, 'index'])  ->whereNumber('assessment')->name('sources');
    Route::post  ('{assessment}/sources',           [$so, 'store'])  ->whereNumber('assessment')->name('sources.store');
    Route::put   ('{assessment}/sources',           [$so, 'update']) ->whereNumber('assessment')->name('sources.update');
    Route::delete('{assessment}/sources/{source}',  [$so, 'destroy'])->whereNumber(['assessment','source'])->name('sources.destroy');

    // Exam sessions — the routine, seat plans and exam-day attendance.
    $sc = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentScheduleController::class;
    Route::get   ('{assessment}/schedule',                                   [$sc, 'index'])          ->whereNumber('assessment')->name('schedule');
    // The whole routine in one request — a ten-paper timetable should not cost
    // ten round trips, and a clash on one row must not discard the other nine.
    Route::post  ('{assessment}/schedule/routine',                           [$sc, 'storeRoutine'])   ->whereNumber('assessment')->name('schedule.routine');
    Route::post  ('{assessment}/schedule',                                   [$sc, 'store'])          ->whereNumber('assessment')->name('schedule.store');
    Route::delete('{assessment}/schedule/{session}',                         [$sc, 'destroy'])        ->whereNumber(['assessment','session'])->name('schedule.destroy');
    Route::post  ('{assessment}/schedule/{session}/seats',                   [$sc, 'allocateSeats'])  ->whereNumber(['assessment','session'])->name('schedule.seats.allocate');
    Route::get   ('{assessment}/schedule/{session}/seats',                   [$sc, 'seats'])          ->whereNumber(['assessment','session'])->name('schedule.seats');
    Route::get   ('{assessment}/schedule/{session}/attendance',              [$sc, 'attendance'])     ->whereNumber(['assessment','session'])->name('schedule.attendance');
    Route::post  ('{assessment}/schedule/{session}/attendance',              [$sc, 'storeAttendance'])->whereNumber(['assessment','session'])->name('schedule.attendance.store');
    Route::post  ('{assessment}/schedule/{session}/attendance/apply',        [$sc, 'applyAttendance'])->whereNumber(['assessment','session'])->name('schedule.attendance.apply');
    Route::post  ('{assessment}/schedule/notify',                            [$sc, 'notify'])         ->whereNumber('assessment')->name('schedule.notify');

    // Ledgers — Detail, Analysis, Comparative on the V2 result tables.
    // The SEE-style grade sheet: letters and grade points, not marks.
    $gs = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentGradeSheetController::class;
    Route::get('grade-sheet',                     [$gs, 'index'])->name('grade-sheet');
    Route::get('{assessment}/grade-sheet/export', [$gs, 'export'])->whereNumber('assessment')
        ->name('grade-sheet.export')->middleware('audit:export,assessment_grade_sheet');

    // Marks Check — the look-before-you-publish screen.
    Route::get('quality', [\App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentQualityController::class, 'index'])
        ->name('quality');

    // Positions — Exam Master's "Generate Position". V2 already ranks inside
    // every calculation; this is the place to read, re-run and print them.
    $po = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentPositionController::class;
    Route::get ('positions',                        [$po, 'index'])     ->name('positions');
    Route::post('{assessment}/positions/regenerate',[$po, 'regenerate'])->whereNumber('assessment')->name('positions.regenerate');
    Route::get ('{assessment}/positions/export',    [$po, 'export'])    ->whereNumber('assessment')
        ->name('positions.export')->middleware('audit:export,assessment_positions');

    $an = \App\Http\Controllers\Tenant\SMS\Admin\Assessment\AssessmentAnalyticsController::class;
    Route::get('ledger/comparative',        [$an, 'comparative'])->name('ledger.comparative');
    Route::get('{assessment}/ledger',          [$an, 'detail'])  ->whereNumber('assessment')->name('ledger');
    Route::get('{assessment}/ledger/analysis', [$an, 'analysis'])->whereNumber('assessment')->name('ledger.analysis');
    // Every list in this school exports; the ledgers could only be printed.
    Route::get('{assessment}/ledger/export',   [$an, 'export'])  ->whereNumber('assessment')
        ->name('ledger.export')->middleware('audit:export,assessment_ledger');
});

/*
|--------------------------------------------------------------------------
| Evaluation / CAS — निरन्तर मूल्याङ्कन (CDC मार्गदर्शन २०८३)
|--------------------------------------------------------------------------
| Absorbed into the Assessment engine (map row 14). CAS is an assessment
| TYPE, not a separate module: its ratings already flow through
| EvaluationResultBridge into the one result pipeline — governance,
| versioning, marksheets, the published-only family surface.
|
| These screens now live under admin/assessment/evaluation/* so the engine
| owns them. The route NAMES are deliberately unchanged (admin.cas.*): the
| views reference them by name, so moving the URL costs nothing, and the old
| admin/cas/* URLs redirect below for bookmarks.
*/
Route::prefix('assessment/evaluation')->name('cas.')->middleware('check_feature:examination')->group(function () {
    // Curriculum builder: units (विषयक्षेत्र/एकाइ) + learning-outcome indicators
    Route::get   ('curriculum',                     [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'index'])->name('curriculum');
    Route::post  ('curriculum/unit',                [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'unitStore'])->name('curriculum.unit.store');
    Route::get   ('curriculum/unit/{id}/delete',    [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'unitDelete'])->name('curriculum.unit.delete');
    Route::post  ('curriculum/outcome',             [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'outcomeStore'])->name('curriculum.outcome.store');
    Route::get   ('curriculum/outcome/{id}/delete', [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'outcomeDelete'])->name('curriculum.outcome.delete');
    Route::post  ('curriculum/cdc-pack',            [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasCurriculumController::class, 'loadCdcPack'])->name('curriculum.cdc');

    // Assessment entry grid + remedial worklist
    Route::get   ('assess',        [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasAssessmentController::class, 'grid'])->name('assess');
    Route::post  ('assess/save',   [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasAssessmentController::class, 'save'])->name('assess.save');
    Route::get   ('remedial',      [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasAssessmentController::class, 'remedial'])->name('remedial');

    // Reports: Annex 3 unit record + Annex 4 progress report
    Route::get   ('report/unit-sheet',      [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasReportController::class, 'unitSheet'])->name('report.unit-sheet');
    Route::get   ('report/progress',        [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasReportController::class, 'progress'])->name('report.progress');
    Route::get   ('report/progress/print',  [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasReportController::class, 'progressPrint'])->name('report.progress.print');

    // Optional CAS → exam internal-marks prefill (Marks Register button)
    Route::post  ('exam-prefill', [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasExamBridgeController::class, 'prefill'])->name('exam-prefill');

    // School-configurable CAS format: classes, rating levels, grading, threshold
    Route::get   ('settings', [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasSettingsController::class, 'index'])->name('settings');
    Route::post  ('settings', [\App\Http\Controllers\Tenant\SMS\Admin\Cas\CasSettingsController::class, 'store'])->name('settings.store');
});

// Old CAS URLs → their new home under the assessment engine. Muscle memory and
// bookmarks survive the move; nothing 404s.
foreach ([
    'curriculum', 'assess', 'remedial', 'settings',
    'report/unit-sheet', 'report/progress',
] as $__casPath) {
    Route::redirect('cas/'.$__casPath, '/admin/assessment/evaluation/'.$__casPath);
}
Route::redirect('cas', '/admin/assessment/evaluation/assess');

// ── Staff Payroll & Advanced Finance Reports ────────────────────────────────
Route::middleware('check_feature:human_resource')->group(function () {
    // Payroll & HR Command Center (hub) — mirrors Office Accounting command center
    Route::get('payroll/command-center', [StaffPayrollController::class, 'commandCenter'])->name('payroll.command-center');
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
    Route::post('payroll/leave-categories/load-defaults', [StaffPayrollController::class, 'loadDefaultLeaveCategories'])->name('payroll.leave-categories.load-defaults');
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
    Route::post  ('time-slots/generate',                [SmartTimetableController::class, 'generateTimeSlots'])    ->name('time-slots.generate');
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

// ── Finance Setup & Fee Management v2 ────────────────────────────────────────
Route::middleware('check_feature:fee_management')->prefix('finance')->name('finance.')->group(function () {
    Route::get('setup', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\SetupController::class, 'index'])->name('setup.index');

    // Chart of Accounts
    Route::get('chart-of-accounts', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ChartOfAccountController::class, 'index'])->name('chart-of-accounts.index');
    Route::post('chart-of-accounts', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ChartOfAccountController::class, 'store'])->name('chart-of-accounts.store');
    Route::put('chart-of-accounts/{account}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ChartOfAccountController::class, 'update'])->name('chart-of-accounts.update');
    Route::delete('chart-of-accounts/{account}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ChartOfAccountController::class, 'destroy'])->name('chart-of-accounts.destroy');

    // Fiscal Years
    Route::get('fiscal-years', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'index'])->name('fiscal-years.index');
    Route::post('fiscal-years', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'store'])->name('fiscal-years.store');
    Route::put('fiscal-years/{id}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'update'])->name('fiscal-years.update');
    Route::post('fiscal-years/{id}/lock', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'lock'])->name('fiscal-years.lock');
    Route::post('fiscal-years/{id}/unlock', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'unlock'])->name('fiscal-years.unlock');
    Route::delete('fiscal-years/{id}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FiscalYearController::class, 'destroy'])->name('fiscal-years.destroy');

    // Payment Periods
    Route::get('payment-periods', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentPeriodController::class, 'index'])->name('payment-periods.index');
    Route::post('payment-periods', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentPeriodController::class, 'store'])->name('payment-periods.store');
    Route::post('payment-periods/seed-monthly', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentPeriodController::class, 'seedMonthly'])->name('payment-periods.seed-monthly');
    Route::put('payment-periods/{paymentPeriod}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentPeriodController::class, 'update'])->name('payment-periods.update');
    Route::delete('payment-periods/{paymentPeriod}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentPeriodController::class, 'destroy'])->name('payment-periods.destroy');

    // Payment Methods
    Route::get('payment-methods', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('payment-methods', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('payment-methods/{paymentMethod}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::delete('payment-methods/{paymentMethod}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

    // Bank Profiles
    Route::get('bank-profiles', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BankProfileController::class, 'index'])->name('bank-profiles.index');
    Route::post('bank-profiles', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BankProfileController::class, 'store'])->name('bank-profiles.store');
    Route::put('bank-profiles/{bankProfile}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BankProfileController::class, 'update'])->name('bank-profiles.update');
    Route::delete('bank-profiles/{bankProfile}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BankProfileController::class, 'destroy'])->name('bank-profiles.destroy');

    // Fee Configuration
    Route::get('config', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeConfigController::class, 'index'])->name('config.index');
    Route::post('config', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeConfigController::class, 'update'])->name('config.update');

    // ── Fee Groups (v2 CRUD) ──────────────────────────────────────────────────
    Route::post('fee-groups', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeGroupController::class, 'store'])->name('fee-groups.store');
    Route::put('fee-groups/{feeGroup}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeGroupController::class, 'update'])->name('fee-groups.update');
    Route::delete('fee-groups/{feeGroup}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeGroupController::class, 'destroy'])->name('fee-groups.destroy');

    // Fee Types (v2 — combined with groups)
    Route::get('fee-types', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'index'])->name('fee-types.index');
    Route::get('fee-types/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'create'])->name('fee-types.create');
    Route::post('fee-types', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'store'])->name('fee-types.store');
    Route::get('fee-types/{id}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'edit'])->name('fee-types.edit');
    Route::put('fee-types/{id}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'update'])->name('fee-types.update');
    Route::delete('fee-types/{id}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeTypeController::class, 'destroy'])->name('fee-types.destroy');

    // Fee Structure Matrix
    Route::get('fee-structure', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'index'])->name('fee-structure.index');
    Route::post('fee-structure/save', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'saveMatrix'])->name('fee-structure.save');
    Route::post('fee-structure/set-for-all', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'setForAll'])->name('fee-structure.set-for-all');
    Route::post('fee-structure/clone', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'cloneToSession'])->name('fee-structure.clone');
    // Invoice Hub (bulk operations)
    Route::get('fee-structure/invoice-hub', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'invoiceHub'])->name('fee-structure.invoice-hub');
    Route::post('fee-structure/bulk-generate', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\FeeStructureController::class, 'bulkGenerateInvoices'])->name('fee-structure.bulk-generate');

    // ── Higher Education fee structure (Program + Level) ──────────────────────
    Route::get('he-fee-structure', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\HEFeeStructureController::class, 'index'])->name('he-fee-structure.index');
    Route::post('he-fee-structure/save', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\HEFeeStructureController::class, 'save'])->name('he-fee-structure.save');
    Route::get('he-fee-structure/invoice-hub', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\HEFeeStructureController::class, 'invoiceHub'])->name('he-fee-structure.invoice-hub');
    Route::post('he-fee-structure/bulk-generate', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\HEFeeStructureController::class, 'bulkGenerate'])->name('he-fee-structure.bulk-generate');

    // ── Audit Trail ────────────────────────────────────────────────────────────
    Route::get('audit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AuditController::class, 'index'])->name('audit.index');

    // ── Reports ────────────────────────────────────────────────────────────────
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'index'])->name('index');
        Route::get('revenue-by-class', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'revenueByClass'])->name('revenue-by-class');
        Route::get('revenue-by-category', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'revenueByCategory'])->name('revenue-by-category');
        Route::get('receipt-ledger', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'receiptLedger'])->name('receipt-ledger');
        Route::get('student-statement', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'studentStatement'])->name('student-statement');
        Route::get('trial-balance', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'trialBalance'])->name('trial-balance');
        Route::get('balance-sheet', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('day-book', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'dayBook'])->name('day-book');
        Route::get('outstanding', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'outstanding'])->name('outstanding');
        Route::get('collection-efficiency', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\ReportController::class, 'collectionEfficiency'])->name('collection-efficiency');
    });

    // ── Quick Invoice ─────────────────────────────────────────────────────────
    Route::get('invoices/quick', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\QuickInvoiceController::class, 'index'])->name('invoices.quick');
    Route::post('invoices/quick', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\QuickInvoiceController::class, 'generate'])->name('invoices.quick.generate');

    // ── Miscellaneous Fee ─────────────────────────────────────────────────────
    Route::get('invoices/miscellaneous', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\MiscellaneousFeeController::class, 'index'])->name('invoices.miscellaneous');
    Route::post('invoices/miscellaneous', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\MiscellaneousFeeController::class, 'create'])->name('invoices.miscellaneous.create');

    // ── Regenerate Invoices ────────────────────────────────────────────────────
    Route::get('invoices/regenerate', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\RegenerateInvoiceController::class, 'index'])->name('invoices.regenerate');
    Route::post('invoices/regenerate', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\RegenerateInvoiceController::class, 'execute'])->name('invoices.regenerate.execute');

    // ── Search Invoice ─────────────────────────────────────────────────────────
    Route::get('invoices/search', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'search'])->name('invoices.search');

    // ── Quick Payment ──────────────────────────────────────────────────────────
    Route::get('payments/quick', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'quickForm'])->name('payments.quick');
    Route::post('payments/quick', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'quickStore'])->name('payments.quick.store');

    // ── Search Payment ─────────────────────────────────────────────────────────
    Route::get('payments/search', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'search'])->name('payments.search');

    // ── Payment Refund ─────────────────────────────────────────────────────────
    Route::get('payments/refund', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'refundForm'])->name('payments.refund');
    Route::post('payments/refund', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'refundStore'])->name('payments.refund.store');

    // ── Opening Balances ──────────────────────────────────────────────────────
    Route::get('opening-balances', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'index'])->name('opening-balances.index');
    Route::post('opening-balances/upsert', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'upsert'])->name('opening-balances.upsert');
    Route::get('opening-balances/import', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'importForm'])->name('opening-balances.import-form');
    Route::post('opening-balances/import', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'importCsv'])->name('opening-balances.import-csv');
    Route::post('opening-balances/auto-generate', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'autoGenerate'])->name('opening-balances.auto-generate');
    Route::post('opening-balances/verify', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'verify'])->name('opening-balances.verify');
    Route::get('opening-balances/students-by-class', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\OpeningBalanceController::class, 'studentsByClass'])->name('opening-balances.students-by-class');

    // ── Bulk Fee Editor ────────────────────────────────────────────────────────
    Route::get('bulk-edit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BulkFeeController::class, 'index'])->name('bulk-edit.index');
    Route::post('bulk-edit/update-amount', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BulkFeeController::class, 'updateAmount'])->name('bulk-edit.update-amount');
    Route::post('bulk-edit/apply-discount', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BulkFeeController::class, 'applyDiscount'])->name('bulk-edit.apply-discount');
    Route::post('bulk-edit/update-due-date', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BulkFeeController::class, 'updateDueDate'])->name('bulk-edit.update-due-date');

    // ── Advance Deposits ──────────────────────────────────────────────────────
    Route::get('advance-deposits', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'index'])->name('advance-deposits.index');
    Route::get('advance-deposits/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'create'])->name('advance-deposits.create');
    Route::post('advance-deposits', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'store'])->name('advance-deposits.store');
    Route::get('advance-deposits/{advanceDeposit}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'show'])->name('advance-deposits.show');
    Route::post('advance-deposits/{advanceDeposit}/apply', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'applyToInvoice'])->name('advance-deposits.apply');
    Route::get('advance-deposits/student-balance', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\AdvanceDepositController::class, 'studentBalance'])->name('advance-deposits.student-balance');

    // ── Credit Notes ───────────────────────────────────────────────────────────
    Route::get('credit-notes', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\CreditNoteController::class, 'index'])->name('credit-notes.index');
    Route::get('credit-notes/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\CreditNoteController::class, 'create'])->name('credit-notes.create');
    Route::post('credit-notes', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\CreditNoteController::class, 'store'])->name('credit-notes.store');
    Route::post('credit-notes/{creditNote}/approve', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\CreditNoteController::class, 'approve'])->name('credit-notes.approve');

    // ── Debit Notes ────────────────────────────────────────────────────────────
    Route::get('debit-notes', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DebitNoteController::class, 'index'])->name('debit-notes.index');
    Route::get('debit-notes/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DebitNoteController::class, 'create'])->name('debit-notes.create');
    Route::post('debit-notes', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DebitNoteController::class, 'store'])->name('debit-notes.store');
    Route::post('debit-notes/{debitNote}/approve', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DebitNoteController::class, 'approve'])->name('debit-notes.approve');

    // ── Bad Debt ───────────────────────────────────────────────────────────────
    Route::get('bad-debt', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BadDebtController::class, 'index'])->name('bad-debt.index');
    Route::get('bad-debt/write-off', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BadDebtController::class, 'writeOffForm'])->name('bad-debt.write-off-form');
    Route::post('bad-debt/write-off', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BadDebtController::class, 'writeOff'])->name('bad-debt.write-off');
    Route::post('bad-debt/{badDebtRecord}/recover', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\BadDebtController::class, 'recover'])->name('bad-debt.recover');

    // ── Invoices ──────────────────────────────────────────────────────────────
    Route::get('invoices', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices/bulk-action', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'bulkAction'])->name('invoices.bulk-action');
    Route::get('invoices/student-search', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'studentSearch'])->name('invoices.student-search');
    Route::get('invoices/students/{studentId}/billing-sheet', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'billingSheet'])->name('invoices.billing-sheet');
    Route::post('invoices/students/{studentId}/create-draft', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'createDraft'])->name('invoices.create-draft');
    Route::get('invoices/{invoice}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::post('invoices/{invoice}/lines/add', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'addLine'])->name('invoices.lines.add');
    Route::post('invoices/{invoice}/lines/add-custom', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'addCustomLine'])->name('invoices.lines.add-custom');
    Route::post('invoices/{invoice}/lines/add-group', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'addGroup'])->name('invoices.add-group');
    Route::delete('invoices/{invoice}/lines/{lineId}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'removeLine'])->name('invoices.lines.remove');
    Route::post('invoices/{invoice}/publish', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'publish'])->name('invoices.publish');
    Route::get('invoices/{invoice}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/print', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'print'])->name('invoices.print');
    Route::post('invoices/{invoice}/cancel', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\InvoiceController::class, 'cancel'])->name('invoices.cancel');

    // ── Payments ──────────────────────────────────────────────────────────────
    Route::get('payments', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/invoices/{invoice}/collect', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'collectForm'])->name('payments.collect');
    Route::post('payments/invoices/{invoice}/store', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('payments/{payment}/receipt/print', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\PaymentController::class, 'receiptPrint'])->name('payments.receipt.print');

    // ── Document Templates ────────────────────────────────────────────────────
    Route::get('templates', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'index'])->name('templates.index');
    Route::get('templates/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'create'])->name('templates.create');
    Route::post('templates', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'store'])->name('templates.store');
    Route::get('templates/{template}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'edit'])->name('templates.edit');
    Route::put('templates/{template}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'update'])->name('templates.update');
    Route::delete('templates/{template}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'destroy'])->name('templates.destroy');
    Route::post('templates/{template}/set-default', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DocumentTemplateController::class, 'setDefault'])->name('templates.set-default');

    // Discount Registry
    Route::get('discounts', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'index'])->name('discounts.index');
    Route::get('discounts/create', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'create'])->name('discounts.create');
    Route::post('discounts', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'store'])->name('discounts.store');
    Route::get('discounts/{discount}/edit', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'edit'])->name('discounts.edit');
    Route::put('discounts/{discount}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'update'])->name('discounts.update');
    Route::delete('discounts/{discount}', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'destroy'])->name('discounts.destroy');
    Route::get('discounts/{discount}/assign', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'assignForm'])->name('discounts.assign');
    Route::post('discounts/{discount}/assign', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'assignStudents'])->name('discounts.assign.store');
    Route::post('discounts/assignments/{assignment}/revoke', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'revokeAssignment'])->name('discounts.assignments.revoke');
    Route::get('discounts/students-by-class', [\App\Http\Controllers\Tenant\SMS\Admin\Finance\DiscountController::class, 'studentsByClass'])->name('discounts.students-by-class');
});

// ── Office Accounting ────────────────────────────────────────────────────────
Route::middleware(['check_feature:office_accounting', 'can_access:office_accounting,finance_workspace'])->group(function () {
    Route::get('office-accounting/dashboard', [OfficeAccountingController::class, 'dashboard'])->name('office-accounting.dashboard');
    // ── Financial Command Center (consolidated, cash-basis) ───────────────────
    Route::get('office-accounting/command-center', [OfficeAccountingController::class, 'commandCenter'])->name('office-accounting.command-center');
    Route::get('office-accounting/income-statement', [OfficeAccountingController::class, 'incomeStatement'])->name('office-accounting.income-statement');
    Route::get('office-accounting/cash-flow', [OfficeAccountingController::class, 'cashFlow'])->name('office-accounting.cash-flow');
    Route::get('office-accounting/general-ledger', [OfficeAccountingController::class, 'generalLedger'])->name('office-accounting.general-ledger');
    Route::get('office-accounting/cash-bank-position', [OfficeAccountingController::class, 'cashBankPosition'])->name('office-accounting.cash-bank-position');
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
    Route::get ('inventory/issue', [InventoryController::class, 'issues'])->name('inventory.issues');
    Route::post('inventory/issue', [InventoryController::class, 'storeIssue'])->name('inventory.issues.store');
    // Audit I2: issue return restores stock
    Route::post('inventory/issue/{issue}/return', [InventoryController::class, 'returnIssue'])->name('inventory.issues.return');
    // Audit I6: manual stock adjustment
    Route::post('inventory/product/{product}/adjust-stock', [InventoryController::class, 'adjustStock'])->name('inventory.products.adjust-stock');
    // Audit I8: record additional payment on partial bills
    Route::post('inventory/{type}/{id}/pay', [InventoryController::class, 'recordAdditionalPayment'])->name('inventory.pay');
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
    Route::post('admission/multi-class/mass-update', [AdmissionMultiClassController::class, 'massUpdate'])
        ->middleware('can_access:student_add_update')->name('admission.multi-class.mass-update');
});

// ── Multiple Import ────────────────────────────────────────────────────────────
Route::get ('admission/import',         [AdmissionImportController::class, 'index'])    ->name('admission.import');
Route::post('admission/import',         [AdmissionImportController::class, 'store'])    ->name('admission.import.store');
Route::get ('admission/import/template', [AdmissionImportController::class, 'downloadTemplate'])->name('admission.import.template');
Route::get ('admission/import/sections', [AdmissionImportController::class, 'getSectionsForMapping'])->name('admission.import.sections');
Route::get ('admission/import/{id}', [AdmissionImportController::class, 'show'])->name('admission.import.show');
Route::get ('admission/import/{id}/mapping',   [AdmissionImportController::class, 'mapping'])->name('admission.import.mapping');
Route::post('admission/import/{id}/mapping',   [AdmissionImportController::class, 'applyMapping'])->name('admission.import.apply-mapping');
Route::get ('admission/import/{id}/ai-review', [AdmissionImportController::class, 'aiReview'])->name('admission.import.ai-review');
Route::post('admission/import/{id}/ai-review', [AdmissionImportController::class, 'aiConfirm'])->name('admission.import.ai-confirm');
Route::post('admission/import/{id}/rollback', [AdmissionImportController::class, 'rollback'])->name('admission.import.rollback');
Route::post('admission/import/{id}/cancel', [AdmissionImportController::class, 'cancel'])->name('admission.import.cancel');

// ── Central Import Hub (AI-assisted, all modules) ──────────────────────────────
Route::get ('import-hub',                 [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'index'])   ->name('import-hub.index');
Route::post('import-hub',                 [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'store'])   ->name('import-hub.store');
Route::get ('import-hub/template/{type}', [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'template'])->name('import-hub.template');
Route::get ('import-hub/{id}/review',     [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'review'])  ->name('import-hub.review');
Route::post('import-hub/{id}/confirm',    [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'confirm']) ->name('import-hub.confirm');
Route::post('import-hub/{id}/rollback',   [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'rollback'])->name('import-hub.rollback');
Route::post('import-hub/{id}/cancel',     [\App\Http\Controllers\Tenant\SMS\Admin\ImportHubController::class, 'cancel'])  ->name('import-hub.cancel');

// ══════════════════════════════════════════════════════════════════════════════
// FEE MANAGEMENT ── All v2 routes live under /admin/finance/ (see above)
// Legacy redirects keep old bookmarks working without crashing
// ══════════════════════════════════════════════════════════════════════════════
Route::middleware('check_feature:fee_management')->group(function () {

    // ── Legacy redirect stubs (old URLs → new v2 pages) ───────────────────────
    Route::get('fee_type/list',       fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_type.list');
    Route::get('fee_type/add',        fn() => redirect()->route('admin.finance.fee-types.create'))->name('fee_type.add');
    Route::get('fee_type/edit/{id}',  fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_type.edit');
    Route::get('fee_type/delete/{id}',fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_type.delete');
    Route::post('fee_type/add',       fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_type.store');
    Route::post('fee_type/edit/{id}', fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_type.update');

    Route::get('fee_group/list',      fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.list');
    Route::get('fee_group/add',       fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.add');
    Route::get('fee_group/edit/{id}', fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.edit');
    Route::get('fee_group/delete/{id}',fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.delete');
    Route::get('fee_group/allocate',  fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.allocate');
    Route::post('fee_group/add',      fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.store');
    Route::post('fee_group/update/{id}', fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.update');
    Route::post('fee_group/allocate', fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.allocate.store');
    Route::get('fee_group/items/{id}',fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.items');
    Route::get('fee_group/propagate/{id}',fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.propagate.form');
    Route::post('fee_group/propagate/{id}',fn() => redirect()->route('admin.finance.fee-types.index'))->name('fee_group.propagate');
    Route::get('fee_group/he-students',fn() => response()->json([]))->name('fee_group.he-students');
    Route::get('fee_group/he-batches', fn() => response()->json([]))->name('fee_group.he-batches');
    Route::get('fee_group/he-levels',  fn() => response()->json([]))->name('fee_group.he-levels');

    Route::get('fee/list',    fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.list');
    Route::get('fee/add',     fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.add');
    Route::get('fee/edit/{id}',fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.edit');
    Route::get('fee/delete/{id}',fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.delete');
    Route::get('fee/collect/{studentId}', fn($studentId) => redirect()->route('admin.finance.invoices.billing-sheet', $studentId))->name('fee.collect');
    Route::get('fee/student/{studentId}', fn($studentId) => redirect()->route('admin.finance.invoices.billing-sheet', $studentId))->name('fee.student');
    Route::get('fee/receipt/{studentId}', fn($studentId) => redirect()->route('admin.finance.invoices.billing-sheet', $studentId))->name('fee.receipt');
    Route::get('fee/payment/{paymentId}/receipt', fn($paymentId) => redirect()->route('admin.finance.payments.index'))->name('fee.payment.receipt');
    Route::get('fee/invoices', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.invoices');
    Route::get('fee/invoice/{studentId}', fn($studentId) => redirect()->route('admin.finance.invoices.billing-sheet', $studentId))->name('fee.invoice');
    Route::get('fee/report',  fn() => redirect()->route('admin.finance.reports.index'))->name('fee.report');
    Route::get('fee/report-invoice', fn() => redirect()->route('admin.finance.reports.index'))->name('fee.report-invoice');
    Route::get('fee/canteen', fn() => redirect()->route('admin.fee.other.canteen'))->name('fee.canteen');
    Route::get('fee/recurring', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.recurring');
    Route::get('fee/coaching-setup', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.coaching.setup');
    Route::get('fee/refund/{studentId}', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.refund');
    Route::get('fee/ajax/students', fn() => response()->json([]))->name('fee.ajax.students');
    Route::get('fee/ajax/sections', fn() => response()->json([]))->name('fee.ajax.sections');
    Route::get('fee/ajax/student/{id}/fees', fn() => response()->json([]))->name('fee.ajax.student-fees');

    Route::post('fee/add',      fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.store');
    Route::post('fee/edit/{id}',fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.update');
    Route::post('fee/{id}/credit-note', fn() => redirect()->route('admin.finance.credit-notes.index'))->name('fee.credit-note');
    Route::post('fee/bulk-collect/{studentId}', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.bulk-collect');
    Route::post('fee/invoice/{studentId}/save', fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.invoice.save');
    Route::post('fee/invoice/{invoice}/send',   fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.invoice.send');
    Route::post('fee/refund/{studentId}',        fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.refund.process');
    Route::post('fee/canteen/load',              fn() => redirect()->route('admin.fee.other.canteen'))->name('fee.canteen.load');
    Route::post('fee/coaching-setup',            fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.coaching.setup.save');

    Route::get('scholarship',                fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.index');
    Route::get('scholarship/create',         fn() => redirect()->route('admin.finance.discounts.create'))->name('scholarship.create');
    Route::get('scholarship/{id}/edit',      fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.edit');
    Route::get('scholarship/student/{studentId}', fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.student');
    Route::post('scholarship',               fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.store');
    Route::post('scholarship/{id}',          fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.update');
    Route::post('scholarship/{id}/suspend',  fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.suspend');

    // ── OTHER COLLECTIONS (Finance section) ────────────────────────────────
    Route::get ('fee/other',                    [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'index'])           ->name('fee.other');
    // Hostel
    Route::get ('fee/other/hostel',             [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'hostel'])          ->name('fee.other.hostel');
    Route::post('fee/other/hostel/{id}/collect',[\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'hostelCollect'])   ->name('fee.other.hostel.collect');
    // Transport
    Route::get ('fee/other/transport',              [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'transport'])       ->name('fee.other.transport');
    Route::post('fee/other/transport/{id}/collect', [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'transportCollect'])->name('fee.other.transport.collect');
    // Coaching
    Route::get ('fee/other/coaching',           [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'coaching'])        ->name('fee.other.coaching');
    Route::post('fee/other/coaching/assign',    [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'coachingAssign'])  ->name('fee.other.coaching.assign');
    // Canteen (in Finance)
    Route::get ('fee/other/canteen',                  [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteen'])             ->name('fee.other.canteen');
    Route::post('fee/other/canteen/load',             [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteenWalletLoad'])   ->name('fee.other.canteen.load');
    Route::post('fee/other/canteen/debit',            [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteenDebit'])         ->name('fee.other.canteen.debit');
    // Canteen fixed charge settings
    Route::post('fee/other/canteen/charge/save',      [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteenChargeSave'])    ->name('fee.other.canteen.charge.save');
    Route::post('fee/other/canteen/charge/{id}/delete',[\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteenChargeDelete'])  ->name('fee.other.canteen.charge.delete');
    Route::post('fee/other/canteen/charge/generate',  [\App\Http\Controllers\Tenant\SMS\Admin\OtherCollectionsController::class, 'canteenChargeGenerate'])->name('fee.other.canteen.charge.generate');
    // Legacy coaching/scholarship/invoice/report/ajax — all redirect to v2
    Route::get ('fee/coaching-setup',     fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.coaching.setup');
    Route::post('fee/coaching-setup',     fn() => redirect()->route('admin.finance.invoices.index'))->name('fee.coaching.setup.save');

    Route::get ('scholarship',            fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.index');
    Route::get ('scholarship/create',     fn() => redirect()->route('admin.finance.discounts.create'))->name('scholarship.create');
    Route::get ('scholarship/{id}/edit',  fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.edit');
    Route::get ('scholarship/student/{studentId}', fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.student');
    Route::post('scholarship',            fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.store');
    Route::post('scholarship/{id}',       fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.update');
    Route::post('scholarship/{id}/suspend',fn() => redirect()->route('admin.finance.discounts.index'))->name('scholarship.suspend');

    Route::get ('fee/invoice/{studentId}', fn($s) => redirect()->route('admin.finance.invoices.billing-sheet', $s))->name('fee.invoice');
    Route::get ('fee/report',              fn() => redirect()->route('admin.finance.reports.index'))->name('fee.report');
    Route::get ('fee/report-invoice',      fn() => redirect()->route('admin.finance.reports.index'))->name('fee.report-invoice');
    Route::get ('fee/ajax/students',       fn() => response()->json([]))->name('fee.ajax.students');
    Route::get ('fee/ajax/sections',       fn() => response()->json([]))->name('fee.ajax.sections');
    Route::get ('fee/ajax/student/{id}/fees', fn() => response()->json([]))->name('fee.ajax.student-fees');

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

Route::match(['get', 'post'], 'parents/export',        [ParentController::class, 'export'])       ->name('parents.export')->middleware('audit:export,parents');
Route::get('parents/{id}/my-students',                 [ParentController::class, 'myStudents'])   ->name('parents.my-students');
Route::post('parents/{parent_id}/assign/{student_id}', [ParentController::class, 'assignStudent'])->name('parents.assign-student');
Route::delete('parents/{parent_id}/remove-student/{student_id}', [ParentController::class, 'removeStudent'])->name('parents.remove-student');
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
Route::get('assign_subjects/class-scope', [AssignSubjectController::class, 'classScope'])->name('assign-subjects.class-scope');
Route::resource('assign_subjects', AssignSubjectController::class)
    ->names('assign-subjects')
    ->except(['show']);
Route::redirect('assign_subject/list', '/admin/assign_subjects');
Route::redirect('assign_subject/add', '/admin/assign_subjects/create');
Route::get('assign_subject/edit/{id}', fn ($id) => redirect()->route('admin.assign-subjects.edit', $id));
Route::get('assign_subject/edit_single/{id}', fn ($id) => redirect()->route('admin.assign-subjects.edit', $id));
Route::get('assign_subject/delete/{id}', [AssignSubjectController::class, 'destroy']);

// ── Class and Teacher Timetable ───────────────────────────────────────────────
Route::get('class_timetables/teacher/export', [ClassTimeTableController::class, 'exportTeacherTimetable'])->name('class-timetables.teacher.export');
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
Route::post('academic/rollback',      [StudentPromotionController::class, 'rollback'])      ->name('academic.rollback');
Route::post('academic/sync-from-exam',[StudentPromotionController::class, 'syncFromExam'])  ->name('academic.sync-from-exam');
// Higher Education bulk level promotion
Route::get ('academic/he-promotion', [\App\Http\Controllers\Tenant\SMS\Admin\HEBulkPromotionController::class, 'preview'])->middleware('check_feature:higher_education')->name('academic.he-promotion');
Route::post('academic/he-promotion', [\App\Http\Controllers\Tenant\SMS\Admin\HEBulkPromotionController::class, 'run'])    ->name('academic.he-promotion.run');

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
    Route::post('enrollments/mass-update', [ProgramEnrollmentController::class, 'massUpdate'])->name('enrollments.mass-update');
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
    Route::post ('/allotments/transfer',            [HostelDashboardController::class, 'transferRoom'])    ->name('transfer');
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
    Route::put  ('/stops/{stop}',                   [TransportController::class, 'updateBusStop'])    ->name('stops.update');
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
    Route::post('/load-demo', [FrontendDashboardController::class, 'loadDemo'])->name('load-demo');

    // ── Academics Programs (dynamic) ────────────────────────────────────────
    Route::post('programs/restore-defaults', [\App\Http\Controllers\Tenant\Admin\Frontend\FrontendProgramController::class, 'restoreDefaults'])->name('programs.restore-defaults');
    Route::resource('programs', \App\Http\Controllers\Tenant\Admin\Frontend\FrontendProgramController::class)->except(['show']);

    // ── Learning Partners ───────────────────────────────────────────────────
    Route::post('partners/restore-defaults', [\App\Http\Controllers\Tenant\Admin\Frontend\FrontendPartnerController::class, 'restoreDefaults'])->name('partners.restore-defaults');
    Route::resource('partners', \App\Http\Controllers\Tenant\Admin\Frontend\FrontendPartnerController::class)->except(['show']);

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

// ── AI Insights Hub (any insight feature unlocks the hub) ─────────────────────
Route::middleware(['ai.consent'])->group(function () {
    Route::get ('ai/insights-hub',              [AiInsightsHubController::class, 'index'])       ->name('ai.insights-hub');
    Route::post('ai/insights-hub/generate',     [AiInsightsHubController::class, 'generate'])    ->name('ai.insights-hub.generate');
    Route::post('ai/insights-hub/generate-all', [AiInsightsHubController::class, 'generateAll']) ->name('ai.insights-hub.generate-all');
    Route::post('ai/insights-hub/discard',      [AiInsightsHubController::class, 'discard'])     ->name('ai.insights-hub.discard');
});

// AI Risk Analysis
Route::middleware(['check_feature:ai_risk_analysis', 'ai.consent'])->group(function () {
    Route::get ('ai/risk-analysis',          fn () => app(AiInsightController::class)->show('risk'))     ->name('ai.risk-analysis');
    Route::post('ai/risk-analysis/generate', fn () => app(AiInsightController::class)->generate('risk')) ->name('ai.risk-analysis.generate');
    Route::post('ai/risk-analysis/discard',  fn () => app(AiInsightController::class)->discard('risk'))  ->name('ai.risk-analysis.discard');
});

// AI Copilot (persistent chat with conversation history)
// Fixed routes MUST come before {conversation} wildcard to avoid routing collision.
Route::middleware(['check_feature:ai_copilot', 'ai.consent'])->group(function () {
    $ctrl = \App\Http\Controllers\Tenant\SMS\Admin\AiCopilotController::class;

    Route::get   ('ai/copilot',                         [$ctrl, 'index'])            ->name('ai.copilot');
    Route::get   ('ai/copilot/new',                     [$ctrl, 'newConversation'])  ->name('ai.copilot.new');
    Route::get   ('ai/copilot/list',                    [$ctrl, 'conversationList']) ->name('ai.copilot.list');
    Route::get   ('ai/copilot/usage',                   [$ctrl, 'usage'])            ->name('ai.copilot.usage');

    // Conversation-scoped routes (wildcard last)
    Route::get   ('ai/copilot/{conversation}',          [$ctrl, 'show'])             ->name('ai.copilot.show');
    Route::post  ('ai/copilot/{conversation}/ask',            [$ctrl, 'ask'])              ->name('ai.copilot.ask')->middleware('throttle:30,1');
    Route::patch ('ai/copilot/{conversation}/model',          [$ctrl, 'setModel'])         ->name('ai.copilot.model');
    Route::patch ('ai/copilot/{conversation}/rename',         [$ctrl, 'rename'])           ->name('ai.copilot.rename');
    Route::post  ('ai/copilot/{conversation}/send-notice',    [$ctrl, 'sendToNoticeBoard'])->name('ai.copilot.send-notice');
    Route::post  ('ai/copilot/{conversation}/send-sms',       [$ctrl, 'sendToSms'])        ->name('ai.copilot.send-sms');
    Route::delete('ai/copilot/{conversation}',                [$ctrl, 'destroy'])          ->name('ai.copilot.destroy');
});

// WhatsApp Bot — admin conversation history panel
Route::middleware(['check_feature:whatsapp_bot'])->group(function () {
    $wCtrl = \App\Http\Controllers\Tenant\SMS\Admin\WhatsAppBotAdminController::class;

    // Fixed routes before {session} wildcard
    Route::get   ('whatsapp-bot',                      [$wCtrl, 'index'])        ->name('whatsapp-bot.index');
    Route::get   ('whatsapp-bot/{session}',            [$wCtrl, 'show'])         ->name('whatsapp-bot.show');
    Route::post  ('whatsapp-bot/{session}/reply',      [$wCtrl, 'reply'])        ->name('whatsapp-bot.reply');
    Route::post  ('whatsapp-bot/{session}/clear',      [$wCtrl, 'clearHistory']) ->name('whatsapp-bot.clear');
    Route::delete('whatsapp-bot/{session}',            [$wCtrl, 'destroy'])      ->name('whatsapp-bot.destroy');
});

// AI Knowledge Base
Route::middleware(['check_feature:ai_knowledge_base', 'ai.consent'])->group(function () {
    Route::get   ('ai/knowledge-base',              [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'index'])   ->name('ai.knowledge-base');
    Route::post  ('ai/knowledge-base',              [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'store'])   ->name('ai.knowledge-base.store');
    Route::post  ('ai/knowledge-base/reindex',      [\App\Http\Controllers\Tenant\SMS\Admin\AiKnowledgeBaseController::class, 'reindex']) ->name('ai.knowledge-base.reindex');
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
    Route::post  ('smart-triggers/load-defaults',  [\App\Http\Controllers\Tenant\SMS\Admin\SmartTriggerController::class, 'loadDefaults']) ->name('smart-triggers.load-defaults');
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
// --- Two-Factor Authentication management (school admin + staff) ---
Route::middleware(['auth', 'tenant_auth', 'user_type:1,2,5,6'])
    ->prefix('security')->name('security.')->group(function () {
        Route::get ('two-factor',         [\App\Http\Controllers\Tenant\SMS\TwoFactorController::class, 'show'])   ->name('two-factor');
        Route::post('two-factor/enable',  [\App\Http\Controllers\Tenant\SMS\TwoFactorController::class, 'enable']) ->name('two-factor.enable');
        Route::post('two-factor/confirm', [\App\Http\Controllers\Tenant\SMS\TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
        Route::post('two-factor/cancel',  [\App\Http\Controllers\Tenant\SMS\TwoFactorController::class, 'cancel']) ->name('two-factor.cancel');
        Route::post('two-factor/disable', [\App\Http\Controllers\Tenant\SMS\TwoFactorController::class, 'disable'])->name('two-factor.disable');
    });

// --- AI Action Approvals (Phase 3) — admin reviews AI write-action drafts ---
// Admin-only via user_type:1 (not admin_access) to avoid the route-permission gotcha.
Route::middleware(['auth', 'tenant_auth', 'user_type:1'])
    ->prefix('admin/ai')->name('admin.ai.')->group(function () {
        Route::get ('action-drafts', [\App\Http\Controllers\Tenant\SMS\Admin\AiActionDraftController::class, 'index'])->name('action-drafts');
        Route::post('action-drafts/{actionDraft}/approve', [\App\Http\Controllers\Tenant\SMS\Admin\AiActionDraftController::class, 'approve'])->name('action-drafts.approve');
        Route::post('action-drafts/{actionDraft}/reject',  [\App\Http\Controllers\Tenant\SMS\Admin\AiActionDraftController::class, 'reject'])->name('action-drafts.reject');
    });

Route::prefix('sms')->name('sms.')->middleware(['auth', 'tenant_auth', 'check_feature:sms'])->group(function () {

    // Legacy teacher portal (employee access)
    Route::prefix('teacher')->name('teacher.')->middleware('user_type:2')->group(
        fn () => require base_path('routes/sms/teacher.php')
    );

    // Student portal — the unified family portal (student + parent), Pro & Max only
    Route::prefix('student')->name('student.')->middleware(['user_type:3', 'check_feature:family_portal'])->group(function () {
        require base_path('routes/sms/student.php');

        Route::prefix('quiz')->name('quiz.')->middleware('tenant_addon:quiz_competition')->group(function () {
            Route::get('practice', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'index'])->name('practice.index');
            Route::post('practice/start', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'start'])->name('practice.start');
            Route::post('practice/subjects', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'saveSubjects'])->name('practice.subjects');
            Route::get('practice/{attempt}', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'show'])->name('practice.show');
            Route::post('practice/{attempt}/answer', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'answer'])->name('practice.answer');
            Route::post('practice/{attempt}/submit', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'submit'])->name('practice.submit');
            Route::get('practice/{attempt}/result', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\PracticeController::class, 'result'])->name('practice.result');
            Route::get('competitions', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\CompetitionController::class, 'index'])->name('competitions.index');
            Route::post('competitions/{competition}/start', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\CompetitionController::class, 'start'])->name('competitions.start');
            Route::get('leaderboards', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\LeaderboardController::class, 'index'])->name('leaderboards.index');
            Route::get('analytics', [\App\Http\Controllers\Tenant\SMS\Student\Quiz\AnalyticsController::class, 'index'])->name('analytics.index');
        });
    });

    // Parent portal — DEPRECATED (Parent → Student merge). Retained behind the
    // same Pro gate until parent accounts are fully retired; new families log in
    // with the Student ID and use the student portal above.
    Route::prefix('parent')->name('parent.')->middleware(['user_type:4', 'check_feature:family_portal'])->group(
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

        // ── Leave cancellation (Fix S7) ──────────────────────────────────────
        Route::post('leaves/{leave}/cancel', [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeLeaveController::class, 'cancel'])
            ->name('leaves.cancel');

        // ── AI Leave Application Draft ──────────────────────────────────────
        Route::middleware(['check_feature:ai_leave_application', 'ai.consent'])->group(function () {
            Route::get ('leaves/ai-draft',                 [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'create'])   ->name('leaves.ai.create');
            Route::post('leaves/ai-draft',                 [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'generate']) ->name('leaves.ai.generate');
            Route::post('leaves/ai-draft/{draft}/approve', [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'approve'])  ->name('leaves.ai.approve');
            Route::post('leaves/ai-draft/{draft}/reject',  [\App\Http\Controllers\Tenant\SMS\Employee\AiLeaveController::class, 'reject'])   ->name('leaves.ai.reject');
        });

        // ── Self-service portal (Fix S2, S3, S7, S9, S10) ────────────────────
        Route::prefix('my')->name('my.')->group(function () {
            Route::get ('payslips',                   [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'payslips'])    ->name('payslips');
            Route::get ('payslips/{payslip}',         [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'payslipShow']) ->name('payslip.show');
            Route::get ('attendance',                 [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'attendance'])  ->name('attendance');
            Route::get ('salary',                     [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'salary'])      ->name('salary');
            Route::get ('timetable',                  [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'timetable'])   ->name('timetable');
            Route::post('leaves/{leave}/cancel',      [\App\Http\Controllers\Tenant\SMS\Employee\EmployeeSelfServiceController::class, 'cancelLeave']) ->name('leave.cancel');
        });
    });
});

Route::middleware(['auth', 'tenant_auth', 'check_feature:sms', 'check_feature:homework', 'check_feature:family_portal'])->group(function () {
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
