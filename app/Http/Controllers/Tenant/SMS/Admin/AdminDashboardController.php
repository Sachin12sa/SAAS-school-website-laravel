<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\NoticeBoardModel;
use App\Models\ReceptionAdmissionEnquiry;
use App\Models\ReceptionComplaint;
use App\Models\StaffLeaveApplication;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\User;
use App\Notifications\SchoolAlertNotification;
use App\Services\Calendar\EventService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

/**
 * Admin dashboard — reformed around what a school office actually needs each
 * day: who to wish a happy birthday, how the subscription is doing, today's
 * attendance + money, and the short list of things waiting on someone.
 *
 * Kept intentionally light — a glanceable morning briefing, not an analytics
 * suite. Every number links straight to where you act on it.
 */
class AdminDashboardController extends Controller
{
    public function index(Request $request, EventService $eventService)
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $today          = now()->toDateString();

        // ── Headline totals ──────────────────────────────────────────────────
        $stats = [
            'students' => User::getTotalUser(3),
            'teachers' => User::getTotalUser(2),
            'parents'  => User::getTotalUser(4),
            'classes'  => ClassModel::getTotalClass(),
        ];

        // ── Subscription: how much is left ───────────────────────────────────
        $subscription = $this->subscription();

        // ── Today's attendance snapshot ──────────────────────────────────────
        $attendanceToday = $this->attendanceToday($today);

