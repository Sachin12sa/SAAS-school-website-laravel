<?php
declare(strict_types=1);

use App\Http\Controllers\Tenant\SMS\Admin\AdminDashboardController;
use App\Http\Controllers\Tenant\SMS\Admin\AdminController;
use App\Http\Controllers\Tenant\SMS\Admin\StudentController;
use App\Http\Controllers\Tenant\SMS\Admin\TeacherController;
use App\Http\Controllers\Tenant\SMS\Admin\ParentController;
use App\Http\Controllers\Tenant\SMS\Admin\AccountantController;
use App\Http\Controllers\Tenant\SMS\Admin\LibrarianController;
use App\Http\Controllers\Tenant\SMS\AcademicSessionController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassController;
use App\Http\Controllers\Tenant\SMS\Admin\ClassSectionController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendSettingController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendMenuController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendPageSectionController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendPageController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendSliderController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendFeatureController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendTestimonialController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendServiceController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendFaqController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendGalleryCategoryController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendGalleryController;
use App\Http\Controllers\Tenant\Admin\Frontend\FrontendNewsController;
use Illuminate\Support\Facades\Route;

// ── Impersonation entry point — no auth middleware, token is the security ─────
// Super admin arrives here from the central domain via a one-time cache token.
// Must be OUTSIDE the auth group so the unauthenticated redirect doesn't fire.
Route::get('admin/impersonate-entry',
    [\App\Http\Controllers\Tenant\SMS\Admin\ImpersonationEntryController::class, 'enter'])
    ->name('admin.impersonate-entry');

Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
// ── Dashboard ──────────────────────────────────────────────────────────────────
Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

// ── Support Access Requests (school admin → invite super admin) ───────────────
Route::get   ('support-access',          [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'index']) ->name('support-access.index');
Route::post  ('support-access',          [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'store']) ->name('support-access.store');
Route::delete('support-access/{impersonationRequest}/cancel',
                                         [\App\Http\Controllers\Tenant\SMS\Admin\SupportAccessController::class, 'cancel'])->name('support-access.cancel');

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
Route::get('students/search-parent', [StudentController::class, 'searchParent']) ->name('students.search-parent');
Route::resource('students', StudentController::class)->except(['show']);

// ── Parents ────────────────────────────────────────────────────────────────────
Route::get('parents/export',                           [ParentController::class, 'export'])       ->name('parents.export');
Route::get('parents/{id}/my-students',                 [ParentController::class, 'myStudents'])   ->name('parents.my-students');
Route::post('parents/{parent_id}/assign/{student_id}', [ParentController::class, 'assignStudent'])->name('parents.assign-student');
Route::delete('parents/remove-student/{student_id}',   [ParentController::class, 'removeStudent'])->name('parents.remove-student');
Route::post('parents/ajax',                            [ParentController::class, 'storeAjax'])    ->name('parents.store-ajax');
Route::resource('parents', ParentController::class)->except(['show']);

// ── Accountants ────────────────────────────────────────────────────────────────
Route::get('accountants/export', [AccountantController::class, 'export'])->name('accountants.export');
Route::resource('accountants', AccountantController::class)->except(['show']);

// ── Librarians ─────────────────────────────────────────────────────────────────
Route::get('librarians/export', [LibrarianController::class, 'export'])->name('librarians.export');
Route::resource('librarians', LibrarianController::class)->except(['show']);

// ── Classes ────────────────────────────────────────────────────────────────────
Route::get ('classes',            [ClassController::class, 'index'])  ->name('sms.classes.index');
Route::get ('classes/create',     [ClassController::class, 'create']) ->name('sms.classes.create');
Route::post('classes',            [ClassController::class, 'store'])  ->name('sms.classes.store');
Route::get ('classes/{id}/edit',  [ClassController::class, 'edit'])   ->name('sms.classes.edit');
Route::put ('classes/{id}',       [ClassController::class, 'update']) ->name('sms.classes.update');
Route::delete('classes/{id}',     [ClassController::class, 'destroy'])->name('sms.classes.destroy');

