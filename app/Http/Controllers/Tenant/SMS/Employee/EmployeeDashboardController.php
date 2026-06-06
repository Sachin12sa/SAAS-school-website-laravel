<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\BookIssue;
use App\Models\ClassModel;
use App\Models\HomeworkModel;
use App\Models\NoticeBoardModel;
use App\Models\StaffLeaveApplication;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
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
            $data = array_merge($data, $this->accountantDashboard($user));
        } elseif ($designationKey === 'librarian') {
            $data = array_merge($data, $this->librarianDashboard());
        } elseif ($designationKey === 'receptionist') {
            $data = array_merge($data, $this->receptionDashboard());
        } else {
            $data = array_merge($data, $this->generalStaffDashboard($user));
        }

        $data['employeeActions'] = collect($data['employeeActions'] ?? [])
            ->merge($this->permissionActions($user))
            ->unique(fn ($action) => ($action['url'] ?? '').'|'.($action['label'] ?? ''))
            ->values()
            ->all();

        return view('tenant.sms.employee.dashboard', $data);
    }

    private function designationKey(User $user): string
    {
        $value = $user->getAttribute('designation');
        $value = $value ?: optional($user->designation()->first())->name;

        // Audit S8 FIX: was defaulting to 'teacher' for any unrecognized designation.
        // user_type=2 is general employee/teacher, 5=accountant, 6=librarian.
        // Only default to 'teacher' for user_type=2, map others by role.
        if (! $value) {
            return match ((int) $user->user_type) {
                5 => 'accountant',
                6 => 'librarian',
                default => 'teacher', // user_type=2 → teacher is reasonable default
            };
        }

        $key = Str::of($value)
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->squish()
            ->toString();

        return match ($key) {
            'principle'      => 'principal',
            'vice_principle' => 'vice_principal',
            'account'        => 'accountant',
            'lib'            => 'librarian',
            default          => $key,
        };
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
                ['label' => $isLeadership ? 'Subjects' : 'My Subjects', 'value' => $subjects, 'icon' => 'bi-journal-bookmark-fill', 'color' => '#0ea5e9',
                 // Fix S9: use self-service timetable route instead of admin route (which requires admin permissions)
                 'url' => $isLeadership ? route('admin.sms.subjects.index') : route('sms.employee.my.timetable')],
                ['label' => 'Homework', 'value' => $homework, 'icon' => 'bi-clipboard2-check-fill', 'color' => '#f59e0b', 'url' => route('admin.homework.index')],
                ['label' => 'Classes', 'value' => $classes, 'icon' => 'bi-building-fill', 'color' => '#2563eb', 'url' => route('admin.sms.classes.index')],
            ],
            'employeeActions' => array_merge(array_values(array_filter([
                ['label' => 'Students', 'icon' => 'bi-people-fill', 'url' => route('admin.students.index'), 'color' => '#16a34a'],
                ['label' => 'Timetable', 'icon' => 'bi-calendar3-week-fill', 'url' => route('admin.class-timetables.teacher', ['teacher_id' => $user->id]), 'color' => '#0ea5e9'],
                ['label' => 'Marks Register', 'icon' => 'bi-pencil-square', 'url' => url('sms/teacher/marks_register'), 'color' => '#ef4444'],
                ['label' => 'Attendance', 'icon' => 'bi-person-check-fill', 'url' => route('admin.attendance.student'), 'color' => '#22c55e'],
                ['label' => 'Homework', 'icon' => 'bi-clipboard2-fill', 'url' => route('admin.homework.index'), 'color' => '#f59e0b'],
                $user->canAccess('notice_board') ? ['label' => 'Notice Board', 'icon' => 'bi-megaphone-fill', 'url' => route('admin.communicate.notice_board'), 'color' => '#e11d48'] : null,
            ])), $this->commonActions()),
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
                    'meta' => trim(($task->classRoom->name ?? 'Class').' · '.($task->subject->name ?? 'Subject'), ' ·'),
                    'date' => optional($task->submission_date)->format('d M Y') ?? '',
                    'icon' => 'bi-clipboard2-check-fill',
                    'color' => '#f59e0b',
                ])->all(),
            'employeeSecondaryList' => NoticeBoardModel::getRecordDashboard()
                ->map(fn ($notice) => [
                    'title' => $notice->title,
                    'meta' => Str::limit(strip_tags($notice->message ?? ''), 54),
                    'date' => $notice->publish_date ? Carbon::parse($notice->publish_date)->format('d M Y') : '',
                    'icon' => 'bi-megaphone-fill',
                    'color' => '#e11d48',
                ])->all(),
        ];
    }

    private function accountantDashboard(User $user): array
    {
        $baseFeeQuery = StudentFee::where('is_delete', 0);
        $collected = (clone $baseFeeQuery)->sum('paid_amount');
        $due = (clone $baseFeeQuery)->where('status', '!=', 'paid')->sum(DB::raw('COALESCE(final_amount, amount) - paid_amount'));
        $actions = [
            ['fee_collection', 'Fee Collection', 'bi-receipt-cutoff', 'admin.fee.list', '#16a34a'],
            ['fee_report', 'Fee Report', 'bi-bar-chart-line-fill', 'admin.fee.report', '#2563eb'],
            ['office_accounting', 'Office Accounts', 'bi-bank', 'admin.office-accounting.accounts', '#0ea5e9'],
            ['office_accounting', 'Transactions', 'bi-arrow-left-right', 'admin.office-accounting.transactions', '#7c3aed'],
            ['payroll', 'Payroll', 'bi-wallet2', 'admin.payroll.payments', '#f59e0b'],
            ['payroll', 'Payslips', 'bi-file-earmark-text-fill', 'admin.staff-payslips.index', '#64748b'],
        ];

        return [
            'employeeStats' => [
                ['label' => 'Collected', 'value' => 'Rs. '.number_format($collected, 0), 'icon' => 'bi-cash-coin', 'color' => '#16a34a', 'url' => route('admin.fee.report')],
                ['label' => 'Today', 'value' => 'Rs. '.number_format((clone $baseFeeQuery)->whereDate('payment_date', today())->sum('paid_amount'), 0), 'icon' => 'bi-calendar-check-fill', 'color' => '#2563eb', 'url' => route('admin.fee.list')],
                ['label' => 'Pending', 'value' => (clone $baseFeeQuery)->where('status', 'pending')->count(), 'icon' => 'bi-hourglass-split', 'color' => '#ef4444', 'url' => route('admin.fee.list', ['status' => 'pending'])],
                ['label' => 'Due Amount', 'value' => 'Rs. '.number_format($due, 0), 'icon' => 'bi-exclamation-circle-fill', 'color' => '#f59e0b', 'url' => route('admin.fee.list')],
            ],
            'employeeActions' => array_merge($this->actionsForPermissions($user, $actions), $this->commonActions()),
            'employeeOverview' => [
                ['label' => 'Paid', 'value' => (clone $baseFeeQuery)->where('status', 'paid')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#16a34a'],
                ['label' => 'Partial', 'value' => (clone $baseFeeQuery)->where('status', 'partial')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#f59e0b'],
                ['label' => 'Pending', 'value' => (clone $baseFeeQuery)->where('status', 'pending')->count(), 'max' => max((clone $baseFeeQuery)->count(), 1), 'color' => '#ef4444'],
            ],
            'employeePrimaryList' => StudentFee::with(['student', 'feeType'])->where('is_delete', 0)->latest()->take(6)->get()
                ->map(fn ($fee) => [
                    'title' => trim(($fee->student->name ?? 'Student').' '.($fee->student->last_name ?? '')),
                    'meta' => ($fee->feeType->name ?? 'Fee').' · '.ucfirst($fee->status ?? 'pending'),
                    'date' => 'Rs. '.number_format($fee->paid_amount ?? 0, 0),
                    'icon' => 'bi-receipt-cutoff',
                    'color' => ($fee->status ?? '') === 'paid' ? '#16a34a' : '#f59e0b',
                ])->all(),
            'employeeSecondaryList' => StudentFee::with(['student', 'feeType'])->where('is_delete', 0)->where('status', '!=', 'paid')->where('due_date', '<', now()->toDateString())->orderBy('due_date')->take(6)->get()
                ->map(fn ($fee) => [
                    'title' => trim(($fee->student->name ?? 'Student').' '.($fee->student->last_name ?? '')),
                    'meta' => $fee->feeType->name ?? 'Overdue fee',
                    'date' => $fee->due_date ? Carbon::parse($fee->due_date)->format('d M Y') : '',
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
                    'meta' => trim(($issue->member->name ?? 'Member').' '.($issue->member->last_name ?? '')),
                    'date' => $issue->due_date ? Carbon::parse($issue->due_date)->format('d M Y') : '',
                    'icon' => 'bi-journal-arrow-up',
                    'color' => '#7c3aed',
                ])->all(),
            'employeeSecondaryList' => BookIssue::with(['book', 'member'])->whereIn('status', ['issued', 'overdue'])->where('is_delete', 0)->where('due_date', '<', now()->toDateString())->orderBy('due_date')->take(6)->get()
                ->map(fn ($issue) => [
                    'title' => $issue->book->title ?? 'Overdue book',
                    'meta' => trim(($issue->member->name ?? 'Member').' '.($issue->member->last_name ?? '')),
                    'date' => $issue->due_date ? Carbon::parse($issue->due_date)->format('d M Y') : '',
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
        $permissionActions = $this->permissionActions($user);

        return [
            'employeeStats' => [
                ['label' => 'Leave Requests', 'value' => (clone $leaves)->count(), 'icon' => 'bi-calendar2-check-fill', 'color' => '#2563eb', 'url' => route('sms.employee.leaves')],
                ['label' => 'Approved', 'value' => (clone $leaves)->where('status', 'approved')->count(), 'icon' => 'bi-check-circle-fill', 'color' => '#16a34a', 'url' => route('sms.employee.leaves')],
                ['label' => 'Pending', 'value' => (clone $leaves)->where('status', 'pending')->count(), 'icon' => 'bi-hourglass-split', 'color' => '#f59e0b', 'url' => route('sms.employee.leaves')],
                ['label' => 'Modules', 'value' => count($permissionActions), 'icon' => 'bi-grid-1x2-fill', 'color' => '#0ea5e9', 'url' => $permissionActions[0]['url'] ?? route('sms.employee.dashboard')],
            ],
            'employeeActions' => array_merge($permissionActions, $this->commonActions()),
            'employeeSecondaryList' => NoticeBoardModel::getRecordDashboard()
                ->map(fn ($notice) => [
                    'title' => $notice->title,
                    'meta' => Str::limit(strip_tags($notice->message ?? ''), 54),
                    'date' => $notice->publish_date ? Carbon::parse($notice->publish_date)->format('d M Y') : '',
                    'icon' => 'bi-megaphone-fill',
                    'color' => '#ef4444',
                ])->all(),
        ];
    }

    private function permissionActions(User $user): array
    {
        $items = [
            ['students_records', 'Students', 'bi-people-fill', 'admin.students.index', '#16a34a'],
            ['student_add_update', 'Add Student', 'bi-person-plus-fill', 'admin.students.create', '#f59e0b'],
            ['all_staffs', 'Staff List', 'bi-person-workspace', 'admin.employees.index', '#0d9488'],
            ['create_user', 'Add Staff', 'bi-person-plus-fill', 'admin.employees.create', '#2563eb'],
            ['section', 'Classes', 'bi-building-fill', 'admin.sms.classes.index', '#4f46e5'],
            ['subjects', 'Subjects', 'bi-journal-bookmark-fill', 'admin.sms.subjects.index', '#0ea5e9'],
            ['routine', 'Timetable', 'bi-calendar3-week-fill', 'admin.class-timetables.index', '#7c3aed'],
            ['exams', 'Exams', 'bi-clipboard2-check-fill', 'admin.examination.exam.list', '#ef4444'],
            ['homework', 'Homework', 'bi-journal-text', 'admin.homework.index', '#f59e0b'],
            ['daily_attendance', 'Attendance', 'bi-person-check-fill', 'admin.attendance.student', '#22c55e'],
            ['fee_collection', 'Fee Collection', 'bi-receipt-cutoff', 'admin.fee.list', '#16a34a'],
            ['fee_report', 'Fee Report', 'bi-bar-chart-line-fill', 'admin.fee.report', '#2563eb'],
            ['fee_type_manage', 'Fee Types', 'bi-tags-fill', 'admin.fee_type.list', '#0ea5e9'],
            ['fee_group_manage', 'Fee Groups', 'bi-collection-fill', 'admin.fee_group.list', '#7c3aed'],
            ['library', 'Library', 'bi-book-fill', 'admin.library.book.list', '#7c3aed'],
            ['reception', 'Reception', 'bi-person-lines-fill', 'admin.reception.dashboard', '#14b8a6'],
            ['finance_workspace', 'Finance', 'bi-wallet2', 'admin.finance.dashboard', '#22c55e'],
            ['office_accounting', 'Office Accounting', 'bi-bank', 'admin.office-accounting.accounts', '#0ea5e9'],
            ['payroll', 'Payroll', 'bi-receipt-cutoff', 'admin.payroll.payments', '#f59e0b'],
            ['inventory', 'Inventory', 'bi-box-seam-fill', 'admin.inventory.dashboard', '#06b6d4'],
            ['transport', 'Transport', 'bi-bus-front-fill', 'admin.transport.dashboard', '#f59e0b'],
            ['hostel', 'Hostel', 'bi-houses-fill', 'admin.hostel.dashboard', '#be185d'],
            ['website', 'CMS Website', 'bi-globe2', 'admin.frontend.dashboard', '#8b5cf6'],
            ['health', 'Health', 'bi-heart-pulse-fill', 'admin.health.dashboard', '#f43f5e'],
            ['certificate_print', 'Certificates', 'bi-patch-check-fill', 'admin.certificate.list', '#64748b'],
            ['card_print', 'ID Cards', 'bi-person-vcard-fill', 'admin.id-card.list', '#2563eb'],
            ['notice_board', 'Notice Board', 'bi-megaphone-fill', 'admin.communicate.notice_board', '#e11d48'],
        ];

        return collect($items)
            ->filter(fn ($item) => $user->canAccess($item[0]) && Route::has($item[3]))
            ->map(fn ($item) => [
                'label' => $item[1],
                'icon' => $item[2],
                'url' => route($item[3]),
                'color' => $item[4],
            ])
            ->values()
            ->all();
    }

    private function actionsForPermissions(User $user, array $items): array
    {
        return collect($items)
            ->filter(fn ($item) => ($user->canAccess($item[0]) || $user->canAccess('finance_workspace')) && Route::has($item[3]))
            ->map(fn ($item) => [
                'label' => $item[1],
                'icon' => $item[2],
                'url' => route($item[3]),
                'color' => $item[4],
            ])
            ->values()
            ->all();
    }

    private function commonActions(): array
    {
        // Fix S9: add self-service portal links so staff can access their own data
        // without needing admin-level permissions to the full admin panel
        $actions = [
            ['label' => 'Leave Request',  'icon' => 'bi-calendar2-check-fill', 'url' => route('sms.employee.leaves'),          'color' => '#2563eb'],
            ['label' => 'My Payslips',    'icon' => 'bi-receipt-cutoff',        'url' => route('sms.employee.my.payslips'),      'color' => '#16a34a'],
            ['label' => 'My Attendance',  'icon' => 'bi-calendar-check-fill',   'url' => route('sms.employee.my.attendance'),    'color' => '#0ea5e9'],
            ['label' => 'My Salary',      'icon' => 'bi-wallet2',               'url' => route('sms.employee.my.salary'),        'color' => '#f59e0b'],
            ['label' => 'My Account',     'icon' => 'bi-person-circle',         'url' => route('sms.employee.account'),          'color' => '#64748b'],
            ['label' => 'Password',       'icon' => 'bi-lock-fill',             'url' => route('sms.employee.password'),         'color' => '#64748b'],
        ];

        // Only add timetable for teaching staff
        $user = Auth::user();
        if ($user && in_array($this->designationKey($user), ['teacher', 'principal', 'vice_principal'], true)) {
            array_splice($actions, 1, 0, [[
                'label' => 'My Timetable',
                'icon'  => 'bi-calendar3-week-fill',
                'url'   => route('sms.employee.my.timetable'),
                'color' => '#7c3aed',
            ]]);
        }

        return $actions;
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
