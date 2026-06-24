<?php

namespace App\Services\AI;

use App\Models\AcademicSessionModel;
use App\Models\AiKnowledgeEntry;
use App\Models\ClassModel;
use App\Models\ExamModel;
use App\Models\FeePayment;
use App\Models\HomeworkModel;
use App\Models\NoticeBoardModel;
use App\Models\ReceptionAdmissionEnquiry;
use App\Models\SiteSetting;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\TeacherAttendanceModel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Builds role-scoped context for the Shikshara Bot.
 *
 * Each role sees ONLY their own data — never another student's fees,
 * never another teacher's class. The KB entries (tenant-wide policies)
 * are always appended so the bot can answer policy questions for any role.
 *
 * Methods never throw — all DB calls are wrapped in try/catch.
 * A broken query returns a graceful degraded context, not a 500.
 */
class ShiksharaContextBuilder
{
    private User $user;
    private string $schoolName;
    private string $today;

    public function __construct(User $user)
    {
        $this->user       = $user;
        $this->schoolName = SiteSetting::get('school_name', 'the school');
        $this->today      = now()->format('d M Y');
    }

    // ── Public entry point ────────────────────────────────────────────────────

    /**
     * Build the full system prompt for this user's role.
     * Returns an array of messages ready for AIService::chat().
     */
    public function buildSystemPrompt(?string $query = null): string
    {
        $roleContext = match ((int) $this->user->user_type) {
            1       => $this->adminContext(),
            2       => $this->teacherContext(),
            3       => $this->studentContext(),
            4       => $this->parentContext(),
            default => $this->genericContext(),
        };

        $kbContext   = $this->knowledgeBaseContext($query);
        $roleLabel   = $this->roleLabel();

        return <<<PROMPT
        You are Shikshara, the AI assistant for {$this->schoolName}.
        Today is {$this->today}.
        You are speaking with a {$roleLabel}.

        {$roleContext}

        {$kbContext}

        INSTRUCTIONS:
        - Answer questions based ONLY on the data and policies above.
        - Be friendly, concise, and helpful.
        - Use a tool to look up records ONLY when the user explicitly asks for specific
          attendance, fee, exam, or timetable data. For greetings, thanks, or general
          questions, just reply in words — do not call any tool.
        - If you cannot find the answer in the data above, say:
          "I don't have that information. Please contact the school admin for help."
        - Never make up names, numbers, or policies not mentioned above.
        - For sensitive data, only show what belongs to this specific user.
        - Respond in the same language the user writes in.
        PROMPT;
    }

    // ── Role contexts ─────────────────────────────────────────────────────────

