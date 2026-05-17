<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HomeworkModel;
use App\Models\NoticeBoardModel;
use App\Models\StudentFee;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use App\Services\Calendar\EventService;
use App\Support\PlanFeatureCatalog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    public function index(Request $request, EventService $eventService)
    {
        $currentSession = AcademicSessionModel::getCurrent();

        $stats = [
            'students' => User::getTotalUser(3),
            'teachers' => User::getTotalUser(2),
            'parents' => User::getTotalUser(4),
            'accountants' => User::where('user_type', 2)->where('is_delete', 0)
                ->whereHas('designation', fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%accountant%']))
                ->count(),
            'librarians' => User::where('user_type', 2)->where('is_delete', 0)
                ->whereHas('designation', fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%librarian%']))
                ->count(),
            'classes' => ClassModel::getTotalClass(),
            'sections' => ClassSectionModel::getTotalSections(),
            'admins' => User::getTotalUser(1),
            'homework' => HomeworkModel::where('is_delete', 0)->where('task_type', 'homework')->count(),
            'notices' => NoticeBoardModel::where('is_delete', 0)->count(),
            'total_users' => User::whereIn('user_type', [1, 2, 3, 4])->where('is_delete', 0)->count(),
        ];

        $feeStats = [
            'collected' => StudentFee::where('is_delete', 0)->sum('paid_amount'),
            'pending' => StudentFee::where('is_delete', 0)->where('status', 'pending')->count(),
            'overdue' => StudentFee::where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->where('due_date', '<', now()->toDateString())
                ->count(),
        ];

        // Recent students added (in current session if one exists)
        $recentStudents = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->when($currentSession, fn ($q) => $q->where('session_id', $currentSession->id))
            ->latest()
            ->take(5)
            ->get();

        // Recent teachers added
        $recentTeachers = User::where('user_type', 2)
            ->where('is_delete', 0)
            ->latest()
            ->take(5)
            ->get();

        $recentHomework = HomeworkModel::with(['classRoom', 'subject'])
            ->where('is_delete', 0)
            ->where('task_type', 'homework')
            ->latest()
            ->take(5)
            ->get();

        $recentNotices = NoticeBoardModel::getRecordDashboard();

        $calendarStart = now()->startOfDay()->toDateString();
        $calendarEnd = now()->addMonthsNoOverflow(3)->endOfDay()->toDateString();
        $dashboardEvents = collect($eventService->calendarPayload(
            $eventService->rangeForUser($request->user(), $calendarStart, $calendarEnd, 'sms'),
            $calendarStart,
            $calendarEnd,
        ))
            ->sortBy('start')
            ->take(6)
            ->values();

        $months = collect(range(5, 0))->map(fn ($offset) => now()->subMonths($offset)->startOfMonth());
        $monthlyCollections = $months->map(function (Carbon $month) {
            return [
                'label' => $month->format('M'),
                'value' => (float) StudentFee::where('is_delete', 0)
                    ->whereBetween('payment_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
                    ->sum('paid_amount'),
            ];
        });

        $attendanceMix = collect(StudentAttendanceModel::TYPES)->map(function ($meta, $type) {
            return [
                'label' => $meta['label'],
                'value' => Schema::hasTable('student_attendances')
                    ? StudentAttendanceModel::where('attendance_date', '>=', now()->subDays(30)->toDateString())
                        ->where('attendance_type', $type)
                        ->count()
                    : 0,
            ];
        })->values();

        $classEnrollment = ClassModel::query()
            ->leftJoin('users', function ($join) {
                $join->on('users.class_id', '=', 'classes.id')
                    ->where('users.user_type', 3)
                    ->where('users.is_delete', 0);
            })
            ->select('classes.id', 'classes.name', DB::raw('COUNT(users.id) as students_count'))
            ->groupBy('classes.id', 'classes.name')
            ->orderByDesc('students_count')
            ->take(8)
            ->get();

        $plan = tenant()?->planModel();
        $planFeatures = collect($plan?->features ?? [])->map(fn ($feature) => [
            'key' => $feature,
            'label' => PlanFeatureCatalog::meta($feature)[0],
        ])->values();
        $subscriptionBadge = tenant()?->subscriptionStatusBadge();
        $planUsage = [
            ['label' => 'Students', 'used' => (int) ($stats['students'] ?? 0), 'limit' => (int) ($plan?->student_limit ?? 0)],
            ['label' => 'Parents', 'used' => (int) ($stats['parents'] ?? 0), 'limit' => (int) ($plan?->parents_limit ?? 0)],
            ['label' => 'Staff', 'used' => (int) ($stats['teachers'] ?? 0), 'limit' => (int) ($plan?->staff_limit ?? 0)],
        ];

        return view('tenant.sms.admin.dashboard', compact(
            'stats',
            'currentSession',
            'recentStudents',
            'recentTeachers',
            'dashboardEvents',
            'recentHomework',
            'recentNotices',
            'feeStats',
            'monthlyCollections',
            'attendanceMix',
            'classEnrollment',
            'plan',
            'planFeatures',
            'subscriptionBadge',
            'planUsage',
        ));
    }
}
