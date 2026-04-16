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
use Illuminate\Support\Facades\Route;

// ── Dashboard ──────────────────────────────────────────────────────────────────
Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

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

// ── Logout ─────────────────────────────────────────────────────────────────────
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