    private function adminContext(): string
    {
        $today    = now()->toDateString();
        $currency = SiteSetting::get('currency', 'NPR');
        $lines    = ["ROLE: School Admin / Principal", "ACCESS: Full school-wide data", ""];

        // ── School Overview ───────────────────────────────────────────────────
        try {
            $totalStudents  = User::where('user_type', 3)->count();
            $totalTeachers  = User::where('user_type', 2)->count();
            $totalStaff     = User::whereIn('user_type', [5, 6])->count();
            $totalClasses   = ClassModel::where('is_delete', 0)->count();
            $session        = AcademicSessionModel::getCurrent();
            $sessionName    = $session?->name ?? 'N/A';

            $lines[] = "=== SCHOOL OVERVIEW ===";
            $lines[] = "- Total students: {$totalStudents}";
            $lines[] = "- Total teachers: {$totalTeachers}";
            $lines[] = "- Total admin/staff: {$totalStaff}";
            $lines[] = "- Total classes: {$totalClasses}";
            $lines[] = "- Current academic session: {$sessionName}";
            $lines[] = "";
        } catch (\Throwable) {
            $lines[] = "=== SCHOOL OVERVIEW === (data temporarily unavailable)";
            $lines[] = "";
        }

        // ── Today's Student Attendance ────────────────────────────────────────
        try {
            $att = StudentAttendanceModel::where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total,
                             SUM(attendance_type=1) AS present,
                             SUM(attendance_type=2) AS absent,
                             SUM(attendance_type=3) AS late')
                ->first();

            $totalStudentsForAtt = User::where('user_type', 3)->count();
            $recorded            = (int) ($att?->total ?? 0);
            $present             = (int) ($att?->present ?? 0);
            $absent              = (int) ($att?->absent ?? 0);
            $late                = (int) ($att?->late ?? 0);
            $notRecorded         = max(0, $totalStudentsForAtt - $recorded);
            $attRate             = $recorded > 0
                ? round(($present / $recorded) * 100, 1) . '%'
                : 'Not recorded yet';

            $lines[] = "=== TODAY'S STUDENT ATTENDANCE ({$today}) ===";
            $lines[] = "- Present: {$present}";
            $lines[] = "- Absent:  {$absent}";
            $lines[] = "- Late:    {$late}";
            $lines[] = "- Total recorded: {$recorded} / {$totalStudentsForAtt} students";
            $lines[] = "- Attendance rate: {$attRate}";
            if ($notRecorded > 0) {
                $lines[] = "- {$notRecorded} students not yet recorded today";
            }

            // Per-class attendance breakdown today
            try {
                $classAtt = DB::table('student_attendances as sa')
                    ->join('classes as c', 'c.id', '=', 'sa.class_id')
                    // Raw DB::table() bypasses HasTenantScope — scope by tenant
                    // explicitly or this aggregates EVERY school's attendance.
                    ->where('sa.tenant_id', tenant('id'))
                    ->where('sa.attendance_date', $today)
                    ->selectRaw('c.name as class_name, COUNT(*) as total,
                                 SUM(sa.attendance_type=1) AS present,
                                 SUM(sa.attendance_type=2) AS absent')
                    ->groupBy('sa.class_id', 'c.name')
                    ->orderByRaw('CAST(c.name AS UNSIGNED), c.name')
                    ->get();

                if ($classAtt->isNotEmpty()) {
                    $lines[] = "- Classes with attendance taken today: {$classAtt->count()}";
                    foreach ($classAtt as $ca) {
                        $rate = $ca->total > 0 ? round($ca->present / $ca->total * 100) : 0;
                        $lines[] = "  * {$ca->class_name}: {$ca->present} present, {$ca->absent} absent ({$rate}%)";
                    }
                } else {
                    $lines[] = "- No class has had attendance recorded today yet";
                }
            } catch (\Throwable) {}

            $lines[] = "";
        } catch (\Throwable) {
            $lines[] = "=== TODAY'S STUDENT ATTENDANCE === (data temporarily unavailable)";
            $lines[] = "";
        }

        // ── Today's Teacher Attendance ────────────────────────────────────────
        try {
            $tAtt = TeacherAttendanceModel::where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total,
                             SUM(attendance_type=1) AS present,
                             SUM(attendance_type=2) AS absent,
                             SUM(attendance_type=3) AS late')
                ->first();

            $totalTeachersForAtt = User::where('user_type', 2)->count();
            $tPresent = (int) ($tAtt?->present ?? 0);
            $tAbsent  = (int) ($tAtt?->absent ?? 0);
            $tLate    = (int) ($tAtt?->late ?? 0);
            $tTotal   = (int) ($tAtt?->total ?? 0);

            $lines[] = "=== TODAY'S TEACHER ATTENDANCE ({$today}) ===";
            if ($tTotal === 0) {
                $lines[] = "- Not yet recorded (total teachers: {$totalTeachersForAtt})";
            } else {
                $lines[] = "- Present: {$tPresent} / {$totalTeachersForAtt} teachers";
                $lines[] = "- Absent: {$tAbsent}  |  Late: {$tLate}";
            }
            $lines[] = "";
        } catch (\Throwable) {
            $lines[] = "=== TODAY'S TEACHER ATTENDANCE === (data temporarily unavailable)";
            $lines[] = "";
        }

        // ── Fee Collection Today + Monthly + Outstanding ──────────────────────
        try {
            $collectedToday = FeePayment::whereDate('payment_date', $today)->sum('amount');
            $paymentsToday  = FeePayment::whereDate('payment_date', $today)->count();

            $monthStart        = now()->startOfMonth()->toDateString();
            $collectedMonth    = FeePayment::whereBetween('payment_date', [$monthStart, $today])->sum('amount');

            $outstanding = StudentFee::where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('COUNT(*) as cnt, SUM(final_amount - COALESCE(paid_amount,0)) as total')
                ->first();

            $overdueCount = StudentFee::where('is_delete', 0)
                ->where('due_date', '<', $today)
                ->whereIn('status', ['pending', 'partial'])
                ->count();

            $lines[] = "=== FEE COLLECTION ===";
            $lines[] = "- Collected today: {$currency} " . number_format($collectedToday, 2) . " ({$paymentsToday} payment(s))";
            $lines[] = "- Collected this month: {$currency} " . number_format($collectedMonth, 2);
            $lines[] = "- Total outstanding (pending/partial): {$currency} " . number_format($outstanding?->total ?? 0, 2) . " ({$outstanding?->cnt} records)";
            $lines[] = "- Overdue records (past due date): {$overdueCount}";
            $lines[] = "";
        } catch (\Throwable) {
            $lines[] = "=== FEE COLLECTION === (data temporarily unavailable)";
            $lines[] = "";
        }

        // ── Homework Due Today ────────────────────────────────────────────────
        try {
            $hwDueToday  = HomeworkModel::whereDate('submission_date', $today)->count();
            $hwAssigned  = HomeworkModel::whereDate('homework_date', $today)->count();

            $lines[] = "=== HOMEWORK ===";
            $lines[] = "- Assignments due today (submission_date = today): {$hwDueToday}";
            $lines[] = "- Assignments given today (homework_date = today): {$hwAssigned}";
            $lines[] = "";
        } catch (\Throwable) { /* skip silently */ }

        // ── Upcoming Exams (next 14 days) ─────────────────────────────────────
        try {
            $upcomingExams = ExamModel::where('start_date', '>=', $today)
                ->where('start_date', '<=', now()->addDays(14)->toDateString())
                ->orderBy('start_date')
                ->limit(5)
                ->get(['name', 'start_date', 'end_date']);

            $lines[] = "=== UPCOMING EXAMS (next 14 days) ===";
            if ($upcomingExams->isEmpty()) {
                $lines[] = "- No exams scheduled in the next 14 days";
            } else {
                foreach ($upcomingExams as $exam) {
                    $end = $exam->end_date ? " to {$exam->end_date}" : '';
                    $lines[] = "- {$exam->name}: {$exam->start_date}{$end}";
                }
            }
            $lines[] = "";
        } catch (\Throwable) { /* skip silently */ }

        // ── Recent Notices ────────────────────────────────────────────────────
        try {
            $notices = NoticeBoardModel::where('is_delete', 0)
                ->orderBy('notice_date', 'desc')
                ->limit(3)
                ->get(['title', 'notice_date']);

            $lines[] = "=== RECENT NOTICES ===";
            if ($notices->isEmpty()) {
                $lines[] = "- No notices posted yet";
            } else {
                foreach ($notices as $n) {
                    $lines[] = "- {$n->title} ({$n->notice_date})";
                }
            }
            $lines[] = "";
        } catch (\Throwable) { /* skip silently */ }

        // ── Admission Enquiries (status default is 'open', not 'pending') ────
        try {
            $pendingEnquiries = ReceptionAdmissionEnquiry::whereNotIn('status', ['converted', 'closed', 'rejected'])->count();
            $enquiriesToday   = ReceptionAdmissionEnquiry::whereDate('created_at', $today)->count();

            $lines[] = "=== ADMISSION ENQUIRIES ===";
            $lines[] = "- Pending enquiries: {$pendingEnquiries}";
            $lines[] = "- New enquiries today: {$enquiriesToday}";
            $lines[] = "";
        } catch (\Throwable) { /* skip silently */ }

        return implode("\n", $lines);
    }

    private function teacherContext(): string
    {
        try {
            $teacher   = $this->user;
            $today     = now()->toDateString();

            // Classes this teacher is assigned to — class-teacher assignments
            // live in assign_class_teachers (classes has no teacher column).
            $classIds = \App\Models\AssignClassTeacherModel::where('teacher_id', $teacher->id)
                ->where('is_delete', 0)
                ->where('status', 0)
                ->pluck('class_id')
                ->unique()
                ->values()
                ->all();

            $classes = empty($classIds)
                ? collect()
                : ClassModel::whereIn('id', $classIds)->where('is_delete', 0)->get(['id', 'name']);

            $classInfo = 'No classes assigned yet.';
            if ($classes->isNotEmpty()) {
                $classLines = [];
                foreach ($classes as $class) {
                    $totalInClass   = User::where('user_type', 3)->where('class_id', $class->id)->count();
                    $presentToday   = StudentAttendanceModel::where('attendance_date', $today)
                        ->where('class_id', $class->id)
                        ->where('attendance_type', 1)->count();
                    $classLines[] = "  - {$class->name}: {$totalInClass} students, {$presentToday} present today";
                }
                $classInfo = implode("\n", $classLines);
            }

            // Pending homework reviews
            $pendingReviews = 0;
            if (!empty($classIds)) {
                $pendingReviews = HomeworkModel::whereIn('class_id', $classIds)
                    ->where('homework_date', '>=', now()->subDays(7)->toDateString())
                    ->count();
            }

            // Teacher's own attendance this month
            $ownPresent = TeacherAttendanceModel::where('teacher_id', $teacher->id)
                ->where('attendance_type', 1)
                ->where('attendance_date', '>=', now()->startOfMonth()->toDateString())
                ->count();

            return <<<CTX
            ROLE: Teacher
            NAME: {$teacher->name}
            ACCESS: Your assigned classes and students only

            Your Classes:
            {$classInfo}

            Your Pending Homework/Assignments: {$pendingReviews} tasks (last 7 days)
            Your Attendance This Month: {$ownPresent} days present
            CTX;
        } catch (\Throwable) {
            return "ROLE: Teacher\nNAME: {$this->user->name}\n(Detailed data temporarily unavailable)";
        }
    }

    private function studentContext(): string
    {
        try {
            $student  = $this->user;
            $today    = now()->toDateString();
            $currency = SiteSetting::get('currency', 'NPR');

            // Class info (User has no `class` relation — resolve via class_id)
            $className = $student->class_id
                ? (ClassModel::find($student->class_id)?->name ?? 'N/A')
                : 'N/A';

            // Attendance this month
            $monthStart    = now()->startOfMonth()->toDateString();
            $totalDays     = StudentAttendanceModel::where('student_id', $student->id)
                ->whereBetween('attendance_date', [$monthStart, $today])->count();
            $presentDays   = StudentAttendanceModel::where('student_id', $student->id)
                ->where('attendance_type', 1)
                ->whereBetween('attendance_date', [$monthStart, $today])->count();
            $attRate       = $totalDays > 0
                ? round(($presentDays / $totalDays) * 100) . '%'
                : 'No records yet';

            // Pending fees
            $pendingFees = StudentFee::where('student_id', $student->id)
                ->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('COUNT(*) as cnt, SUM(final_amount - COALESCE(paid_amount,0)) as total, MIN(due_date) as next_due')
                ->first();

            $feeInfo = $pendingFees?->cnt > 0
                ? "{$currency} " . round($pendingFees->total, 2) . " pending (next due: {$pendingFees->next_due})"
                : 'No pending fees';

            // Upcoming homework
            $upcomingHW = HomeworkModel::where('class_id', $student->class_id)
                ->where('homework_date', '>=', $today)
                ->orderBy('homework_date')
                ->limit(3)
                ->get(['title', 'homework_date'])
                ->map(fn($h) => "  - {$h->title} (due: {$h->homework_date})")
                ->implode("\n");

            $hwInfo = $upcomingHW ?: 'No upcoming homework';

            return <<<CTX
            ROLE: Student
            NAME: {$student->name}
            CLASS: {$className}
            ACCESS: Your own data only

            Your Attendance This Month: {$presentDays}/{$totalDays} days ({$attRate})
            Your Pending Fees: {$feeInfo}
            Upcoming Homework:
            {$hwInfo}
            CTX;
        } catch (\Throwable) {
            return "ROLE: Student\nNAME: {$this->user->name}\n(Detailed data temporarily unavailable)";
        }
    }

    private function parentContext(): string
    {
        try {
            $parent   = $this->user;
            $currency = SiteSetting::get('currency', 'NPR');
            $today    = now()->toDateString();

            // Get children
            $children = $parent->students ?? collect();
            if ($children->isEmpty()) {
                return "ROLE: Parent\nNAME: {$parent->name}\nNo children linked to your account yet.";
            }

            $childrenContext = [];
            foreach ($children as $child) {
                $className = $child->class?->name ?? 'N/A';

                $monthStart  = now()->startOfMonth()->toDateString();
                $totalDays   = StudentAttendanceModel::where('student_id', $child->id)
                    ->whereBetween('attendance_date', [$monthStart, $today])->count();
                $presentDays = StudentAttendanceModel::where('student_id', $child->id)
                    ->where('attendance_type', 1)
                    ->whereBetween('attendance_date', [$monthStart, $today])->count();

                $pendingFees = StudentFee::where('student_id', $child->id)
                    ->where('is_delete', 0)
                    ->whereIn('status', ['pending', 'partial'])
                    ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) as total')
                    ->value('total') ?? 0;

                $feeStr = $pendingFees > 0 ? "{$currency} " . round($pendingFees, 2) . " pending" : "No pending fees";

                $childrenContext[] = <<<CHILD
                Child: {$child->name} | Class: {$className}
                  Attendance this month: {$presentDays}/{$totalDays} days
                  Fees: {$feeStr}
                CHILD;
            }

            $childrenInfo = implode("\n", $childrenContext);

            return <<<CTX
            ROLE: Parent
            NAME: {$parent->name}
            ACCESS: Your children's data only

            {$childrenInfo}
            CTX;
        } catch (\Throwable) {
            return "ROLE: Parent\nNAME: {$this->user->name}\n(Detailed data temporarily unavailable)";
        }
    }

