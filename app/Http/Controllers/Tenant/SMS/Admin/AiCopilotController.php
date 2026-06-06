<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiCopilotConversation;
use App\Services\AI\AIFeatures;
use App\Services\AI\AIService;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        $context       = $this->buildContext();
        $detailContext = $this->fetchDetailedContext($userMsg, $history);
        $apiMessages   = $this->buildMessages($context, $history, $userMsg, $detailContext);

        // ── Model selection ───────────────────────────────────────────────────
        // quick = Groq llama-3.3-70b  (free, <1 s, great for data questions)
        // smart = Gemini/Claude via quality-tier routing (better reasoning)
        if ($modelPref === 'smart') {
            $response = $this->aiService->chat(
                featureKey:  AIFeatures::COPILOT,
                messages:    $apiMessages,
                maxTokens:   900,
                temperature: 0.4,
                userId:      Auth::id(),
                qualityTier: 'standard',
            );
            // Fallback to Groq if smart provider hits quota
            if (! $response->success && $this->isQuotaError($response->error)) {
                $response = $this->aiService->chat(
                    featureKey:    AIFeatures::COPILOT,
                    messages:      $apiMessages,
                    maxTokens:     900,
                    temperature:   0.4,
                    userId:        Auth::id(),
                    forceProvider: 'groq',
                );
            }
        } else {
            // Quick mode — always Groq, always free, always fast
            $response = $this->aiService->chat(
                featureKey:    AIFeatures::COPILOT,
                messages:      $apiMessages,
                maxTokens:     900,
                temperature:   0.4,
                userId:        Auth::id(),
                forceProvider: 'groq',
            );
        }

        if (! $response->success) {
            return response()->json([
                'success' => false,
                'error'   => $response->error ?? 'Something went wrong. Please try again.',
            ], 422);
        }

        // ── Persist turns ─────────────────────────────────────────────────────
        $conversation->setTitleFromMessage($userMsg);
        $conversation->appendTurn('user',      $userMsg,             self::MAX_TURNS);
        $conversation->appendTurn('assistant', $response->content,   self::MAX_TURNS);

        if ($modelPref !== $conversation->model_preference) {
            $conversation->model_preference = $modelPref;
        }

        $conversation->save();

        return response()->json([
            'success'   => true,
            'reply'     => $response->content,
            'title'     => $conversation->title,
            'followUps' => $this->generateFollowUps($response->content, $userMsg),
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

    // ── Context builder ───────────────────────────────────────────────────────

    /**
     * Query every active module and build a flat data snapshot.
     * Each module is wrapped in try/catch — missing tables are skipped.
     */
    private function buildContext(): array
    {
        $tid = tenant('id');

        // Cache the context snapshot for 60 seconds per tenant.
        // This avoids 14+ DB queries on every single Copilot message when multiple
        // admins are chatting simultaneously. The 60s TTL keeps data fresh enough
        // for live queries (attendance changes, fee payments) while cutting DB load.
        return Cache::remember("copilot_ctx_{$tid}", 60, function () use ($tid) {
            return $this->buildContextQueries($tid);
        });
    }

    /** Run all the DB queries that make up the Copilot context snapshot. */
    private function buildContextQueries(string $tid): array
    {
        $today    = now()->toDateString();
        $month    = now()->format('Y-m');
        $currency = SiteSetting::get('currency', 'NPR');

        $ctx = [
            'school_name' => SiteSetting::get('school_name', 'the school'),
            'today'       => now()->format('d M Y'),
            'currency'    => $currency,
        ];

        // ── 1. Students, Staff & Classes ─────────────────────────────────────
        try {
            $ctx['total_students'] = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)->count();
            $ctx['total_staff']    = DB::table('users')->where('tenant_id', $tid)->where('user_type', 2)->count();
        } catch (\Throwable) { $ctx['total_students'] = $ctx['total_staff'] = null; }

        // Fetch actual class names + section & student counts per class
        try {
            $classRows = DB::table('classes as c')
                ->where('c.tenant_id', $tid)
                ->where('c.is_delete', 0)
                ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')
                ->select('c.id', 'c.name')
                ->get();

            $ctx['total_classes'] = $classRows->count();

            // Build per-class summary: ["Class 1 (2 sections, 45 students)", ...]
            $classLines = [];
            foreach ($classRows as $cls) {
                try {
                    $secCount = DB::table('class_sections')
                        ->where('tenant_id', $tid)->where('class_id', $cls->id)->count();
                    $stuCount = DB::table('student_records')
                        ->where('tenant_id', $tid)->where('class_id', $cls->id)->count();
                    $classLines[] = "{$cls->name} ({$secCount} " . ($secCount === 1 ? 'section' : 'sections')
                        . ", {$stuCount} " . ($stuCount === 1 ? 'student' : 'students') . ")";
                } catch (\Throwable) {
                    $classLines[] = $cls->name;
                }
            }
            $ctx['class_list']     = $classLines;
            $ctx['total_sections'] = DB::table('class_sections')->where('tenant_id', $tid)->count();
        } catch (\Throwable) {
            $ctx['total_classes']  = null;
            $ctx['total_sections'] = null;
            $ctx['class_list']     = [];
        }

        // ── 2. Student Attendance (today) ─────────────────────────────────────
        try {
            $att = DB::table('student_attendances')
                ->where('tenant_id', $tid)
                ->where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present, SUM(attendance_type=2) AS absent')
                ->first();

            $ctx['att_total']   = (int) ($att->total   ?? 0);
            $ctx['att_present'] = (int) ($att->present ?? 0);
            $ctx['att_absent']  = (int) ($att->absent  ?? 0);
            $ctx['att_rate']    = $ctx['att_total'] > 0
                ? round($ctx['att_present'] / $ctx['att_total'] * 100, 1) : null;
        } catch (\Throwable) { $ctx['att_rate'] = null; }

        // ── 3. Teacher Attendance (today) ─────────────────────────────────────
        try {
            $tAtt = DB::table('teacher_attendances')
                ->where('tenant_id', $tid)
                ->where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present')
                ->first();

            $ctx['teacher_att_total']   = (int) ($tAtt->total   ?? 0);
            $ctx['teacher_att_present'] = (int) ($tAtt->present ?? 0);
        } catch (\Throwable) { $ctx['teacher_att_total'] = null; }

        // ── 4. Fees ───────────────────────────────────────────────────────────
        try {
            $outstanding = DB::table('student_fees')
                ->where('tenant_id', $tid)
                ->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) AS amt, COUNT(*) AS cnt')
                ->first();

            $ctx['outstanding_fees']  = round((float) ($outstanding->amt ?? 0), 2);
            $ctx['outstanding_count'] = (int) ($outstanding->cnt ?? 0);

            $ctx['overdue_count'] = DB::table('student_fees')
                ->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('due_date', '<', $today)->whereIn('status', ['pending', 'partial'])->count();

            $ctx['fees_collected_month'] = round((float) DB::table('student_fees')
                ->where('tenant_id', $tid)->where('is_delete', 0)->where('status', 'paid')
                ->whereRaw("DATE_FORMAT(updated_at,'%Y-%m') = ?", [$month])->sum('paid_amount'), 2);
        } catch (\Throwable) { $ctx['outstanding_fees'] = $ctx['overdue_count'] = null; }

        // ── 5. Library ────────────────────────────────────────────────────────
        try {
            $ctx['library_total_books'] = DB::table('books')->where('tenant_id', $tid)->where('is_delete', 0)->count();
            $ctx['library_issued']      = DB::table('book_issues')->where('tenant_id', $tid)
                ->whereIn('status', ['issued', 'overdue'])->where('is_delete', 0)->count();
            $ctx['library_available']   = $ctx['library_total_books'] - $ctx['library_issued'];
            $ctx['library_overdue']     = DB::table('book_issues')->where('tenant_id', $tid)
                ->where('status', 'overdue')->where('is_delete', 0)->count();
        } catch (\Throwable) { $ctx['library_total_books'] = null; }

        // ── 6. Hostel ─────────────────────────────────────────────────────────
        try {
            $ctx['hostel_total_rooms']    = DB::table('hostel_rooms')->where('tenant_id', $tid)->count();
            $ctx['hostel_total_capacity'] = (int) DB::table('hostel_rooms')->where('tenant_id', $tid)->sum('capacity');
            $ctx['hostel_students']       = DB::table('hostel_allotments')->where('tenant_id', $tid)->where('status', 'Active')->count();
            $ctx['hostel_available_beds'] = max(0, $ctx['hostel_total_capacity'] - $ctx['hostel_students']);
        } catch (\Throwable) { $ctx['hostel_total_rooms'] = null; }

        // ── 7. Transport ──────────────────────────────────────────────────────
        try {
            $ctx['transport_buses']    = DB::table('buses')->where('tenant_id', $tid)->count();
            $ctx['transport_routes']   = DB::table('bus_routes')->where('tenant_id', $tid)->count();
            $ctx['transport_students'] = DB::table('bus_allotments')->where('tenant_id', $tid)->where('status', 1)->count();
        } catch (\Throwable) { $ctx['transport_buses'] = null; }

        // ── 8. Exams ──────────────────────────────────────────────────────────
        try {
            $ctx['upcoming_exams'] = DB::table('exams')->where('tenant_id', $tid)
                ->where('start_date', '>=', $today)
                ->where('start_date', '<=', now()->addDays(30)->toDateString())->count();

            $nextExam = DB::table('exams')->where('tenant_id', $tid)
                ->where('start_date', '>=', $today)->orderBy('start_date')->first(['name', 'start_date']);

            $ctx['next_exam_name'] = $nextExam?->name;
            $ctx['next_exam_date'] = $nextExam?->start_date
                ? \Carbon\Carbon::parse($nextExam->start_date)->format('d M Y') : null;
        } catch (\Throwable) { $ctx['upcoming_exams'] = null; }

        // ── 9. Health ─────────────────────────────────────────────────────────
        try {
            $ctx['health_visits_month']    = DB::table('clinic_visits')->where('tenant_id', $tid)
                ->whereRaw("DATE_FORMAT(visit_date,'%Y-%m') = ?", [$month])->count();
            $ctx['health_student_records'] = DB::table('student_health_records')->where('tenant_id', $tid)->count();
        } catch (\Throwable) { $ctx['health_visits_month'] = null; }

        // ── 10. Staff leaves ──────────────────────────────────────────────────
        try {
            $ctx['leaves_pending'] = DB::table('staff_leave_applications')
                ->where('tenant_id', $tid)->where('status', 'pending')->count();
            $ctx['leaves_on_leave_today'] = DB::table('staff_leave_applications')
                ->where('tenant_id', $tid)->where('status', 'approved')
                ->where('from_date', '<=', $today)->where('to_date', '>=', $today)->count();
        } catch (\Throwable) { $ctx['leaves_pending'] = null; }

        // ── 11. Notices ───────────────────────────────────────────────────────
        try {
            $ctx['active_notices'] = DB::table('notice_boards')->where('tenant_id', $tid)->where('status', 1)->count();
            $ctx['latest_notice']  = DB::table('notice_boards')->where('tenant_id', $tid)
                ->where('status', 1)->orderByDesc('created_at')->value('title');
        } catch (\Throwable) { $ctx['active_notices'] = null; }

        // ── 12. Admissions ────────────────────────────────────────────────────
        try {
            $ctx['enquiries_pending'] = DB::table('reception_admission_enquiries')
                ->where('tenant_id', $tid)->where('status', 'pending')->count();
            $ctx['enquiries_month']   = DB::table('reception_admission_enquiries')
                ->where('tenant_id', $tid)->whereRaw("DATE_FORMAT(created_at,'%Y-%m') = ?", [$month])->count();
        } catch (\Throwable) { $ctx['enquiries_pending'] = null; }

        // ── 13. Inventory ─────────────────────────────────────────────────────
        try {
            $ctx['inventory_products']  = DB::table('inventory_products')->where('tenant_id', $tid)->count();
            $ctx['inventory_low_stock'] = DB::table('inventory_products')->where('tenant_id', $tid)
                ->where('quantity', '<=', 5)->where('quantity', '>', 0)->count();
            $ctx['inventory_out_stock'] = DB::table('inventory_products')->where('tenant_id', $tid)
                ->where('quantity', '<=', 0)->count();
        } catch (\Throwable) { $ctx['inventory_products'] = null; }

        // ── 14. Events ────────────────────────────────────────────────────────
        try {
            $ctx['events_upcoming'] = DB::table('events')->where('tenant_id', $tid)
                ->where('start_date', '>=', $today)
                ->where('start_date', '<=', now()->addDays(30)->toDateString())->count();

            $nextEvent = DB::table('events')->where('tenant_id', $tid)
                ->where('start_date', '>=', $today)->orderBy('start_date')->first(['title', 'start_date']);

            $ctx['next_event_title'] = $nextEvent?->title;
            $ctx['next_event_date']  = $nextEvent?->start_date
                ? \Carbon\Carbon::parse($nextEvent->start_date)->format('d M Y') : null;
        } catch (\Throwable) { $ctx['events_upcoming'] = null; }

        // ── 15. Homework ──────────────────────────────────────────────────────
        try {
            $ctx['homework_pending_submissions'] = DB::table('homeworks')->where('tenant_id', $tid)
                ->where('submission_date', '>=', $today)->count();
        } catch (\Throwable) { $ctx['homework_pending_submissions'] = null; }

        return $ctx;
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
                . "  Collected this month: {$c} " . number_format($ctx['fees_collected_month'], 2);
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

━━━ ANSWER RULES ━━━
1. Use the live data — give specific numbers, names, dates from the snapshot and injected records.
2. If detailed records were injected before this message, USE them to give names, lists, exact figures.
3. For class questions: list each class name, sections, student count.
4. Do NOT say "I don't have that data" if the data IS in the snapshot or injected records above.
5. If a module genuinely has no data, say "No [module] data recorded yet."
6. Never invent names or numbers not in the data.
7. For "frequently absent" / "low attendance" questions: use the injected FREQUENTLY ABSENT / ATTENDANCE RATE data.
8. For "which classes had attendance today": use the injected CLASS ATTENDANCE BREAKDOWN data.
9. Keep answers concise. Don't pad short answers with unnecessary navigation links.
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

    // ── Dynamic detail fetcher ────────────────────────────────────────────────

    /**
     * Analyse the user's question (+ recent history) and fetch the specific
     * records they need — names, lists, deep breakdowns.
     *
     * Returns a formatted string to inject just before the user's message,
     * or null when no detailed lookup is needed (saves tokens).
     *
     * Detection looks at the current message AND the last 4 conversation
     * turns so that follow-ups like "what are they?" (after "how many books")
     * correctly trigger the book-title fetch.
     */
    private function fetchDetailedContext(string $userMsg, array $history): ?string
    {
        $tid   = tenant('id');
        $today = now()->toDateString();

        // Build a combined lowercase window: current message + last 4 turns
        $window = strtolower($userMsg);
        foreach (array_slice($history, -4) as $turn) {
            $window .= ' ' . strtolower($turn['content'] ?? '');
        }

        $parts = [];

        // ── 1. Frequently / chronically absent students (historical) ──────────
        // Triggers: "frequently", "often", "always", "regularly", "chronic",
        //           "most absent", "low attendance", "poor attendance",
        //           "attendance percentage", "attendance rate", "attendance %"
        $isHistoricalAbsence = $this->needsAny($window, [
            'frequently absent','often absent','always absent','regularly absent',
            'chronic absent','most absent','highest absent','who is absent most',
            'low attendance','poor attendance','attendance percentage',
            'attendance rate','attendance %','below 75','below 80',
            'less attendance','minimum attendance','attendance problem',
        ]);

        if ($isHistoricalAbsence) {
            try {
                $monthStart = now()->startOfMonth()->toDateString();
                // Frequent absentees: 3+ absences in last 30 days
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('student_records as sr', 'sr.user_id', '=', 'u.id')
                    ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_type', 2)
                    ->where('sa.attendance_date', '>=', now()->subDays(30)->toDateString())
                    ->select('u.name', 'c.name as class_name',
                             DB::raw('COUNT(*) as absence_count'))
                    ->groupBy('u.id', 'u.name', 'c.name')
                    ->having('absence_count', '>=', 3)
                    ->orderByDesc('absence_count')
                    ->limit(50)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" .
                        ($r->class_name ? " ({$r->class_name})" : '') .
                        " — absent {$r->absence_count} times in last 30 days"
                    )->implode("\n");
                    $parts[] = "FREQUENTLY ABSENT STUDENTS (3+ absences in last 30 days, {$rows->count()} students):\n{$list}";
                } else {
                    $parts[] = "FREQUENTLY ABSENT STUDENTS: No student has been absent 3 or more times in the last 30 days.";
                }
            } catch (\Throwable) {}

            // Also fetch monthly attendance rate per student
            try {
                $monthStart = now()->startOfMonth()->toDateString();
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('student_records as sr', 'sr.user_id', '=', 'u.id')
                    ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_date', '>=', $monthStart)
                    ->select(
                        'u.name', 'c.name as class_name',
                        DB::raw('COUNT(*) as total_days'),
                        DB::raw('SUM(sa.attendance_type = 1) as present_days')
                    )
                    ->groupBy('u.id', 'u.name', 'c.name')
                    ->having('total_days', '>=', 3)
                    ->orderByRaw('(SUM(sa.attendance_type = 1) / COUNT(*)) ASC')
                    ->limit(20)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(function ($r, $i) {
                        $pct = $r->total_days > 0 ? round($r->present_days / $r->total_days * 100) : 0;
                        return ($i+1).". {$r->name}" .
                            ($r->class_name ? " ({$r->class_name})" : '') .
                            " — {$pct}% attendance ({$r->present_days}/{$r->total_days} days this month)";
                    })->implode("\n");
                    $parts[] = "LOWEST ATTENDANCE RATES THIS MONTH (bottom 20 students):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 2. Absent students TODAY ──────────────────────────────────────────
        // Only for "absent today" / "who is absent" / plain "absent" (not historical)
        $isAbsentToday = str_contains($window, 'absent')
            && ! $isHistoricalAbsence;

        if ($isAbsentToday) {
            try {
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('student_records as sr', 'sr.user_id', '=', 'u.id')
                    ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_date', $today)
                    ->where('sa.attendance_type', 2)
                    ->select('u.name', 'c.name as class_name')
                    ->orderBy('c.name')
                    ->orderBy('u.name')
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '')
                    )->implode("\n");
                    $parts[] = "ABSENT STUDENTS TODAY — {$today} ({$rows->count()}):\n{$list}";
                } else {
                    $parts[] = "ABSENT STUDENTS TODAY ({$today}): None recorded yet. Attendance may not have been taken.";
                }
            } catch (\Throwable) {}
        }

        // ── 3. Class-wise attendance breakdown today ───────────────────────────
        // Triggers: "how many class", "class attendance", "which class", "attendance by class",
        //           "class wise", "per class", "each class", "classes had attendance",
        //           "classes did attendance", "class did attendance"
        $isClassAttendance = $this->needsAny($window, [
            'class attendance','attendance by class','class wise attendance',
            'per class','each class','classes had attendance','classes did attendance',
            'class did attendance','how many class','which class','classwise',
            'attendance class','attendance for class',
        ]);

        if ($isClassAttendance) {
            try {
                $classRows = DB::table('student_attendances as sa')
                    ->join('classes as c', 'c.id', '=', 'sa.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_date', $today)
                    ->select(
                        'c.name as class_name',
                        DB::raw('COUNT(*) as total'),
                        DB::raw('SUM(sa.attendance_type = 1) as present'),
                        DB::raw('SUM(sa.attendance_type = 2) as absent'),
                        DB::raw('SUM(sa.attendance_type = 3) as late')
                    )
                    ->groupBy('sa.class_id', 'c.name')
                    ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')
                    ->get();

                if ($classRows->isNotEmpty()) {
                    $list = $classRows->values()->map(function ($r, $i) {
                        $rate = $r->total > 0 ? round($r->present / $r->total * 100) : 0;
                        return ($i+1).". {$r->class_name}: {$r->present} present, {$r->absent} absent"
                            . ($r->late > 0 ? ", {$r->late} late" : '')
                            . " ({$rate}%) — total {$r->total} recorded";
                    })->implode("\n");
                    $parts[] = "CLASS ATTENDANCE BREAKDOWN TODAY — {$today} ({$classRows->count()} classes had attendance taken):\n{$list}";
                } else {
                    $parts[] = "CLASS ATTENDANCE BREAKDOWN TODAY ({$today}): No attendance has been recorded for any class yet today.";
                }
            } catch (\Throwable) {}
        }

        // ── 4. Staff / Teacher names ──────────────────────────────────────────
        if ($this->needs($window, ['staff','teacher'], ['name','list','who','they','their','show','all'])) {
            try {
                $rows = DB::table('users')
                    ->where('tenant_id', $tid)
                    ->where('user_type', 2)
                    ->select('name', 'email')
                    ->orderBy('name')
                    ->limit(100)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) => ($i+1).". {$r->name}")->implode("\n");
                    $parts[] = "STAFF / TEACHER NAMES ({$rows->count()} total):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 5. Absent teachers today ──────────────────────────────────────────
        if ($this->needsAny($window, ['teacher absent','absent teacher','staff absent','which teacher is absent','who teacher absent','teacher not present'])) {
            try {
                $rows = DB::table('teacher_attendances as ta')
                    ->join('users as u', 'u.id', '=', 'ta.teacher_id')
                    ->where('ta.tenant_id', $tid)
                    ->where('ta.attendance_date', $today)
                    ->where('ta.attendance_type', 2)
                    ->select('u.name')
                    ->orderBy('u.name')
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) => ($i+1).". {$r->name}")->implode("\n");
                    $parts[] = "ABSENT TEACHERS TODAY ({$rows->count()}):\n{$list}";
                } else {
                    $parts[] = "ABSENT TEACHERS TODAY: All teachers are present (or attendance not yet recorded).";
                }
            } catch (\Throwable) {}
        }

        // ── 6. Student names (general list) ──────────────────────────────────
        $isStudentList = $this->needs($window, ['student'], ['name','list','all','who','they','their','show'])
            && ! str_contains($window, 'absent')
            && ! str_contains($window, 'fee')
            && ! str_contains($window, 'overdue')
            && ! str_contains($window, 'attendance');

        if ($isStudentList) {
            try {
                $rows = DB::table('users as u')
                    ->leftJoin('student_records as sr', 'sr.user_id', '=', 'u.id')
                    ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                    ->where('u.tenant_id', $tid)
                    ->where('u.user_type', 3)
                    ->select('u.name', 'c.name as class_name')
                    ->orderBy('c.name')
                    ->orderBy('u.name')
                    ->limit(150)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '')
                    )->implode("\n");
                    $parts[] = "STUDENT LIST ({$rows->count()} shown):\n{$list}";
                }
            } catch (\Throwable) {
                try {
                    $rows = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)
                        ->orderBy('name')->limit(150)->pluck('name');
                    if ($rows->isNotEmpty()) {
                        $list = $rows->values()->map(fn($n, $i) => ($i+1).". {$n}")->implode("\n");
                        $parts[] = "STUDENT LIST ({$rows->count()} shown):\n{$list}";
                    }
                } catch (\Throwable) {}
            }
        }

        // ── 7. Students in a specific class ──────────────────────────────────
        // Catches "students in class 10", "class 9 students", "show me class 8"
        if (preg_match('/(?:class|grade|std|standard)\s*(\d+[a-z]?)/i', $userMsg, $m)) {
            $classSearch = $m[1];
            try {
                $cls = DB::table('classes')
                    ->where('tenant_id', $tid)
                    ->where('is_delete', 0)
                    ->where(function($q) use ($classSearch) {
                        $q->where('name', $classSearch)
                          ->orWhere('name', 'like', "%{$classSearch}%");
                    })
                    ->first(['id', 'name']);

                if ($cls) {
                    $students = DB::table('users as u')
                        ->leftJoin('student_records as sr', function($j) use ($cls) {
                            $j->on('sr.user_id', '=', 'u.id')->where('sr.class_id', $cls->id);
                        })
                        ->where('u.tenant_id', $tid)
                        ->where('u.user_type', 3)
                        ->where('sr.class_id', $cls->id)
                        ->select('u.name', 'u.roll_no')
                        ->orderBy('u.roll_no')
                        ->orderBy('u.name')
                        ->get();

                    if ($students->isNotEmpty()) {
                        $list = $students->values()->map(fn($r, $i) =>
                            ($i+1).". {$r->name}" . ($r->roll_no ? " (Roll: {$r->roll_no})" : '')
                        )->implode("\n");
                        $parts[] = "STUDENTS IN CLASS {$cls->name} ({$students->count()} students):\n{$list}";
                    }
                }
            } catch (\Throwable) {}
        }

        // ── 8. Class breakdown with sections + students per section ───────────
        if ($this->needs($window, ['class','section'], ['list','name','what','which','many','tell','show','detail','breakdown','all','they'])
            && ! $isClassAttendance
        ) {
            try {
                $classRows = DB::table('classes as c')
                    ->where('c.tenant_id', $tid)
                    ->where('c.is_delete', 0)
                    ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')
                    ->select('c.id', 'c.name')
                    ->get();

                if ($classRows->isNotEmpty()) {
                    $classDetails = [];
                    foreach ($classRows as $cls) {
                        try {
                            $secs = DB::table('class_sections')
                                ->where('tenant_id', $tid)
                                ->where('class_id', $cls->id)
                                ->orderBy('name')
                                ->select('id', 'name')
                                ->get();

                            if ($secs->isNotEmpty()) {
                                $secLines = [];
                                foreach ($secs as $sec) {
                                    $stuCount = DB::table('student_records')
                                        ->where('tenant_id', $tid)
                                        ->where('class_id', $cls->id)
                                        ->where('section_id', $sec->id)
                                        ->count();
                                    $secLines[] = "    Section {$sec->name}: {$stuCount} student" . ($stuCount === 1 ? '' : 's');
                                }
                                $classDetails[] = "  {$cls->name} (" . $secs->count() . " section" . ($secs->count() === 1 ? '' : 's') . "):\n" . implode("\n", $secLines);
                            } else {
                                $stuCount = DB::table('student_records')
                                    ->where('tenant_id', $tid)->where('class_id', $cls->id)->count();
                                $classDetails[] = "  {$cls->name}: {$stuCount} student" . ($stuCount === 1 ? '' : 's') . " (no sections)";
                            }
                        } catch (\Throwable) {
                            $classDetails[] = "  {$cls->name}";
                        }
                    }
                    $parts[] = "CLASS BREAKDOWN ({$classRows->count()} classes):\n" . implode("\n", $classDetails);
                }
            } catch (\Throwable) {}
        }

        // ── 9. Students with overdue / outstanding fees ───────────────────────
        if ($this->needs($window, ['fee','overdue','unpaid','pending','due','defaulter'], ['student','who','name','list','they'])) {
            try {
                $rows = DB::table('student_fees as sf')
                    ->join('users as u', 'u.id', '=', 'sf.student_id')
                    ->leftJoin('student_records as sr', 'sr.user_id', '=', 'u.id')
                    ->leftJoin('classes as c', 'c.id', '=', 'sr.class_id')
                    ->where('sf.tenant_id', $tid)
                    ->where('sf.is_delete', 0)
                    ->where('sf.due_date', '<', $today)
                    ->whereIn('sf.status', ['pending', 'partial'])
                    ->select('u.name', 'c.name as class_name',
                             DB::raw('SUM(sf.final_amount - COALESCE(sf.paid_amount,0)) as balance'))
                    ->groupBy('u.id', 'u.name', 'c.name')
                    ->orderByDesc('balance')
                    ->limit(50)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $currency = SiteSetting::get('currency', 'NPR');
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" .
                        ($r->class_name ? " ({$r->class_name})" : '') .
                        " — {$currency} " . number_format($r->balance, 2) . " overdue"
                    )->implode("\n");
                    $parts[] = "STUDENTS WITH OVERDUE FEES ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 10. Today's fee payments with student names ───────────────────────
        if ($this->needsAny($window, ['collected today','paid today','payment today','today payment','today fee','fee today','today collection'])) {
            try {
                $rows = DB::table('fee_payments as fp')
                    ->join('users as u', 'u.id', '=', 'fp.student_id')
                    ->where('fp.tenant_id', $tid)
                    ->whereDate('fp.payment_date', $today)
                    ->select('u.name', 'fp.amount', 'fp.payment_method')
                    ->orderByDesc('fp.amount')
                    ->limit(50)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $currency = SiteSetting::get('currency', 'NPR');
                    $total = $rows->sum('amount');
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name} — {$currency} " . number_format($r->amount, 2) .
                        ($r->payment_method ? " ({$r->payment_method})" : '')
                    )->implode("\n");
                    $parts[] = "FEE PAYMENTS TODAY — {$today} ({$rows->count()} payments, Total: {$currency} " . number_format($total, 2) . "):\n{$list}";
                } else {
                    $parts[] = "FEE PAYMENTS TODAY ({$today}): No fee payments recorded today yet.";
                }
            } catch (\Throwable) {}
        }

        // ── 11. Book titles ───────────────────────────────────────────────────
        if ($this->needs($window, ['book'], ['title','name','list','what','which','they','show','available','issued'])) {
            try {
                $rows = DB::table('books')
                    ->where('tenant_id', $tid)
                    ->where('is_delete', 0)
                    ->select('title', 'author', 'quantity', 'available')
                    ->orderBy('title')
                    ->limit(100)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->title}" .
                        ($r->author ? " by {$r->author}" : '') .
                        " — Available: {$r->available} of {$r->quantity}"
                    )->implode("\n");
                    $parts[] = "LIBRARY BOOK CATALOG ({$rows->count()} titles):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 12. Hostel residents ──────────────────────────────────────────────
        if ($this->needs($window, ['hostel','boarding','dorm'], ['student','who','name','list','resident','they'])) {
            try {
                $rows = DB::table('hostel_allotments as ha')
                    ->join('users as u', 'u.id', '=', 'ha.student_id')
                    ->leftJoin('hostel_rooms as hr', 'hr.id', '=', 'ha.hostel_room_id')
                    ->leftJoin('hostels as h', 'h.id', '=', 'hr.hostel_id')
                    ->where('ha.tenant_id', $tid)
                    ->where('ha.status', 'Active')
                    ->select('u.name', 'hr.room_no', 'h.name as hostel_name')
                    ->orderBy('h.name')
                    ->orderBy('u.name')
                    ->limit(100)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" .
                        ($r->hostel_name ? " — {$r->hostel_name}" : '') .
                        ($r->room_no     ? ", Room {$r->room_no}" : '')
                    )->implode("\n");
                    $parts[] = "HOSTEL RESIDENTS ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 13. Transport students ────────────────────────────────────────────
        if ($this->needs($window, ['bus','transport','route'], ['student','who','name','list','they','use'])) {
            try {
                $rows = DB::table('bus_allotments as ba')
                    ->join('users as u', 'u.id', '=', 'ba.student_id')
                    ->leftJoin('bus_routes as br', 'br.id', '=', 'ba.bus_route_id')
                    ->where('ba.tenant_id', $tid)
                    ->where('ba.status', 1)
                    ->select('u.name', 'br.route_name')
                    ->orderBy('br.route_name')
                    ->orderBy('u.name')
                    ->limit(100)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name}" . ($r->route_name ? " — Route: {$r->route_name}" : '')
                    )->implode("\n");
                    $parts[] = "TRANSPORT STUDENTS ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 14. Pending staff leaves ──────────────────────────────────────────
        if ($this->needs($window, ['leave'], ['staff','teacher','who','pending','applied','name','list'])
            || $this->needsAny($window, ['who applied leave','leave application','leave request'])
        ) {
            try {
                $rows = DB::table('staff_leave_applications as sla')
                    ->join('users as u', 'u.id', '=', 'sla.user_id')
                    ->where('sla.tenant_id', $tid)
                    ->where('sla.status', 'pending')
                    ->select('u.name', 'sla.from_date', 'sla.to_date', 'sla.reason')
                    ->orderBy('sla.from_date')
                    ->limit(30)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name} — {$r->from_date} to {$r->to_date}"
                        . ($r->reason ? " ({$r->reason})" : '')
                    )->implode("\n");
                    $parts[] = "PENDING LEAVE APPLICATIONS ({$rows->count()}):\n{$list}";
                } else {
                    $parts[] = "PENDING LEAVE APPLICATIONS: No pending leave applications.";
                }
            } catch (\Throwable) {}
        }

        // ── 15. Upcoming exams ────────────────────────────────────────────────
        if ($this->needs($window, ['exam'], ['name','list','upcoming','schedule','when','what','which'])) {
            try {
                $rows = DB::table('exams')
                    ->where('tenant_id', $tid)
                    ->where('start_date', '>=', $today)
                    ->orderBy('start_date')
                    ->limit(20)
                    ->get(['name', 'start_date', 'end_date']);

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name} — " .
                        \Carbon\Carbon::parse($r->start_date)->format('d M Y') .
                        ($r->end_date && $r->end_date !== $r->start_date
                            ? ' to ' . \Carbon\Carbon::parse($r->end_date)->format('d M Y')
                            : '')
                    )->implode("\n");
                    $parts[] = "UPCOMING EXAMS ({$rows->count()}):\n{$list}";
                } else {
                    $parts[] = "UPCOMING EXAMS: No exams scheduled in the coming days.";
                }
            } catch (\Throwable) {}
        }

        // ── 16. Upcoming events ───────────────────────────────────────────────
        if ($this->needs($window, ['event'], ['name','list','upcoming','what','which','they'])) {
            try {
                $rows = DB::table('events')
                    ->where('tenant_id', $tid)
                    ->where('start_date', '>=', $today)
                    ->orderBy('start_date')
                    ->limit(20)
                    ->get(['title', 'start_date']);

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->title} — " .
                        \Carbon\Carbon::parse($r->start_date)->format('d M Y')
                    )->implode("\n");
                    $parts[] = "UPCOMING EVENTS ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 17. Recent notices ────────────────────────────────────────────────
        if ($this->needs($window, ['notice','announcement'], ['list','what','show','recent','all','they'])) {
            try {
                $rows = DB::table('notice_boards')
                    ->where('tenant_id', $tid)
                    ->where('status', 1)
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get(['title', 'created_at']);

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->title} (" .
                        \Carbon\Carbon::parse($r->created_at)->format('d M') . ")"
                    )->implode("\n");
                    $parts[] = "RECENT NOTICES ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 18. Exam marks / results for a specific exam ─────────────────────
        if ($this->needsAny($window, ['marks of','result of','score of','marks for','result for','who got','top student','topper','highest marks','lowest marks','failed'])) {
            try {
                $rows = DB::table('mark_registers as mr')
                    ->join('users as u', 'u.id', '=', 'mr.student_id')
                    ->leftJoin('exams as e', 'e.id', '=', 'mr.exam_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'mr.class_id')
                    ->where('mr.tenant_id', $tid)
                    ->select('u.name', 'e.name as exam_name', 'c.name as class_name',
                             'mr.obtained_marks', 'mr.full_marks', 'mr.grade')
                    ->orderByDesc('mr.obtained_marks')
                    ->limit(50)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(function ($r, $i) {
                        $pct = $r->full_marks > 0 ? round($r->obtained_marks / $r->full_marks * 100) : 0;
                        return ($i+1).". {$r->name}" .
                            ($r->class_name ? " ({$r->class_name})" : '') .
                            " — {$r->obtained_marks}/{$r->full_marks} ({$pct}%)" .
                            ($r->grade ? " Grade: {$r->grade}" : '') .
                            ($r->exam_name ? " [{$r->exam_name}]" : '');
                    })->implode("\n");
                    $parts[] = "EXAM RESULTS (top 50 by marks):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 19. Homework / assignment details ─────────────────────────────────
        if ($this->needsAny($window, ['homework due','assignment due','pending homework','pending assignment','submission today','submission tomorrow','due today','due tomorrow'])) {
            try {
                $tomorrow = now()->addDay()->toDateString();
                $rows = DB::table('homeworks as h')
                    ->leftJoin('classes as c', 'c.id', '=', 'h.class_id')
                    ->where('h.tenant_id', $tid)
                    ->whereBetween('h.submission_date', [$today, $tomorrow])
                    ->select('h.title', 'h.submission_date', 'c.name as class_name', 'h.subject')
                    ->orderBy('h.submission_date')
                    ->limit(30)
                    ->get();

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->title}" .
                        ($r->class_name ? " ({$r->class_name})" : '') .
                        ($r->subject ? " — {$r->subject}" : '') .
                        " — Due: {$r->submission_date}"
                    )->implode("\n");
                    $parts[] = "HOMEWORK/ASSIGNMENTS DUE TODAY OR TOMORROW ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        // ── 20. Inventory low/out-of-stock items ──────────────────────────────
        if ($this->needsAny($window, ['low stock','out of stock','inventory item','which item','item list','product list','stock'])) {
            try {
                $rows = DB::table('inventory_products')
                    ->where('tenant_id', $tid)
                    ->where('quantity', '<=', 10)
                    ->orderBy('quantity')
                    ->limit(50)
                    ->get(['name', 'quantity', 'unit']);

                if ($rows->isNotEmpty()) {
                    $list = $rows->values()->map(fn($r, $i) =>
                        ($i+1).". {$r->name} — " . $r->quantity .
                        ($r->unit ? " {$r->unit}" : '') .
                        ($r->quantity <= 0 ? ' (OUT OF STOCK)' : ($r->quantity <= 5 ? ' (LOW STOCK)' : ''))
                    )->implode("\n");
                    $parts[] = "INVENTORY LOW/OUT-OF-STOCK ITEMS ({$rows->count()}):\n{$list}";
                }
            } catch (\Throwable) {}
        }

        return $parts ? implode("\n\n", $parts) : null;
    }

    /**
     * True when $window contains at least one word from $subjects
     * AND at least one word from $triggers.
     */
    private function needs(string $window, array $subjects, array $triggers): bool
    {
        $hasSubject = false;
        foreach ($subjects as $s) {
            if (str_contains($window, $s)) { $hasSubject = true; break; }
        }
        if (! $hasSubject) return false;

        foreach ($triggers as $t) {
            if (str_contains($window, $t)) return true;
        }
        return false;
    }

    /**
     * True when $window contains ANY of the given multi-word phrases.
     * Use this for specific natural-language patterns that need exact matching.
     */
    private function needsAny(string $window, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($window, $phrase)) return true;
        }
        return false;
    }
}
