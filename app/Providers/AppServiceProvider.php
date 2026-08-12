<?php

namespace App\Providers;

use App\Channels\FcmChannel;
use App\Events\DraftApproved;
use App\Events\StudentMarkedAbsent;
use App\Models\FinanceApprovalRequest;
use App\Observers\FinanceApprovalObserver;
use App\Listeners\HandleDraftApproval;
use App\Services\AI\AIService;
use App\Http\ViewComposers\TenantComposer;
use App\Listeners\NotifyParentOnAbsence;
use App\Models\SchoolRegistration;
use App\Policies\TimetablePolicy;
use App\Services\FirebaseService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register 'fcm' as a notification channel driven by FcmChannel
        $this->app->resolving(ChannelManager::class, function (ChannelManager $manager) {
            $manager->extend('fcm', fn () => new FcmChannel(app(FirebaseService::class)));
        });

        // AIService — singleton so the Redis cache key is computed once per request.
        $this->app->singleton(AIService::class);

        // AI action layer (Phase 1): the tool registry is the single audited
        // chokepoint for anything the AI is allowed to do. Register tools here.
        $this->app->singleton(\App\Services\AI\Tools\AiToolRegistry::class, function () {
            $registry = new \App\Services\AI\Tools\AiToolRegistry();
            $registry->register(new \App\Services\AI\Tools\GetStudentAttendanceSummaryTool());
            $registry->register(new \App\Services\AI\Tools\GetStudentFeeStatusTool());
            $registry->register(new \App\Services\AI\Tools\GetUpcomingExamsTool());
            $registry->register(new \App\Services\AI\Tools\GetClassTimetableTool());
            $registry->register(new \App\Services\AI\Tools\PostNoticeTool());
            return $registry;
        });

        // KB retriever — scoped so the fast-path (bestMatch) and the context
        // builder (topK) share one instance per request, embedding the query
        // (Gemini) at most once instead of twice.
        $this->app->scoped(\App\Services\AI\KnowledgeRetriever::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Event::listen(StudentMarkedAbsent::class, NotifyParentOnAbsence::class);
        Event::listen(DraftApproved::class,       HandleDraftApproval::class);

        // Library: complete fine waiver when Finance approves
        FinanceApprovalRequest::observe(FinanceApprovalObserver::class);

        Gate::define('manage-substitutions', [TimetablePolicy::class, 'markSubstitution']);
        Gate::define('approve-payroll', [TimetablePolicy::class, 'approveWorkload']);
        Gate::define('view-workload', [TimetablePolicy::class, 'viewWorkload']);

        // Assessment Engine V2 — action-level authorization. Registered
        // explicitly because the model lives in App\Models\Assessment\ while the
        // policy sits in App\Policies\, so auto-discovery would not find it.
        Gate::policy(\App\Models\Assessment\Assessment::class, \App\Policies\AssessmentPolicy::class);

        // The same policy also answers for AssessmentSubject, because mark-entry
        // rights are per subject (`enterMarksForSubject`) and Laravel resolves
        // the policy from the class of the model it is handed. Without this the
        // ability silently returns false for everyone, including admins.
        Gate::policy(\App\Models\Assessment\AssessmentSubject::class, \App\Policies\AssessmentPolicy::class);

        // Grading systems and result rules are school-wide academic policy
        // rather than per-assessment settings, so they get their own gate.
        Gate::define('manage-assessment-configuration',
            [\App\Policies\AssessmentPolicy::class, 'manageConfiguration']);

        $this->configureRateLimiting();

        View::composer('tenant.*', TenantComposer::class);

        // Share current academic session with ALL tenant views.
        // Finance/fee pages use $currentAcademicSession as the default session in every dropdown.
        View::composer('tenant.*', function ($view) {
            if (!tenancy()->initialized) {
                $view->with('currentAcademicSession', null);
                $view->with('currentAcademicSessionId', 0);
                return;
            }
            try {
                $session = \Illuminate\Support\Facades\Cache::remember(
                    'current_academic_session_' . tenant('id'),
                    120,
                    fn () => \App\Models\AcademicSessionModel::getCurrent()
                );
                $view->with('currentAcademicSession', $session);
                $view->with('currentAcademicSessionId', $session?->id ?? 0);
            } catch (\Throwable) {
                $view->with('currentAcademicSession', null);
                $view->with('currentAcademicSessionId', 0);
            }
        });

        // Share Smart Trigger pending draft count with all tenant views.
        // Used by the sidebar badge on the AI Inbox nav item.
        View::composer('tenant.*', function ($view) {
            if (! tenancy()->initialized) {
                $view->with('smartTriggerPendingCount', 0);
                return;
            }
            try {
                $count = \Illuminate\Support\Facades\Cache::remember(
                    'smart_trigger_pending_' . tenant('id'),
                    60, // 1-minute cache — stale-by-1-min is fine for a nav badge
                    fn () => \App\Models\SmartTriggerDraft::where('status', 'pending')->count()
                );
                $view->with('smartTriggerPendingCount', $count);
            } catch (\Throwable) {
                $view->with('smartTriggerPendingCount', 0);
            }
        });

        // Share pending registration count with all super admin views
        View::composer('central.superadmin.*', function ($view) {
            try {
                $view->with('pendingRegistrationCount', SchoolRegistration::where('status', 'pending')->count());
            } catch (\Throwable) {
                $view->with('pendingRegistrationCount', 0);
            }
        });

        Blade::if('canFeature', function (string $feature): bool {
            return tenant()?->hasFeature($feature) ?? false;
        });

        // @bsDate($date)            — Bikram Sambat date, e.g. 2081-03-27
        // @bsDate($date, 'd M Y')   — formatted, e.g. 27 Ashadh 2081
        // Accepts Carbon, a date string, or a timestamp; '—' for empty.
        Blade::directive('bsDate', function (string $expression) {
            return "<?php echo e(\\App\\Helpers\\NepaliCalendar::display({$expression})); ?>";
        });
    }

    protected function configureRateLimiting(): void
    {
        // ── Password policy (P2.2) ────────────────────────────────────────────
        // One strong default applied everywhere via Password::defaults() in the
        // validators. Length-first (NIST 800-63B): min 10 chars. The breached-
        // password check (HaveIBeenPwned k-anonymity, fails open if unreachable)
        // runs only in production so local/test password sets make no network call.
        Password::defaults(function () {
            $rule = Password::min(10);

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });

        // ── Web login limiter ─────────────────────────────────────────────────
        // Two independent buckets — both must pass:
        //   1. Per email+IP: 5 attempts/minute. Stops targeted credential stuffing.
        //   2. Per IP: 20 attempts/hour. Stops one machine trying many accounts.
        // Key uses the 'email' field which LoginController also accepts as username.
        RateLimiter::for('login', function (Request $request) {
            // Per-tenant override via School Settings → Security (1–20, default 5).
            $maxPerMin = 5;
            try {
                $configured = (int) \App\Models\SiteSetting::get('login_max_attempts', 5);
                if ($configured >= 1 && $configured <= 20) {
                    $maxPerMin = $configured;
                }
            } catch (\Throwable) {
                // tenant/setting unavailable — keep the safe default
            }

            return [
                Limit::perMinute($maxPerMin)
                    ->by(strtolower((string) $request->input('email', '')).'|'.$request->ip())
                    ->response(function () {
                        return back()
                            ->withErrors(['email' => 'Too many login attempts. Please wait 1 minute before trying again.'])
                            ->onlyInput('email');
                    }),
                Limit::perHour(20)
                    ->by('login-ip|'.$request->ip())
                    ->response(function () {
                        return back()
                            ->withErrors(['email' => 'Too many login attempts from your IP. Please try again in 1 hour.'])
                            ->onlyInput('email');
                    }),
                // 3. Per account (any IP): caps distributed credential-stuffing that
                //    spreads across many IPs to dodge the per-IP buckets. Generous
                //    enough that a legitimate user never trips it; MFA is the real
                //    defence. Trade-off: a determined attacker can lock a targeted
                //    account for up to an hour.
                Limit::perHour(30)
                    ->by('login-acct|'.strtolower((string) $request->input('email', '')))
                    ->response(function () {
                        return back()
                            ->withErrors(['email' => 'Too many attempts on this account. Please try again later or reset your password.'])
                            ->onlyInput('email');
                    }),
            ];
        });

        // ── API login limiter ─────────────────────────────────────────────────
        RateLimiter::for('api-login', function (Request $request) {
            $acct = strtolower((string) $request->input('login', ''));
            $tooMany = fn () => response()->json([
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.',
            ], 429);

            return [
                // Per login+IP, and per account across all IPs (distributed defence).
                Limit::perMinute(10)->by($acct.'|'.$request->ip())->response($tooMany),
                Limit::perHour(30)->by('api-acct|'.$acct)->response($tooMany),
            ];
        });

        // ── Audit C2 FIX: Public form spam protection ─────────────────────────
        // Contact form: 5 submissions per hour per IP — prevents spam floods
        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perHour(5)
                ->by('contact|'.$request->ip())
                ->response(fn () => back()->withErrors([
                    'message' => 'Too many submissions. Please wait before sending another message.',
                ]));
        });

        // Admission form: 3 applications per hour per IP
        RateLimiter::for('admission-form', function (Request $request) {
            return Limit::perHour(3)
                ->by('admission|'.$request->ip())
                ->response(fn () => back()->withErrors([
                    'first_name' => 'Too many applications from this IP. Please try again later.',
                ]));
        });
    }
}
