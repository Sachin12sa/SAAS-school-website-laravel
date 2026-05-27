<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AcademicSessionModel;
use App\Models\CalendarEvent;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\NoticeBoardModel;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/dashboard
     * Returns role-specific dashboard data based on auth user's user_type.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return match ((int) $user->user_type) {
            1 => $this->adminDashboard($user),
            2 => $this->staffDashboard($user),
            3 => $this->studentDashboard($user),
            4 => $this->parentDashboard($user),
            default => $this->success(['message' => 'Dashboard data not available for this role.']),
        };
    }

    private function adminDashboard($user): JsonResponse
    {
        try {
        $session = AcademicSessionModel::getCurrent();

        $totalStudents  = User::where('user_type', 3)->where('is_delete', 0)
            ->when($session, fn ($q) => $q->where('session_id', $session->id))
            ->count();
        $totalTeachers  = User::where('user_type', 2)->where('is_delete', 0)->count();
        $totalParents   = User::where('user_type', 4)->where('is_delete', 0)->count();
        $totalAdmins    = User::where('user_type', 1)->where('is_delete', 0)->count();
        $totalClasses   = ClassModel::where('is_delete', 0)->count();
        $totalSections  = ClassSectionModel::where('is_delete', 0)->count();

        // Fee collection this month
        $monthlyCollection = StudentFee::where('status', 'paid')
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('final_amount');

        $pendingFees = StudentFee::where('status', '!=', 'paid')
            ->where('is_delete', 0)
            ->count();

        $recentNotices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date', 'created_at']);

        $upcomingEvents = CalendarEvent::where('start_date', '>=', today())
            ->where('start_date', '<=', today()->addDays(7))
            ->limit(5)
            ->get(['id', 'title', 'start_date', 'category', 'color']);

        // Recent people — latest students + employees
        $recentStudents = User::with('myClass')
            ->where('user_type', 3)->where('is_delete', 0)
            ->when($session, fn ($q) => $q->where('session_id', $session->id))
            ->latest()
            ->limit(3)
            ->get(['id', 'name', 'class_id'])
            ->map(fn ($s) => [
                'id'         => $s->id,
                'name'       => $s->name,
                'class_name' => $s->myClass?->name ?? '',
            ]);

        $recentEmployees = User::where('user_type', 2)->where('is_delete', 0)
            ->latest()
            ->limit(3)
            ->get(['id', 'name', 'staff_role'])
            ->map(fn ($e) => [
                'id'          => $e->id,
                'name'        => $e->name,
                'designation' => $e->staff_role ?? 'Teacher',
            ]);

        return $this->success([
            'role' => 'admin',
            'stats' => [
                'total_students'     => $totalStudents,
                'total_teachers'     => $totalTeachers,
                'total_parents'      => $totalParents,
                'total_admins'       => $totalAdmins,
                'total_classes'      => $totalClasses,
                'total_sections'     => $totalSections,
                'monthly_collection' => (float) $monthlyCollection,
                'pending_fees'       => $pendingFees,
                'academic_session'   => $session?->name ?? '',
            ],
            'recent_notices'   => $recentNotices,
            'upcoming_events'  => $upcomingEvents,
            'recent_students'  => $recentStudents,
            'recent_employees' => $recentEmployees,
            'session' => $session ? ['id' => $session->id, 'name' => $session->name] : null,
        ]);
        } catch (\Throwable $e) {
            return $this->error('Dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function studentDashboard($user): JsonResponse
    {
        try {
        $session = AcademicSessionModel::getCurrent();

        // Attendance percentage for current session
        $totalDays = StudentAttendanceModel::where('student_id', $user->id)->count();
        $presentDays = StudentAttendanceModel::where('student_id', $user->id)
            ->where('attendance_type', 'present')
            ->count();
        $attendancePct = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;

        // Pending fees
        $pendingFees = StudentFee::where('student_id', $user->id)
            ->where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->get(['id', 'final_amount', 'due_date', 'status']);

        $pendingFeeTotal = $pendingFees->sum('final_amount');

        // Pending homework count
        $pendingHomeworkCount = 0;
        try {
            $pendingHomeworkCount = \App\Models\HomeworkModel::where('class_id', $user->class_id)
                ->where('task_type', 'homework')
                ->where('is_delete', 0)
                ->whereDoesntHave('submissions', fn($q) => $q->where('student_id', $user->id))
                ->count();
        } catch (\Throwable $_) {}

        // Class & section names
        $className   = null;
        $sectionName = null;
        try {
            $className   = $user->myClass?->name ?? \App\Models\ClassModel::find($user->class_id)?->name;
            $sectionName = $user->mySection?->name ?? \App\Models\ClassSectionModel::find($user->section_id)?->name;
        } catch (\Throwable $_) {}

        // Subjects for this student's class
        $subjects = [];
        try {
            if ($user->class_id) {
                $subjects = \Illuminate\Support\Facades\DB::table('class_subjects')
                    ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
                    ->where('class_subjects.class_id', $user->class_id)
                    ->where('class_subjects.is_delete', 0)
                    ->where('subjects.is_delete', 0)
                    ->select('subjects.id', 'subjects.name as subject_name', 'subjects.type as subject_code')
                    ->get()
                    ->map(fn($s) => [
                        'id'           => $s->id,
                        'subject_name' => $s->subject_name ?? '',
                        'subject_code' => $s->subject_code ?? '',
                    ])
                    ->toArray();
            }
        } catch (\Throwable $_) {}

        $recentNotices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date']);

        $upcomingEvents = CalendarEvent::where('start_date', '>=', today())
            ->limit(5)
            ->get(['id', 'title', 'start_date', 'category', 'color']);

        return $this->success([
            'role' => 'student',
            'student' => new UserResource($user),
            'stats' => [
                'attendance_percentage' => $attendancePct,
                'present_days'          => $presentDays,
                'total_days'            => $totalDays,
                'pending_fee_count'     => $pendingFees->count(),
                'pending_fee_total'     => (float) $pendingFeeTotal,
                'class_name'            => $className,
                'section_name'          => $sectionName,
                'roll_number'           => $user->roll_number,
                'admission_number'      => $user->admission_number,
            ],
            'pending_fees'             => $pendingFees,
            'pending_homework_count'   => $pendingHomeworkCount,
            'subjects'                 => $subjects,
            'recent_notices'           => $recentNotices,
            'upcoming_events'          => $upcomingEvents,
        ]);
        } catch (\Throwable $e) {
            return $this->error('Student dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function parentDashboard($user): JsonResponse
    {
        $children = User::getMyStudent($user->id);

        $childrenData = $children->map(function ($child) {
            $totalDays = StudentAttendanceModel::where('student_id', $child->id)->count();
            $presentDays = StudentAttendanceModel::where('student_id', $child->id)
                ->where('attendance_type', 'present')->count();

            $pendingFeeTotal = StudentFee::where('student_id', $child->id)
                ->where('is_delete', 0)->where('status', '!=', 'paid')->sum('final_amount');

            return [
                'id' => $child->id,
                'name' => trim($child->name.' '.($child->last_name ?? '')),
                'avatar' => $child->profileUrl(),
                'initials' => $child->initials(),
                'class_name' => $child->class_name ?? null,
                'section_name' => $child->section_name ?? null,
                'admission_number' => $child->admission_number,
                'attendance_percentage' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0,
                'pending_fee_total' => (float) $pendingFeeTotal,
            ];
        });

        $recentNotices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date']);

        return $this->success([
            'role' => 'parent',
            'children' => $childrenData,
            'recent_notices' => $recentNotices,
        ]);
    }

    private function staffDashboard(User $user): JsonResponse
    {
        // Check staff_role column first (explicit role code set by admin)
        $staffRole = $user->staff_role ?? '';

        if ($staffRole) {
            return match (true) {
                in_array($staffRole, ['principal', 'vice_principal']) => $this->principalDashboard($user),
                $staffRole === 'accountant'   => $this->accountantDashboard($user),
                $staffRole === 'librarian'    => $this->librarianDashboard($user),
                $staffRole === 'receptionist' => $this->receptionistDashboard($user),
                in_array($staffRole, ['cooking_staff', 'other_staff']) => $this->generalStaffDashboard($user),
                default => $this->teacherDashboard($user),
            };
        }

        // Fallback: infer from designation name (handles legacy data where staff_role is null)
        $user->loadMissing('designation');
        $slug = Str::of((string) ($user->designation?->name ?? ''))
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();

        return match (true) {
            str_contains($slug, 'principal') || str_contains($slug, 'principle') => $this->principalDashboard($user),
            str_contains($slug, 'accountant') => $this->accountantDashboard($user),
            str_contains($slug, 'librarian')  => $this->librarianDashboard($user),
            str_contains($slug, 'receptionist') => $this->receptionistDashboard($user),
            default => $this->teacherDashboard($user),
        };
    }

    private function teacherDashboard($user): JsonResponse
    {
        $scope = $user->teacherScope();
        $sectionIds = $scope->assignedSectionIds();
        $totalStudents = User::getStudent($sectionIds)->total();

        $recentNotices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date']);

        $upcomingEvents = CalendarEvent::where('start_date', '>=', today())
            ->limit(5)->get(['id', 'title', 'start_date', 'category', 'color']);

        return $this->success([
            'role' => 'teacher',
            'teacher' => new UserResource($user),
            'stats' => [
                'total_students' => $totalStudents,
                'assigned_sections' => count($sectionIds),
            ],
            'recent_notices' => $recentNotices,
            'upcoming_events' => $upcomingEvents,
        ]);
    }

    private function principalDashboard($user): JsonResponse
    {
        try {
            $session        = AcademicSessionModel::getCurrent();
            $totalStudents  = User::where('user_type', 3)->where('is_delete', 0)
                ->when($session, fn ($q) => $q->where('session_id', $session->id))->count();
            $totalEmployees = User::where('user_type', 2)->where('is_delete', 0)->count();
            $totalClasses   = ClassModel::where('is_delete', 0)->count();

            $todayAttendance = 0;
            $totalToday = \App\Models\StudentAttendanceModel::where('attendance_date', today()->toDateString())->count();
            if ($totalToday > 0) {
                $presentToday = \App\Models\StudentAttendanceModel::where('attendance_date', today()->toDateString())
                    ->where('attendance_type', 1)->count();
                $todayAttendance = round(($presentToday / $totalToday) * 100);
            }

            $monthlyCollection = StudentFee::where('status', 'paid')
                ->whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)
                ->sum('final_amount');

            $recentNotices = NoticeBoardModel::latest()->limit(3)->get(['id', 'title', 'notice_date', 'created_at'])
                ->map(fn ($n) => [
                    'id' => $n->id, 'title' => $n->title,
                    'date' => $n->notice_date ?? $n->created_at?->toDateString(),
                    'is_urgent' => false,
                ]);

            $staffToday = User::where('user_type', 2)->where('is_delete', 0)->limit(10)->get(['id', 'name', 'last_name', 'staff_role'])
                ->map(fn ($s) => [
                    'name'        => trim($s->name . ' ' . ($s->last_name ?? '')),
                    'role'        => $s->staff_role ?? 'teacher',
                    'status'      => 'present', // attendance integration placeholder
                    'is_present'  => true,
                ]);

            return $this->success([
                'role' => 'principal',
                'stats' => [
                    'total_students'      => $totalStudents,
                    'total_employees'     => $totalEmployees,
                    'total_classes'       => $totalClasses,
                    'today_attendance_pct'=> $todayAttendance,
                    'monthly_collection'  => (float) $monthlyCollection,
                    'academic_session'    => $session?->name ?? '',
                ],
                'staff_today'    => $staffToday,
                'recent_notices' => $recentNotices,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Principal dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function receptionistDashboard($user): JsonResponse
    {
        try {
            $session   = AcademicSessionModel::getCurrent();
            $notices   = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date', 'created_at'])
                ->map(fn ($n) => ['id' => $n->id, 'title' => $n->title,
                    'date' => $n->notice_date ?? $n->created_at?->toDateString()]);

            return $this->success([
                'role' => 'receptionist',
                'stats' => [
                    'visitors_in'  => 0,
                    'inquiries'    => 0,
                    'calls_today'  => 0,
                    'academic_session' => $session?->name ?? '',
                ],
                'visitors_today'      => [],
                'admission_inquiries' => [],
                'recent_notices'      => $notices,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Receptionist dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function generalStaffDashboard($user): JsonResponse
    {
        try {
            $session = AcademicSessionModel::getCurrent();
            $notices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date', 'created_at'])
                ->map(fn ($n) => ['id' => $n->id, 'title' => $n->title,
                    'date' => $n->notice_date ?? $n->created_at?->toDateString()]);

            $salary = \App\Models\StaffPayslip::where('employee_id', $user->id)
                ->orderByDesc('salary_year')->orderByDesc('salary_month')
                ->first();

            return $this->success([
                'role' => 'general_staff',
                'stats' => [
                    'my_attendance'     => 'Present',
                    'tasks_today'       => 0,
                    'tasks_completed'   => 0,
                    'salary_this_month' => $salary ? (float) $salary->net_salary : 0,
                    'salary_status'     => $salary ? ucfirst($salary->status) : 'Pending',
                    'academic_session'  => $session?->name ?? '',
                ],
                'tasks'           => [],
                'recent_notices'  => $notices,
            ]);
        } catch (\Throwable $e) {
            return $this->error('General staff dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function accountantDashboard($user): JsonResponse
    {
        try {
            $session        = AcademicSessionModel::getCurrent();
            $totalCollected = StudentFee::where('status', 'paid')
                ->whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)
                ->sum('final_amount');
            $totalPending = StudentFee::where('status', '!=', 'paid')
                ->where('is_delete', 0)->sum('final_amount');
            $overdueCount = StudentFee::where('status', '!=', 'paid')
                ->where('is_delete', 0)->where('due_date', '<', today()->toDateString())->count();

            $recentTx = StudentFee::with('student:id,name,last_name')
                ->where('status', 'paid')->orderByDesc('payment_date')
                ->limit(5)->get()
                ->map(fn ($f) => [
                    'student_name' => $f->student ? trim($f->student->name . ' ' . ($f->student->last_name ?? '')) : 'Student',
                    'amount'       => (float) $f->final_amount,
                    'method'       => $f->payment_method ?? 'cash',
                    'time'         => $f->payment_date ?? now()->toDateString(),
                ]);

            return $this->success([
                'role' => 'accountant',
                'stats' => [
                    'monthly_collected' => (float) $totalCollected,
                    'total_pending'     => (float) $totalPending,
                    'overdue_count'     => $overdueCount,
                    'academic_session'  => $session?->name ?? '',
                ],
                'recent_transactions' => $recentTx,
            ]);
        } catch (\Throwable $e) {
            return $this->error('Accountant dashboard error: ' . $e->getMessage(), 500);
        }
    }

    private function librarianDashboard($user): JsonResponse
    {
        try {
            $totalBooks   = \App\Models\Book::where('is_delete', 0)->count();
            $issuedBooks  = \App\Models\BookIssue::where('status', 'issued')->count();
            $overdueBooks = \App\Models\BookIssue::where('status', 'issued')
                ->where('due_date', '<', today()->toDateString())->count();

            $dueToday = \App\Models\BookIssue::with('student:id,name,last_name', 'book:id,name,book_no')
                ->where('status', 'issued')
                ->where('due_date', today()->toDateString())
                ->limit(10)->get()
                ->map(fn ($i) => [
                    'student_name' => $i->student ? trim($i->student->name . ' ' . ($i->student->last_name ?? '')) : 'Student',
                    'book_title'   => $i->book?->name ?? 'Book',
                    'book_no'      => $i->book?->book_no ?? '',
                    'due_date'     => $i->due_date,
                    'status'       => 'due_today',
                ]);

            return $this->success([
                'role' => 'librarian',
                'stats' => [
                    'total_books'   => $totalBooks,
                    'issued_books'  => $issuedBooks,
                    'overdue_books' => $overdueBooks,
                ],
                'due_today' => $dueToday,
            ]);
        } catch (\Throwable $e) {
            // Graceful: library module may not be set up yet
            return $this->success([
                'role' => 'librarian',
                'stats' => ['total_books' => 0, 'issued_books' => 0, 'overdue_books' => 0],
                'due_today' => [],
            ]);
        }
    }
}
