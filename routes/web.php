<?php

use App\Http\Controllers\Central\Auth\AdminLoginController;
use App\Http\Controllers\Central\BillingController;
use App\Http\Controllers\Central\LandingController;
use App\Http\Controllers\Central\RegistrationController;
use App\Http\Controllers\Central\SuperAdmin\AdminUserController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\AntiCheatController as SuperAdminQuizAntiCheatController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\AnalyticsController as SuperAdminQuizAnalyticsController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\CurriculumController as SuperAdminQuizCurriculumController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\QuestionBankController as SuperAdminQuizQuestionBankController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\CompetitionController as SuperAdminQuizCompetitionController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\LeaderboardController as SuperAdminQuizLeaderboardController;
use App\Http\Controllers\Central\SuperAdmin\Quiz\ReadinessController as SuperAdminQuizReadinessController;
use App\Http\Controllers\Central\SuperAdmin\CustomDomainController;
use App\Http\Controllers\Central\SuperAdmin\DashboardController;
use App\Http\Controllers\Central\SuperAdmin\GlobalBroadcastController;
use App\Http\Controllers\Central\SuperAdmin\GlobalSearchController;
use App\Http\Controllers\Central\SuperAdmin\ContactPageController;
use App\Http\Controllers\Central\SuperAdmin\LandingPageController;
use App\Http\Controllers\Central\SuperAdmin\LandingPopupController;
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
Route::get('/ai', [LandingController::class, 'ai'])->name('landing.ai');
Route::get('/how-it-works', [LandingController::class, 'how'])->name('landing.how');
Route::get('/modules', [LandingController::class, 'modules'])->name('landing.modules');
Route::get('/plans', [LandingController::class, 'plans'])->name('landing.plans');
Route::get('/getting-started', [LandingController::class, 'docs'])->name('landing.docs');
Route::get('/faqs', [LandingController::class, 'faqs'])->name('landing.faqs');
Route::get('/solutions/{slug}', [LandingController::class, 'solution'])->name('landing.solution');
Route::get('/docs', [LandingController::class, 'docsHub'])->name('landing.docs.hub');
Route::get('/docs/{slug}', [LandingController::class, 'docsShow'])->name('landing.docs.show');
Route::get('/contact', [LandingController::class, 'contact'])->name('landing.contact');
Route::get('/privacy-policy', fn () => app(LandingController::class)->legal('privacy'))->name('landing.privacy');
Route::get('/terms-of-service', fn () => app(LandingController::class)->legal('terms'))->name('landing.terms');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('landing.sitemap');
Route::get('/robots.txt', [LandingController::class, 'robots'])->name('landing.robots');

