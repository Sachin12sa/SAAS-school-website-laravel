<?php

declare(strict_types=1);

// ── CMS Admin Controllers ──────────────────────────────────────────────────────
use App\Http\Controllers\Tenant\Admin\DashboardController;
use App\Http\Controllers\Tenant\Admin\EventAdminController;
use App\Http\Controllers\Tenant\Admin\FaqAdminController;
use App\Http\Controllers\Tenant\Admin\GalleryAdminController;
use App\Http\Controllers\Tenant\Admin\InboxController;
use App\Http\Controllers\Tenant\Admin\MenuAdminController;
use App\Http\Controllers\Tenant\Admin\NewsAdminController;
use App\Http\Controllers\Tenant\Admin\PageAdminController;
use App\Http\Controllers\Tenant\Admin\SettingsController;
use App\Http\Controllers\Tenant\Admin\TeacherAdminController;
use App\Http\Controllers\Tenant\Admin\TestimonialAdminController;

// ── Public Website Controllers ─────────────────────────────────────────────────
use App\Http\Controllers\Tenant\AdmissionController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\ContactController;
use App\Http\Controllers\Tenant\EventController;
use App\Http\Controllers\Tenant\GalleryController;
use App\Http\Controllers\Tenant\HomeController;
use App\Http\Controllers\Tenant\NewsController;
use App\Http\Controllers\Tenant\PageController;
use App\Http\Controllers\Tenant\TeacherController;  // public-facing teacher list

use Illuminate\Support\Facades\Route;

// ══════════════════════════════════════════════════════════════════════════════
// PUBLIC SCHOOL WEBSITE
// ══════════════════════════════════════════════════════════════════════════════
Route::get('/',              [HomeController::class,      'index'])->name('tenant.home');
Route::get('/portal',        [LoginController::class,     'showLogin'])->name('tenant.portal');
Route::get('/admin/login',   [LoginController::class,     'showLogin'])->name('tenant.admin.login');
Route::get('/sms/login',     [LoginController::class,     'showLogin'])->name('tenant.sms.auth.login');
Route::post('/admin/login',  [LoginController::class,     'login'])->name('tenant.admin.login.post');
Route::post('/logout',       [LoginController::class,     'logout'])->middleware('auth')->name('tenant.logout');

Route::get('/news',          [NewsController::class,      'index'])->name('news.index');
Route::get('/news/{slug}',   [NewsController::class,      'show']) ->name('news.show');
Route::get('/events',        [EventController::class,     'index'])->name('events.index');
Route::get('/events/{slug}', [EventController::class,     'show']) ->name('events.show');
Route::get('/teachers',      [TeacherController::class,   'index'])->name('teachers.index');
Route::get('/gallery',       [GalleryController::class,   'index'])->name('gallery.index');
Route::get('/gallery/{id}',  [GalleryController::class,   'show']) ->name('gallery.show');
Route::get('/contact',       [ContactController::class,   'show']) ->name('contact');
Route::post('/contact',      [ContactController::class,   'store'])->name('contact.store');
Route::get('/admissions',    [AdmissionController::class, 'show']) ->name('admissions');
Route::post('/admissions',   [AdmissionController::class, 'store'])->name('admissions.store');

// Static CMS page shortcuts
Route::get('/about',  [PageController::class, 'show'])->defaults('slug', 'about') ->name('about');
Route::get('/faq',    [PageController::class, 'show'])->defaults('slug', 'faq')   ->name('faq');
Route::get('/campus', [PageController::class, 'show'])->defaults('slug', 'campus')->name('campus');

