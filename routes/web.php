<?php

use App\Http\Controllers\Central\Auth\AdminLoginController;
use App\Http\Controllers\Central\BillingController;
use App\Http\Controllers\Central\LandingController;
use App\Http\Controllers\Central\UnifiedLoginController;
use App\Http\Controllers\Central\SuperAdmin\AdminUserController;
use App\Http\Controllers\Central\SuperAdmin\DashboardController;
use App\Http\Controllers\Central\SuperAdmin\PlanController;
use App\Http\Controllers\Central\SuperAdmin\TenantController;
use Illuminate\Support\Facades\Route;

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

// ── Billing ───────────────────────────────────────────────────────
Route::prefix('billing')->name('billing.')->group(function () {
    Route::get ('/plans',          [BillingController::class, 'plans'])         ->name('plans');
    Route::post('/stripe/{plan}',  [BillingController::class, 'stripeCheckout'])->name('stripe.checkout');
    Route::get ('/stripe/success', [BillingController::class, 'stripeSuccess']) ->name('success');
    Route::post('/khalti/{plan}',  [BillingController::class, 'khaltiInitiate'])->name('khalti.initiate');
    Route::get ('/khalti/verify',  [BillingController::class, 'khaltiVerify'])  ->name('khalti.verify');
});

