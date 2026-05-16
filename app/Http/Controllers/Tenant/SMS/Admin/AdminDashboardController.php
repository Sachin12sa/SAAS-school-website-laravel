<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HomeworkModel;
use App\Models\NoticeBoardModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Calendar\EventService;
use Illuminate\Http\Request;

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

        return view('tenant.sms.admin.dashboard', compact(
            'stats',
            'currentSession',
            'recentStudents',
            'recentTeachers',
            'dashboardEvents',
            'recentHomework',
            'recentNotices',
            'feeStats'
        ));
    }
}
