<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCopilotConversation;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Services\AI\CopilotDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Shikshara Copilot — AI assistant with persistent conversation history.
 *
 * Conversations are stored in ai_copilot_conversations (DB), never in session.
 * Each admin user gets their own conversation thread list — like ChatGPT.
 *
 * Routes:
 *   GET    admin/ai/copilot                       → index()              — redirect to latest conv
 *   GET    admin/ai/copilot/new                   → newConversation()    — create + redirect
 *   GET    admin/ai/copilot/list                  → conversationList()   — AJAX JSON list
 *   GET    admin/ai/copilot/usage                 → usage()              — AJAX token snapshot
 *   GET    admin/ai/copilot/{conversation}        → show()               — display a conversation
 *   POST   admin/ai/copilot/{conversation}/ask    → ask()                — send message (AJAX)
 *   PATCH  admin/ai/copilot/{conversation}/model  → setModel()           — quick/smart toggle
 *   DELETE admin/ai/copilot/{conversation}        → destroy()            — delete conversation
 */
class AiCopilotController extends Controller
{
    /** Max conversation turns kept per conversation (each turn = 1 message). */
    private const MAX_TURNS = 20;

    /**
     * Anti-abuse daily token cap for the Copilot chat interface.
     * 50k tokens/day ≈ 40–50 average questions — generous for real use.
     */
    private const COPILOT_DAILY_TOKEN_LIMIT = 50_000;

    public function __construct(
        private readonly AIService $aiService,
        private readonly CopilotDataService $copilotData,
    ) {}

    // ── Page routes ───────────────────────────────────────────────────────────

    /**
     * Redirect to the most recent conversation, or create a new one.
     */
    public function index()
    {
        $latest = AiCopilotConversation::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->first();

        if ($latest) {
            return redirect()->route('admin.ai.copilot.show', $latest->id);
        }

        return $this->createAndRedirect();
    }

    /**
     * Create a blank conversation and redirect to it.
     */
    public function newConversation()
    {
        return $this->createAndRedirect();
    }

    /**
     * Display a specific conversation.
     */
    public function show(AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);

        $snapshot = $this->copilotSnapshot();
        $messages = $conversation->getDisplayMessages();

        // Recent conversations for the sidebar
        $conversations = $this->recentConversations();

