<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AcademicSessionModel;
use App\Models\CalendarEvent;
use App\Models\ClassModel;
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
        $session = AcademicSessionModel::getCurrent();

        $totalStudents = User::where('user_type', 3)->where('is_delete', 0)
            ->when($session, fn ($q) => $q->where('session_id', $session->id))
            ->count();
        $totalTeachers = User::where('user_type', 2)->where('is_delete', 0)->count();
        $totalClasses = ClassModel::where('is_delete', 0)->count();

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

        return $this->success([
            'role' => 'admin',
            'stats' => [
                'total_students' => $totalStudents,
                'total_teachers' => $totalTeachers,
                'total_classes' => $totalClasses,
                'monthly_collection' => (float) $monthlyCollection,
                'pending_fees' => $pendingFees,
            ],
            'recent_notices' => $recentNotices,
            'upcoming_events' => $upcomingEvents,
            'session' => $session ? ['id' => $session->id, 'name' => $session->name] : null,
        ]);
    }

    private function studentDashboard($user): JsonResponse
    {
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

        $recentNotices = NoticeBoardModel::latest()->limit(5)->get(['id', 'title', 'notice_date']);

        $upcomingEvents = CalendarEvent::where('start_date', '>=', today())
            ->limit(5)
            ->get(['id', 'title', 'start_date', 'category', 'color']);

        return $this->success([
            'role' => 'student',
            'student' => new UserResource($user),
            'stats' => [
                'attendance_percentage' => $attendancePct,
                'present_days' => $presentDays,
                'total_days' => $totalDays,
                'pending_fee_count' => $pendingFees->count(),
                'pending_fee_total' => (float) $pendingFeeTotal,
            ],
            'pending_fees' => $pendingFees,
            'recent_notices' => $recentNotices,
            'upcoming_events' => $upcomingEvents,
        ]);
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
        $user->loadMissing('designation');
        $slug = Str::of((string) ($user->designation?->name ?? ''))
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();

        return match (true) {
            str_contains($slug, 'accountant') => $this->accountantDashboard($user),
            str_contains($slug, 'librarian') => $this->librarianDashboard($user),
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

    private function accountantDashboard($user): JsonResponse
    {
        $totalCollected = StudentFee::where('status', 'paid')
            ->whereMonth('payment_date', now()->month)->sum('final_amount');

        $totalPending = StudentFee::where('status', '!=', 'paid')
            ->where('is_delete', 0)->sum('final_amount');

        return $this->success([
            'role' => 'accountant',
            'stats' => [
                'monthly_collected' => (float) $totalCollected,
                'total_pending' => (float) $totalPending,
            ],
        ]);
    }

    private function librarianDashboard($user): JsonResponse
    {
        return $this->success([
            'role' => 'librarian',
            'message' => 'Library module dashboard.',
        ]);
    }
}
