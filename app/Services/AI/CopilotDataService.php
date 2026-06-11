<?php

namespace App\Services\AI;

use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The Copilot's eyes — every read query the AI assistant can make.
 *
 * Two layers:
 *   snapshot()       — cheap aggregate counts across EVERY module, cached 60s.
 *                      Goes into the system prompt on every message.
 *   detailContext()  — keyword-triggered record-level lookups (names, lists,
 *                      profiles) injected only when the question needs them.
 *
 * Rules:
 *  - Every query carries an explicit tenant_id filter. DB::table() bypasses
 *    Eloquent global scopes, so this is the isolation boundary — never drop it.
 *  - Every block is wrapped in try/catch: a missing optional module must
 *    degrade to "no data", never break the chat.
 *  - Column names in here are verified against the real schema. If you add a
 *    query, add an assertion to tests/Feature/Ai/CopilotDataServiceTest.php —
 *    that test exists precisely because silent schema drift once killed half
 *    of these lookups.
 */
class CopilotDataService
{
    private string $tid;
    private string $today;
    private string $month;
    private string $currency;

    public function __construct()
    {
        $this->tid      = (string) tenant('id');
        $this->today    = now()->toDateString();
        $this->month    = now()->format('Y-m');
        $this->currency = SiteSetting::get('currency', 'NPR');
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  SNAPSHOT — aggregate numbers for the system prompt
    // ═══════════════════════════════════════════════════════════════════════

    public function snapshot(): array
    {
        return Cache::remember("copilot_ctx_{$this->tid}", 60, fn () => $this->buildSnapshot());
    }

    public function buildSnapshot(): array
    {
        $tid = $this->tid;

        $ctx = [
            'school_name' => SiteSetting::get('school_name', 'the school'),
            'today'       => now()->format('d M Y'),
            'currency'    => $this->currency,
        ];

        // ── People ────────────────────────────────────────────────────────────
        try {
            $ctx['total_students'] = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)->where('is_delete', 0)->count();
            $ctx['total_staff']    = DB::table('users')->where('tenant_id', $tid)->where('user_type', 2)->where('is_delete', 0)->count();
            $ctx['total_parents']  = DB::table('users')->where('tenant_id', $tid)->where('user_type', 4)->where('is_delete', 0)->count();
            $ctx['new_students_month'] = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)
                ->where('is_delete', 0)->where('created_at', '>=', now()->startOfMonth())->count();
        } catch (\Throwable) { $ctx['total_students'] = $ctx['total_staff'] = null; }

        // ── Classes (student counts come straight from users.class_id) ───────
        try {
            $classRows = DB::table('classes as c')
                ->where('c.tenant_id', $tid)->where('c.is_delete', 0)
                ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')
                ->select('c.id', 'c.name')->get();

            $secCounts = DB::table('class_sections')->where('tenant_id', $tid)->where('is_delete', 0)
                ->selectRaw('class_id, COUNT(*) as n')->groupBy('class_id')->pluck('n', 'class_id');
            $stuCounts = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)->where('is_delete', 0)
                ->selectRaw('class_id, COUNT(*) as n')->groupBy('class_id')->pluck('n', 'class_id');