// ── Public registration & demo ────────────────────────────────────
Route::post('/register-school', [RegistrationController::class, 'store'])->middleware('throttle:admission-form')->name('central.register.store');
Route::post('/request-demo', [RegistrationController::class, 'demo'])->middleware('throttle:contact-form')->name('central.demo.store');
Route::post('/contact', [RegistrationController::class, 'contact'])->middleware('throttle:contact-form')->name('central.contact.store');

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
//
// RBAC model: any authenticated central Admin (role 'super_admin' OR
// 'support') passes the 'superadmin' middleware and can reach the
// READ-ONLY routes below. Anything that writes, deletes, approves
// money/domains, or manages plans/admins/CMS additionally requires
// 'superadmin.full' (role 'super_admin' only).
Route::prefix('superadmin')->name('superadmin.')->middleware(['central_only', 'superadmin'])->group(function () {

    // ════════════════════════════════════════════════════════════════
    // READ-ONLY — both 'super_admin' and 'support' roles
    // ════════════════════════════════════════════════════════════════

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/schools', [TenantController::class, 'index'])->name('schools.index');

    // NOTE: these two literal-path routes MUST be registered before the
    // '/schools/{tenant}' wildcard below, or the wildcard would swallow
    // them (e.g. "create"/"check-subdomain" treated as a tenant ID).
    // They're still super_admin-only via an explicit middleware call.
    Route::get('/schools/create', [TenantController::class, 'create'])->name('schools.create')->middleware('superadmin.full');
    Route::get('/schools/check-subdomain', [TenantController::class, 'checkSubdomain'])->name('schools.check-subdomain')->middleware('superadmin.full');

    Route::get('/schools/{tenant}', [TenantController::class, 'show'])->name('schools.show');

    // ── School Subscriptions (view only — approvals are super-admin only) ────────
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/transactions', [SubscriptionController::class, 'transactions'])->name('subscriptions.transactions');

    // ── Custom Domains (view only — approvals are super-admin only) ──────────────
    Route::get('/custom-domains', [CustomDomainController::class, 'index'])->name('custom-domains.index');

    // ── Impersonation audit log + Support request queue ───────────────────────
    // This is the support role's core workflow: review and action support tickets.
    Route::get('/impersonation-logs', [TenantController::class, 'impersonationLogs'])->name('impersonation-logs');
    Route::post('/impersonation-logs/{log}/close', [TenantController::class, 'closeImpersonationLog'])->name('impersonation-logs.close');
    Route::get('/support-requests', [TenantController::class, 'supportRequests'])->name('support-requests');
    Route::post('/support-requests/{impersonationRequest}/approve', [TenantController::class, 'approveRequest'])->name('support-requests.approve');
    Route::post('/support-requests/{impersonationRequest}/reject', [TenantController::class, 'rejectRequest'])->name('support-requests.reject');

    // ── Module Access (view only — toggles are super-admin only) ─────────────────
    Route::get('module-access', [ModuleAccessController::class, 'index'])->name('module-access.index');

    // ── AI Usage Dashboard ────────────────────────────────────────────────────
    Route::get('/ai-usage',                    [AiUsageDashboardController::class, 'index']) ->name('ai-usage.index');
    Route::get('/ai-usage/school/{tenantId}',  [AiUsageDashboardController::class, 'school'])->name('ai-usage.school');

    // ── School Registrations (view only — approve/reject provisions tenants) ─────
    Route::get('/registrations', [SchoolRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/{reg}', [SchoolRegistrationController::class, 'show'])->name('registrations.show');

    // ── System Health (view only — remediation actions are super-admin only) ─────
    Route::get('/health', [SystemHealthController::class, 'index'])->name('health');

    // ── Global Search ──────────────────────────────────────────────────────────
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');
    Route::get('/search/schools', [GlobalSearchController::class, 'schools'])->name('search.schools');

    // ════════════════════════════════════════════════════════════════
    // FULL ACCESS — 'super_admin' role only
    // ════════════════════════════════════════════════════════════════
    Route::middleware('superadmin.full')->group(function () {

        // ── Schools: create / edit / lifecycle / impersonate ──────────────────
        // (schools.create and schools.check-subdomain are registered earlier,
        // above the '/schools/{tenant}' wildcard, but are still gated by
        // 'superadmin.full' via an explicit middleware() call there.)
        Route::post('/schools', [TenantController::class, 'store'])->name('schools.store');
        Route::get('/schools/{tenant}/edit', [TenantController::class, 'edit'])->name('schools.edit');
        Route::put('/schools/{tenant}', [TenantController::class, 'update'])->name('schools.update');
        Route::post('/schools/{tenant}/suspend', [TenantController::class, 'suspend'])->name('schools.suspend');
        Route::post('/schools/{tenant}/activate', [TenantController::class, 'activate'])->name('schools.activate');
        Route::post('/schools/{tenant}/reset-admin-password', [TenantController::class, 'resetAdminPassword'])->name('schools.reset-admin-password');
        Route::delete('/schools/{tenant}', [TenantController::class, 'destroy'])->name('schools.destroy');
        Route::post('/schools/{tenant}/impersonate', [TenantController::class, 'impersonate'])->name('schools.impersonate');

        // ── School Subscriptions: billing approvals + destroy ─────────────────
        Route::post('/subscriptions/{transaction}/approve', [SubscriptionController::class, 'approve'])->name('subscriptions.approve');
        Route::post('/subscriptions/{transaction}/reject', [SubscriptionController::class, 'reject'])->name('subscriptions.reject');
        Route::delete('/subscriptions/{transaction}', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

        // ── Custom Domains: verify / approve / reject / destroy ────────────────
        Route::post('/custom-domains/{domain}/verify', [CustomDomainController::class, 'verify'])->name('custom-domains.verify');
        Route::post('/custom-domains/{domain}/approve', [CustomDomainController::class, 'approve'])->name('custom-domains.approve');
        Route::post('/custom-domains/{domain}/reject', [CustomDomainController::class, 'reject'])->name('custom-domains.reject');
        Route::delete('/custom-domains/{domain}', [CustomDomainController::class, 'destroy'])->name('custom-domains.destroy');

        // ── Platform Settings ─────────────────────────────────────────────────
        Route::get('/settings', [PlatformSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [PlatformSettingController::class, 'update'])->name('settings.update');

        // ── Public Landing Page CMS ────────────────────────────────────────────
        Route::get('/landing-page', [LandingPageController::class, 'index'])->name('landing.index');
        Route::post('/landing-page/brand', [LandingPageController::class, 'updateBrand'])->name('landing.brand');
        Route::post('/landing-page', [LandingPageController::class, 'store'])->name('landing.store');
        Route::put('/landing-page/{section}', [LandingPageController::class, 'update'])->name('landing.update');
        Route::delete('/landing-page/{section}', [LandingPageController::class, 'destroy'])->name('landing.destroy');
        Route::post('/landing-page/reorder', [LandingPageController::class, 'reorder'])->name('landing.reorder');
        Route::post('/landing-page/seed', [LandingPageController::class, 'seedDefaults'])->name('landing.seed');
        Route::get('/landing-popups', [LandingPopupController::class, 'index'])->name('landing.popups');
        Route::post('/landing-popups', [LandingPopupController::class, 'store'])->name('landing.popups.store');
        Route::put('/landing-popups/{popup}', [LandingPopupController::class, 'update'])->name('landing.popups.update');
        Route::patch('/landing-popups/{popup}/toggle', [LandingPopupController::class, 'toggle'])->name('landing.popups.toggle');
        Route::delete('/landing-popups/{popup}', [LandingPopupController::class, 'destroy'])->name('landing.popups.destroy');

        // ── Contact page: editable content + message inbox ─────────────────────
        Route::get('/contact-page', [ContactPageController::class, 'index'])->name('contact.index');
        Route::post('/contact-page/content', [ContactPageController::class, 'updateContent'])->name('contact.content');
        Route::patch('/contact-page/messages/{message}/toggle-read', [ContactPageController::class, 'toggleRead'])->name('contact.messages.toggle');
        Route::delete('/contact-page/messages/{message}', [ContactPageController::class, 'destroy'])->name('contact.messages.destroy');

        // ── Module Access: toggles ─────────────────────────────────────────────
        Route::post('module-access/toggle',      [ModuleAccessController::class, 'toggle'])    ->name('module-access.toggle');
        Route::post('module-access/bulk',        [ModuleAccessController::class, 'bulk'])      ->name('module-access.bulk');
        Route::post('module-access/set-ai-tier', [ModuleAccessController::class, 'setAiTier'])->name('module-access.set-ai-tier');

        // ── Plans ───────────────────────────────────────────────────────────────
        Route::resource('plans', PlanController::class);
        Route::patch('plans/{plan}/toggle-active', [PlanController::class, 'toggleActive'])->name('plans.toggle-active');

        // ── Add-on Catalog ──────────────────────────────────────────────────────
        Route::get ('addons',         [AddonCatalogController::class, 'index'])  ->name('addons.index');
        Route::put ('addons/{addon}', [AddonCatalogController::class, 'update']) ->name('addons.update');

        // ── Quiz management ─────────────────────────────────────────────────────
        Route::prefix('quiz')->name('quiz.')->group(function () {
            Route::get('curriculum', [SuperAdminQuizCurriculumController::class, 'index'])->name('curriculum.index');
            Route::post('curriculum/chapters', [SuperAdminQuizCurriculumController::class, 'storeChapter'])->name('curriculum.chapters.store');
            Route::put('curriculum/chapters/{chapter}', [SuperAdminQuizCurriculumController::class, 'updateChapter'])->name('curriculum.chapters.update');
            Route::delete('curriculum/chapters/{chapter}', [SuperAdminQuizCurriculumController::class, 'destroyChapter'])->name('curriculum.chapters.destroy');
            Route::post('curriculum/topics', [SuperAdminQuizCurriculumController::class, 'storeTopic'])->name('curriculum.topics.store');
            Route::put('curriculum/topics/{topic}', [SuperAdminQuizCurriculumController::class, 'updateTopic'])->name('curriculum.topics.update');
            Route::delete('curriculum/topics/{topic}', [SuperAdminQuizCurriculumController::class, 'destroyTopic'])->name('curriculum.topics.destroy');
            Route::get('questions', [SuperAdminQuizQuestionBankController::class, 'index'])->name('questions.index');
            Route::get('questions/import', [SuperAdminQuizQuestionBankController::class, 'import'])->name('questions.import');
            Route::post('questions/import', [SuperAdminQuizQuestionBankController::class, 'importStore'])->name('questions.import.store');
            Route::get('questions/import-template', [SuperAdminQuizQuestionBankController::class, 'downloadTemplate'])->name('questions.import.template');
            Route::get('questions/activity', [SuperAdminQuizQuestionBankController::class, 'activity'])->name('questions.activity');
            Route::get('questions/review', [SuperAdminQuizQuestionBankController::class, 'reviewQueue'])->name('questions.review');
            Route::get('questions/create', [SuperAdminQuizQuestionBankController::class, 'create'])->name('questions.create');
            Route::post('questions', [SuperAdminQuizQuestionBankController::class, 'store'])->name('questions.store');
            Route::post('questions/bulk-action', [SuperAdminQuizQuestionBankController::class, 'bulkAction'])->name('questions.bulk-action');
            Route::post('questions/publish-all', [SuperAdminQuizQuestionBankController::class, 'publishAll'])->name('questions.publish-all');
            Route::patch('questions/{question}/review', [SuperAdminQuizQuestionBankController::class, 'reviewAction'])->name('questions.review-action');
            Route::get('questions/{question}/edit', [SuperAdminQuizQuestionBankController::class, 'edit'])->name('questions.edit');
            Route::put('questions/{question}', [SuperAdminQuizQuestionBankController::class, 'update'])->name('questions.update');
            Route::patch('questions/{question}/status', [SuperAdminQuizQuestionBankController::class, 'updateStatus'])->name('questions.status');
            Route::delete('questions/{question}', [SuperAdminQuizQuestionBankController::class, 'destroy'])->name('questions.destroy');
            Route::get('competitions', [SuperAdminQuizCompetitionController::class, 'index'])->name('competitions.index');
            Route::get('competitions/create', [SuperAdminQuizCompetitionController::class, 'create'])->name('competitions.create');
            Route::post('competitions', [SuperAdminQuizCompetitionController::class, 'store'])->name('competitions.store');
            Route::get('competitions/{competition}', [SuperAdminQuizCompetitionController::class, 'show'])->name('competitions.show');
            Route::get('competitions/{competition}/edit', [SuperAdminQuizCompetitionController::class, 'edit'])->name('competitions.edit');
            Route::put('competitions/{competition}', [SuperAdminQuizCompetitionController::class, 'update'])->name('competitions.update');
            Route::patch('competitions/{competition}/status', [SuperAdminQuizCompetitionController::class, 'updateStatus'])->name('competitions.status');
            Route::get('leaderboards', [SuperAdminQuizLeaderboardController::class, 'index'])->name('leaderboards.index');
            Route::get('anti-cheat', [SuperAdminQuizAntiCheatController::class, 'index'])->name('anti-cheat.index');
            Route::patch('anti-cheat/{attempt}/review', [SuperAdminQuizAntiCheatController::class, 'review'])->name('anti-cheat.review');
            Route::get('analytics', [SuperAdminQuizAnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('readiness', [SuperAdminQuizReadinessController::class, 'index'])->name('readiness.index');
        });

        // ── Admin Users ──────────────────────────────────────────────────────────
        Route::resource('admins', AdminUserController::class);

        // ── Global Broadcasts ────────────────────────────────────────────────────
        Route::get('/broadcasts', [GlobalBroadcastController::class, 'index'])->name('broadcasts.index');
        Route::get('/broadcasts/create', [GlobalBroadcastController::class, 'create'])->name('broadcasts.create');
        Route::post('/broadcasts', [GlobalBroadcastController::class, 'store'])->name('broadcasts.store');
        Route::post('/broadcasts/{broadcast}/toggle', [GlobalBroadcastController::class, 'toggle'])->name('broadcasts.toggle');
        Route::delete('/broadcasts/{broadcast}', [GlobalBroadcastController::class, 'destroy'])->name('broadcasts.destroy');

        // ── System Health: remediation actions ───────────────────────────────────
        Route::post('/health/retry-all', [SystemHealthController::class, 'retryAll'])->name('health.retry-all');
        Route::post('/health/flush-all', [SystemHealthController::class, 'flushAll'])->name('health.flush-all');
        Route::post('/health/retry/{uuid}', [SystemHealthController::class, 'retryJob'])->name('health.retry');
        Route::post('/health/delete-job/{uuid}', [SystemHealthController::class, 'deleteJob'])->name('health.delete-job');
        Route::post('/health/clear-cache', [SystemHealthController::class, 'clearCache'])->name('health.clear-cache');

        // ── AI Model Policy Control (full page + changes — plan/cost control) ────
        Route::get  ('/ai-policies',                 [AiModelPolicyController::class, 'index'])        ->name('ai-policies.index');
        Route::put  ('/ai-policies/{policy}',        [AiModelPolicyController::class, 'update'])       ->name('ai-policies.update');
        Route::patch('/ai-policies/{policy}/toggle', [AiModelPolicyController::class, 'toggle'])       ->name('ai-policies.toggle');
        Route::post ('/ai-policies/budgets',         [AiModelPolicyController::class, 'updateBudgets'])->name('ai-policies.budgets');

        // ── School Registrations: approve/reject (provisions a new tenant) ───────
        Route::post('/registrations/{reg}/approve', [SchoolRegistrationController::class, 'approve'])->name('registrations.approve');
        Route::post('/registrations/{reg}/reject', [SchoolRegistrationController::class, 'reject'])->name('registrations.reject');
        Route::post('/registrations/{reg}/resend-welcome', [SchoolRegistrationController::class, 'resendWelcome'])->name('registrations.resend-welcome');
    });
});

// ── Exit Impersonation (accessible outside superadmin group — user is logged in as tenant user) ──
Route::post('/impersonate/exit', [TenantController::class, 'exitImpersonation'])->name('impersonate.exit');

// Fallback admin routes for tenant admin CRUD screens.
// These mirror tenant routes to avoid runtime 404s when tenant route mapping is unavailable.
// IMPORTANT: names use 'central.' prefix to avoid conflicts with tenant route names on route:cache
Route::prefix('admin')->name('admin.central.')->middleware(['central_only', 'superadmin'])->group(function () {
    Route::get('admins/edit/{id}', [TenantAdminController::class, 'edit'])->name('admins.edit.by-id');
    Route::match(['PUT', 'PATCH'], 'admins/edit/{id}', [TenantAdminController::class, 'update'])->name('admins.update.by-id');
    Route::get('admins/export', [TenantAdminController::class, 'export'])->name('admins.export');
    // Use explicit routes instead of resource() to avoid route name collision with tenant.php
    Route::get   ('admins',              [TenantAdminController::class, 'index'])->name('admins.index');
    Route::get   ('admins/create',       [TenantAdminController::class, 'create'])->name('admins.create');
    Route::post  ('admins',              [TenantAdminController::class, 'store'])->name('admins.store');
    Route::get   ('admins/{id}/edit',    [TenantAdminController::class, 'edit'])->name('admins.edit');
    Route::put   ('admins/{id}',         [TenantAdminController::class, 'update'])->name('admins.update');
    Route::delete('admins/{id}',         [TenantAdminController::class, 'destroy'])->name('admins.destroy');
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

// ── WhatsApp Webhook ──────────────────────────────────────────────
// No auth · No CSRF (Meta signs with X-Hub-Signature-256 instead).
// GET: Meta verification challenge. POST: incoming message events.
Route::withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(function () {
        Route::get ('whatsapp/webhook', [\App\Http\Controllers\Central\WhatsAppWebhookController::class, 'verify'])  ->name('whatsapp.webhook.verify');
        Route::post('whatsapp/webhook', [\App\Http\Controllers\Central\WhatsAppWebhookController::class, 'receive']) ->name('whatsapp.webhook.receive');
    });