// ── Class Sections ─────────────────────────────────────────────────────────────
Route::get ('sections',           [ClassSectionController::class, 'index'])  ->name('sms.sections.index');
Route::get ('sections/create',    [ClassSectionController::class, 'create']) ->name('sms.sections.create');
Route::post('sections',           [ClassSectionController::class, 'store'])  ->name('sms.sections.store');
Route::get ('sections/{id}/edit', [ClassSectionController::class, 'edit'])   ->name('sms.sections.edit');
Route::put ('sections/{id}',      [ClassSectionController::class, 'update']) ->name('sms.sections.update');
Route::delete('sections/{id}',    [ClassSectionController::class, 'destroy'])->name('sms.sections.destroy');

// ── Academic Sessions ──────────────────────────────────────────────────────────
Route::get ('academic-sessions',              [AcademicSessionController::class, 'index'])      ->name('sms.academic-sessions.index');
Route::get ('academic-sessions/create',       [AcademicSessionController::class, 'create'])     ->name('sms.academic-sessions.create');
Route::post('academic-sessions',              [AcademicSessionController::class, 'store'])      ->name('sms.academic-sessions.store');
Route::get ('academic-sessions/{id}/edit',    [AcademicSessionController::class, 'edit'])       ->name('sms.academic-sessions.edit');
Route::put ('academic-sessions/{id}',         [AcademicSessionController::class, 'update'])     ->name('sms.academic-sessions.update');
Route::delete('academic-sessions/{id}',       [AcademicSessionController::class, 'destroy'])    ->name('sms.academic-sessions.destroy');
Route::post('academic-sessions/{id}/current', [AcademicSessionController::class, 'setAsCurrent'])->name('sms.academic-sessions.set-current');

// ── Frontend CMS ──────────────────────────────────────────────────────────────
Route::prefix('frontend')->name('frontend.')->group(function () {

    // Setting
    Route::get ('setting',        [FrontendSettingController::class, 'index']) ->name('setting.index');
    Route::post('setting',        [FrontendSettingController::class, 'update'])->name('setting.update');

    // Menu
    Route::get   ('menus',                 [FrontendMenuController::class, 'index'])        ->name('menus.index');
    Route::post  ('menus',                 [FrontendMenuController::class, 'store'])        ->name('menus.store');
    Route::put   ('menus/{menu}',          [FrontendMenuController::class, 'update'])       ->name('menus.update');
    Route::delete('menus/{menu}',          [FrontendMenuController::class, 'destroy'])      ->name('menus.destroy');
    Route::patch ('menus/{menu}/toggle',   [FrontendMenuController::class, 'togglePublish'])->name('menus.toggle-publish');

    // Page Section
    Route::get ('page-section/{page?}',            [FrontendPageSectionController::class, 'index'])->name('page-section.index')->where('page', '[a-z\-]+');
    Route::post('page-section/{page}/{section}',   [FrontendPageSectionController::class, 'save']) ->name('page-section.save');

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
    Route::patch ('galleries/{gallery}/toggle', [FrontendGalleryController::class, 'toggleWebsite'])->name('galleries.toggle-website');
    Route::delete('galleries/{gallery}',        [FrontendGalleryController::class, 'destroy'])      ->name('galleries.destroy');

    // News
    Route::get   ('news',                       [FrontendNewsController::class, 'index'])        ->name('news.index');
    Route::post  ('news',                       [FrontendNewsController::class, 'store'])        ->name('news.store');
    Route::get   ('news/{news}/edit',           [FrontendNewsController::class, 'edit'])         ->name('news.edit');
    Route::put   ('news/{news}',                [FrontendNewsController::class, 'update'])       ->name('news.update');
    Route::patch ('news/{news}/toggle',         [FrontendNewsController::class, 'toggleWebsite'])->name('news.toggle-website');
    Route::delete('news/{news}',                [FrontendNewsController::class, 'destroy'])      ->name('news.destroy');

});

// ── Logout ─────────────────────────────────────────────────────────────────────
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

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

require base_path('routes/sms/website.php');
