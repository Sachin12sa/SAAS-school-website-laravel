<?php

use App\Http\Controllers\Central\Auth\AdminLoginController;
use App\Http\Controllers\Central\BillingController;
use App\Http\Controllers\Central\LandingController;
use App\Http\Controllers\Central\UnifiedLoginController;
use App\Http\Controllers\Central\SuperAdmin\AdminUserController;
use App\Http\Controllers\Central\SuperAdmin\DashboardController;
use App\Http\Controllers\Central\SuperAdmin\PlanController;
use App\Http\Controllers\Central\SuperAdmin\TenantController;
use App\Http\Controllers\Tenant\SMS\Admin\AdminController as TenantAdminController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Central\SuperAdmin\GlobalSearchController;

// ── Public ────────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('landing');

// ── Unified login (used by EVERYONE) ─────────────────────────────
Route::get( '/login',  [UnifiedLoginController::class, 'show'])  ->name('login');
Route::post('/login',  [UnifiedLoginController::class, 'login']) ->name('login.post');
Route::post('/logout', [UnifiedLoginController::class, 'logout'])->name('logout');

// ── Super Admin Auth (kept for direct bookmark access) ────────────
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get( '/login',  [AdminLoginController::class, 'showLogin'])->name('login');
    Route::post('/login',  [AdminLoginController::class, 'login'])   ->name('login.post');
    Route::post('/logout', [AdminLoginController::class, 'logout'])  ->name('logout');
});

// ── Super Admin Panel (protected) ─────────────────────────────────
Route::prefix('superadmin')->name('superadmin.')->middleware(['superadmin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get   ('/schools',               [TenantController::class, 'index'])  ->name('schools.index');
    Route::get   ('/schools/create',        [TenantController::class, 'create']) ->name('schools.create');
    Route::post  ('/schools',               [TenantController::class, 'store'])  ->name('schools.store');
    Route::get   ('/schools/{tenant}',      [TenantController::class, 'show'])   ->name('schools.show');
    Route::get   ('/schools/{tenant}/edit', [TenantController::class, 'edit'])   ->name('schools.edit');
    Route::put   ('/schools/{tenant}',      [TenantController::class, 'update']) ->name('schools.update');
    Route::post  ('/schools/{tenant}/suspend',  [TenantController::class, 'suspend']) ->name('schools.suspend');
    Route::post  ('/schools/{tenant}/activate', [TenantController::class, 'activate'])->name('schools.activate');
    Route::delete('/schools/{tenant}',      [TenantController::class, 'destroy'])->name('schools.destroy');

    Route::resource('plans',  PlanController::class);
    Route::resource('admins', AdminUserController::class);
});

// Fallback admin routes for tenant admin CRUD screens.
// These mirror tenant routes to avoid runtime 404s when tenant route mapping is unavailable.
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('admins/edit/{id}', [TenantAdminController::class, 'edit'])->name('admins.edit.by-id');
    Route::match(['PUT', 'PATCH'], 'admins/edit/{id}', [TenantAdminController::class, 'update'])->name('admins.update.by-id');
    Route::resource('admins', TenantAdminController::class)->except(['show']);
    Route::get('admins/export', [TenantAdminController::class, 'export'])->name('admins.export');
});

// ── Billing ───────────────────────────────────────────────────────
Route::prefix('billing')->name('billing.')->group(function () {
    Route::get ('/plans',          [BillingController::class, 'plans'])         ->name('plans');
    Route::post('/stripe/{plan}',  [BillingController::class, 'stripeCheckout'])->name('stripe.checkout');
    Route::get ('/stripe/success', [BillingController::class, 'stripeSuccess']) ->name('success');
    Route::post('/khalti/{plan}',  [BillingController::class, 'khaltiInitiate'])->name('khalti.initiate');
    Route::get ('/khalti/verify',  [BillingController::class, 'khaltiVerify'])  ->name('khalti.verify');
});

 
Route::get('search',          [GlobalSearchController::class, 'index'])   ->name('search.index');
Route::get('search/schools',  [GlobalSearchController::class, 'schools']) ->name('search.schools');

