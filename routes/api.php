<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\SMS\Api\AuthApiController;
use App\Http\Controllers\Tenant\SMS\Api\DashboardApiController;
use App\Http\Controllers\Tenant\SMS\Api\NoticeApiController;
use App\Http\Controllers\Tenant\SMS\Api\AttendanceApiController;
use App\Http\Controllers\Tenant\SMS\Api\FeeApiController;
use App\Http\Controllers\Tenant\SMS\Api\TimetableApiController;
use App\Http\Controllers\Tenant\SMS\Api\ExamApiController;
use App\Http\Controllers\Tenant\SMS\Api\HomeworkApiController;
use App\Http\Controllers\Tenant\SMS\Api\AssignmentApiController;
use App\Http\Controllers\Tenant\SMS\Api\CalendarApiController;
use App\Http\Controllers\Tenant\SMS\Api\StudentApiController;
use App\Http\Controllers\Tenant\SMS\Api\ProfileApiController;
use App\Http\Controllers\Tenant\SMS\Api\QrApiController;
use App\Http\Controllers\Tenant\SMS\Api\LeaveApiController;
use App\Http\Controllers\Tenant\SMS\Api\LibraryApiController;
use App\Http\Controllers\Tenant\SMS\Api\PayslipApiController;
use App\Http\Controllers\Tenant\SMS\Api\NotificationListApiController;
use App\Http\Controllers\Tenant\SMS\Api\FeaturesApiController;
use App\Http\Controllers\Tenant\SMS\Api\VisitorApiController;
use App\Http\Controllers\Tenant\SMS\Api\TransportApiController;
use App\Http\Controllers\Tenant\SMS\Api\StaffApiController;
use App\Http\Controllers\Tenant\SMS\Api\HigherEdApiController;
use App\Http\Controllers\Tenant\SMS\Api\Quiz\QuizController;
use App\Http\Controllers\Tenant\SMS\Api\ChatApiController;
use App\Http\Controllers\Tenant\SMS\Api\AiCopilotApiController;
use App\Http\Controllers\Tenant\SMS\Api\WhatsAppApiController;

/*
|--------------------------------------------------------------------------
| Shikshara Mobile API Routes
|--------------------------------------------------------------------------
| Base URL: https://{school}.shikshara.com/api/v1/...
|
| Tenant context is initialized by InitializeTenancyByDomain middleware
| which is applied in bootstrap/app.php — all queries auto-scope to tenant.
|
| Auth: Laravel Sanctum Bearer tokens (stateless).
| Rate limiting: 'api' middleware group applies 60 req/min by default.
*/