    private function genericContext(): string
    {
        return "ROLE: Staff\nNAME: {$this->user->name}\nACCESS: School policies and FAQs";
    }

    // ── Knowledge Base ────────────────────────────────────────────────────────

    /**
     * Load all active KB entries for this tenant and format them
     * as a readable policies block for the system prompt.
     */
    private function knowledgeBaseContext(?string $query = null): string
    {
        try {
            if (! class_exists(AiKnowledgeEntry::class)) {
                return '';
            }

            // Query-aware (Phase 6 RAG): inject only the most relevant entries
            // (top-K) instead of dumping the whole KB — focused + scalable. Falls
            // back to all active entries when there's no query.
            $entries = ($query !== null && trim($query) !== '')
                ? app(\App\Services\AI\KnowledgeRetriever::class)->topK($query, 5)
                : AiKnowledgeEntry::where('is_active', true)
                    ->orderBy('category')
                    ->orderBy('title')
                    ->get(['title', 'category', 'content']);

            if ($entries->isEmpty()) {
                return '';
            }

            $lines = $entries->map(function ($e) {
                $cat = $e->category ? strtoupper($e->category) : 'GENERAL';
                return "[{$cat}] {$e->title}:\n{$e->content}";
            })->implode("\n\n");

            return "School Policies & FAQs (set by admin):\n{$lines}";

        } catch (\Throwable) {
            return '';
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function roleLabel(): string
    {
        return match ((int) $this->user->user_type) {
            1 => 'School Admin',
            2 => 'Teacher',
            3 => 'Student',
            4 => 'Parent',
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'Staff Member',
        };
    }
}