        // ── Money today + what's overdue ─────────────────────────────────────
        $money = [
            'collected_today' => (float) StudentFee::where('is_delete', 0)
                ->whereDate('payment_date', $today)->sum('paid_amount'),
            'collected_month' => (float) StudentFee::where('is_delete', 0)
                ->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), $today])
                ->sum('paid_amount'),
            'overdue_count'   => StudentFee::where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->whereDate('due_date', '<', $today)->count(),
            'overdue_amount'  => (float) StudentFee::where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->whereDate('due_date', '<', $today)
                ->sum(\DB::raw('GREATEST(final_amount - paid_amount, 0)')),
        ];

        // ── Birthdays: today + the coming week ───────────────────────────────
        $birthdays = $this->birthdays();

        // ── Needs attention: the short list of pending actions ───────────────
        $needsAttention = $this->needsAttention($money['overdue_count']);

        // ── Today & upcoming events (holidays, exams, meetings) ───────────────
        $rangeStart = $today;
        $rangeEnd   = now()->addDays(30)->toDateString();
        $events = collect($eventService->calendarPayload(
            $eventService->rangeForUser($request->user(), $rangeStart, $rangeEnd, 'sms'),
            $rangeStart, $rangeEnd,
        ))->sortBy('start')->values();

        $eventsToday    = $events->filter(fn ($e) => \Illuminate\Support\Str::startsWith($e['start'] ?? '', $today))->values();
        $eventsUpcoming = $events->reject(fn ($e) => \Illuminate\Support\Str::startsWith($e['start'] ?? '', $today))->take(5)->values();

        // ── Recent admissions (new students) ─────────────────────────────────
        $recentStudents = User::with('myClass')
            ->where('user_type', 3)->where('is_delete', 0)
            ->when($currentSession, fn ($q) => $q->where('session_id', $currentSession->id))
            ->latest()->take(6)->get();

        // ── Latest notices (quick read) ──────────────────────────────────────
        $recentNotices = NoticeBoardModel::getRecordDashboard();

        // ── Class strength (student count per class) ─────────────────────────
        $classStrength = ClassModel::query()
            ->leftJoin('users', function ($join) {
                $join->on('users.class_id', '=', 'classes.id')
                    ->where('users.user_type', 3)->where('users.is_delete', 0);
            })
            ->where('classes.is_delete', 0)
            ->select('classes.name', DB::raw('COUNT(users.id) as total'))
            ->groupBy('classes.id', 'classes.name')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        // ── This month snapshot ──────────────────────────────────────────────
        $monthSnapshot = [
            'collected'  => (float) ($money['collected_month'] ?? 0),
            'pending'    => (float) StudentFee::where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->sum(DB::raw('GREATEST(final_amount - paid_amount, 0)')),
            'new_admissions' => User::where('user_type', 3)->where('is_delete', 0)
                ->where('created_at', '>=', now()->startOfMonth())->count(),
            'attendance_avg' => Schema::hasTable('student_attendances')
                ? $this->attendanceAvg()
                : null,
        ];

        return view('tenant.sms.admin.dashboard', compact(
            'stats',
            'currentSession',
            'subscription',
            'attendanceToday',
            'money',
            'birthdays',
            'needsAttention',
            'eventsToday',
            'eventsUpcoming',
            'recentStudents',
            'recentNotices',
            'classStrength',
            'monthSnapshot',
        ));
    }

    /**
     * Send a birthday wish (in-app bell + push) to one person, or to everyone
     * whose birthday is today. Idempotent per day via session so a double-click
     * doesn't double-notify.
     */
    public function wishBirthday(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'all'     => ['nullable', 'boolean'],
        ]);

        $targets = collect();
        if ($request->boolean('all')) {
            $targets = $this->birthdays()['today']->pluck('id');
        } elseif (! empty($data['user_id'])) {
            $targets = collect([(int) $data['user_id']]);
        }

        if ($targets->isEmpty()) {
            return response()->json(['message' => 'No birthday to wish today.'], 422);
        }

        $wishedKey = 'bday_wished_' . now()->toDateString();
        $already   = collect(Session::get($wishedKey, []));
        $toWish    = $targets->reject(fn ($id) => $already->contains($id))->values();

        if ($toWish->isEmpty()) {
            return response()->json(['message' => 'Already wished today.', 'wished' => 0]);
        }

        $school = \App\Models\SiteSetting::get('school_name', tenant('name') ?? 'your school');
        $users  = User::whereIn('id', $toWish)->where('is_delete', 0)->get();

        foreach ($users as $u) {
            $first = trim(explode(' ', $u->name)[0] ?? $u->name);
            $u->notify(new SchoolAlertNotification(
                category: 'general',
                title:    '🎂 Happy Birthday, ' . $first . '!',
                body:     'Wishing you a wonderful day from ' . $school . '. Have a great year ahead!',
                icon:     'bi-gift-fill',
                tone:     'success',
            ));
        }

        Session::put($wishedKey, $already->merge($users->pluck('id'))->unique()->values()->all());

        return response()->json([
            'message' => $users->count() === 1
                ? 'Birthday wish sent to ' . $users->first()->name . ' 🎉'
                : 'Birthday wishes sent to ' . $users->count() . ' people 🎉',
            'wished'  => $users->count(),
        ]);
    }

    // ── Builders ─────────────────────────────────────────────────────────────

    private function subscription(): array
    {
        $tenant = tenant();
        $plan   = $tenant?->planModel();
        $expiry = $tenant?->subscription_expiry ? Carbon::parse($tenant->subscription_expiry) : null;

        $daysLeft = $expiry ? now()->startOfDay()->diffInDays($expiry->copy()->startOfDay(), false) : null;

        // Plan usage vs limits (students / staff) — 0 limit = unlimited.
        $usage = [];
        if ($plan) {
            foreach ([
                ['Students', User::getTotalUser(3), (int) ($plan->student_limit ?? 0)],
                ['Staff',    User::getTotalUser(2), (int) ($plan->staff_limit ?? 0)],
            ] as [$label, $used, $limit]) {
                $usage[] = [
                    'label'   => $label,
                    'used'    => $used,
                    'limit'   => $limit,
                    'percent' => $limit > 0 ? min(100, (int) round($used * 100 / $limit)) : null,
                ];
            }
        }

        return [
            'plan_name'  => $plan?->name ?? ($tenant?->plan ? ucfirst($tenant->plan) : 'No plan'),
            'status'     => $tenant?->subscriptionStatus() ?? 'unknown',
            'badge'      => $tenant?->subscriptionStatusBadge() ?? ['label' => 'Unknown', 'bg' => 'rgba(0,0,0,.05)', 'color' => '#64748b'],
            'expiry'     => $expiry,
            'days_left'  => $daysLeft,
            'expiring_soon' => $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 14,
            'expired'    => $daysLeft !== null && $daysLeft < 0,
            'usage'      => $usage,
        ];
    }

    private function attendanceToday(string $today): array
    {
        if (! Schema::hasTable('student_attendances')) {
            return ['marked' => 0, 'present' => 0, 'absent' => 0, 'percent' => null, 'taken' => false];
        }

        $rows    = StudentAttendanceModel::whereDate('attendance_date', $today)->get(['attendance_type']);
        $marked  = $rows->count();
        $present = $rows->whereIn('attendance_type', [1, 3, 4])->count(); // present + late + half day
        $absent  = $rows->where('attendance_type', 2)->count();

        return [
            'marked'  => $marked,
            'present' => $present,
            'absent'  => $absent,
            'percent' => $marked > 0 ? (int) round($present * 100 / $marked) : null,
            'taken'   => $marked > 0,
        ];
    }

    /**
     * Students + staff whose birthday is today or within the next 7 days.
     * One month/day query — scales past thousands of users without loading all.
     */
    private function birthdays(): array
    {
        $window = collect(range(0, 7))->map(fn ($d) => now()->addDays($d));
        $pairs  = $window->map(fn ($d) => [$d->month, $d->day]);

        $people = User::whereIn('user_type', [1, 2, 3, 4])
            ->where('is_delete', 0)
            ->whereNotNull('date_of_birth')
            ->where(function ($q) use ($pairs) {
                foreach ($pairs as [$m, $d]) {
                    $q->orWhere(fn ($w) => $w->whereMonth('date_of_birth', $m)->whereDay('date_of_birth', $d));
                }
            })
            ->get(['id', 'name', 'last_name', 'user_type', 'profile_pic', 'date_of_birth', 'class_id']);

        $today    = now();
        $todayList = collect();
        $upcoming  = collect();

        foreach ($people as $p) {
            $dob = Carbon::parse($p->date_of_birth);
            $next = $dob->copy()->year($today->year);
            if ($next->lt($today->copy()->startOfDay())) {
                $next->addYear();
            }

            $entry = [
                'id'       => $p->id,
                'name'     => trim($p->name . ' ' . ($p->last_name ?? '')),
                'role'     => match ((int) $p->user_type) { 1 => 'Admin', 2 => 'Staff', 3 => 'Student', 4 => 'Parent', default => 'Member' },
                'photo'    => $p->profileUrl(),
                'turning'  => $next->year - $dob->year,
                'date'     => $next,
                'is_today' => $next->isToday(),
            ];

            $entry['is_today'] ? $todayList->push($entry) : $upcoming->push($entry);
        }

        return [
            'today'    => $todayList->sortBy('name')->values(),
            'upcoming' => $upcoming->sortBy(fn ($e) => $e['date']->timestamp)->take(8)->values(),
        ];
    }

    /** Average daily present-rate over the last 30 days. */
    private function attendanceAvg(): ?int
    {
        $rows = StudentAttendanceModel::where('attendance_date', '>=', now()->subDays(30)->toDateString())
            ->get(['attendance_type']);
        if ($rows->isEmpty()) {
            return null;
        }
        $present = $rows->whereIn('attendance_type', [1, 3, 4])->count();

        return (int) round($present * 100 / $rows->count());
    }

    private function needsAttention(int $overdueFees): array
    {
        $pendingEnquiries = Schema::hasTable('reception_admission_enquiries')
            ? ReceptionAdmissionEnquiry::whereRaw('LOWER(COALESCE(status, "")) NOT IN ("converted", "closed", "rejected")')->count()
            : 0;

        $openComplaints = Schema::hasTable('reception_complaints')
            ? ReceptionComplaint::where('status', '!=', 'resolved')->count()
            : 0;

        $pendingLeaves = Schema::hasTable('staff_leave_applications')
            ? StaffLeaveApplication::whereRaw('LOWER(COALESCE(status, "")) = "pending"')->count()
            : 0;

        return [
            'overdue_fees' => $overdueFees,
            'enquiries'    => $pendingEnquiries,
            'complaints'   => $openComplaints,
            'leaves'       => $pendingLeaves,
        ];
    }
}