// ══════════════════════════════════════════════════════════════════════════════
// ADMIN PANEL  (/admin/...)
// Covers: CMS management + SMS school management (for user_type=1 admin)
// ══════════════════════════════════════════════════════════════════════════════
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Site settings
    Route::get ('/settings', [SettingsController::class, 'index']) ->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // ── Pages + Blocks ─────────────────────────────────────────────
    Route::resource('pages', PageAdminController::class);
    Route::post  ('pages/{page}/blocks/sort',   [PageAdminController::class, 'sortBlocks'])  ->name('pages.blocks.sort');
    Route::post  ('pages/{page}/blocks',         [PageAdminController::class, 'addBlock'])    ->name('pages.blocks.add');
    Route::put   ('pages/{page}/blocks/{block}', [PageAdminController::class, 'updateBlock']) ->name('pages.blocks.update');
    Route::delete('pages/{page}/blocks/{block}', [PageAdminController::class, 'deleteBlock']) ->name('pages.blocks.delete');

    // ── Content Modules ────────────────────────────────────────────
    Route::resource('news',             NewsAdminController::class);
    Route::resource('events',           EventAdminController::class);
    Route::resource('teachersWebsites', TeacherAdminController::class);
    Route::post('teachersWebsites/sort', [TeacherAdminController::class, 'sort'])->name('teachersWebsites.sort');
    Route::resource('faqs',         FaqAdminController::class);
    Route::resource('testimonials', TestimonialAdminController::class);
    Route::resource('menus',        MenuAdminController::class);

    // ── Gallery ────────────────────────────────────────────────────
    Route::resource('galleries', GalleryAdminController::class);
    Route::post  ('galleries/{gallery}/images',         [GalleryAdminController::class, 'uploadImages'])->name('galleries.images.upload');
    Route::post  ('galleries/{gallery}/images/sort',    [GalleryAdminController::class, 'sortImages'])  ->name('galleries.images.sort');
    Route::delete('galleries/{gallery}/images/{image}', [GalleryAdminController::class, 'deleteImage']) ->name('galleries.images.delete');

    // ── Menus ──────────────────────────────────────────────────────
    Route::post  ('menus/{menu}/items',         [MenuAdminController::class, 'addItem'])   ->name('menus.add-item');
    Route::delete('menus/{menu}/items/{item}',  [MenuAdminController::class, 'removeItem'])->name('menus.remove-item');

    // ── Inbox (contacts + admissions) ─────────────────────────────
    Route::get   ('/contacts',               [InboxController::class, 'contacts'])      ->name('contacts.index');
    Route::post  ('/contacts/{contact}/read',[InboxController::class, 'markRead'])      ->name('contacts.read');
    Route::delete('/contacts/{contact}',     [InboxController::class, 'destroyContact'])->name('contacts.destroy');
    Route::get   ('/admissions',                    [InboxController::class, 'admissions'])  ->name('admissions.index');
    Route::post  ('/admissions/{admission}/status', [InboxController::class, 'updateStatus'])->name('admissions.status');

    // ── SMS — School Management System (admin only, requires sms feature) ──
    Route::middleware(['check_feature:sms', 'user_type:1'])->group(function () {
        require base_path('routes/sms/admin.php');
    });
});

// ══════════════════════════════════════════════════════════════════════════════
// SMS PORTALS  (/sms/...)
// Non-admin roles: teacher, student, parent, accountant, librarian
// ══════════════════════════════════════════════════════════════════════════════
Route::prefix('sms')->name('sms.')->middleware(['auth', 'check_feature:sms'])->group(function () {

    // Teacher portal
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

    // Accountant portal
    Route::prefix('accountant')->name('accountant.')->middleware('user_type:5,1')->group(
        fn () => require base_path('routes/sms/accountant.php')
    );

    // Librarian portal
    Route::prefix('librarian')->name('librarian.')->middleware('user_type:6,1')->group(
        fn () => require base_path('routes/sms/librarian.php')
    );
});

// ══════════════════════════════════════════════════════════════════════════════
// CATCH-ALL CMS PAGES  — MUST be last
// ══════════════════════════════════════════════════════════════════════════════
Route::get('/{slug}', [PageController::class, 'show'])
    ->name('page.show')
    ->where('slug', '^(?!admin|sms|api|logout|login|superadmin).*$');