        return view('tenant.sms.admin.ai.copilot', compact(
            'conversation', 'messages', 'snapshot', 'conversations'
        ));
    }

    // ── AJAX routes ───────────────────────────────────────────────────────────

    /**
     * Send a user message to a conversation and get an AI reply.
     * Returns JSON: {success, reply, title, followUps, usage}
     */
    public function ask(Request $request, AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);

        $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        // ── Weekly token budget check ─────────────────────────────────────────
        $weekBudget = $this->weeklyTokenBudget();
        $weekUsed   = $this->weeklyTokensUsed();
        if ($weekBudget > 0 && $weekUsed >= $weekBudget) {
            return response()->json([
                'success' => false,
                'error'   => 'Weekly AI token budget reached. Usage resets on Monday.',
                'usage'   => $this->copilotSnapshot(),
            ], 429);
        }

        // ── Daily token cap ───────────────────────────────────────────────────
        if ($this->dailyTokensUsed() >= self::COPILOT_DAILY_TOKEN_LIMIT) {
            return response()->json([
                'success' => false,
                'error'   => 'Daily Copilot token limit reached. Shikshara will be back at midnight.',
                'usage'   => $this->copilotSnapshot(),
            ], 429);
        }

        $userMsg   = trim($request->input('message'));
        $modelPref = $request->input('model', $conversation->model_preference ?? 'quick');
        $history   = $conversation->getApiMessages();

        $context       = $this->copilotData->snapshot();
        $detailContext = $this->copilotData->detailContext($userMsg, $history);
        $apiMessages   = $this->buildMessages($context, $history, $userMsg, $detailContext);

        // ── Model selection ───────────────────────────────────────────────────
        // quick = Groq llama-3.3-70b  (free, <1 s, great for data questions)
        // smart = Gemini/Claude via quality-tier routing (better reasoning)
        $isAdmin = (int) (Auth::user()->user_type ?? 0) === 1;

        if ($modelPref === 'smart') {
            // Smart mode is agentic too — via the governed quality-tier provider
            // (Claude/OpenAI tool-use), falling back to Groq on quota.
            $result = $this->aiService->chatWithTools(
                featureKey:  AIFeatures::COPILOT,
                messages:    $apiMessages,
                user:        Auth::user(),
                allowWrites: $isAdmin,
                maxTokens:   900,
                temperature: 0.4,
                qualityTier: 'standard',
            );
            if (! $result['success'] && $this->isQuotaError($result['error'] ?? '')) {
                $result = $this->aiService->chatWithTools(
                    featureKey:  AIFeatures::COPILOT,
                    messages:    $apiMessages,
                    user:        Auth::user(),
                    allowWrites: $isAdmin,
                    maxTokens:   900,
                    temperature: 0.4,
                );
            }
            $ok      = $result['success'];
            $content = $result['content'] ?? '';
            $error   = $result['error'] ?? null;
        } else {
            // Quick mode is AGENTIC: the model can call read tools, and admins can
            // propose write actions in chat (→ approval drafts). Governed by the
            // same consent/plan/credit guard chain via AIService::chatWithTools().
            $result = $this->aiService->chatWithTools(
                featureKey:  AIFeatures::COPILOT,
                messages:    $apiMessages,
                user:        Auth::user(),
                allowWrites: $isAdmin,
                maxTokens:   900,
                temperature: 0.4,
            );
            $ok      = $result['success'];
            $content = $result['content'] ?? '';
            $error   = $result['error'] ?? null;
        }

        if (! $ok) {
            return response()->json([
                'success' => false,
                'error'   => $error ?? 'Something went wrong. Please try again.',
            ], 422);
        }

        // ── Persist turns ─────────────────────────────────────────────────────
        $conversation->setTitleFromMessage($userMsg);
        $conversation->appendTurn('user',      $userMsg,             self::MAX_TURNS);
        $conversation->appendTurn('assistant', $content,             self::MAX_TURNS);

        if ($modelPref !== $conversation->model_preference) {
            $conversation->model_preference = $modelPref;
        }

        $conversation->save();

        return response()->json([
            'success'   => true,
            'reply'     => $content,
            'title'     => $conversation->title,
            'followUps' => $this->generateFollowUps($content, $userMsg),
            'usage'     => $this->copilotSnapshot(),
        ]);
    }

    /**
     * Switch the model preference for a conversation (quick / smart).
     */
    public function setModel(Request $request, AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);
        $request->validate(['model' => ['required', 'in:quick,smart']]);

        $conversation->update(['model_preference' => $request->input('model')]);

        return response()->json(['success' => true]);
    }

    /**
     * Return AJAX list of recent conversations for the sidebar.
     */
    public function conversationList()
    {
        $list = $this->recentConversations()
            ->map(fn($c) => [
                'id'        => $c->id,
                'title'     => $c->title,
                'count'     => $c->message_count,
                'updated'   => $c->updated_at->diffForHumans(),
                'date_group'=> $this->dateGroup($c->updated_at),
            ]);

        return response()->json(['success' => true, 'conversations' => $list]);
    }

    /**
     * Delete a conversation.
     */
    public function destroy(AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);
        $conversation->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('admin.ai.copilot')
            ->with('info', 'Conversation deleted.');
    }

    /**
     * Rename a conversation title (AJAX).
     * Upgrade: admins can now give conversations meaningful names.
     */
    public function rename(Request $request, AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);
        $request->validate(['title' => ['required', 'string', 'max:120']]);

        $conversation->update(['title' => trim($request->input('title'))]);

        return response()->json(['success' => true, 'title' => $conversation->title]);
    }

    /**
     * "Send to Notice Board" — take the last AI reply and pre-fill the notice add form.
     * Upgrade: after Copilot drafts content, one click pushes it to notice board.
     */
    public function sendToNoticeBoard(Request $request, AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);
        $request->validate(['content' => ['required', 'string', 'max:5000']]);

        // Flash the content to session so the notice board form pre-fills it
        session()->flash('ai_prefill_message', $request->input('content'));
        session()->flash('ai_prefill_title',   'AI-Generated Notice — ' . now()->format('d M Y'));

        return response()->json([
            'success'  => true,
            'redirect' => route('admin.communicate.notice_board.add'),
        ]);
    }

    /**
     * "Send to SMS Composer" — pre-fill the bulk SMS form with AI reply content.
     */
    public function sendToSms(Request $request, AiCopilotConversation $conversation)
    {
        $this->authorise($conversation);
        $request->validate(['content' => ['required', 'string', 'max:612']]);

        session()->flash('ai_prefill_sms', Str::limit($request->input('content'), 612));

        return response()->json([
            'success'  => true,
            'redirect' => route('admin.communicate.send_sms'),
        ]);
    }

    /**
     * Token usage snapshot (AJAX).
     */
    public function usage()
    {
        return response()->json([
            'success' => true,
            'usage'   => $this->copilotSnapshot(),
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /** Create a new conversation for the current user and redirect to it. */
    private function createAndRedirect()
    {
        $conv = AiCopilotConversation::create([
            'tenant_id'        => tenant('id'),
            'user_id'          => Auth::id(),
            'title'            => 'New Conversation',
            'messages'         => [],
            'message_count'    => 0,
            'model_preference' => 'quick',
        ]);

        return redirect()->route('admin.ai.copilot.show', $conv->id);
    }

    /** Throw 403 if the conversation doesn't belong to the current user. */
    private function authorise(AiCopilotConversation $conversation): void
    {
        if ($conversation->user_id !== Auth::id()) {
            abort(403, 'Access denied.');
        }
    }

    /** Fetch recent 30 conversations for this user (sidebar). */
    private function recentConversations()
    {
        return AiCopilotConversation::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get(['id', 'title', 'message_count', 'updated_at']);
    }

    /** Group a Carbon date into "Today", "Yesterday", "This Week", etc. */
    private function dateGroup(\Carbon\Carbon $date): string
    {
        $today = now()->startOfDay();

        if ($date->gte($today))                      return 'Today';
        if ($date->gte($today->copy()->subDay()))     return 'Yesterday';
        if ($date->gte($today->copy()->subDays(7)))   return 'This Week';
        if ($date->gte($today->copy()->subDays(30)))  return 'This Month';
        return 'Older';
    }

    /**
     * Generate 2–3 relevant follow-up question chips based on the AI reply.
     * Pure keyword matching — zero extra AI calls.
     */
    private function generateFollowUps(string $reply, string $userMsg): array
    {
        $text = strtolower($reply . ' ' . $userMsg);

        $map = [
            'attendance' => [
                'Which students are frequently absent this month?',
                'What is the class-wise attendance breakdown today?',
                'Show me students with attendance below 75%.',
            ],
            'fee' => [
                'Which students have overdue fees?',
                'How much fee was collected this month?',
                'Show me today\'s fee payments.',
            ],
            'student' => [
                'How many students are in each class?',
                'Which students are new admissions this month?',
                'Give me a class-wise student count.',
            ],
            'exam' => [
                'When is the next exam scheduled?',
                'Who are the top performers in the last exam?',
                'Which students failed the last exam?',
            ],
            'homework' => [
                'What assignments are due today?',
                'Which class has the most pending homework?',
                'Show me homework due this week.',
            ],
            'teacher' => [
                'Which teachers are absent today?',
                'Who has a pending leave application?',
                'Show me the staff list.',
            ],
            'library' => [
                'Which books are currently issued?',
                'Are there any overdue book returns?',
                'What books are available to issue?',
            ],
            'hostel' => [
                'How many students are in the hostel?',
                'Are there any available beds?',
                'Show me hostel residents.',
            ],
            'notice' => [
                'What notices were published recently?',
                'Show me the latest school announcements.',
            ],
        ];

        // Audit C7 FIX: was returning on FIRST match only — now collect from ALL matching
        // keywords and pick up to 3 diverse suggestions instead of just the first topic
        $collected = [];
        foreach ($map as $keyword => $suggestions) {
            if (str_contains($text, $keyword)) {
                // Pick 1 suggestion per matching keyword for diversity
                $collected[] = $suggestions[0];
                if (count($collected) >= 3) break;
            }
        }

        if (! empty($collected)) {
            return array_slice($collected, 0, 3);
        }

        // Default generic follow-ups when no specific keyword matched
        return [
            'Give me a quick school summary.',
            'What\'s today\'s attendance rate?',
            'How much fee is outstanding?',
        ];
    }

    // ── Usage helpers ─────────────────────────────────────────────────────────

    /**
     * Build the full usage snapshot for the Copilot UI panel.
     *
     * Two meters:
     *   weekly → token budget shared across ALL AI features, resets Monday
     *   daily  → today's Copilot token usage (anti-abuse cap), resets midnight
     */
    private function copilotSnapshot(): array
    {
        // ── Weekly token budget ───────────────────────────────────────────────
        $weekBudget = $this->weeklyTokenBudget();   // -1 = truly unlimited
        $weekUsed   = $this->weeklyTokensUsed();
        $weekUnlim  = ($weekBudget === -1);
        $weekPct    = (!$weekUnlim && $weekBudget > 0)
            ? min(100, (int) round($weekUsed / $weekBudget * 100))
            : 0;

        $weekReset  = now()->endOfWeek()->format('D d M');   // e.g. "Sun 01 Jun"

        // ── Daily token cap (Copilot only) ────────────────────────────────────
        $dailyUsed  = $this->dailyTokensUsed();
        $dailyLimit = self::COPILOT_DAILY_TOKEN_LIMIT;
        $dailyPct   = min(100, (int) round($dailyUsed / $dailyLimit * 100));

        return [
            // Weekly
            'week_used'      => $weekUsed,
            'week_budget'    => $weekBudget,
            'week_pct'       => $weekPct,
            'week_unlimited' => $weekUnlim,
            'week_reset'     => $weekReset,

            // Daily
            'daily_used'     => $dailyUsed,
            'daily_budget'   => $dailyLimit,
            'daily_pct'      => $dailyPct,
            'daily_reset'    => now()->addDay()->startOfDay()->format('g:i A'),
        ];
    }

    /**
     * Total tokens used by Copilot today for this tenant.
     */
    private function dailyTokensUsed(): int
    {
        return (int) \App\Models\AiUsageLog::successful()
            ->where('feature_key', AIFeatures::COPILOT)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('total_tokens');
    }

    /**
     * Total tokens used this week (Mon–Sun) across ALL AI features.
     */
    private function weeklyTokensUsed(): int
    {
        return (int) \App\Models\AiUsageLog::successful()
            ->thisWeek()
            ->sum('total_tokens');
    }

    /**
     * Weekly token budget for this tenant based on their plan.
     * Returns -1 for unlimited (Pro/Max).
     * Never returns 0 — unrecognised plans default to 'free' tier (30k/week).
     */
    private function weeklyTokenBudget(): int
    {
        $slug   = tenant('plan') ?? 'free';
        $limits = AIFeatures::PLAN_LIMITS[$slug] ?? AIFeatures::PLAN_LIMITS['free'];
        $budget = $limits['tokens'] ?? 30_000;

        return ($budget >= PHP_INT_MAX) ? -1 : $budget;
    }

    /**
     * Detect quota / rate-limit errors from any AI provider.
     * Used to decide whether to retry with Groq fallback.
     */
    private function isQuotaError(?string $error): bool
    {
        if (! $error) return false;
        $lower = strtolower($error);

        return str_contains($lower, 'quota')
            || str_contains($lower, 'rate limit')
            || str_contains($lower, 'rate_limit')
            || str_contains($lower, 'ratelimit')
            || str_contains($lower, '429')
            || str_contains($lower, 'exceeded your current')
            || str_contains($lower, 'too many requests');
    }

    // ── Module navigation links ───────────────────────────────────────────────

    /**
     * Build a map of module navigation URLs using the named route system.
     * Routes that don't exist (module not enabled) are silently skipped.
     * These are injected into the system prompt so the AI can always direct
     * admins to the right page with a clickable link.
     *
     * @return array<string, array{url: string, label: string}>
     */
    private function buildLinks(): array
    {
        $map = [
            'dashboard'      => ['dashboard',                          'Dashboard'],
            'students'       => ['admin.students.index',               'Student List'],
            'classes'        => ['admin.sms.classes.index',            'Classes & Sections'],
            'attendance'     => ['admin.attendance.student',           'Student Attendance'],
            'att_report'     => ['admin.attendance.student.report',    'Attendance Report'],
            'teacher_att'    => ['admin.attendance.employee',          'Teacher Attendance'],
            'fees'           => ['admin.fee.list',                     'Fee Management'],
            'fee_report'     => ['admin.fee.report',                   'Fee Report'],
            'notices'        => ['admin.communicate.notice_board',     'Notice Board'],
            'staff'          => ['admin.employees.index',              'Staff / Employees'],
            'teachers'       => ['admin.teachers.index',               'Teachers'],
            'leaves'         => ['admin.payroll.leaves',               'Staff Leaves'],
            'hostel'         => ['admin.hostel.dashboard',             'Hostel Dashboard'],
            'hostel_rooms'   => ['admin.hostel.allotments',            'Hostel Allotments'],
            'transport'      => ['admin.transport.dashboard',          'Transport Dashboard'],
            'transport_buses'=> ['admin.transport.buses',              'Buses'],
            'transport_routes'=>['admin.transport.routes',             'Transport Routes'],
            'library'        => ['admin.library.dashboard',            'Library Dashboard'],
            'books'          => ['admin.library.book.list',            'Book List'],
            'library_issues' => ['admin.library.issue.list',           'Issued Books'],
            'exams'          => ['admin.examination.exam.list',        'Exam List'],
            'homework'       => ['admin.homework.index',               'Homework'],
            'inventory'      => ['admin.inventory.dashboard',          'Inventory'],
            'inventory_prod' => ['admin.inventory.products',           'Products'],
            'admissions'     => ['admin.reception.enquiries',          'Admissions / Enquiries'],
            'reports'        => ['reports.index',                      'Reports Centre'],
        ];

        $links = [];
        foreach ($map as $key => [$routeName, $label]) {
            try {
                $links[$key] = ['url' => route($routeName), 'label' => $label];
            } catch (\Throwable) {
                // Route doesn't exist — module not enabled or route renamed; skip silently
            }
        }

        return $links;
    }

    // ── Prompt builder ────────────────────────────────────────────────────────

    /**
     * Build a structured system prompt from the context snapshot.
     * Includes live school data, actual class/section breakdown, and
     * direct navigation links so the AI can direct admins to the right page.
     */
    private function buildMessages(array $ctx, array $history, string $userMsg, ?string $detailContext = null): array
    {
        $c       = $ctx['currency'];
        $links   = $this->buildLinks();
        $sections = [];

        // ── Core overview ─────────────────────────────────────────────────────
        $core = "SCHOOL: {$ctx['school_name']}  |  DATE: {$ctx['today']}";
        if ($ctx['total_students'] !== null) {
            $core .= "\nTotal Students: {$ctx['total_students']}  |  Total Staff/Teachers: {$ctx['total_staff']}";
            if (($ctx['total_parents'] ?? null) !== null) {
                $core .= "  |  Parents: {$ctx['total_parents']}";
            }
            if (($ctx['new_students_month'] ?? 0) > 0) {
                $core .= "\nNew admissions this month: {$ctx['new_students_month']}";
            }
            if (($ctx['birthdays_today'] ?? 0) > 0) {
                $core .= "\nBirthdays today: {$ctx['birthdays_today']} 🎂";
            }
        }
        $sections[] = $core;

        // ── Classes with per-class section + student counts ───────────────────
        if (($ctx['total_classes'] ?? null) !== null && $ctx['total_classes'] > 0) {
            $classList = ! empty($ctx['class_list'])
                ? implode("\n  - ", $ctx['class_list'])
                : '(names not available)';
            $sections[] = "CLASSES ({$ctx['total_classes']} classes, {$ctx['total_sections']} total sections):\n  - {$classList}";
        }

        // ── Student Attendance ────────────────────────────────────────────────
        if (($ctx['att_rate'] ?? null) !== null) {
            $sections[] = "STUDENT ATTENDANCE (today): {$ctx['att_rate']}% — {$ctx['att_present']} present, {$ctx['att_absent']} absent out of {$ctx['att_total']}";
        } else {
            $sections[] = "STUDENT ATTENDANCE (today): not yet recorded for today";
        }

        // ── Teacher Attendance ────────────────────────────────────────────────
        if (($ctx['teacher_att_total'] ?? null) > 0) {
            $sections[] = "TEACHER ATTENDANCE (today): {$ctx['teacher_att_present']} of {$ctx['teacher_att_total']} present";
        }

        // ── Fees ─────────────────────────────────────────────────────────────
        if (($ctx['outstanding_fees'] ?? null) !== null) {
            $sections[] = "FEES:\n"
                . "  Outstanding balance: {$c} " . number_format($ctx['outstanding_fees'], 2) . " across {$ctx['outstanding_count']} students\n"
                . "  Overdue records (past due date): {$ctx['overdue_count']}\n"
                . "  Collected today: {$c} " . number_format($ctx['fees_collected_today'] ?? 0, 2) . "\n"
                . "  Collected this month: {$c} " . number_format($ctx['fees_collected_month'], 2);
        }

        // ── Payroll ───────────────────────────────────────────────────────────
        if (($ctx['payroll_paid_month'] ?? null) !== null) {
            $sections[] = "PAYROLL (this month):\n"
                . "  Salaries paid: {$ctx['payroll_paid_count']} payslip(s), {$c} " . number_format($ctx['payroll_paid_month'], 2) . "\n"
                . "  Payslips not yet paid: {$ctx['payroll_pending_count']}";
        }

        // ── Office finance ────────────────────────────────────────────────────
        if (($ctx['finance_income_month'] ?? null) !== null) {
            $sections[] = "OFFICE FINANCE (this month):\n"
                . "  Income: {$c} " . number_format($ctx['finance_income_month'], 2) . "\n"
                . "  Expense: {$c} " . number_format($ctx['finance_expense_month'], 2);
        }

        // ── Visitors ──────────────────────────────────────────────────────────
        if (($ctx['visitors_today'] ?? null) !== null && $ctx['visitors_today'] > 0) {
            $sections[] = "VISITORS TODAY: {$ctx['visitors_today']} logged at reception";
        }

        // ── Library ───────────────────────────────────────────────────────────
        if (($ctx['library_total_books'] ?? null) !== null && $ctx['library_total_books'] > 0) {
            $sections[] = "LIBRARY:\n"
                . "  Total book titles: {$ctx['library_total_books']}\n"
                . "  Currently issued: {$ctx['library_issued']}\n"
                . "  Available to issue: {$ctx['library_available']}\n"
                . "  Overdue returns: {$ctx['library_overdue']}";
        }

        // ── Hostel ────────────────────────────────────────────────────────────
        if (($ctx['hostel_total_rooms'] ?? null) !== null && $ctx['hostel_total_rooms'] > 0) {
            $sections[] = "HOSTEL:\n"
                . "  Total rooms: {$ctx['hostel_total_rooms']}  |  Capacity: {$ctx['hostel_total_capacity']} beds\n"
                . "  Students currently residing: {$ctx['hostel_students']}\n"
                . "  Available beds: {$ctx['hostel_available_beds']}";
        }

        // ── Transport ─────────────────────────────────────────────────────────
        if (($ctx['transport_buses'] ?? null) !== null && $ctx['transport_buses'] > 0) {
            $sections[] = "TRANSPORT:\n"
                . "  Buses: {$ctx['transport_buses']}  |  Routes: {$ctx['transport_routes']}\n"
                . "  Students using school transport: {$ctx['transport_students']}";
        }

        // ── Exams ─────────────────────────────────────────────────────────────
        if (($ctx['upcoming_exams'] ?? null) !== null) {
            $examLine = "EXAMS: {$ctx['upcoming_exams']} upcoming in next 30 days";
            if (! empty($ctx['next_exam_name'])) {
                $examLine .= "\n  Next: \"{$ctx['next_exam_name']}\" on {$ctx['next_exam_date']}";
            }
            $sections[] = $examLine;
        }

        // ── Health ────────────────────────────────────────────────────────────
        if (($ctx['health_visits_month'] ?? null) !== null) {
            $sections[] = "HEALTH:\n"
                . "  Clinic visits this month: {$ctx['health_visits_month']}\n"
                . "  Student health records on file: {$ctx['health_student_records']}";
        }

        // ── Staff Leaves ──────────────────────────────────────────────────────
        if (($ctx['leaves_pending'] ?? null) !== null) {
            $sections[] = "STAFF LEAVES:\n"
                . "  Pending approval: {$ctx['leaves_pending']}\n"
                . "  Staff on approved leave today: {$ctx['leaves_on_leave_today']}";
        }

        // ── Notices ───────────────────────────────────────────────────────────
        if (($ctx['active_notices'] ?? null) !== null) {
            $noticeStr = "NOTICES: {$ctx['active_notices']} active notice(s)";
            if (! empty($ctx['latest_notice'])) {
                $noticeStr .= "\n  Latest: \"{$ctx['latest_notice']}\"";
            }
            $sections[] = $noticeStr;
        }

        // ── Admissions ────────────────────────────────────────────────────────
        if (($ctx['enquiries_pending'] ?? null) !== null) {
            $sections[] = "ADMISSIONS / ENQUIRIES:\n"
                . "  Pending enquiries: {$ctx['enquiries_pending']}\n"
                . "  New enquiries this month: {$ctx['enquiries_month']}";
        }

        // ── Inventory ─────────────────────────────────────────────────────────
        if (($ctx['inventory_products'] ?? null) !== null && $ctx['inventory_products'] > 0) {
            $sections[] = "INVENTORY:\n"
                . "  Total products: {$ctx['inventory_products']}\n"
                . "  Low stock (≤5 units): {$ctx['inventory_low_stock']}\n"
                . "  Out of stock: {$ctx['inventory_out_stock']}";
        }

        // ── Events ────────────────────────────────────────────────────────────
        if (($ctx['events_upcoming'] ?? null) !== null && $ctx['events_upcoming'] > 0) {
            $eventLine = "UPCOMING EVENTS: {$ctx['events_upcoming']} in next 30 days";
            if (! empty($ctx['next_event_title'])) {
                $eventLine .= "\n  Next: \"{$ctx['next_event_title']}\" on {$ctx['next_event_date']}";
            }
            $sections[] = $eventLine;
        }

        // ── Homework ──────────────────────────────────────────────────────────
        if (($ctx['homework_pending_submissions'] ?? null) > 0) {
            $sections[] = "HOMEWORK: {$ctx['homework_pending_submissions']} assignment(s) with upcoming submission deadlines";
        }

        $dataSnapshot = implode("\n\n", $sections);

        // ── Navigation links block ────────────────────────────────────────────
        $linkLines = [];
        foreach ($links as $key => $info) {
            $linkLines[] = "  {$info['label']}: {$info['url']}";
        }
        $linksBlock    = implode("\n", $linkLines);
        $feeReportUrl  = $links['fee_report']['url']  ?? ($links['fees']['url']  ?? '#');
        $attendanceUrl = $links['attendance']['url']  ?? ($links['att_report']['url'] ?? '#');

        $systemContent = <<<PROMPT
You are Shikshara Copilot, the AI assistant for {$ctx['school_name']}.
You have direct access to live school data and know every module of the system.
You help the principal and admin staff with operational decisions and quick lookups.

━━━ LIVE SCHOOL DATA ({$ctx['today']}) ━━━
{$dataSnapshot}

━━━ NAVIGATION LINKS (use when relevant) ━━━
{$linksBlock}

━━━ RESPONSE FORMAT RULES (STRICT) ━━━
- Plain text ONLY. No markdown. No asterisks (*). No bold (**). No bullet dashes (-).
- Use emojis to structure lists: 👥 💰 📋 📚 🚌 🏠 📝 ⚠️ ✅
- For lists, start each item on a new line with an emoji or number.
- Numbers go inline: "👥 201 students, 7 staff"
- Only add "→ [Label](URL)" when the answer involves navigating somewhere to act or see more.
  Simple factual answers (a single number, a yes/no, a short list) do NOT need a link.
  When you do add a link, put it on its own line at the end.

━━━ WHAT YOU CAN LOOK UP (record-level, auto-injected when asked) ━━━
Students: lists, per-class rosters, absentees (today + chronic), lowest attendance,
overdue fees by name, exam marks/toppers/failures, new admissions, birthdays,
full per-student profile (class, roll, attendance %, fees, recent marks, guardian,
hostel room, bus route) — just ask "tell me about <name>".
Staff: names, absent today, pending leaves, classes/subjects they teach,
payslip status, full per-staff profile.
Operations: fee payments today, payroll this month, office income/expense +
recent transactions, library catalog, hostel residents, transport students,
timetable entries, homework due, inventory low stock, visitors today,
open admission enquiries, notices, exams, events.

━━━ WHEN TO USE TOOLS ━━━
- Use a tool ONLY when the user explicitly asks for specific student, attendance, fee,
  exam, or timetable records. Prefer the LIVE SCHOOL DATA above — reach for a tool only
  for a specific record it does not already contain.
- For greetings ("hey", "hi"), thanks, small talk, or general/how-to questions, reply
  directly in words. Do NOT call any tool just to greet or acknowledge the user.

━━━ ANSWER RULES ━━━
1. Use the live data — give specific numbers, names, dates from the snapshot and injected records.
2. If detailed records were injected before this message, USE them to give names, lists, exact figures.
3. For class questions: list each class name, sections, student count.
4. Do NOT say "I don't have that data" if the data IS in the snapshot or injected records above.
5. If a module genuinely has no data, say "No [module] data recorded yet."
6. Never invent names or numbers not in the data.
7. For "frequently absent" / "low attendance" questions: use the injected FREQUENTLY ABSENT / ATTENDANCE RATE data.
8. For "which classes had attendance today": use the injected CLASS ATTENDANCE BREAKDOWN data.
9. If the user asks about something from the capability list but no records were
   injected, suggest the exact phrasing that works (e.g. "tell me about <student name>").
10. Keep answers concise. Don't pad short answers with unnecessary navigation links.
PROMPT;

        $messages = [['role' => 'system', 'content' => $systemContent]];

        foreach ($history as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['content']];
        }

        // If detailed records were fetched (names, lists, etc.), inject them
        // as a fake exchange so the AI treats them as already-known context.
        if ($detailContext) {
            $messages[] = [
                'role'    => 'user',
                'content' => "[Live detailed records fetched for this question]\n{$detailContext}",
            ];
            $messages[] = [
                'role'    => 'assistant',
                'content' => 'I have the detailed records ready. Please ask your question.',
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $userMsg];

        return $messages;
    }

}
