<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\BookIssue;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\HomeworkModel;
use App\Models\NoticeBoardModel;
use App\Models\StaffLeaveApplication;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EmployeeDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $designationKey = $this->designationKey($user);
        $roleMeta = $this->roleMeta($designationKey);

        $data = [
            'header_title' => 'Dashboard',
            'dashboardUser' => $user,
            'designationKey' => $designationKey,
            'roleMeta' => $roleMeta,
            'employeeStats' => [],
            'employeeActions' => $this->commonActions(),
            'employeeOverview' => [],
            'employeePrimaryList' => [],
            'employeeSecondaryList' => [],
        ];

        if (in_array($designationKey, ['principal', 'vice_principal', 'teacher'], true)) {
            $data = array_merge($data, $this->academicDashboard($user, $designationKey));
        } elseif ($designationKey === 'accountant') {
            $data = array_merge($data, $this->accountantDashboard());
        } elseif ($designationKey === 'librarian') {
            $data = array_merge($data, $this->librarianDashboard());
        } elseif ($designationKey === 'receptionist') {
            $data = array_merge($data, $this->receptionDashboard());
        } else {
            $data = array_merge($data, $this->generalStaffDashboard($user));
        }

        return view('tenant.sms.employee.dashboard', $data);
    }

    private function designationKey(User $user): string
    {
        $value = $user->getAttribute('designation');
        $value = $value ?: optional($user->designation()->first())->name;

        if (! $value) {
            $value = match ((int) $user->user_type) {
                5 => 'accountant',
                6 => 'librarian',
                default => 'teacher',
            };
        }

        return Str::of($value)
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->squish()
            ->toString();
    }

    private function roleMeta(string $designationKey): array
    {
        return match ($designationKey) {
            'principal' => ['label' => 'Principal', 'icon' => 'bi-award-fill', 'accent' => '#2563eb', 'soft' => '#dbeafe'],
            'vice_principal' => ['label' => 'Vice Principal', 'icon' => 'bi-diagram-3-fill', 'accent' => '#4f46e5', 'soft' => '#e0e7ff'],
            'teacher' => ['label' => 'Teacher', 'icon' => 'bi-person-video3', 'accent' => '#16a34a', 'soft' => '#dcfce7'],
            'accountant' => ['label' => 'Accountant', 'icon' => 'bi-calculator-fill', 'accent' => '#0ea5e9', 'soft' => '#e0f2fe'],
            'librarian' => ['label' => 'Librarian', 'icon' => 'bi-book-fill', 'accent' => '#7c3aed', 'soft' => '#ede9fe'],
            'receptionist' => ['label' => 'Receptionist', 'icon' => 'bi-person-lines-fill', 'accent' => '#f59e0b', 'soft' => '#fef3c7'],
            'cooking_staff' => ['label' => 'Cooking Staff', 'icon' => 'bi-cup-hot-fill', 'accent' => '#ea580c', 'soft' => '#ffedd5'],
            default => ['label' => 'Employee', 'icon' => 'bi-person-badge-fill', 'accent' => '#64748b', 'soft' => '#f1f5f9'],
        };
    }

    private function academicDashboard(User $user, string $designationKey): array
    {
        $isLeadership = in_array($designationKey, ['principal', 'vice_principal'], true);

        if ($isLeadership) {
            $students = User::getTotalUser(3);
            $subjects = $this->tableCount('subjects', ['is_delete' => 0]);
            $homework = HomeworkModel::where('is_delete', 0)->count();
        } else {
            try {
                $scope = $user->teacherScope();
                $studentIds = $scope->assignedStudentIds();
                $classIds = $scope->assignedClassIds();

                $students = count($studentIds);
                $subjects = DB::table('class_subject_timetables')
                    ->where('teacher_id', $user->id)
                    ->where('tenant_id', tenant('id'))
                    ->distinct()
                    ->count('subject_id');
                $homework = $classIds
                    ? HomeworkModel::whereIn('class_id', $classIds)->where('is_delete', 0)->count()
                    : 0;
            } catch (\Throwable) {
                $students = 0;
                $subjects = 0;
                $homework = 0;
            }
        }

        try {
            $classes = $isLeadership ? ClassModel::getTotalClass() : count($user->teacherScope()->assignedClassIds() ?? []);
        } catch (\Throwable) {
            $classes = 0;
        }
        $notices = NoticeBoardModel::where('is_delete', 0)
            ->whereHas('getMessage', fn ($q) => $q->whereIn('message_to', [1, 2]))
            ->count();

        return [
            'employeeStats' => [
                ['label' => $isLeadership ? 'Students' : 'My Students', 'value' => $students, 'icon' => 'bi-people-fill', 'color' => '#16a34a', 'url' => route('admin.students.index')],
                ['label' => $isLeadership ? 'Subjects' : 'My Subjects', 'value' => $subjects, 'icon' => 'bi-journal-bookmark-fill', 'color' => '#0ea5e9', 'url' => $isLeadership ? route('admin.sms.subjects.index') : route('admin.class-timetables.teacher', ['teacher_id' => $user->id])],
                ['label' => 'Homework', 'value' => $homework, 'icon' => 'bi-clipboard2-check-fill', 'color' => '#f59e0b', 'url' => route('admin.homework.index')],
                ['label' => 'Classes', 'value' => $classes, 'icon' => 'bi-building-fill', 'color' => '#2563eb', 'url' => route('admin.sms.classes.index')],
            ],
            'employeeActions' => array_merge([
                ['label' => 'Students', 'icon' => 'bi-people-fill', 'url' => route('admin.students.index'), 'color' => '#16a34a'],
                ['label' => 'Timetable', 'icon' => 'bi-calendar3-week-fill', 'url' => route('admin.class-timetables.teacher', ['teacher_id' => $user->id]), 'color' => '#0ea5e9'],
                ['label' => 'Marks Register', 'icon' => 'bi-pencil-square', 'url' => url('sms/teacher/marks_register'), 'color' => '#ef4444'],
                ['label' => 'Attendance', 'icon' => 'bi-person-check-fill', 'url' => route('admin.attendance.student'), 'color' => '#22c55e'],
                ['label' => 'Homework', 'icon' => 'bi-clipboard2-fill', 'url' => route('admin.homework.index'), 'color' => '#f59e0b'],
                ['label' => 'Notice Board', 'icon' => 'bi-megaphone-fill', 'url' => route('admin.communicate.notice_board'), 'color' => '#e11d48'],
            ], $this->commonActions()),
            'employeeOverview' => [
                ['label' => 'Students', 'value' => $students, 'max' => max($students + $subjects + $homework, 1), 'color' => '#16a34a'],
                ['label' => 'Subjects', 'value' => $subjects, 'max' => max($students + $subjects + $homework, 1), 'color' => '#0ea5e9'],
                ['label' => 'Homework', 'value' => $homework, 'max' => max($students + $subjects + $homework, 1), 'color' => '#f59e0b'],
                ['label' => 'Notices', 'value' => $notices, 'max' => max($notices, 1), 'color' => '#e11d48'],
            ],
            'employeePrimaryList' => HomeworkModel::with(['classRoom', 'subject'])
                ->where('is_delete', 0)
                ->latest()
                ->take(5)
                ->get()
                ->map(fn ($task) => [
                    'title' => $task->title,
                    'meta' => trim(($task->classRoom->name ?? 'Class') . ' · ' . ($task->subject->name ?? 'Subject'), ' ·'),
                    'date' => optional($task->submission_date)->format('d M Y') ?? '',
                    'icon' => 'bi-clipboard2-check-fill',
                    'color' => '#f59e0b',
                ])->all(),
            'employeeSecondaryList' => NoticeBoardModel::getRecordDashboard()
                ->map(fn ($notice) => [
                    'title' => $notice->title,
                    'meta' => Str::limit(strip_tags($notice->message ?? ''), 54),
                    'date' => $notice->publish_date ? \Carbon\Carbon::parse($notice->publish_date)->format('d M Y') : '',
                    'icon' => 'bi-megaphone-fill',
                    'color' => '#e11d48',
                ])->all(),
        ];
    }

    private function accountantDashboard(): array
    {
        $baseFeeQuery = StudentFee::where('is_delete', 0);
        $collected = (clone $baseFeeQuery)->sum('paid_amount');
        $due = (clone $baseFeeQuery)->where('status', '!=', 'paid')->sum(DB::raw('COALESCE(final_amount, amount) - paid_amount'));

        return [
            'employeeStats' => [
                ['label' => 'Collected', 'value' => 'Rs. ' . number_format($collected, 0), 'icon' => 'bi-cash-coin', 'color' => '#16a34a', 'url' => route('admin.fee.report')],
                ['label' => 'Today', 'value' => 'Rs. ' . number_format((clone $baseFeeQuery)->whereDate('payment_date', today())->sum('paid_amount'), 0), 'icon' => 'bi-calendar-check-fill', 'color' => '#2563eb', 'url' => route('admin.fee.list')],
                ['label' => 'Pending', 'value' => (clone $baseFeeQuery)->where('status', 'pending')->count(), 'icon' => 'bi-hourglass-split', 'color' => '#ef4444', 'url' => route('admin.fee.list', ['status' => 'pending'])],
                ['label' => 'Due Amount', 'value' => 'Rs. ' . number_format($due, 0), 'icon' => 'bi-exclamation-circle-fill', 'color' => '#f59e0b', 'url' => route('admin.fee.list')],
            ],
            'employeeActions' => array_merge([
                ['label' => 'Fee Collection', 'icon' => 'bi-receipt-cutoff', 'url' => route('admin.fee.list'), 'color' => '#16a34a'],
                ['label' => 'Fee Report', 'icon' => 'bi-bar-chart-line-fill', 'url' => route('admin.fee.report'), 'color' => '#2563eb'],
                ['label' => 'Office Accounts', 'icon' => 'bi-bank', 'url' => route('admin.office-accounting.accounts'), 'color' => '#0ea5e9'],
                ['label' => 'Transactions', 'icon' => 'bi-arrow-left-right', 'url' => route('admin.office-accounting.transactions'), 'color' => '#7c3aed'],
                ['label' => 'Payroll', 'icon' => 'bi-wallet2', 'url' => route('admin.payroll.payments'), 'color' => '#f59e0b'],
                ['label' => 'Payslips', 'icon' => 'bi-file-earmark-text-fill', 'url' => route('admin.staff-payslips.index'), 'color' => '#64748b'],
            ], $this->commonActions()),
            'employeeOverview' => [
                ['label' => 'Paid', 'value' => (clone $baseFeeQuery)->where('status', 'paid')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#16a34a'],
                ['label' => 'Partial', 'value' => (clone $baseFeeQuery)->where('status', 'partial')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#f59e0b'],
                ['label' => 'Pending', 'value' => (clone $baseFeeQuery)->where('status', 'pending')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#ef4444'],
            ],
            'employeePrimaryList' => StudentFee::with(['student', 'feeType'])->where('is_delete', 0)->latest()->take(6)->get()
                ->map(fn ($fee) => [
                    'title' => trim(($fee->student->name ?? 'Student') . ' ' . ($fee->student->last_name ?? '')),
                    'meta' => ($fee->feeType->name ?? 'Fee') . ' · ' . ucfirst($fee->status ?? 'pending'),
                    'date' => 'Rs. ' . number_format($fee->paid_amount ?? 0, 0),
                    'icon' => 'bi-receipt-cutoff',
                    'color' => ($fee->status ?? '') === 'paid' ? '#16a34a' : '#f59e0b',
                ])->all(),
            'employeeSecondaryList' => StudentFee::with(['student', 'feeType'])->where('is_delete', 0)->where('status', '!=', 'paid')->where('due_date', '<', now()->toDateString())->orderBy('due_date')->take(6)->get()
                ->map(fn ($fee) => [
                    'title' => trim(($fee->student->name ?? 'Student') . ' ' . ($fee->student->last_name ?? '')),
                    'meta' => $fee->feeType->name ?? 'Overdue fee',
                    'date' => $fee->due_date ? \Carbon\Carbon::parse($fee->due_date)->format('d M Y') : '',
                    'icon' => 'bi-alarm-fill',
                    'color' => '#ef4444',
                ])->all(),
        ];
    }

    private function librarianDashboard(): array
    {
        $summary = BookIssue::getSummary();

        return [
            'employeeStats' => [
                ['label' => 'Books', 'value' => $summary['total_books'] ?? 0, 'icon' => 'bi-journals', 'color' => '#7c3aed', 'url' => route('admin.library.book.list')],
                ['label' => 'Available', 'value' => $summary['available_copies'] ?? 0, 'icon' => 'bi-book', 'color' => '#16a34a', 'url' => route('admin.library.book.list')],
                ['label' => 'Issued', 'value' => $summary['total_issued'] ?? 0, 'icon' => 'bi-journal-arrow-up', 'color' => '#0ea5e9', 'url' => route('admin.library.issue.list')],
                ['label' => 'Overdue', 'value' => $summary['overdue'] ?? 0, 'icon' => 'bi-exclamation-triangle-fill', 'color' => '#ef4444', 'url' => route('admin.library.issue.list', ['status' => 'overdue'])],
            ],
            'employeeActions' => array_merge([
                ['label' => 'Add Book', 'icon' => 'bi-plus-circle-fill', 'url' => route('admin.library.book.add'), 'color' => '#7c3aed'],
                ['label' => 'Issue Book', 'icon' => 'bi-journal-arrow-up', 'url' => route('admin.library.issue.add'), 'color' => '#16a34a'],
                ['label' => 'Active Issues', 'icon' => 'bi-list-check', 'url' => route('admin.library.issue.list', ['status' => 'issued']), 'color' => '#0ea5e9'],
                ['label' => 'Fines', 'icon' => 'bi-cash-stack', 'url' => route('admin.library.fine.list'), 'color' => '#f59e0b'],
                ['label' => 'Return Policy', 'icon' => 'bi-shield-check', 'url' => route('admin.library.return_policy'), 'color' => '#64748b'],
            ], $this->commonActions()),
            'employeeOverview' => [
                ['label' => 'Available', 'value' => $summary['available_copies'] ?? 0, 'max' => max($summary['total_books'] ?? 1, 1), 'color' => '#16a34a'],
                ['label' => 'Issued', 'value' => $summary['total_issued'] ?? 0, 'max' => max($summary['total_books'] ?? 1, 1), 'color' => '#0ea5e9'],
                ['label' => 'Overdue', 'value' => $summary['overdue'] ?? 0, 'max' => max($summary['total_issued'] ?? 1, 1), 'color' => '#ef4444'],
            ],
            'employeePrimaryList' => BookIssue::with(['book', 'member'])->where('is_delete', 0)->latest('issue_date')->take(6)->get()
                ->map(fn ($issue) => [
                    'title' => $issue->book->title ?? 'Book issue',
                    'meta' => trim(($issue->member->name ?? 'Member') . ' ' . ($issue->member->last_name ?? '')),
                    'date' => $issue->due_date ? \Carbon\Carbon::parse($issue->due_date)->format('d M Y') : '',
                    'icon' => 'bi-journal-arrow-up',
                    'color' => '#7c3aed',
                ])->all(),
            'employeeSecondaryList' => BookIssue::with(['book', 'member'])->whereIn('status', ['issued', 'overdue'])->where('is_delete', 0)->where('due_date', '<', now()->toDateString())->orderBy('due_date')->take(6)->get()
                ->map(fn ($issue) => [
                    'title' => $issue->book->title ?? 'Overdue book',
                    'meta' => trim(($issue->member->name ?? 'Member') . ' ' . ($issue->member->last_name ?? '')),
                    'date' => $issue->due_date ? \Carbon\Carbon::parse($issue->due_date)->format('d M Y') : '',
                    'icon' => 'bi-alarm-fill',
                    'color' => '#ef4444',
                ])->all(),
        ];
    }

    private function receptionDashboard(): array
    {
        return [
            'employeeStats' => [
                ['label' => 'Enquiries', 'value' => $this->tableCount('reception_admission_enquiries'), 'icon' => 'bi-person-plus-fill', 'color' => '#f59e0b', 'url' => route('admin.reception.enquiries')],
                ['label' => 'Visitors Today', 'value' => $this->tableCount('reception_visitor_logs', [], 'visit_date'), 'icon' => 'bi-door-open-fill', 'color' => '#16a34a', 'url' => route('admin.reception.visitors')],
                ['label' => 'Calls Today', 'value' => $this->tableCount('reception_call_logs', [], 'call_date'), 'icon' => 'bi-telephone-fill', 'color' => '#0ea5e9', 'url' => route('admin.reception.calls')],
                ['label' => 'Open Complaints', 'value' => $this->tableCount('reception_complaints', ['status' => ['!=', 'resolved']]), 'icon' => 'bi-chat-square-text-fill', 'color' => '#ef4444', 'url' => route('admin.reception.complaints')],
            ],
            'employeeActions' => array_merge([
                ['label' => 'Reception Desk', 'icon' => 'bi-grid-1x2-fill', 'url' => route('admin.reception.dashboard'), 'color' => '#f59e0b'],
                ['label' => 'Enquiries', 'icon' => 'bi-person-plus-fill', 'url' => route('admin.reception.enquiries'), 'color' => '#16a34a'],
                ['label' => 'Postal', 'icon' => 'bi-envelope-paper-fill', 'url' => route('admin.reception.postal'), 'color' => '#0ea5e9'],
                ['label' => 'Calls', 'icon' => 'bi-telephone-fill', 'url' => route('admin.reception.calls'), 'color' => '#7c3aed'],
                ['label' => 'Visitors', 'icon' => 'bi-door-open-fill', 'url' => route('admin.reception.visitors'), 'color' => '#2563eb'],
                ['label' => 'Complaints', 'icon' => 'bi-chat-square-text-fill', 'url' => route('admin.reception.complaints'), 'color' => '#ef4444'],
            ], $this->commonActions()),
            'employeeOverview' => [
                ['label' => 'Enquiries', 'value' => $this->tableCount('reception_admission_enquiries'), 'max' => max($this->tableCount('reception_admission_enquiries'), 1), 'color' => '#f59e0b'],
                ['label' => 'Visitors', 'value' => $this->tableCount('reception_visitor_logs'), 'max' => max($this->tableCount('reception_visitor_logs'), 1), 'color' => '#16a34a'],
                ['label' => 'Calls', 'value' => $this->tableCount('reception_call_logs'), 'max' => max($this->tableCount('reception_call_logs'), 1), 'color' => '#0ea5e9'],
            ],
        ];
    }

    private function generalStaffDashboard(User $user): array
    {
        $leaves = StaffLeaveApplication::where('employee_id', $user->id);

        return [
            'employeeStats' => [
                ['label' => 'Leave Requests', 'value' => (clone $leaves)->count(), 'icon' => 'bi-calendar2-check-fill', 'color' => '#2563eb', 'url' => route('sms.employee.leaves')],
                ['label' => 'Approved', 'value' => (clone $leaves)->where('status', 'approved')->count(), 'icon' => 'bi-check-circle-fill', 'color' => '#16a34a', 'url' => route('sms.employee.leaves')],
                ['label' => 'Pending', 'value' => (clone $leaves)->where('status', 'pending')->count(), 'icon' => 'bi-hourglass-split', 'color' => '#f59e0b', 'url' => route('sms.employee.leaves')],
                ['label' => 'Notices', 'value' => NoticeBoardModel::getRecordDashboard()->count(), 'icon' => 'bi-megaphone-fill', 'color' => '#ef4444', 'url' => route('admin.communicate.notice_board')],
            ],
            'employeeActions' => $this->commonActions(),
            'employeeSecondaryList' => NoticeBoardModel::getRecordDashboard()
                ->map(fn ($notice) => [
                    'title' => $notice->title,
                    'meta' => Str::limit(strip_tags($notice->message ?? ''), 54),
                    'date' => $notice->publish_date ? \Carbon\Carbon::parse($notice->publish_date)->format('d M Y') : '',
                    'icon' => 'bi-megaphone-fill',
                    'color' => '#ef4444',
                ])->all(),
        ];
    }

    private function commonActions(): array
    {
        return [
            ['label' => 'Leave Request', 'icon' => 'bi-calendar2-check-fill', 'url' => route('sms.employee.leaves'), 'color' => '#2563eb'],
            ['label' => 'My Account', 'icon' => 'bi-person-circle', 'url' => route('sms.employee.account'), 'color' => '#64748b'],
            ['label' => 'Password', 'icon' => 'bi-lock-fill', 'url' => route('sms.employee.password'), 'color' => '#64748b'],
        ];
    }

    private function tableCount(string $table, array $conditions = [], ?string $todayColumn = null): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);

        if (Schema::hasColumn($table, 'tenant_id')) {
            $query->where('tenant_id', tenant('id'));
        }

        foreach ($conditions as $column => $value) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (is_array($value) && count($value) === 2) {
                $query->where($column, $value[0], $value[1]);
            } else {
                $query->where($column, $value);
            }
        }

        if ($todayColumn && Schema::hasColumn($table, $todayColumn)) {
            $query->whereDate($todayColumn, today());
        }

        return (int) $query->count();
    }
}
