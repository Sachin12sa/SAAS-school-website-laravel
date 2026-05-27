<?php

use App\Http\Controllers\Central\Auth\AdminLoginController;
use App\Http\Controllers\Central\BillingController;
use App\Http\Controllers\Central\LandingController;
use App\Http\Controllers\Central\RegistrationController;
use App\Http\Controllers\Central\SuperAdmin\AdminUserController;
use App\Http\Controllers\Central\SuperAdmin\CustomDomainController;
use App\Http\Controllers\Central\SuperAdmin\DashboardController;
use App\Http\Controllers\Central\SuperAdmin\GlobalBroadcastController;
use App\Http\Controllers\Central\SuperAdmin\GlobalSearchController;
use App\Http\Controllers\Central\SuperAdmin\LandingPageController;
use App\Http\Controllers\Central\SuperAdmin\PlanController;
use App\Http\Controllers\Central\SuperAdmin\PlatformSettingController;
use App\Http\Controllers\Central\SuperAdmin\SchoolRegistrationController;
use App\Http\Controllers\Central\SuperAdmin\SubscriptionController;
use App\Http\Controllers\Central\SuperAdmin\SystemHealthController;
use App\Http\Controllers\Central\SuperAdmin\AddonCatalogController;
use App\Http\Controllers\Central\SuperAdmin\AiModelPolicyController;
use App\Http\Controllers\Central\SuperAdmin\AiUsageDashboardController;
use App\Http\Controllers\Central\SuperAdmin\ModuleAccessController;
use App\Http\Controllers\Central\SuperAdmin\TenantController;
use App\Http\Controllers\Central\UnifiedLoginController;
use App\Http\Controllers\Tenant\SMS\Admin\AdminController as TenantAdminController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/features', [LandingController::class, 'features'])->name('landing.features');
Route::get('/modules', [LandingController::class, 'modules'])->name('landing.modules');
Route::get('/plans', [LandingController::class, 'plans'])->name('landing.plans');
Route::get('/contact', [LandingController::class, 'contact'])->name('landing.contact');

// ── Public registration & demo ────────────────────────────────────
Route::post('/register-school', [RegistrationController::class, 'store'])->name('central.register.store');
Route::post('/request-demo', [RegistrationController::class, 'demo'])->name('central.demo.store');
Route::post('/contact', [RegistrationController::class, 'contact'])->name('central.contact.store');

// ── Unified login (used by EVERYONE) ─────────────────────────────
Route::get('/login', [UnifiedLoginController::class, 'show'])->name('login');
Route::post('/login', [UnifiedLoginController::class, 'login'])->middleware('throttle:login')->name('login.post');
Route::post('/logout', [UnifiedLoginController::class, 'logout'])->name('logout');

// ── Super Admin Auth (kept for direct bookmark access) ────────────
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');
});

