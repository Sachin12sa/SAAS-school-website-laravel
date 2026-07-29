<?php

declare(strict_types=1);

// ── Public Website Controllers ─────────────────────────────────────────────────
use App\Http\Controllers\Tenant\AdmissionController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\ContactController;
use App\Http\Controllers\Tenant\EventController;
use App\Http\Controllers\Tenant\GalleryController;
use App\Http\Controllers\Tenant\HomeController;
use App\Http\Controllers\Tenant\NewsController;
use App\Http\Controllers\Tenant\PageController;
use App\Http\Controllers\Tenant\SitemapController;
use App\Http\Controllers\Tenant\StudentPortalController;
use App\Http\Controllers\Tenant\TestimonialController;
use App\Http\Controllers\Tenant\TeacherController;  // public-facing teacher list
use App\Http\Controllers\Tenant\PublicCalendarController;

use Illuminate\Support\Facades\Route;

// ══════════════════════════════════════════════════════════════════════════════
// AUTH ROUTES — always reachable so the admin can log in to configure the site
// ══════════════════════════════════════════════════════════════════════════════
// `/login` is the one canonical login page. The older aliases (/portal, /admin/login,
// /sms/login) now 301-redirect to it so there is a single URL — their route names are
// kept so any existing links or framework redirects keep resolving.
Route::get('/login',         [LoginController::class, 'showLogin'])->name('tenant.login');
Route::redirect('/portal',      '/login', 301)->name('tenant.portal');
Route::redirect('/admin/login', '/login', 301)->name('tenant.admin.login');
Route::redirect('/sms/login',   '/login', 301)->name('tenant.sms.auth.login');
Route::post('/login',        [LoginController::class, 'login'])->middleware('throttle:login')->name('tenant.login.post');
Route::post('/admin/login',  [LoginController::class, 'login'])->middleware('throttle:login')->name('tenant.admin.login.post');
Route::post('/logout',       [LoginController::class, 'logout'])->middleware('auth')->name('tenant.logout');

// Two-factor challenge (P2.3) — reached after a correct password when 2FA is on.
Route::get ('/two-factor-challenge', [\App\Http\Controllers\Tenant\Auth\TwoFactorChallengeController::class, 'show'])  ->name('tenant.2fa.challenge');
Route::post('/two-factor-challenge', [\App\Http\Controllers\Tenant\Auth\TwoFactorChallengeController::class, 'verify'])->middleware('throttle:login')->name('tenant.2fa.verify');

Route::get ('/forgot-password',          [\App\Http\Controllers\Tenant\Auth\ForgotPasswordController::class, 'showForgotForm']) ->name('tenant.password.request');
Route::post('/forgot-password',          [\App\Http\Controllers\Tenant\Auth\ForgotPasswordController::class, 'sendResetLink'])  ->name('tenant.password.email');
Route::get ('/reset-password/{token}',   [\App\Http\Controllers\Tenant\Auth\ForgotPasswordController::class, 'showResetForm'])  ->name('tenant.password.reset');
Route::post('/reset-password',           [\App\Http\Controllers\Tenant\Auth\ForgotPasswordController::class, 'resetPassword'])  ->name('tenant.password.update');

// ── Student Self-Service Portal — tied to SMS data, not CMS feature ──────────
Route::get('/admit-card',   [StudentPortalController::class, 'admitCard'])   ->name('admit-card');
Route::get('/exam-results', [StudentPortalController::class, 'examResults']) ->name('exam-results');
Route::get('/certificates', [StudentPortalController::class, 'certificates'])->name('certificates');

// ── Crawler files ───────────────────────────────────────────────────────────
// Registered before the website group for two reasons: the "/{slug}" catch-all
// inside it would otherwise match "sitemap.xml", and `website.published` answers
// 200 with an HTML placeholder, which would be served in place of the XML.
// SitemapController does its own published check.
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('tenant.sitemap');
Route::get('/robots.txt',  [SitemapController::class, 'robots'])->name('tenant.robots');

// ══════════════════════════════════════════════════════════════════════════════
// PUBLIC SCHOOL WEBSITE — gated: plan must include `website` AND cms_frontend=enabled
// ══════════════════════════════════════════════════════════════════════════════
Route::middleware('website.published')->group(function () {
    Route::get('/',              [HomeController::class,        'index'])->name('tenant.home');

    Route::get('/news',          [NewsController::class,        'index'])->name('news.index');
    Route::get('/news/{slug}',   [NewsController::class,        'show']) ->name('news.show');
    Route::get('/events',        [EventController::class,       'index'])->name('events.index');
    Route::get('/events/{slug}', [EventController::class,       'show']) ->name('events.show');
    Route::get('/teachers',      [TeacherController::class,     'index'])->name('teachers.index');
    Route::get('/testimonials',  [TestimonialController::class, 'index'])->name('testimonials.index');
    Route::get('/gallery',       [GalleryController::class,     'index'])->name('gallery.index');
    Route::get('/gallery/{id}',  [GalleryController::class,     'show']) ->name('gallery.show');

    // ── Academics / Programs (dynamic, shared navy design) ──────────────────
    Route::get('/academics',                       [\App\Http\Controllers\Tenant\ProgramController::class, 'landing'])->name('academics.landing');
    Route::get('/academics/{slug}',                [\App\Http\Controllers\Tenant\ProgramController::class, 'show'])->name('academics.program');
    Route::get('/academics/{slug}/{tab}',          [\App\Http\Controllers\Tenant\ProgramController::class, 'show'])->name('academics.program.tab');
    // "/programs" is the same page as "/academics" — one canonical Programs page.
    // (Explicit route, so it wins over the "/{slug}" catch-all below.)
    Route::get('/programs',                        [\App\Http\Controllers\Tenant\ProgramController::class, 'landing'])->name('programs.landing');
    Route::get('/programs/{slug}',                 [\App\Http\Controllers\Tenant\ProgramController::class, 'show'])->name('programs.program');
    Route::get('/contact',       [ContactController::class,     'show']) ->name('contact');
    // Audit C2 FIX: rate limit public forms — prevents spam flood attacks
    Route::post('/contact',      [ContactController::class,     'store'])->middleware('throttle:contact-form')->name('contact.store');
    Route::get('/admissions',    [AdmissionController::class,   'show']) ->name('admissions');
    Route::post('/admissions',   [AdmissionController::class,   'store'])->middleware('throttle:admission-form')->name('admissions.store');

    // ── Academic Calendar (pulls from SMS CalendarEvent) ─────────────────
    Route::get('/calendar',              [PublicCalendarController::class, 'index'])       ->name('calendar.index');
    Route::get('/api/calendar/upcoming', [PublicCalendarController::class, 'upcomingJson'])->name('calendar.upcoming.json');

    // Static CMS page shortcuts
    Route::get('/about',  [PageController::class, 'show'])->defaults('slug', 'about') ->name('about');
    Route::get('/faq',    [PageController::class, 'show'])->defaults('slug', 'faq')   ->name('faq');
    Route::get('/campus', [PageController::class, 'show'])->defaults('slug', 'campus')->name('campus');

    // Catch-all CMS page (must stay last inside this group)
    Route::get('/{slug}', [PageController::class, 'show'])->name('page.show');
});
