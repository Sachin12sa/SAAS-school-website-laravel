<?php

declare(strict_types=1);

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
use App\Http\Controllers\Tenant\AdmissionController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\ContactController;
use App\Http\Controllers\Tenant\EventController;
use App\Http\Controllers\Tenant\GalleryController;
use App\Http\Controllers\Tenant\HomeController;
use App\Http\Controllers\Tenant\NewsController;
use App\Http\Controllers\Tenant\PageController;
use App\Http\Controllers\Tenant\TeacherController;
use Illuminate\Support\Facades\Route;


// ── Public school website ──────────────────────────────────────────
Route::get('/',               [HomeController::class,    'index'])->name('tenant.home');
Route::get('/news',           [NewsController::class,    'index'])->name('news.index');
Route::get('/news/{slug}',    [NewsController::class,    'show']) ->name('news.show');
Route::get('/events',         [EventController::class,   'index'])->name('events.index');
Route::get('/events/{slug}',  [EventController::class,   'show']) ->name('events.show');
Route::get('/teachers',       [TeacherController::class, 'index'])->name('teachers.index');
Route::get('/gallery',        [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{id}',   [GalleryController::class, 'show']) ->name('gallery.show');
Route::get('/contact',        [ContactController::class, 'show']) ->name('contact');
Route::post('/contact',       [ContactController::class, 'store'])->name('contact.store');
Route::get('/admissions',     [AdmissionController::class,'show'])->name('admissions');
Route::post('/admissions',    [AdmissionController::class,'store'])->name('admissions.store');

// ── Common named CMS pages ─────────────────────────────────────────
Route::get('/about',  [PageController::class, 'show'])->defaults('slug', 'about') ->name('about');
Route::get('/faq',    [PageController::class, 'show'])->defaults('slug', 'faq')   ->name('faq');
Route::get('/campus', [PageController::class, 'show'])->defaults('slug', 'campus')->name('campus');

// ── Admin panel ────────────────────────────────────────────────────
// Auth middleware redirects unauthenticated users to yoursaas.test/login
// (via redirectGuestsTo in bootstrap/app.php)
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Site settings
    Route::get ('/settings', [SettingsController::class, 'index']) ->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Pages + blocks
    Route::resource('pages', PageAdminController::class);
    Route::post  ('pages/{page}/blocks/sort',       [PageAdminController::class, 'sortBlocks'])  ->name('pages.blocks.sort');
    Route::post  ('pages/{page}/blocks',             [PageAdminController::class, 'addBlock'])    ->name('pages.blocks.add');
    Route::put   ('pages/{page}/blocks/{block}',     [PageAdminController::class, 'updateBlock']) ->name('pages.blocks.update');
    Route::delete('pages/{page}/blocks/{block}',     [PageAdminController::class, 'deleteBlock']) ->name('pages.blocks.delete');

    // Content modules
    Route::resource('news',         NewsAdminController::class);
    Route::resource('events',       EventAdminController::class);
    Route::resource('teachers',     TeacherAdminController::class);
    Route::post('teachers/sort',   [TeacherAdminController::class, 'sort'])->name('teachers.sort');
    Route::resource('faqs',         FaqAdminController::class);
    Route::resource('testimonials', TestimonialAdminController::class);
    Route::resource('menus',        MenuAdminController::class);

    // Gallery + images
    Route::resource('galleries', GalleryAdminController::class);
    Route::post  ('galleries/{gallery}/images',              [GalleryAdminController::class, 'uploadImages'])->name('galleries.images.upload');
    Route::post  ('galleries/{gallery}/images/sort',         [GalleryAdminController::class, 'sortImages'])  ->name('galleries.images.sort');
    Route::delete('galleries/{gallery}/images/{image}',      [GalleryAdminController::class, 'deleteImage']) ->name('galleries.images.delete');
    // Menusphp a
    Route::post('menus/{menu}/items',        [MenuAdminController::class, 'addItem'])   ->name('menus.add-item');
    Route::delete('menus/{menu}/items/{item}',[MenuAdminController::class, 'removeItem'])->name('menus.remove-item');

    // Inbox
    Route::get   ('/contacts',                 [InboxController::class, 'contacts'])    ->name('contacts.index');
    Route::post  ('/contacts/{contact}/read',  [InboxController::class, 'markRead'])    ->name('contacts.read');
    Route::delete('/contacts/{contact}',       [InboxController::class, 'destroyContact'])->name('contacts.destroy');

    Route::get  ('/admissions',                      [InboxController::class, 'admissions'])  ->name('admissions.index');
    Route::post ('/admissions/{admission}/status',   [InboxController::class, 'updateStatus'])->name('admissions.status');

    Route::post ('/logout', [LoginController::class, 'logout'])->name('logout');
});

// ── Catch-all CMS pages — MUST be last ────────────────────────────
Route::get('/{slug}', [PageController::class, 'show'])
     ->name('page.show')
     ->where('slug', '^(?!admin|api|logout|login|superadmin).*$');