// ── Super Admin Panel (central domain only + auth) ────────────────
Route::prefix('superadmin')->name('superadmin.')->middleware(['central_only', 'superadmin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/schools', [TenantController::class, 'index'])->name('schools.index');
    Route::get('/schools/create', [TenantController::class, 'create'])->name('schools.create');
    Route::post('/schools', [TenantController::class, 'store'])->name('schools.store');
    Route::get('/schools/{tenant}', [TenantController::class, 'show'])->name('schools.show');
    Route::get('/schools/{tenant}/edit', [TenantController::class, 'edit'])->name('schools.edit');
    Route::put('/schools/{tenant}', [TenantController::class, 'update'])->name('schools.update');
    Route::post('/schools/{tenant}/suspend', [TenantController::class, 'suspend'])->name('schools.suspend');
    Route::post('/schools/{tenant}/activate', [TenantController::class, 'activate'])->name('schools.activate');
    Route::delete('/schools/{tenant}', [TenantController::class, 'destroy'])->name('schools.destroy');
    Route::get('/schools/check-subdomain', [TenantController::class, 'checkSubdomain'])->name('schools.check-subdomain');

    // ── School Subscriptions ─────────────────────────────────────────────────────
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/transactions', [SubscriptionController::class, 'transactions'])->name('subscriptions.transactions');
    Route::post('/subscriptions/{transaction}/approve', [SubscriptionController::class, 'approve'])->name('subscriptions.approve');
    Route::post('/subscriptions/{transaction}/reject', [SubscriptionController::class, 'reject'])->name('subscriptions.reject');
    Route::delete('/subscriptions/{transaction}', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

    // ── Custom Domains ────────────────────────────────────────────────────────────
    Route::get('/custom-domains', [CustomDomainController::class, 'index'])->name('custom-domains.index');
    Route::post('/custom-domains/{domain}/approve', [CustomDomainController::class, 'approve'])->name('custom-domains.approve');
    Route::post('/custom-domains/{domain}/reject', [CustomDomainController::class, 'reject'])->name('custom-domains.reject');
    Route::delete('/custom-domains/{domain}', [CustomDomainController::class, 'destroy'])->name('custom-domains.destroy');

    // ── Platform Settings ─────────────────────────────────────────────────────────
    Route::get('/settings', [PlatformSettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [PlatformSettingController::class, 'update'])->name('settings.update');

    // ── Public Landing Page CMS ───────────────────────────────────────────────
    Route::get('/landing-page', [LandingPageController::class, 'index'])->name('landing.index');
    Route::post('/landing-page/brand', [LandingPageController::class, 'updateBrand'])->name('landing.brand');
    Route::post('/landing-page', [LandingPageController::class, 'store'])->name('landing.store');
    Route::put('/landing-page/{section}', [LandingPageController::class, 'update'])->name('landing.update');
    Route::delete('/landing-page/{section}', [LandingPageController::class, 'destroy'])->name('landing.destroy');
    Route::post('/landing-page/reorder', [LandingPageController::class, 'reorder'])->name('landing.reorder');
    Route::post('/landing-page/seed', [LandingPageController::class, 'seedDefaults'])->name('landing.seed');

    // ── Impersonation ──────────────────────────────────────────────────────────
    Route::post('/schools/{tenant}/impersonate', [TenantController::class, 'impersonate'])->name('schools.impersonate');
    Route::get('/impersonation-logs', [TenantController::class, 'impersonationLogs'])->name('impersonation-logs');
    Route::post('/impersonation-logs/{log}/close', [TenantController::class, 'closeImpersonationLog'])->name('impersonation-logs.close');
    // Support request queue
    Route::get('/support-requests', [TenantController::class, 'supportRequests'])->name('support-requests');
    Route::post('/support-requests/{impersonationRequest}/approve', [TenantController::class, 'approveRequest'])->name('support-requests.approve');
    Route::post('/support-requests/{impersonationRequest}/reject', [TenantController::class, 'rejectRequest'])->name('support-requests.reject');

    // ── Module Access (per-school feature overrides) ──────────────────────────
    Route::get ('module-access',             [ModuleAccessController::class, 'index'])     ->name('module-access.index');
    Route::post('module-access/toggle',      [ModuleAccessController::class, 'toggle'])    ->name('module-access.toggle');
    Route::post('module-access/bulk',        [ModuleAccessController::class, 'bulk'])      ->name('module-access.bulk');
    Route::post('module-access/set-ai-tier', [ModuleAccessController::class, 'setAiTier'])->name('module-access.set-ai-tier');

    Route::resource('plans', PlanController::class);
    Route::patch('plans/{plan}/toggle-active', [PlanController::class, 'toggleActive'])->name('plans.toggle-active');

    // ── Add-on Catalog ────────────────────────────────────────────────────────
    Route::get ('addons',         [AddonCatalogController::class, 'index'])          ->name('addons.index');
    Route::put ('addons/{addon}', [AddonCatalogController::class, 'update'])         ->name('addons.update');
    Route::resource('admins', AdminUserController::class);

    // ── Global Broadcasts ─────────────────────────────────────────────────────
    Route::get('/broadcasts', [GlobalBroadcastController::class, 'index'])->name('broadcasts.index');
    Route::get('/broadcasts/create', [GlobalBroadcastController::class, 'create'])->name('broadcasts.create');
    Route::post('/broadcasts', [GlobalBroadcastController::class, 'store'])->name('broadcasts.store');
    Route::post('/broadcasts/{broadcast}/toggle', [GlobalBroadcastController::class, 'toggle'])->name('broadcasts.toggle');
    Route::delete('/broadcasts/{broadcast}', [GlobalBroadcastController::class, 'destroy'])->name('broadcasts.destroy');

    // ── System Health ─────────────────────────────────────────────────────────
    Route::get('/health', [SystemHealthController::class, 'index'])->name('health');
    Route::post('/health/retry-all', [SystemHealthController::class, 'retryAll'])->name('health.retry-all');
    Route::post('/health/flush-all', [SystemHealthController::class, 'flushAll'])->name('health.flush-all');
    Route::post('/health/retry/{uuid}', [SystemHealthController::class, 'retryJob'])->name('health.retry');
    Route::post('/health/delete-job/{uuid}', [SystemHealthController::class, 'deleteJob'])->name('health.delete-job');

    // ── AI Usage Dashboard ────────────────────────────────────────────────────
    Route::get('/ai-usage',                    [AiUsageDashboardController::class, 'index']) ->name('ai-usage.index');
    Route::get('/ai-usage/school/{tenantId}',  [AiUsageDashboardController::class, 'school'])->name('ai-usage.school');

    // ── AI Model Policy Control ───────────────────────────────────────────────
    Route::get  ('/ai-policies',              [AiModelPolicyController::class, 'index'])        ->name('ai-policies.index');
    Route::put  ('/ai-policies/{policy}',     [AiModelPolicyController::class, 'update'])       ->name('ai-policies.update');
    Route::patch('/ai-policies/{policy}/toggle', [AiModelPolicyController::class, 'toggle'])   ->name('ai-policies.toggle');
    Route::post ('/ai-policies/budgets',      [AiModelPolicyController::class, 'updateBudgets'])->name('ai-policies.budgets');

    // ── School Registrations (from landing page) ──────────────────────────────
    Route::get('/registrations', [SchoolRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/{reg}', [SchoolRegistrationController::class, 'show'])->name('registrations.show');
    Route::post('/registrations/{reg}/approve', [SchoolRegistrationController::class, 'approve'])->name('registrations.approve');
    Route::post('/registrations/{reg}/reject', [SchoolRegistrationController::class, 'reject'])->name('registrations.reject');
});

// ── Exit Impersonation (accessible outside superadmin group — user is logged in as tenant user) ──
Route::post('/impersonate/exit', [TenantController::class, 'exitImpersonation'])->name('impersonate.exit');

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
    Route::get('/plans', [BillingController::class, 'plans'])->name('plans');
    Route::post('/stripe/{plan}', [BillingController::class, 'stripeCheckout'])->name('stripe.checkout');
    Route::get('/stripe/success', [BillingController::class, 'stripeSuccess'])->name('success');
    Route::post('/khalti/{plan}', [BillingController::class, 'khaltiInitiate'])->name('khalti.initiate');
    Route::get('/khalti/verify', [BillingController::class, 'khaltiVerify'])->name('khalti.verify');
});

// ── Stripe Webhook ────────────────────────────────────────────────
// CSRF is excluded for this route in bootstrap/app.php (validateCsrfTokens except).
// Stripe signs every request with STRIPE_WEBHOOK_SECRET — that is the auth mechanism.
Route::post('/webhooks/stripe', [\App\Http\Controllers\Central\StripeWebhookController::class, 'handle'])
    ->name('webhooks.stripe');

Route::get('search', [GlobalSearchController::class, 'index'])->name('search.index');
Route::get('search/schools', [GlobalSearchController::class, 'schools'])->name('search.schools');


// ── WhatsApp Webhook ──────────────────────────────────────────────
// No auth · No CSRF (Meta signs with X-Hub-Signature-256 instead).
// GET: Meta verification challenge. POST: incoming message events.
Route::withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(function () {
        Route::get ('whatsapp/webhook', [\App\Http\Controllers\Central\WhatsAppWebhookController::class, 'verify'])  ->name('whatsapp.webhook.verify');
        Route::post('whatsapp/webhook', [\App\Http\Controllers\Central\WhatsAppWebhookController::class, 'receive']) ->name('whatsapp.webhook.receive');
    });
