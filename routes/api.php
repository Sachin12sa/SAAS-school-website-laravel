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
use App\Http\Controllers\Tenant\SMS\Api\CalendarApiController;
use App\Http\Controllers\Tenant\SMS\Api\StudentApiController;
use App\Http\Controllers\Tenant\SMS\Api\ProfileApiController;

/*
|--------------------------------------------------------------------------
| VidyaSetu Mobile API Routes
|--------------------------------------------------------------------------
| Base URL: https://{school}.vidyasetu.com/api/v1/...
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
    Route::middleware('auth:sanctum')->group(function () {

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

        // Homework / Academic Tasks
        Route::get('homework',            [HomeworkApiController::class, 'index']);
        Route::get('homework/{id}',       [HomeworkApiController::class, 'show']);

        // School Calendar
        Route::get('calendar',            [CalendarApiController::class, 'index']);

        // Students (teacher & admin use — list, detail)
        Route::get('students',            [StudentApiController::class, 'index']);
        Route::get('students/{id}',       [StudentApiController::class, 'show']);

        // Profile
        Route::get('profile',             [ProfileApiController::class, 'show']);
        Route::post('profile/update',     [ProfileApiController::class, 'update']);
    });
});