Route::prefix('v1')->group(function () {

    // ── Public — no token required ─────────────────────────────────────
    // throttle:api-login = 10 attempts/min per login+IP (defined in AppServiceProvider)
    Route::post('auth/login',           [AuthApiController::class, 'login'])->middleware('throttle:api-login');
    Route::post('auth/forgot-password', [AuthApiController::class, 'forgotPassword'])->middleware('throttle:api-login');

    // ── Protected — valid Sanctum token required ───────────────────────
    // api_tenant runs after auth:sanctum to reject a token minted for another
    // school (Sanctum tokens are valid on every subdomain by default).
    Route::middleware(['auth:sanctum', 'api_tenant'])->group(function () {

        // Auth
        Route::post('auth/logout',          [AuthApiController::class, 'logout']);
        Route::get('auth/me',               [AuthApiController::class, 'me']);
        Route::get('me',                    [AuthApiController::class, 'me']);  // alias — Flutter shorthand
        Route::post('auth/update-fcm',      [AuthApiController::class, 'updateFcmToken']);
        Route::post('auth/change-password', [AuthApiController::class, 'changePassword']);

        // Login alias — Flutter calls POST auth/login (already public above)
        // Logout alias — Flutter calls POST auth/logout
        Route::post('logout',               [AuthApiController::class, 'logout']);

        // Dashboard — role-aware, returns different data per user_type
        Route::get('dashboard',           [DashboardApiController::class, 'index']);

        // Notices & announcements
        Route::get('notices',             [NoticeApiController::class, 'index']);
        Route::get('notices/{id}',        [NoticeApiController::class, 'show']);

        // Attendance
        Route::get('attendance',          [AttendanceApiController::class, 'index']);
        Route::get('attendance/summary',  [AttendanceApiController::class, 'summary']);
        Route::get('attendance/overview', [AttendanceApiController::class, 'overview']);
        // Teacher only — mark attendance
        Route::post('attendance/mark',    [AttendanceApiController::class, 'mark']);

        // Fees
        Route::get('fees',                [FeeApiController::class, 'index']);
        Route::get('fees/summary',        [FeeApiController::class, 'summary']);

        // Timetable
        Route::get('timetable',           [TimetableApiController::class, 'index']);
        Route::get('timetable/today',     [TimetableApiController::class, 'today']);

        // Exams & Results
        Route::get('exams',               [ExamApiController::class, 'index']);
        Route::get('exams/results',       [ExamApiController::class, 'results']);

        // Assessment Engine V2 — additive; V1 shapes above stay untouched.
        // Only PUBLISHED assessments are visible through these endpoints.
        Route::get('assessments/results',  [\App\Http\Controllers\Tenant\SMS\Api\AssessmentApiController::class, 'results']);
        Route::get('assessments/schedule', [\App\Http\Controllers\Tenant\SMS\Api\AssessmentApiController::class, 'schedule']);

        // Marks entry from a phone. A Nepali school's teachers often have no
        // laptop, and the papers get marked at home. Authorization is
        // AssessmentPolicy and writing is EntryService — the same gate and the
        // same door the web grid uses, so the phone cannot develop its own idea
        // of what a mark means.
        Route::get ('assessments/teacher/papers', [\App\Http\Controllers\Tenant\SMS\Api\AssessmentTeacherApiController::class, 'papers']);
        Route::get ('assessments/teacher/roster', [\App\Http\Controllers\Tenant\SMS\Api\AssessmentTeacherApiController::class, 'roster']);
        Route::post('assessments/teacher/marks',  [\App\Http\Controllers\Tenant\SMS\Api\AssessmentTeacherApiController::class, 'store']);

        // Homework / Academic Tasks
        Route::get('homework',                                         [HomeworkApiController::class, 'index']);
        Route::post('homework',                                        [HomeworkApiController::class, 'store']);
        Route::get('homework/{id}',                                    [HomeworkApiController::class, 'show']);
        Route::post('homework/{id}/submit',                            [HomeworkApiController::class, 'submit']);
        Route::get('homework/{id}/submissions',                        [HomeworkApiController::class, 'submissions']);
        Route::put('homework/{id}/submissions/{subId}/grade',          [HomeworkApiController::class, 'grade']);

        // Assignments (same homeworks table, task_type = 'assignment')
        Route::get('assignments',                                             [AssignmentApiController::class, 'index']);
        Route::post('assignments',                                            [AssignmentApiController::class, 'store']);
        Route::get('assignments/{id}',                                        [AssignmentApiController::class, 'show']);
        Route::post('assignments/{id}/submit',                                [AssignmentApiController::class, 'submit']);
        Route::get('assignments/{id}/submissions',                            [AssignmentApiController::class, 'submissions']);
        Route::put('assignments/{id}/submissions/{subId}/grade',              [AssignmentApiController::class, 'grade']);

        // School Calendar
        Route::get('calendar',            [CalendarApiController::class, 'index']);

        // Students (teacher & admin use — list, detail)
        Route::get('students',            [StudentApiController::class, 'index']);
        Route::get('students/{id}',       [StudentApiController::class, 'show']);
        Route::get('classes',             [StudentApiController::class, 'classes']);

        // Profile
        Route::get('profile',                 [ProfileApiController::class, 'show']);
        Route::post('profile/update',         [ProfileApiController::class, 'update']);
        Route::get('me/teaching-context',     [ProfileApiController::class, 'teachingContext']);

        // Student detail (admin/teacher)
        Route::get('students/{id}/attendance',[StudentApiController::class, 'studentAttendance']);
        Route::get('students/{id}/fees',      [StudentApiController::class, 'studentFees']);

        // Fees — accountant fee collection
        Route::post('fees/collect',           [FeeApiController::class, 'collect']);

        // QR Attendance
        Route::get('qr/recent',              [QrApiController::class, 'recentScans']);
        Route::post('qr/mark',               [QrApiController::class, 'mark']);
        Route::get('qr/{code}',              [QrApiController::class, 'lookup']);

        // Leave management
        Route::get('leave',                  [LeaveApiController::class, 'index']);
        Route::post('leave/apply',           [LeaveApiController::class, 'apply']);
        Route::get('leave/categories',       [LeaveApiController::class, 'categories']);
        Route::get('leave/pending',          [LeaveApiController::class, 'pending']);
        Route::put('leave/{id}/status',      [LeaveApiController::class, 'updateStatus']);

        // Library
        Route::get('library',                [LibraryApiController::class, 'myBooks']);
        Route::get('library/search',         [LibraryApiController::class, 'search']);
        Route::get('library/catalog',        [LibraryApiController::class, 'catalog']);
        Route::get('library/issued',         [LibraryApiController::class, 'issued']);
        Route::post('library/issue',         [LibraryApiController::class, 'issue']);
        Route::post('library/return/{id}',   [LibraryApiController::class, 'returnBook']);

        // Payslip
        Route::get('payslip',                [PayslipApiController::class, 'index']);
        Route::get('payslip/{id}',           [PayslipApiController::class, 'show']);

        // Notifications
        Route::get ('notifications',              [NotificationListApiController::class, 'index']);
        Route::get ('notifications/unread-count', [NotificationListApiController::class, 'unreadCount']);
        Route::post('notifications/mark-read',    [NotificationListApiController::class, 'markRead']);

        // Features & capabilities
        Route::get('features',               [FeaturesApiController::class, 'index']);

        // Notices — admin can post
        Route::post('notices',               [NoticeApiController::class, 'store']);

        // Transport / Bus
        Route::get('transport/my-bus',       [TransportApiController::class, 'myBus']);
        Route::get('transport/routes',       [TransportApiController::class, 'routes']);

        // Staff / Employee directory (admin & principal only)
        Route::get('staff',                  [StaffApiController::class, 'index']);
        Route::get('staff/{id}',             [StaffApiController::class, 'show']);
        Route::delete('staff/{id}',          [StaffApiController::class, 'destroy']);

        // Higher Education
        Route::get('higher-ed/overview',     [HigherEdApiController::class, 'overview']);
        Route::get('higher-ed/enrollments',  [HigherEdApiController::class, 'enrollments']);

        // Visitors (receptionist)
        Route::get('visitors',               [VisitorApiController::class, 'index']);
        Route::post('visitors',              [VisitorApiController::class, 'store']);
        Route::put('visitors/{id}/checkout', [VisitorApiController::class, 'checkout']);
        Route::get('visitors/purposes',      [VisitorApiController::class, 'purposes']);

        // ── WhatsApp Bot history (parents only, read-only) ───────────────
        Route::prefix('whatsapp')->middleware('check_feature:whatsapp_bot')->group(function () {
            Route::get('session',   [WhatsAppApiController::class, 'session']);
            Route::get('connected', [WhatsAppApiController::class, 'connected']);
        });

        // ── Chat (in-app messaging, all roles) ────────────────────────────
        Route::prefix('chat')->middleware('check_feature:chat')->group(function () {
            Route::get ('contacts',                [ChatApiController::class, 'contacts']);
            Route::get ('contacts/search',         [ChatApiController::class, 'search']);
            Route::get ('unread-count',            [ChatApiController::class, 'unreadCount']);
            Route::get ('{userId}/messages',       [ChatApiController::class, 'messages']);
            Route::post('{userId}/messages',       [ChatApiController::class, 'send']);
            Route::get ('{userId}/messages/new',   [ChatApiController::class, 'newMessages']);
            Route::post('{userId}/mark-read',      [ChatApiController::class, 'markRead']);
            Route::delete('messages/{id}',         [ChatApiController::class, 'deleteMessage']);
        });

        // ── AI Copilot (Shikshara chat assistant) ─────────────────────────
        Route::prefix('copilot')->middleware(['check_feature:ai_copilot', 'throttle:30,1'])->group(function () {
            Route::get ('conversations',           [AiCopilotApiController::class, 'index']);
            Route::post('ask',                     [AiCopilotApiController::class, 'ask']);
            Route::delete('conversations/{id}',    [AiCopilotApiController::class, 'destroy']);
        });

        // Quiz & Competition add-on — separate from plan feature access.
        Route::prefix('quiz')->middleware('tenant_addon:quiz_competition')->group(function () {
            Route::get('templates', [QuizController::class, 'templates']);
            Route::get('subjects', [QuizController::class, 'subjects']);
            Route::get('competitions', [QuizController::class, 'competitions']);
            Route::get('image', [QuizController::class, 'image']);
            Route::get('attempts/active', [QuizController::class, 'activeAttempt']);
            Route::post('practice/start', [QuizController::class, 'startPractice']);
            Route::post('competition/start', [QuizController::class, 'startCompetition']);
            Route::get('attempts/{attempt}', [QuizController::class, 'showAttempt']);
            Route::post('attempts/{attempt}/answer', [QuizController::class, 'saveAnswer']);
            Route::post('attempts/{attempt}/submit', [QuizController::class, 'submit']);
            Route::post('attempts/{attempt}/event', [QuizController::class, 'event']);
            Route::get('attempts/{attempt}/result', [QuizController::class, 'result']);
            Route::get('leaderboard/{scope}', [QuizController::class, 'leaderboard']);
            Route::get('question-bank', [QuizController::class, 'questionBank']);
            Route::post('question-bank', [QuizController::class, 'storeQuestion']);
        });
    });
});