            $ctx['total_classes'] = $classRows->count();
            $ctx['class_list']    = $classRows->map(function ($cls) use ($secCounts, $stuCounts) {
                $secs = (int) ($secCounts[$cls->id] ?? 0);
                $stus = (int) ($stuCounts[$cls->id] ?? 0);
                return "{$cls->name} ({$secs} " . ($secs === 1 ? 'section' : 'sections') . ", {$stus} " . ($stus === 1 ? 'student' : 'students') . ")";
            })->all();
            $ctx['total_sections'] = DB::table('class_sections')->where('tenant_id', $tid)->where('is_delete', 0)->count();
        } catch (\Throwable) { $ctx['total_classes'] = null; $ctx['class_list'] = []; }

        // ── Attendance today ──────────────────────────────────────────────────
        try {
            $att = DB::table('student_attendances')->where('tenant_id', $tid)->where('attendance_date', $this->today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present, SUM(attendance_type=2) AS absent')->first();
            $ctx['att_total']   = (int) ($att->total ?? 0);
            $ctx['att_present'] = (int) ($att->present ?? 0);
            $ctx['att_absent']  = (int) ($att->absent ?? 0);
            $ctx['att_rate']    = $ctx['att_total'] > 0 ? round($ctx['att_present'] / $ctx['att_total'] * 100, 1) : null;
        } catch (\Throwable) { $ctx['att_rate'] = null; }

        try {
            $tAtt = DB::table('teacher_attendances')->where('tenant_id', $tid)->where('attendance_date', $this->today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present')->first();
            $ctx['teacher_att_total']   = (int) ($tAtt->total ?? 0);
            $ctx['teacher_att_present'] = (int) ($tAtt->present ?? 0);
        } catch (\Throwable) { $ctx['teacher_att_total'] = null; }

        // ── Fees ──────────────────────────────────────────────────────────────
        try {
            $outstanding = DB::table('student_fees')->where('tenant_id', $tid)->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) AS amt, COUNT(*) AS cnt')->first();
            $ctx['outstanding_fees']  = round((float) ($outstanding->amt ?? 0), 2);
            $ctx['outstanding_count'] = (int) ($outstanding->cnt ?? 0);
            $ctx['overdue_count'] = DB::table('student_fees')->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('due_date', '<', $this->today)->whereIn('status', ['pending', 'partial'])->count();
            $ctx['fees_collected_today'] = round((float) DB::table('fee_payments')->where('tenant_id', $tid)
                ->whereDate('payment_date', $this->today)->sum('amount'), 2);
            $ctx['fees_collected_month'] = round((float) DB::table('fee_payments')->where('tenant_id', $tid)
                ->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), $this->today])->sum('amount'), 2);
        } catch (\Throwable) { $ctx['outstanding_fees'] = $ctx['overdue_count'] = null; }

        // ── Library ───────────────────────────────────────────────────────────
        try {
            $ctx['library_total_books'] = DB::table('books')->where('tenant_id', $tid)->where('is_delete', 0)->count();
            $ctx['library_issued']      = DB::table('book_issues')->where('tenant_id', $tid)->where('is_delete', 0)
                ->whereIn('status', ['issued', 'overdue'])->count();
            $ctx['library_available']   = max(0, $ctx['library_total_books'] - $ctx['library_issued']);
            $ctx['library_overdue']     = DB::table('book_issues')->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('status', 'issued')->where('due_date', '<', $this->today)->count()
                + DB::table('book_issues')->where('tenant_id', $tid)->where('is_delete', 0)->where('status', 'overdue')->count();
        } catch (\Throwable) { $ctx['library_total_books'] = null; }

        // ── Hostel ────────────────────────────────────────────────────────────
        try {
            $ctx['hostel_total_rooms']    = DB::table('hostel_rooms')->where('tenant_id', $tid)->count();
            $ctx['hostel_total_capacity'] = (int) DB::table('hostel_rooms')->where('tenant_id', $tid)->sum('capacity');
            $ctx['hostel_students']       = DB::table('hostel_allotments')->where('tenant_id', $tid)->where('status', 'Active')->count();
            $ctx['hostel_available_beds'] = max(0, $ctx['hostel_total_capacity'] - $ctx['hostel_students']);
        } catch (\Throwable) { $ctx['hostel_total_rooms'] = null; }

        // ── Transport (allotment status is the lowercase string 'active') ────
        try {
            $ctx['transport_buses']    = DB::table('buses')->where('tenant_id', $tid)->count();
            $ctx['transport_routes']   = DB::table('bus_routes')->where('tenant_id', $tid)->count();
            $ctx['transport_students'] = DB::table('bus_allotments')->where('tenant_id', $tid)->where('status', 1)->count();
        } catch (\Throwable) { $ctx['transport_buses'] = null; }

        // ── Exams ─────────────────────────────────────────────────────────────
        try {
            $ctx['upcoming_exams'] = DB::table('exams')->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('start_date', '>=', $this->today)
                ->where('start_date', '<=', now()->addDays(30)->toDateString())->count();
            $nextExam = DB::table('exams')->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('start_date', '>=', $this->today)->orderBy('start_date')->first(['name', 'start_date']);
            $ctx['next_exam_name'] = $nextExam?->name;
            $ctx['next_exam_date'] = $nextExam?->start_date ? Carbon::parse($nextExam->start_date)->format('d M Y') : null;
        } catch (\Throwable) { $ctx['upcoming_exams'] = null; }

        // ── Health ────────────────────────────────────────────────────────────
        try {
            $ctx['health_visits_month']    = DB::table('clinic_visits')->where('tenant_id', $tid)
                ->whereRaw("DATE_FORMAT(visit_date,'%Y-%m') = ?", [$this->month])->count();
            $ctx['health_student_records'] = DB::table('student_health_records')->where('tenant_id', $tid)->count();
        } catch (\Throwable) { $ctx['health_visits_month'] = null; }

        // ── Staff leaves (columns: employee_id, start_date, end_date) ────────
        try {
            $ctx['leaves_pending'] = DB::table('staff_leave_applications')->where('tenant_id', $tid)
                ->where('status', 'pending')->count();
            $ctx['leaves_on_leave_today'] = DB::table('staff_leave_applications')->where('tenant_id', $tid)
                ->where('status', 'approved')
                ->where('start_date', '<=', $this->today)->where('end_date', '>=', $this->today)->count();
        } catch (\Throwable) { $ctx['leaves_pending'] = null; }

        // ── Notices (no status column — is_delete + notice_date) ─────────────
        try {
            $ctx['active_notices'] = DB::table('notice_boards')->where('tenant_id', $tid)->where('is_delete', 0)->count();
            $ctx['latest_notice']  = DB::table('notice_boards')->where('tenant_id', $tid)->where('is_delete', 0)
                ->orderByDesc('notice_date')->value('title');
        } catch (\Throwable) { $ctx['active_notices'] = null; }

        // ── Admission enquiries (status default is 'open') ────────────────────
        try {
            $ctx['enquiries_pending'] = DB::table('reception_admission_enquiries')->where('tenant_id', $tid)
                ->whereNull('deleted_at')->whereNotIn('status', ['converted', 'closed', 'rejected'])->count();
            $ctx['enquiries_month'] = DB::table('reception_admission_enquiries')->where('tenant_id', $tid)
                ->whereNull('deleted_at')->whereRaw("DATE_FORMAT(created_at,'%Y-%m') = ?", [$this->month])->count();
        } catch (\Throwable) { $ctx['enquiries_pending'] = null; }

        // ── Inventory (stock_qty + per-product reorder_level) ────────────────
        try {
            $ctx['inventory_products']  = DB::table('inventory_products')->where('tenant_id', $tid)->count();
            $ctx['inventory_low_stock'] = DB::table('inventory_products')->where('tenant_id', $tid)
                ->whereColumn('stock_qty', '<=', 'reorder_level')->where('stock_qty', '>', 0)->count();
            $ctx['inventory_out_stock'] = DB::table('inventory_products')->where('tenant_id', $tid)
                ->where('stock_qty', '<=', 0)->count();
        } catch (\Throwable) { $ctx['inventory_products'] = null; }

        // ── Events ────────────────────────────────────────────────────────────
        try {
            $ctx['events_upcoming'] = DB::table('events')->where('tenant_id', $tid)
                ->where('start_date', '>=', $this->today)
                ->where('start_date', '<=', now()->addDays(30)->toDateString())->count();
            $nextEvent = DB::table('events')->where('tenant_id', $tid)
                ->where('start_date', '>=', $this->today)->orderBy('start_date')->first(['title', 'start_date']);
            $ctx['next_event_title'] = $nextEvent?->title;
            $ctx['next_event_date']  = $nextEvent?->start_date ? Carbon::parse($nextEvent->start_date)->format('d M Y') : null;
        } catch (\Throwable) { $ctx['events_upcoming'] = null; }

        // ── Homework ──────────────────────────────────────────────────────────
        try {
            $ctx['homework_pending_submissions'] = DB::table('homeworks')->where('tenant_id', $tid)
                ->where('is_delete', 0)->where('submission_date', '>=', $this->today)->count();
        } catch (\Throwable) { $ctx['homework_pending_submissions'] = null; }

        // ── Payroll (staff_payslips) ──────────────────────────────────────────
        try {
            $m = now()->month; $y = now()->year;
            $ctx['payroll_paid_month'] = round((float) DB::table('staff_payslips')->where('tenant_id', $tid)
                ->where('salary_year', $y)->where('salary_month', $m)->where('status', 'paid')->sum('net_salary'), 2);
            $ctx['payroll_paid_count'] = DB::table('staff_payslips')->where('tenant_id', $tid)
                ->where('salary_year', $y)->where('salary_month', $m)->where('status', 'paid')->count();
            $ctx['payroll_pending_count'] = DB::table('staff_payslips')->where('tenant_id', $tid)
                ->where('salary_year', $y)->where('salary_month', $m)->where('status', '!=', 'paid')->count();
        } catch (\Throwable) { $ctx['payroll_paid_month'] = null; }

        // ── Office finance (office_transactions: credit = in, debit = out) ───
        try {
            $monthStart = now()->startOfMonth()->toDateString();
            $fin = DB::table('office_transactions')->where('tenant_id', $tid)
                ->whereBetween('transaction_date', [$monthStart, $this->today])
                ->selectRaw('COALESCE(SUM(credit),0) AS income, COALESCE(SUM(debit),0) AS expense')->first();
            $ctx['finance_income_month']  = round((float) ($fin->income ?? 0), 2);
            $ctx['finance_expense_month'] = round((float) ($fin->expense ?? 0), 2);
        } catch (\Throwable) { $ctx['finance_income_month'] = null; }

        // ── Visitors today ────────────────────────────────────────────────────
        try {
            $ctx['visitors_today'] = DB::table('reception_visitor_logs')->where('tenant_id', $tid)
                ->whereNull('deleted_at')->whereDate('visit_date', $this->today)->count();
        } catch (\Throwable) { $ctx['visitors_today'] = null; }

        // ── Birthdays today ───────────────────────────────────────────────────
        try {
            $ctx['birthdays_today'] = DB::table('users')->where('tenant_id', $tid)->where('is_delete', 0)
                ->whereIn('user_type', [2, 3])
                ->whereRaw("DATE_FORMAT(date_of_birth,'%m-%d') = ?", [now()->format('m-d')])->count();
        } catch (\Throwable) { $ctx['birthdays_today'] = null; }

        return $ctx;
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  DETAIL CONTEXT — record-level lookups triggered by the question
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * @param string $userMsg  the current question
     * @param array  $history  prior turns [['role'=>…, 'content'=>…], …]
     */
    public function detailContext(string $userMsg, array $history = []): ?string
    {
        $tid   = $this->tid;
        $today = $this->today;

        $window = strtolower($userMsg);
        foreach (array_slice($history, -4) as $turn) {
            $window .= ' ' . strtolower($turn['content'] ?? '');
        }

        $parts = [];

        // ── 1. Frequently / chronically absent + lowest attendance ────────────
        $isHistoricalAbsence = $this->needsAny($window, [
            'frequently absent', 'often absent', 'always absent', 'regularly absent',
            'chronic absent', 'most absent', 'highest absent', 'who is absent most',
            'low attendance', 'poor attendance', 'attendance percentage',
            'attendance rate', 'attendance %', 'below 75', 'below 80',
            'less attendance', 'minimum attendance', 'attendance problem',
        ]);

        if ($isHistoricalAbsence) {
            try {
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_type', 2)
                    ->where('sa.attendance_date', '>=', now()->subDays(30)->toDateString())
                    ->select('u.name', 'c.name as class_name', DB::raw('COUNT(*) as absence_count'))
                    ->groupBy('u.id', 'u.name', 'c.name')
                    ->having('absence_count', '>=', 3)
                    ->orderByDesc('absence_count')
                    ->limit(50)->get();

                $parts[] = $rows->isNotEmpty()
                    ? "FREQUENTLY ABSENT STUDENTS (3+ absences in last 30 days, {$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '') . " — absent {$r->absence_count} times in last 30 days")->implode("\n")
                    : "FREQUENTLY ABSENT STUDENTS: No student has been absent 3 or more times in the last 30 days.";
            } catch (\Throwable) {}

            try {
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('sa.tenant_id', $tid)
                    ->where('sa.attendance_date', '>=', now()->startOfMonth()->toDateString())
                    ->select('u.name', 'c.name as class_name',
                        DB::raw('COUNT(*) as total_days'), DB::raw('SUM(sa.attendance_type = 1) as present_days'))
                    ->groupBy('u.id', 'u.name', 'c.name')
                    ->having('total_days', '>=', 3)
                    ->orderByRaw('(SUM(sa.attendance_type = 1) / COUNT(*)) ASC')
                    ->limit(20)->get();

                if ($rows->isNotEmpty()) {
                    $parts[] = "LOWEST ATTENDANCE RATES THIS MONTH (bottom {$rows->count()}):\n"
                        . $rows->values()->map(function ($r, $i) {
                            $pct = $r->total_days > 0 ? round($r->present_days / $r->total_days * 100) : 0;
                            return ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '') . " — {$pct}% ({$r->present_days}/{$r->total_days} days)";
                        })->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 2. Absent students today ───────────────────────────────────────────
        if (str_contains($window, 'absent') && ! $isHistoricalAbsence) {
            try {
                $rows = DB::table('student_attendances as sa')
                    ->join('users as u', 'u.id', '=', 'sa.student_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('sa.tenant_id', $tid)->where('sa.attendance_date', $today)->where('sa.attendance_type', 2)
                    ->select('u.name', 'c.name as class_name')->orderBy('c.name')->orderBy('u.name')->get();

                $parts[] = $rows->isNotEmpty()
                    ? "ABSENT STUDENTS TODAY — {$today} ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : ''))->implode("\n")
                    : "ABSENT STUDENTS TODAY ({$today}): None recorded yet. Attendance may not have been taken.";
            } catch (\Throwable) {}
        }

        // ── 3. Class-wise attendance breakdown today ───────────────────────────
        $isClassAttendance = $this->needsAny($window, [
            'class attendance', 'attendance by class', 'class wise attendance',
            'per class', 'each class', 'classes had attendance', 'classes did attendance',
            'class did attendance', 'how many class', 'which class', 'classwise',
            'attendance class', 'attendance for class',
        ]);

        if ($isClassAttendance) {
            try {
                $classRows = DB::table('student_attendances as sa')
                    ->join('classes as c', 'c.id', '=', 'sa.class_id')
                    ->where('sa.tenant_id', $tid)->where('sa.attendance_date', $today)
                    ->select('c.name as class_name', DB::raw('COUNT(*) as total'),
                        DB::raw('SUM(sa.attendance_type = 1) as present'),
                        DB::raw('SUM(sa.attendance_type = 2) as absent'),
                        DB::raw('SUM(sa.attendance_type = 3) as late'))
                    ->groupBy('sa.class_id', 'c.name')
                    ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')->get();

                $parts[] = $classRows->isNotEmpty()
                    ? "CLASS ATTENDANCE BREAKDOWN TODAY — {$today} ({$classRows->count()} classes):\n"
                        . $classRows->values()->map(function ($r, $i) {
                            $rate = $r->total > 0 ? round($r->present / $r->total * 100) : 0;
                            return ($i + 1) . ". {$r->class_name}: {$r->present} present, {$r->absent} absent" . ($r->late > 0 ? ", {$r->late} late" : '') . " ({$rate}%) — {$r->total} recorded";
                        })->implode("\n")
                    : "CLASS ATTENDANCE BREAKDOWN TODAY ({$today}): No attendance recorded for any class yet.";
            } catch (\Throwable) {}
        }

        // ── 4. Staff / teacher names ──────────────────────────────────────────
        if ($this->needs($window, ['staff', 'teacher'], ['name', 'list', 'who', 'they', 'their', 'show', 'all'])) {
            try {
                $rows = DB::table('users')->where('tenant_id', $tid)->where('user_type', 2)->where('is_delete', 0)
                    ->select('name')->orderBy('name')->limit(100)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "STAFF / TEACHER NAMES ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}")->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 5. Absent teachers today ──────────────────────────────────────────
        if ($this->needsAny($window, ['teacher absent', 'absent teacher', 'staff absent', 'which teacher is absent', 'teacher not present'])) {
            try {
                $rows = DB::table('teacher_attendances as ta')
                    ->join('users as u', 'u.id', '=', 'ta.teacher_id')
                    ->where('ta.tenant_id', $tid)->where('ta.attendance_date', $today)->where('ta.attendance_type', 2)
                    ->select('u.name')->orderBy('u.name')->get();

                $parts[] = $rows->isNotEmpty()
                    ? "ABSENT TEACHERS TODAY ({$rows->count()}):\n" . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}")->implode("\n")
                    : "ABSENT TEACHERS TODAY: All teachers are present (or attendance not yet recorded).";
            } catch (\Throwable) {}
        }

        // ── 6. Student list (class via users.class_id) ────────────────────────
        $isStudentList = $this->needs($window, ['student'], ['name', 'list', 'all', 'who', 'they', 'their', 'show'])
            && ! str_contains($window, 'absent') && ! str_contains($window, 'fee')
            && ! str_contains($window, 'overdue') && ! str_contains($window, 'attendance');

        if ($isStudentList) {
            try {
                $rows = DB::table('users as u')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('u.tenant_id', $tid)->where('u.user_type', 3)->where('u.is_delete', 0)
                    ->select('u.name', 'c.name as class_name')
                    ->orderBy('c.name')->orderBy('u.name')->limit(150)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "STUDENT LIST ({$rows->count()} shown):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : ''))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 7. Students in a specific class ───────────────────────────────────
        if (preg_match('/(?:class|grade|std|standard)\s*(\d+[a-z]?)/i', $userMsg, $m)) {
            try {
                $cls = DB::table('classes')->where('tenant_id', $tid)->where('is_delete', 0)
                    ->where(fn ($q) => $q->where('name', $m[1])->orWhere('name', 'like', "%{$m[1]}%"))
                    ->first(['id', 'name']);

                if ($cls) {
                    $students = DB::table('users')
                        ->where('tenant_id', $tid)->where('user_type', 3)->where('is_delete', 0)
                        ->where('class_id', $cls->id)
                        ->select('name', 'roll_number')->orderBy('roll_number')->orderBy('name')->get();
                    if ($students->isNotEmpty()) {
                        $parts[] = "STUDENTS IN CLASS {$cls->name} ({$students->count()}):\n"
                            . $students->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->roll_number ? " (Roll: {$r->roll_number})" : ''))->implode("\n");
                    }
                }
            } catch (\Throwable) {}
        }

        // ── 8. Class/section breakdown ────────────────────────────────────────
        if ($this->needs($window, ['class', 'section'], ['list', 'name', 'what', 'which', 'many', 'tell', 'show', 'detail', 'breakdown', 'all', 'they']) && ! $isClassAttendance) {
            try {
                $classRows = DB::table('classes as c')->where('c.tenant_id', $tid)->where('c.is_delete', 0)
                    ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')->select('c.id', 'c.name')->get();

                if ($classRows->isNotEmpty()) {
                    $secs = DB::table('class_sections')->where('tenant_id', $tid)->where('is_delete', 0)
                        ->select('id', 'class_id', 'name')->orderBy('name')->get()->groupBy('class_id');
                    $stuBySection = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)->where('is_delete', 0)
                        ->selectRaw('class_id, section_id, COUNT(*) as n')->groupBy('class_id', 'section_id')->get();

                    $details = $classRows->map(function ($cls) use ($secs, $stuBySection) {
                        $clsSecs = $secs[$cls->id] ?? collect();
                        if ($clsSecs->isEmpty()) {
                            $n = $stuBySection->where('class_id', $cls->id)->sum('n');
                            return "  {$cls->name}: {$n} student" . ($n == 1 ? '' : 's') . " (no sections)";
                        }
                        $secLines = $clsSecs->map(function ($sec) use ($stuBySection, $cls) {
                            $n = $stuBySection->where('class_id', $cls->id)->where('section_id', $sec->id)->sum('n');
                            return "    Section {$sec->name}: {$n} student" . ($n == 1 ? '' : 's');
                        })->implode("\n");
                        return "  {$cls->name} ({$clsSecs->count()} sections):\n{$secLines}";
                    })->implode("\n");

                    $parts[] = "CLASS BREAKDOWN ({$classRows->count()} classes):\n{$details}";
                }
            } catch (\Throwable) {}
        }

        // ── 9. Students with overdue fees ─────────────────────────────────────
        if ($this->needs($window, ['fee', 'overdue', 'unpaid', 'pending', 'due', 'defaulter'], ['student', 'who', 'name', 'list', 'they'])) {
            try {
                $rows = DB::table('student_fees as sf')
                    ->join('users as u', 'u.id', '=', 'sf.student_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('sf.tenant_id', $tid)->where('sf.is_delete', 0)
                    ->where('sf.due_date', '<', $today)->whereIn('sf.status', ['pending', 'partial'])
                    ->select('u.name', 'c.name as class_name', DB::raw('SUM(sf.final_amount - COALESCE(sf.paid_amount,0)) as balance'))
                    ->groupBy('u.id', 'u.name', 'c.name')->orderByDesc('balance')->limit(50)->get();

                if ($rows->isNotEmpty()) {
                    $parts[] = "STUDENTS WITH OVERDUE FEES ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '') . " — {$this->currency} " . number_format($r->balance, 2) . " overdue")->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 10. Today's fee payments (fee_payments → student_fees → users) ───
        if ($this->needsAny($window, ['collected today', 'paid today', 'payment today', 'today payment', 'today fee', 'fee today', 'today collection'])) {
            try {
                $rows = DB::table('fee_payments as fp')
                    ->join('student_fees as sf', 'sf.id', '=', 'fp.student_fee_id')
                    ->join('users as u', 'u.id', '=', 'sf.student_id')
                    ->where('fp.tenant_id', $tid)->whereDate('fp.payment_date', $today)
                    ->select('u.name', 'fp.amount', 'fp.payment_method')
                    ->orderByDesc('fp.amount')->limit(50)->get();

                if ($rows->isNotEmpty()) {
                    $total = $rows->sum('amount');
                    $parts[] = "FEE PAYMENTS TODAY — {$today} ({$rows->count()} payments, total {$this->currency} " . number_format($total, 2) . "):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name} — {$this->currency} " . number_format($r->amount, 2) . ($r->payment_method ? " ({$r->payment_method})" : ''))->implode("\n");
                } else {
                    $parts[] = "FEE PAYMENTS TODAY ({$today}): No fee payments recorded yet.";
                }
            } catch (\Throwable) {}
        }

        // ── 11. Book catalog ──────────────────────────────────────────────────
        if ($this->needs($window, ['book'], ['title', 'name', 'list', 'what', 'which', 'they', 'show', 'available', 'issued'])) {
            try {
                $rows = DB::table('books')->where('tenant_id', $tid)->where('is_delete', 0)
                    ->select('title', 'author', 'quantity', 'available')->orderBy('title')->limit(100)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "LIBRARY BOOK CATALOG ({$rows->count()} titles):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->title}" . ($r->author ? " by {$r->author}" : '') . " — Available: {$r->available}/{$r->quantity}")->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 12. Hostel residents ──────────────────────────────────────────────
        if ($this->needs($window, ['hostel', 'boarding', 'dorm'], ['student', 'who', 'name', 'list', 'resident', 'they'])) {
            try {
                $rows = DB::table('hostel_allotments as ha')
                    ->join('users as u', 'u.id', '=', 'ha.student_id')
                    ->leftJoin('hostel_rooms as hr', 'hr.id', '=', 'ha.hostel_room_id')
                    ->leftJoin('hostels as h', 'h.id', '=', 'ha.hostel_id')
                    ->where('ha.tenant_id', $tid)->where('ha.status', 'Active')
                    ->select('u.name', 'hr.room_no', 'h.name as hostel_name')
                    ->orderBy('h.name')->orderBy('u.name')->limit(100)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "HOSTEL RESIDENTS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->hostel_name ? " — {$r->hostel_name}" : '') . ($r->room_no ? ", Room {$r->room_no}" : ''))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 13. Transport students (status = 'active') ────────────────────────
        if ($this->needs($window, ['bus', 'transport', 'route'], ['student', 'who', 'name', 'list', 'they', 'use'])) {
            try {
                $rows = DB::table('bus_allotments as ba')
                    ->join('users as u', 'u.id', '=', 'ba.student_id')
                    ->leftJoin('bus_routes as br', 'br.id', '=', 'ba.bus_route_id')
                    ->where('ba.tenant_id', $tid)->where('ba.status', 1)
                    ->select('u.name', 'br.route_name')
                    ->orderBy('br.route_name')->orderBy('u.name')->limit(100)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "TRANSPORT STUDENTS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->route_name ? " — Route: {$r->route_name}" : ''))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 14. Pending staff leaves (employee_id / start_date / end_date) ───
        if ($this->needs($window, ['leave'], ['staff', 'teacher', 'who', 'pending', 'applied', 'name', 'list'])
            || $this->needsAny($window, ['who applied leave', 'leave application', 'leave request'])) {
            try {
                $rows = DB::table('staff_leave_applications as sla')
                    ->join('users as u', 'u.id', '=', 'sla.employee_id')
                    ->where('sla.tenant_id', $tid)->where('sla.status', 'pending')
                    ->select('u.name', 'sla.start_date', 'sla.end_date', 'sla.reason')
                    ->orderBy('sla.start_date')->limit(30)->get();

                $parts[] = $rows->isNotEmpty()
                    ? "PENDING LEAVE APPLICATIONS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name} — {$r->start_date} to {$r->end_date}" . ($r->reason ? " ({$r->reason})" : ''))->implode("\n")
                    : "PENDING LEAVE APPLICATIONS: No pending leave applications.";
            } catch (\Throwable) {}
        }

        // ── 15. Upcoming exams ────────────────────────────────────────────────
        if ($this->needs($window, ['exam'], ['name', 'list', 'upcoming', 'schedule', 'when', 'what', 'which'])) {
            try {
                $rows = DB::table('exams')->where('tenant_id', $tid)->where('is_delete', 0)
                    ->where('start_date', '>=', $today)->orderBy('start_date')->limit(20)
                    ->get(['name', 'start_date', 'end_date']);

                $parts[] = $rows->isNotEmpty()
                    ? "UPCOMING EXAMS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name} — " . Carbon::parse($r->start_date)->format('d M Y')
                            . ($r->end_date && $r->end_date !== $r->start_date ? ' to ' . Carbon::parse($r->end_date)->format('d M Y') : ''))->implode("\n")
                    : "UPCOMING EXAMS: No exams scheduled in the coming days.";
            } catch (\Throwable) {}
        }

        // ── 16. Upcoming events ───────────────────────────────────────────────
        if ($this->needs($window, ['event'], ['name', 'list', 'upcoming', 'what', 'which', 'they'])) {
            try {
                $rows = DB::table('events')->where('tenant_id', $tid)
                    ->where('start_date', '>=', $today)->orderBy('start_date')->limit(20)->get(['title', 'start_date']);
                if ($rows->isNotEmpty()) {
                    $parts[] = "UPCOMING EVENTS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->title} — " . Carbon::parse($r->start_date)->format('d M Y'))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 17. Recent notices (is_delete, notice_date) ───────────────────────
        if ($this->needs($window, ['notice', 'announcement'], ['list', 'what', 'show', 'recent', 'all', 'they'])) {
            try {
                $rows = DB::table('notice_boards')->where('tenant_id', $tid)->where('is_delete', 0)
                    ->orderByDesc('notice_date')->limit(10)->get(['title', 'notice_date']);
                if ($rows->isNotEmpty()) {
                    $parts[] = "RECENT NOTICES ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->title} (" . Carbon::parse($r->notice_date)->format('d M') . ")")->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 18. Exam marks / toppers (marks_registers — real columns) ────────
        if ($this->needsAny($window, ['marks of', 'result of', 'score of', 'marks for', 'result for', 'who got', 'top student', 'topper', 'highest marks', 'lowest marks', 'failed', 'top performer', 'exam result'])) {
            try {
                $obtained = '(COALESCE(mr.theory_obtained,0) + COALESCE(mr.practical_obtained,0) + COALESCE(mr.class_work,0) + COALESCE(mr.home_work,0) + COALESCE(mr.test_work,0))';
                $rows = DB::table('marks_registers as mr')
                    ->join('users as u', 'u.id', '=', 'mr.student_id')
                    ->leftJoin('exams as e', 'e.id', '=', 'mr.exam_id')
                    ->leftJoin('classes as c', 'c.id', '=', 'mr.class_id')
                    ->where('mr.tenant_id', $tid)->where('mr.is_absent', 0)
                    ->select('u.name', 'e.name as exam_name', 'c.name as class_name',
                        DB::raw("{$obtained} as obtained"), 'mr.full_mark', 'mr.passing_mark', 'mr.grade_point')
                    ->orderByDesc(DB::raw($obtained))
                    ->limit(50)->get();

                if ($rows->isNotEmpty()) {
                    $parts[] = "EXAM RESULTS (top {$rows->count()} by marks):\n"
                        . $rows->values()->map(function ($r, $i) {
                            $pct  = $r->full_mark > 0 ? round($r->obtained / $r->full_mark * 100) : 0;
                            $pass = ($r->passing_mark !== null && $r->obtained < $r->passing_mark) ? ' [FAILED]' : '';
                            return ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '')
                                . ' — ' . sprintf('%g/%g', $r->obtained, $r->full_mark) . " ({$pct}%)"
                                . ($r->grade_point !== null ? " GP: {$r->grade_point}" : '')
                                . ($r->exam_name ? " [{$r->exam_name}]" : '') . $pass;
                        })->implode("\n");
                } else {
                    $parts[] = "EXAM RESULTS: No marks have been entered yet.";
                }
            } catch (\Throwable) {}
        }

        // ── 19. Homework due (subject via subjects table) ─────────────────────
        if ($this->needsAny($window, ['homework due', 'assignment due', 'pending homework', 'pending assignment', 'submission today', 'submission tomorrow', 'due today', 'due tomorrow'])) {
            try {
                $rows = DB::table('homeworks as h')
                    ->leftJoin('classes as c', 'c.id', '=', 'h.class_id')
                    ->leftJoin('subjects as s', 's.id', '=', 'h.subject_id')
                    ->where('h.tenant_id', $tid)->where('h.is_delete', 0)
                    ->whereBetween('h.submission_date', [$today, now()->addDay()->toDateString()])
                    ->select('h.title', 'h.submission_date', 'c.name as class_name', 's.name as subject_name')
                    ->orderBy('h.submission_date')->limit(30)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "HOMEWORK DUE TODAY/TOMORROW ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->title}" . ($r->class_name ? " ({$r->class_name})" : '') . ($r->subject_name ? " — {$r->subject_name}" : '') . " — Due: {$r->submission_date}")->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 20. Inventory stock (stock_qty / reorder_level) ───────────────────
        if ($this->needsAny($window, ['low stock', 'out of stock', 'inventory item', 'which item', 'item list', 'product list', 'stock'])) {
            try {
                $rows = DB::table('inventory_products')->where('tenant_id', $tid)
                    ->whereColumn('stock_qty', '<=', 'reorder_level')
                    ->orderBy('stock_qty')->limit(50)->get(['name', 'stock_qty', 'reorder_level']);
                if ($rows->isNotEmpty()) {
                    $parts[] = "INVENTORY LOW/OUT-OF-STOCK ITEMS ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name} — {$r->stock_qty} in stock" . ($r->stock_qty <= 0 ? ' (OUT OF STOCK)' : " (reorder at {$r->reorder_level})"))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 21. ⭐ Person profile by name (student or staff) ──────────────────
        if ($profile = $this->personProfile($userMsg)) {
            $parts[] = $profile;
        }

        // ── 22. Timetable / routine ───────────────────────────────────────────
        if ($this->needsAny($window, ['timetable', 'time table', 'routine', 'period', 'schedule of class', 'class schedule'])) {
            try {
                $q = DB::table('class_subject_timetables as t')
                    ->leftJoin('classes as c', 'c.id', '=', 't.class_id')
                    ->leftJoin('subjects as s', 's.id', '=', 't.subject_id')
                    ->leftJoin('users as u', 'u.id', '=', 't.teacher_id')
                    ->where('t.tenant_id', $tid)->where('t.is_delete', 0);

                if (preg_match('/(?:class|grade|std)\s*(\d+[a-z]?)/i', $userMsg, $m)) {
                    $q->where('c.name', 'like', "%{$m[1]}%");
                }

                $rows = $q->select('c.name as class_name', 's.name as subject_name', 'u.name as teacher_name', 't.start_time', 't.end_time', 't.is_break', 't.title')
                    ->orderBy('c.name')->orderBy('t.start_time')->limit(60)->get();

                if ($rows->isNotEmpty()) {
                    $parts[] = "TIMETABLE ENTRIES ({$rows->count()} shown):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". " . ($r->class_name ?? '?')
                            . ' — ' . ($r->is_break ? ('Break' . ($r->title ? " ({$r->title})" : '')) : (($r->subject_name ?? 'Subject?') . ($r->teacher_name ? " with {$r->teacher_name}" : '')))
                            . ($r->start_time ? " [{$r->start_time}–{$r->end_time}]" : ''))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 23. Payroll / payslips this month ─────────────────────────────────
        if ($this->needsAny($window, ['salary', 'payslip', 'payroll', 'wages'])) {
            try {
                $rows = DB::table('staff_payslips as sp')
                    ->join('users as u', 'u.id', '=', 'sp.employee_id')
                    ->where('sp.tenant_id', $tid)
                    ->where('sp.salary_year', now()->year)->where('sp.salary_month', now()->month)
                    ->select('u.name', 'sp.net_salary', 'sp.status')
                    ->orderByDesc('sp.net_salary')->limit(60)->get();

                if ($rows->isNotEmpty()) {
                    $paid = $rows->where('status', 'paid');
                    $parts[] = "PAYROLL THIS MONTH ({$rows->count()} payslips, {$paid->count()} paid, total paid {$this->currency} " . number_format($paid->sum('net_salary'), 2) . "):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name} — {$this->currency} " . number_format($r->net_salary, 2) . " [{$r->status}]")->implode("\n");
                } else {
                    $parts[] = "PAYROLL THIS MONTH: No payslips generated yet for " . now()->format('F Y') . ".";
                }
            } catch (\Throwable) {}
        }

        // ── 24. Office finance transactions ───────────────────────────────────
        if ($this->needsAny($window, ['income', 'expense', 'transaction', 'cash flow', 'account balance', 'office account', 'spent', 'earned'])) {
            try {
                $monthStart = now()->startOfMonth()->toDateString();
                $totals = DB::table('office_transactions')->where('tenant_id', $tid)
                    ->whereBetween('transaction_date', [$monthStart, $today])
                    ->selectRaw('COALESCE(SUM(credit),0) AS income, COALESCE(SUM(debit),0) AS expense')->first();

                $rows = DB::table('office_transactions')->where('tenant_id', $tid)
                    ->orderByDesc('transaction_date')->orderByDesc('id')->limit(15)
                    ->get(['description', 'credit', 'debit', 'transaction_date']);

                $lines = $rows->values()->map(function ($r, $i) {
                    $amt = $r->credit > 0 ? "+{$this->currency} " . number_format($r->credit, 2) : "-{$this->currency} " . number_format($r->debit, 2);
                    return ($i + 1) . ". " . ($r->description ?: 'Transaction') . " — {$amt} ({$r->transaction_date})";
                })->implode("\n");

                $parts[] = "OFFICE FINANCE — " . now()->format('F Y')
                    . " (income {$this->currency} " . number_format($totals->income ?? 0, 2)
                    . ", expense {$this->currency} " . number_format($totals->expense ?? 0, 2) . ")"
                    . ($rows->isNotEmpty() ? "\nRecent transactions:\n{$lines}" : "\nNo transactions recorded.");
            } catch (\Throwable) {}
        }

        // ── 25. Visitors today ────────────────────────────────────────────────
        if (str_contains($window, 'visitor')) {
            try {
                $rows = DB::table('reception_visitor_logs')->where('tenant_id', $tid)
                    ->whereNull('deleted_at')->whereDate('visit_date', $today)
                    ->orderByDesc('entry_time')->limit(30)->get(['name', 'entry_time', 'exit_time', 'number_of_visitors']);

                $parts[] = $rows->isNotEmpty()
                    ? "VISITORS TODAY ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->entry_time ? " — in {$r->entry_time}" : '') . ($r->exit_time ? ", out {$r->exit_time}" : ' (still in)'))->implode("\n")
                    : "VISITORS TODAY: No visitors logged today.";
            } catch (\Throwable) {}
        }

        // ── 26. Birthdays ─────────────────────────────────────────────────────
        if (str_contains($window, 'birthday')) {
            try {
                $rows = DB::table('users as u')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('u.tenant_id', $tid)->where('u.is_delete', 0)->whereIn('u.user_type', [2, 3])
                    ->whereRaw("DATE_FORMAT(u.date_of_birth,'%m-%d') BETWEEN ? AND ?", [now()->format('m-d'), now()->addDays(7)->format('m-d')])
                    ->select('u.name', 'u.date_of_birth', 'u.user_type', 'c.name as class_name')
                    ->orderByRaw("DATE_FORMAT(u.date_of_birth,'%m-%d')")->limit(30)->get();

                $parts[] = $rows->isNotEmpty()
                    ? "BIRTHDAYS (next 7 days, {$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->user_type == 2 ? ' (staff)' : ($r->class_name ? " ({$r->class_name})" : '')) . " — " . Carbon::parse($r->date_of_birth)->format('d M'))->implode("\n")
                    : "BIRTHDAYS: No student or staff birthdays in the next 7 days.";
            } catch (\Throwable) {}
        }

        // ── 27. Admission enquiries detail ────────────────────────────────────
        if ($this->needs($window, ['enquir', 'admission'], ['list', 'who', 'name', 'show', 'open', 'pending', 'detail', 'they'])) {
            try {
                $rows = DB::table('reception_admission_enquiries as e')
                    ->leftJoin('classes as c', 'c.id', '=', 'e.class_id')
                    ->where('e.tenant_id', $tid)->whereNull('e.deleted_at')
                    ->whereNotIn('e.status', ['converted', 'closed', 'rejected'])
                    ->select('e.name', 'e.mobile_no', 'e.enquiry_date', 'c.name as class_name')
                    ->orderByDesc('e.enquiry_date')->limit(30)->get();
                if ($rows->isNotEmpty()) {
                    $parts[] = "OPEN ADMISSION ENQUIRIES ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " (for {$r->class_name})" : '') . ($r->mobile_no ? " — {$r->mobile_no}" : '') . ($r->enquiry_date ? " [{$r->enquiry_date}]" : ''))->implode("\n");
                }
            } catch (\Throwable) {}
        }

        // ── 28. New admissions this month ─────────────────────────────────────
        if ($this->needsAny($window, ['new admission', 'new student', 'recently admitted', 'joined this month', 'admitted this month'])) {
            try {
                $rows = DB::table('users as u')
                    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
                    ->where('u.tenant_id', $tid)->where('u.user_type', 3)->where('u.is_delete', 0)
                    ->where('u.created_at', '>=', now()->startOfMonth())
                    ->select('u.name', 'c.name as class_name', 'u.created_at')
                    ->orderByDesc('u.created_at')->limit(50)->get();

                $parts[] = $rows->isNotEmpty()
                    ? "NEW STUDENTS THIS MONTH ({$rows->count()}):\n"
                        . $rows->values()->map(fn ($r, $i) => ($i + 1) . ". {$r->name}" . ($r->class_name ? " ({$r->class_name})" : '') . " — joined " . Carbon::parse($r->created_at)->format('d M'))->implode("\n")
                    : "NEW STUDENTS THIS MONTH: No new admissions recorded this month.";
            } catch (\Throwable) {}
        }

        return $parts ? implode("\n\n", $parts) : null;
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  PERSON PROFILE — "tell me about <name>"
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Detect a person name in the question and return a full cross-module
     * profile. Students get attendance + fees + marks + hostel/transport;
     * staff get attendance + assigned classes + leaves + payslip status.
     */
    private function personProfile(string $userMsg): ?string
    {
        $lower = strtolower($userMsg);

        $hasTrigger = $this->needsAny($lower, [
            'about ', 'profile', 'details of', 'detail of', 'tell me about', 'how is',
            'who is', 'info on', 'information about', 'record of', 'history of',
            'report on', 'summary of', 'performance of', 'doing',
        ]);

        // Candidate names: sequences of 1–3 capitalised words (covers "Aarav",
        // "Aarav Sharma", "Sita Kumari Gurung").
        preg_match_all('/\b([A-Z][a-z]+(?:\s+[A-Z][a-z]+){0,2})\b/u', $userMsg, $m);
        $candidates = collect($m[1] ?? [])
            ->reject(fn ($c) => in_array(strtolower($c), [
                'class', 'grade', 'today', 'show', 'tell', 'who', 'how', 'what',
                'which', 'the', 'give', 'list', 'me', 'i', 'is', 'about',
            ], true))
            ->sortByDesc(fn ($c) => substr_count($c, ' '))  // longest first
            ->values();

        if (! $hasTrigger || $candidates->isEmpty()) {
            return null;
        }

        $person = null;
        foreach ($candidates as $candidate) {
            $person = DB::table('users')
                ->where('tenant_id', $this->tid)->where('is_delete', 0)
                ->where('name', 'like', '%' . $candidate . '%')
                ->first(['id', 'name', 'user_type', 'class_id', 'section_id', 'roll_number', 'mobile_number', 'email', 'date_of_birth', 'parent_id']);
            if ($person) {
                break;
            }
        }

        if (! $person) {
            return null;
        }

        return (int) $person->user_type === 3
            ? $this->studentProfile($person)
            : $this->staffProfile($person);
    }

    private function studentProfile(object $s): string
    {
        $tid = $this->tid;
        $lines = ["STUDENT PROFILE — {$s->name}"];

        try {
            $className   = $s->class_id ? DB::table('classes')->where('tenant_id', $tid)->where('id', $s->class_id)->value('name') : null;
            $sectionName = $s->section_id ? DB::table('class_sections')->where('tenant_id', $tid)->where('id', $s->section_id)->value('name') : null;
            $lines[] = 'Class: ' . ($className ?? 'N/A') . ($sectionName ? " — Section {$sectionName}" : '') . ($s->roll_number ? " | Roll: {$s->roll_number}" : '');
        } catch (\Throwable) {}

        if ($s->mobile_number) { $lines[] = "Contact: {$s->mobile_number}"; }
        if ($s->date_of_birth) { $lines[] = 'Date of birth: ' . Carbon::parse($s->date_of_birth)->format('d M Y'); }

        try {
            if ($s->parent_id) {
                $guardian = DB::table('users')->where('tenant_id', $tid)->where('id', $s->parent_id)->first(['name', 'mobile_number']);
                if ($guardian) { $lines[] = "Guardian: {$guardian->name}" . ($guardian->mobile_number ? " ({$guardian->mobile_number})" : ''); }
            }
        } catch (\Throwable) {}

        try {
            $monthStart = now()->startOfMonth()->toDateString();
            $att = DB::table('student_attendances')->where('tenant_id', $tid)->where('student_id', $s->id)
                ->where('attendance_date', '>=', $monthStart)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present, SUM(attendance_type=2) AS absent')->first();
            $total = (int) ($att->total ?? 0);
            $lines[] = $total > 0
                ? "Attendance this month: {$att->present}/{$total} present (" . round($att->present / $total * 100) . "%), {$att->absent} absent"
                : 'Attendance this month: no records yet';
        } catch (\Throwable) {}

        try {
            $fees = DB::table('student_fees')->where('tenant_id', $tid)->where('student_id', $s->id)->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('COUNT(*) AS cnt, SUM(final_amount - COALESCE(paid_amount,0)) AS balance, MIN(due_date) AS next_due')->first();
            $lines[] = ($fees->cnt ?? 0) > 0
                ? "Fees: {$this->currency} " . number_format($fees->balance, 2) . " pending across {$fees->cnt} record(s), next due {$fees->next_due}"
                : 'Fees: nothing pending';
        } catch (\Throwable) {}

        try {
            $obtained = '(COALESCE(mr.theory_obtained,0) + COALESCE(mr.practical_obtained,0) + COALESCE(mr.class_work,0) + COALESCE(mr.home_work,0) + COALESCE(mr.test_work,0))';
            $marks = DB::table('marks_registers as mr')
                ->leftJoin('exams as e', 'e.id', '=', 'mr.exam_id')
                ->where('mr.tenant_id', $tid)->where('mr.student_id', $s->id)
                ->orderByDesc('mr.id')->limit(5)
                ->select(DB::raw("{$obtained} as obtained"), 'mr.full_mark', 'mr.is_absent', 'e.name as exam_name')->get();
            if ($marks->isNotEmpty()) {
                $lines[] = 'Recent exam marks:';
                foreach ($marks as $mk) {
                    $lines[] = '  - ' . ($mk->exam_name ?? 'Exam') . ': '
                        . ($mk->is_absent ? 'ABSENT' : sprintf('%g/%g', $mk->obtained, $mk->full_mark) . ($mk->full_mark > 0 ? ' (' . round($mk->obtained / $mk->full_mark * 100) . '%)' : ''));
                }
            }
        } catch (\Throwable) {}

        try {
            $hostel = DB::table('hostel_allotments as ha')
                ->leftJoin('hostel_rooms as hr', 'hr.id', '=', 'ha.hostel_room_id')
                ->where('ha.tenant_id', $tid)->where('ha.student_id', $s->id)->where('ha.status', 'Active')
                ->first(['hr.room_no']);
            if ($hostel) { $lines[] = 'Hostel: resident' . ($hostel->room_no ? ", Room {$hostel->room_no}" : ''); }
        } catch (\Throwable) {}

        try {
            $route = DB::table('bus_allotments as ba')
                ->leftJoin('bus_routes as br', 'br.id', '=', 'ba.bus_route_id')
                ->where('ba.tenant_id', $tid)->where('ba.student_id', $s->id)->where('ba.status', 1)
                ->value('br.route_name');
            if ($route) { $lines[] = "Transport: uses route {$route}"; }
        } catch (\Throwable) {}

        return implode("\n", $lines);
    }

    private function staffProfile(object $t): string
    {
        $tid = $this->tid;
        $roleLabel = match ((int) $t->user_type) {
            1 => 'Admin', 2 => 'Teacher / Staff', 5 => 'Accountant', 6 => 'Librarian', default => 'Staff',
        };
        $lines = ["STAFF PROFILE — {$t->name} ({$roleLabel})"];

        if ($t->mobile_number) { $lines[] = "Contact: {$t->mobile_number}"; }
        if ($t->email)         { $lines[] = "Email: {$t->email}"; }

        try {
            $monthStart = now()->startOfMonth()->toDateString();
            $att = DB::table('teacher_attendances')->where('tenant_id', $tid)->where('teacher_id', $t->id)
                ->where('attendance_date', '>=', $monthStart)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present')->first();
            if (($att->total ?? 0) > 0) {
                $lines[] = "Attendance this month: {$att->present}/{$att->total} days present";
            }
        } catch (\Throwable) {}

        try {
            $classes = DB::table('assign_class_teachers as act')
                ->join('classes as c', 'c.id', '=', 'act.class_id')
                ->leftJoin('class_sections as cs', 'cs.id', '=', 'act.section_id')
                ->where('act.tenant_id', $tid)->where('act.teacher_id', $t->id)
                ->where('act.is_delete', 0)->where('act.status', 0)
                ->select('c.name as class_name', 'cs.name as section_name')->get();
            if ($classes->isNotEmpty()) {
                $lines[] = 'Class teacher of: ' . $classes->map(fn ($c) => $c->class_name . ($c->section_name ? " ({$c->section_name})" : ''))->implode(', ');
            }
        } catch (\Throwable) {}

        try {
            $subjects = DB::table('class_subject_timetables as t')
                ->leftJoin('subjects as s', 's.id', '=', 't.subject_id')
                ->leftJoin('classes as c', 'c.id', '=', 't.class_id')
                ->where('t.tenant_id', $tid)->where('t.teacher_id', $t->id)->where('t.is_delete', 0)
                ->whereNotNull('t.subject_id')
                ->select('s.name as subject_name', 'c.name as class_name')->distinct()->limit(15)->get();
            if ($subjects->isNotEmpty()) {
                $lines[] = 'Teaches: ' . $subjects->map(fn ($r) => trim(($r->subject_name ?? '?') . ($r->class_name ? " ({$r->class_name})" : '')))->unique()->implode(', ');
            }
        } catch (\Throwable) {}

        try {
            $leaves = DB::table('staff_leave_applications')->where('tenant_id', $tid)->where('employee_id', $t->id)
                ->where('status', 'pending')->count();
            if ($leaves > 0) { $lines[] = "Pending leave applications: {$leaves}"; }
        } catch (\Throwable) {}

        try {
            $slip = DB::table('staff_payslips')->where('tenant_id', $tid)->where('employee_id', $t->id)
                ->where('salary_year', now()->year)->where('salary_month', now()->month)
                ->first(['net_salary', 'status']);
            if ($slip) {
                $lines[] = "This month's payslip: {$this->currency} " . number_format($slip->net_salary, 2) . " [{$slip->status}]";
            }
        } catch (\Throwable) {}

        return implode("\n", $lines);
    }

    // ── Keyword helpers ───────────────────────────────────────────────────────

    private function needs(string $window, array $subjects, array $triggers): bool
    {
        $hasSubject = false;
        foreach ($subjects as $s) {
            if (str_contains($window, $s)) { $hasSubject = true; break; }
        }
        if (! $hasSubject) { return false; }

        foreach ($triggers as $t) {
            if (str_contains($window, $t)) { return true; }
        }

        return false;
    }

    private function needsAny(string $window, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (str_contains($window, $phrase)) { return true; }
        }

        return false;
    }
}
